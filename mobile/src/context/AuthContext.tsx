import React, { createContext, useCallback, useContext, useEffect, useState } from 'react';
import { DEFAULT_API_BASE_URL } from '../config/apiConfig';
import { UserProfile } from '../models/types';
import { apiService } from '../services/apiService';
import { storageService } from '../services/storageService';

interface AuthContextValue {
  user: UserProfile | null;
  token: string | null;
  apiBaseUrl: string;
  isBootstrapping: boolean;
  login: (username: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  updateApiBaseUrl: (newUrl: string) => Promise<string>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export const AuthProvider: React.FC<{ children: React.ReactNode }> = ({ children }) => {
  const [user, setUser] = useState<UserProfile | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [apiBaseUrl, setApiBaseUrl] = useState<string>(DEFAULT_API_BASE_URL);
  const [isBootstrapping, setIsBootstrapping] = useState<boolean>(true);

  const clearLocalSession = useCallback(async () => {
    apiService.setToken(null);
    setToken(null);
    setUser(null);
    await storageService.clearAuth();
  }, []);

  useEffect(() => {
    apiService.setUnauthorizedHandler(() => {
      clearLocalSession();
    });
  }, [clearLocalSession]);

  useEffect(() => {
    (async () => {
      try {
        const savedUrl = await storageService.getApiBaseUrl();
        apiService.setBaseUrl(savedUrl);
        setApiBaseUrl(savedUrl);

        const savedToken = await storageService.getToken();
        const savedUser = await storageService.getUser();

        if (savedToken) {
          apiService.setToken(savedToken);
          setToken(savedToken);
          if (savedUser) {
            setUser(savedUser);
          }

          // Verifikasi sesi aktif ke endpoint /api/me
          try {
            const freshUser = await apiService.getMe();
            setUser(freshUser);
            await storageService.saveUser(freshUser);
          } catch (err: any) {
            if (err?.status === 401) {
              await clearLocalSession();
            }
          }
        }
      } finally {
        setIsBootstrapping(false);
      }
    })();
  }, [clearLocalSession]);

  const login = useCallback(async (username: string, password: string) => {
    const result = await apiService.login(username, password);
    apiService.setToken(result.token);
    setToken(result.token);
    setUser(result.user);
    await storageService.saveToken(result.token);
    await storageService.saveUser(result.user);
  }, []);

  const logout = useCallback(async () => {
    await apiService.logout();
    await clearLocalSession();
  }, [clearLocalSession]);

  const updateApiBaseUrl = useCallback(async (newUrl: string) => {
    const normalized = await storageService.saveApiBaseUrl(newUrl);
    apiService.setBaseUrl(normalized);
    setApiBaseUrl(normalized);
    return normalized;
  }, []);

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        apiBaseUrl,
        isBootstrapping,
        login,
        logout,
        updateApiBaseUrl,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth harus digunakan di dalam AuthProvider.');
  }
  return ctx;
}
