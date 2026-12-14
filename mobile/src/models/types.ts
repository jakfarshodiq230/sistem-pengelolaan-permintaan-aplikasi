export type UserRole = 'admin' | 'developer' | 'operator';

export type PermintaanStatus =
  | 'diajukan'
  | 'diverifikasi'
  | 'ditolak'
  | 'disetujui'
  | 'dikerjakan'
  | 'selesai';

export type PermintaanJenis =
  | 'aplikasi_baru'
  | 'pengembangan_fitur'
  | 'perbaikan_bug'
  | 'it_support'
  | 'lainnya';

export type TahapanStatus = 'belum' | 'proses' | 'selesai' | 'dilewati';

export type PermintaanPrioritas = 'rendah' | 'sedang' | 'tinggi' | null;

export interface UserProfile {
  id: number;
  nama: string;
  username: string;
  email: string;
  peran: UserRole;
  peran_label: string;
  perangkat_daerah_id: number | null;
  perangkat_daerah: string | null;
  perangkat_daerah_kode?: string | null;
}

export interface PermintaanItem {
  id: number;
  nomor: string;
  judul: string;
  jenis: PermintaanJenis;
  jenis_label?: string;
  status: PermintaanStatus;
  status_label?: string;
  prioritas: PermintaanPrioritas;
  prioritas_label?: string;
  perangkat_daerah: string | null;
  perangkat_daerah_id?: number;
  pemohon?: string | null;
  developer?: string | null;
  target_tanggal: string | null;
  progres_persen?: number;
  tahapan_selesai?: number;
  tahapan_total?: number;
  status_jadwal?: string;
  status_jadwal_label?: string;
  created_at?: string;
  updated_at: string;
}

export interface PermintaanTahapanItem {
  id: number;
  parent_id: number | null;
  urutan: number;
  nama_tahapan: string;
  deskripsi: string | null;
  status: TahapanStatus;
  status_label: string;
  wajib_bukti: boolean;
  bobot: number;
  progres_persen: number;
  estimasi_mulai: string | null;
  estimasi_selesai: string | null;
  status_jadwal: string;
  status_jadwal_label: string;
  catatan_hasil: string | null;
  pelaksana: string | null;
  bukti: LampiranItem | null;
  sub_tahapan: PermintaanTahapanItem[];
}

export interface RiwayatStatusItem {
  id: number;
  status_dari: PermintaanStatus | null;
  status_dari_label: string;
  status_ke: PermintaanStatus;
  status_ke_label: string;
  catatan: string | null;
  user_id: number;
  oleh: string | null;
  peran_pelaku?: string | null;
  waktu: string;
  waktu_format?: string;
}

export interface LampiranItem {
  id: number;
  nama_file: string;
  ukuran: number;
  ukuran_format: string;
  tipe: string;
  preview_path?: string;
  viewer_path?: string;
}

export interface PermintaanDetail extends PermintaanItem {
  deskripsi: string;
  alasan_penolakan: string | null;
  catatan_penyelesaian: string | null;
  tahapan?: PermintaanTahapanItem[];
  riwayat_status: RiwayatStatusItem[];
  lampiran: LampiranItem[];
}

export interface PaginationMeta {
  page: number;
  per_page: number;
  total: number;
  last_page?: number;
}

export interface DashboardSummary {
  total: number;
  per_status: Record<PermintaanStatus, number>;
  per_prioritas: {
    tinggi: number;
    sedang: number;
    rendah: number;
  };
}

export interface ApiEnvelope<T> {
  success: boolean;
  message: string;
  data: T;
  meta?: PaginationMeta;
  errors?: Record<string, string[]>;
}

export const STATUS_THEMES: Record<
  PermintaanStatus,
  { label: string; bg: string; text: string; border: string }
> = {
  diajukan: {
    label: 'Diajukan',
    bg: '#f1f5f9',
    text: '#475569',
    border: '#cbd5e1',
  },
  diverifikasi: {
    label: 'Diverifikasi',
    bg: '#e0f2fe',
    text: '#0369a1',
    border: '#7dd3fc',
  },
  ditolak: {
    label: 'Ditolak',
    bg: '#fee2e2',
    text: '#b91c1c',
    border: '#fca5a5',
  },
  disetujui: {
    label: 'Disetujui',
    bg: '#dbeafe',
    text: '#1d4ed8',
    border: '#93c5fd',
  },
  dikerjakan: {
    label: 'Dikerjakan',
    bg: '#fef3c7',
    text: '#b45309',
    border: '#fcd34d',
  },
  selesai: {
    label: 'Selesai',
    bg: '#dcfce7',
    text: '#15803d',
    border: '#86efac',
  },
};

export const PRIORITAS_THEMES: Record<
  'rendah' | 'sedang' | 'tinggi',
  { label: string; bg: string; text: string }
> = {
  tinggi: { label: 'Prioritas Tinggi', bg: '#fee2e2', text: '#b91c1c' },
  sedang: { label: 'Prioritas Sedang', bg: '#fef3c7', text: '#b45309' },
  rendah: { label: 'Prioritas Rendah', bg: '#f1f5f9', text: '#475569' },
};

export const JENIS_LABELS: Record<PermintaanJenis, string> = {
  aplikasi_baru: 'Aplikasi Baru',
  pengembangan_fitur: 'Pengembangan Fitur',
  perbaikan_bug: 'Perbaikan Bug',
  it_support: 'IT Support',
  lainnya: 'Lainnya',
};
