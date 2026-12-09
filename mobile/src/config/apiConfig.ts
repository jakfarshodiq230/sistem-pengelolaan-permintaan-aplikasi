export const DEFAULT_API_BASE_URL =
  process.env.EXPO_PUBLIC_API_URL?.trim() || 'http://10.0.2.2:8000';

export const REQUEST_TIMEOUT_MS = 12000;

/**
 * Normalisasi input alamat server API agar selalu tanpa garis miring penutup
 * dan menghapus akhiran /api bila pengguna tidak sengaja menuliskannya.
 */
export function normalizeBaseUrl(rawUrl: string): string {
  let cleaned = rawUrl.trim();
  if (!cleaned) {
    return DEFAULT_API_BASE_URL;
  }
  if (!/^https?:\/\//i.test(cleaned)) {
    cleaned = 'http://' + cleaned;
  }
  cleaned = cleaned.replace(/\/+$/, '');
  if (cleaned.toLowerCase().endsWith('/api')) {
    cleaned = cleaned.slice(0, -4);
  }
  return cleaned;
}
