import { DEFAULT_API_BASE_URL, REQUEST_TIMEOUT_MS, normalizeBaseUrl } from '../config/apiConfig';
import {
  ApiEnvelope,
  DashboardSummary,
  PermintaanDetail,
  PermintaanItem,
  PermintaanJenis,
  PermintaanStatus,
  UserProfile,
} from '../models/types';

export class ApiError extends Error {
  status: number;
  isNetworkError: boolean;
  fieldErrors?: Record<string, string[]>;

  constructor(
    message: string,
    status = 0,
    isNetworkError = false,
    fieldErrors?: Record<string, string[]>
  ) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.isNetworkError = isNetworkError;
    this.fieldErrors = fieldErrors;
  }
}

class ApiService {
  private baseUrl: string = DEFAULT_API_BASE_URL;
  private token: string | null = null;
  private onUnauthorized?: () => void;

  setBaseUrl(url: string) {
    this.baseUrl = normalizeBaseUrl(url);
  }

  getBaseUrl(): string {
    return this.baseUrl;
  }

  setToken(token: string | null) {
    this.token = token;
  }

  setUnauthorizedHandler(handler: () => void) {
    this.onUnauthorized = handler;
  }

  private async request<T>(
    path: string,
    options: RequestInit = {},
    skipUnauthorizedCallback = false
  ): Promise<ApiEnvelope<T>> {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

    const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;

    const headers: Record<string, string> = {
      Accept: 'application/json',
      ...(isFormData ? {} : { 'Content-Type': 'application/json' }),
      ...((options.headers as Record<string, string>) || {}),
    };

    if (this.token) {
      headers.Authorization = `Bearer ${this.token}`;
    }

    try {
      const response = await fetch(`${this.baseUrl}${path}`, {
        ...options,
        headers,
        signal: controller.signal,
      });

      const text = await response.text();
      let json: ApiEnvelope<T> | null = null;
      try {
        json = text ? (JSON.parse(text) as ApiEnvelope<T>) : null;
      } catch {
        throw new ApiError(
          `Respons server bukan JSON yang valid (HTTP ${response.status}). Pastikan alamat server API benar.`,
          response.status,
          false
        );
      }

      if (!response.ok || !json?.success) {
        if (response.status === 401 && !skipUnauthorizedCallback && this.onUnauthorized) {
          this.onUnauthorized();
        }

        let errMsg = json?.message || `Permintaan gagal dengan kode HTTP ${response.status}.`;
        if (json?.errors) {
          const firstField = Object.keys(json.errors)[0];
          if (firstField && json.errors[firstField]?.[0]) {
            errMsg = json.errors[firstField][0];
          }
        }

        throw new ApiError(errMsg, response.status, false, json?.errors);
      }

      return json;
    } catch (err: unknown) {
      if (err instanceof ApiError) {
        throw err;
      }

      const isAbort = err instanceof Error && err.name === 'AbortError';
      const msg = isAbort
        ? `Waktu koneksi habis (${this.baseUrl}). Periksa jaringan Wi-Fi atau alamat IP server API.`
        : `Tidak dapat terhubung ke server (${this.baseUrl}). Pastikan server Laravel aktif dan ponsel berada di jaringan yang sama.`;

      throw new ApiError(msg, 0, true);
    } finally {
      clearTimeout(timer);
    }
  }

  async testConnection(candidateUrl: string): Promise<string> {
    const cleanUrl = normalizeBaseUrl(candidateUrl);
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

    try {
      const res = await fetch(`${cleanUrl}/api/me`, {
        method: 'GET',
        headers: { Accept: 'application/json' },
        signal: controller.signal,
      });

      // Endpoint /api/me tanpa token akan membalas HTTP 401 JSON bila server Laravel aktif & benar
      if (res.status === 401 || res.status === 200) {
        return `Terhubung ke server API (${cleanUrl}).`;
      }
      throw new Error(`Server merespons kode HTTP ${res.status}.`);
    } catch (err: unknown) {
      const isAbort = err instanceof Error && err.name === 'AbortError';
      const detail = err instanceof Error && err.message ? ` (${err.message})` : '';
      throw new ApiError(
        isAbort
          ? `Waktu koneksi habis ke ${cleanUrl}. Periksa jaringan internet/Wi-Fi Anda.`
          : `Gagal menjangkau ${cleanUrl}${detail}. Pastikan server aktif dan sertifikat SSL/jaringan valid.`,
        0,
        true
      );
    } finally {
      clearTimeout(timer);
    }
  }

  async login(
    username: string,
    password: string
  ): Promise<{ token: string; user: UserProfile }> {
    const res = await this.request<{ token: string; user: UserProfile }>(
      '/api/login',
      {
        method: 'POST',
        body: JSON.stringify({
          username: username.trim(),
          password,
          device_name: 'sipp-mobile-android',
        }),
      },
      true
    );
    return res.data;
  }

  async logout(): Promise<void> {
    try {
      await this.request<null>('/api/logout', { method: 'POST' }, true);
    } catch {
      // Tetap lanjutkan pembersihan token lokal meskipun jaringan terputus saat logout
    }
  }

  async getMe(): Promise<UserProfile> {
    const res = await this.request<UserProfile>('/api/me');
    return res.data;
  }

  async getDashboard(): Promise<DashboardSummary> {
    const res = await this.request<DashboardSummary>('/api/dashboard');
    return res.data;
  }

  async getPermintaanList(params: {
    status?: PermintaanStatus | '';
    search?: string;
    page?: number;
    per_page?: number;
  }): Promise<ApiEnvelope<PermintaanItem[]>> {
    const query: string[] = [];
    if (params.status) query.push(`status=${encodeURIComponent(params.status)}`);
    if (params.search?.trim()) query.push(`search=${encodeURIComponent(params.search.trim())}`);
    query.push(`page=${params.page ?? 1}`);
    query.push(`per_page=${params.per_page ?? 15}`);

    return this.request<PermintaanItem[]>(`/api/permintaan?${query.join('&')}`);
  }

  async getPermintaanDetail(id: number): Promise<PermintaanDetail> {
    const res = await this.request<PermintaanDetail>(`/api/permintaan/${id}`);
    return res.data;
  }

  async createPermintaan(payload: {
    judul: string;
    jenis: PermintaanJenis;
    deskripsi: string;
    target_tanggal: string;
    files?: { uri: string; name: string; mimeType: string }[];
  }): Promise<PermintaanDetail> {
    if (payload.files && payload.files.length > 0) {
      const formData = new FormData();
      formData.append('judul', payload.judul);
      formData.append('jenis', payload.jenis);
      formData.append('deskripsi', payload.deskripsi);
      formData.append('target_tanggal', payload.target_tanggal);

      payload.files.forEach((f) => {
        formData.append('lampiran[]', {
          uri: f.uri,
          name: f.name,
          type: f.mimeType || 'application/octet-stream',
        } as any);
      });

      const res = await this.request<PermintaanDetail>('/api/permintaan', {
        method: 'POST',
        body: formData,
      });
      return res.data;
    }

    const res = await this.request<PermintaanDetail>('/api/permintaan', {
      method: 'POST',
      body: JSON.stringify({
        judul: payload.judul,
        jenis: payload.jenis,
        deskripsi: payload.deskripsi,
        target_tanggal: payload.target_tanggal,
      }),
    });
    return res.data;
  }

  async updateStatus(
    id: number,
    payload: {
      status: PermintaanStatus;
      catatan?: string;
      alasan_penolakan?: string;
      catatan_penyelesaian?: string;
    }
  ): Promise<PermintaanDetail> {
    const res = await this.request<PermintaanDetail>(`/api/permintaan/${id}/status`, {
      method: 'PATCH',
      body: JSON.stringify(payload),
    });
    return res.data;
  }

  async addProgres(id: number, catatan: string): Promise<PermintaanDetail> {
    const res = await this.request<PermintaanDetail>(`/api/permintaan/${id}/progres`, {
      method: 'POST',
      body: JSON.stringify({ catatan }),
    });
    return res.data;
  }

  async updateTahapanStatus(
    permintaanId: number,
    tahapanId: number,
    payload: {
      status: 'belum' | 'proses' | 'selesai';
      catatan_hasil?: string;
      bukti?: { uri: string; name: string; mimeType: string } | null;
    }
  ): Promise<PermintaanDetail> {
    if (payload.bukti) {
      const formData = new FormData();
      formData.append('status', payload.status);
      if (payload.catatan_hasil) {
        formData.append('catatan_hasil', payload.catatan_hasil);
      }
      formData.append('bukti', {
        uri: payload.bukti.uri,
        name: payload.bukti.name,
        type: payload.bukti.mimeType || 'application/octet-stream',
      } as any);

      const res = await this.request<PermintaanDetail>(
        `/api/permintaan/${permintaanId}/tahapan/${tahapanId}`,
        {
          method: 'POST',
          body: formData,
        }
      );
      return res.data;
    }

    const res = await this.request<PermintaanDetail>(
      `/api/permintaan/${permintaanId}/tahapan/${tahapanId}`,
      {
        method: 'PATCH',
        body: JSON.stringify({
          status: payload.status,
          catatan_hasil: payload.catatan_hasil,
        }),
      }
    );
    return res.data;
  }
}

export const apiService = new ApiService();
