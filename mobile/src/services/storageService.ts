import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { DEFAULT_API_BASE_URL, normalizeBaseUrl } from '../config/apiConfig';
import { UserProfile } from '../models/types';

const KEY_AUTH_TOKEN = 'sipp_auth_token';
const KEY_API_BASE_URL = 'sipp_api_base_url';
const KEY_USER_PROFILE = 'sipp_user_profile';

async function setItem(key: string, value: string): Promise<void> {
  if (Platform.OS === 'web') {
    try {
      localStorage.setItem(key, value);
    } catch {}
    return;
  }
  await SecureStore.setItemAsync(key, value);
}

async function getItem(key: string): Promise<string | null> {
  if (Platform.OS === 'web') {
    try {
      return localStorage.getItem(key);
    } catch {
      return null;
    }
  }
  return SecureStore.getItemAsync(key);
}

async function deleteItem(key: string): Promise<void> {
  if (Platform.OS === 'web') {
    try {
      localStorage.removeItem(key);
    } catch {}
    return;
  }
  await SecureStore.deleteItemAsync(key);
}

export const storageService = {
  async saveToken(token: string): Promise<void> {
    await setItem(KEY_AUTH_TOKEN, token);
  },

  async getToken(): Promise<string | null> {
    return getItem(KEY_AUTH_TOKEN);
  },

  async saveUser(user: UserProfile): Promise<void> {
    await setItem(KEY_USER_PROFILE, JSON.stringify(user));
  },

  async getUser(): Promise<UserProfile | null> {
    const raw = await getItem(KEY_USER_PROFILE);
    if (!raw) return null;
    try {
      return JSON.parse(raw) as UserProfile;
    } catch {
      return null;
    }
  },

  async clearAuth(): Promise<void> {
    await deleteItem(KEY_AUTH_TOKEN);
    await deleteItem(KEY_USER_PROFILE);
  },

  async saveApiBaseUrl(url: string): Promise<string> {
    const normalized = normalizeBaseUrl(url);
    await setItem(KEY_API_BASE_URL, normalized);
    return normalized;
  },

  async getApiBaseUrl(): Promise<string> {
    const saved = await getItem(KEY_API_BASE_URL);
    return saved ? normalizeBaseUrl(saved) : DEFAULT_API_BASE_URL;
  },
};
