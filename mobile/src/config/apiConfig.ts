import Constants from 'expo-constants';
import { Platform } from 'react-native';

function detectDefaultApiUrl(): string {
  const envUrl = process.env.EXPO_PUBLIC_API_URL?.trim();

  // Ambil IP komputer otomatis dari Metro/Expo hostUri (misal "10.163.55.175:8081")
  const hostUri =
    Constants.expoConfig?.hostUri ||
    (Constants as any).manifest2?.extra?.expoGo?.debuggerHost ||
    '';
  const metroHost = hostUri ? hostUri.split(':')[0] : '';

  if (envUrl) {
    // Jika di perangkat fisik .env tertulis 127.0.0.1/localhost, otomatis ganti dengan IP LAN komputer
    if (
      Platform.OS !== 'web' &&
      metroHost &&
      /^https?:\/\/(127\.0\.0\.1|localhost)(:\d+)?/i.test(envUrl)
    ) {
      return envUrl.replace(/\/\/(127\.0\.0\.1|localhost)/i, `//${metroHost}`);
    }
    return envUrl;
  }

  if (Platform.OS !== 'web' && metroHost) {
    return `http://${metroHost}:8000`;
  }

  return Platform.OS === 'android' ? 'http://10.0.2.2:8000' : 'http://127.0.0.1:8000';
}

export const DEFAULT_API_BASE_URL = detectDefaultApiUrl();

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
    const isLocalOrIp = /^(localhost|127\.0\.0\.1|\d{1,3}(\.\d{1,3}){3})(:\d+)?(\/|$)/i.test(
      cleaned
    );
    cleaned = (isLocalOrIp ? 'http://' : 'https://') + cleaned;
  }
  cleaned = cleaned.replace(/\/+$/, '');
  if (cleaned.toLowerCase().endsWith('/api')) {
    cleaned = cleaned.slice(0, -4);
  }
  return cleaned;
}
