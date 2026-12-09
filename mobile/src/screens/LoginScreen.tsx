import React, { useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { ApiSettingsModal } from '../components/ApiSettingsModal';
import { useAuth } from '../context/AuthContext';

const QUICK_ACCOUNTS = [
  { label: 'Admin', u: 'admin', p: 'Admin#2026' },
  { label: 'Dev 1', u: 'dev1', p: 'Dev#2026' },
  { label: 'Dev 2', u: 'dev2', p: 'Dev#2026' },
  { label: 'Op Dinas A', u: 'operator.dinas', p: 'Operator#2026' },
  { label: 'Op Kec B', u: 'operator.kecamatan', p: 'Operator#2026' },
];

export const LoginScreen: React.FC = () => {
  const { login, apiBaseUrl } = useAuth();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [settingsOpen, setSettingsOpen] = useState(false);

  const handleLogin = async () => {
    setErrorMsg(null);
    if (!username.trim()) {
      setErrorMsg('Username atau email wajib diisi.');
      return;
    }
    if (!password) {
      setErrorMsg('Kata sandi wajib diisi.');
      return;
    }

    setSubmitting(true);
    try {
      await login(username, password);
    } catch (err: any) {
      setErrorMsg(err?.message || 'Gagal masuk ke sistem. Periksa kredensial atau koneksi server.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.outer}
      behavior={Platform.OS === 'ios' ? 'padding' : undefined}
    >
      <ScrollView contentContainerStyle={styles.scrollContent} keyboardShouldPersistTaps="handled">
        <View style={styles.brandHeader}>
          <View style={styles.logoCard}>
            <Image
              source={require('../../assets/logo.png')}
              style={styles.logoImage}
              resizeMode="contain"
            />
          </View>
          <Text style={styles.appTitle}>SIPP Aplikasi</Text>
          <Text style={styles.appSubtitle}>
            Sistem Pengelolaan Permintaan Pengembangan Aplikasi Perangkat Daerah — Kab. Lampung Utara
          </Text>
        </View>

        <View style={styles.card}>
          <View style={styles.serverBar}>
            <View style={{ flex: 1 }}>
              <Text style={styles.serverLabel}>Server API Aktif</Text>
              <Text style={styles.serverUrl} numberOfLines={1}>
                {apiBaseUrl}
              </Text>
            </View>
            <TouchableOpacity
              style={styles.serverBtn}
              onPress={() => setSettingsOpen(true)}
            >
              <Text style={styles.serverBtnText}>Ubah URL</Text>
            </TouchableOpacity>
          </View>

          {errorMsg && (
            <View style={styles.errorBox}>
              <Text style={styles.errorText}>{errorMsg}</Text>
            </View>
          )}

          <Text style={styles.inputLabel}>Username atau Email</Text>
          <TextInput
            value={username}
            onChangeText={setUsername}
            autoCapitalize="none"
            autoCorrect={false}
            placeholder="Masukkan username atau email"
            placeholderTextColor="#94a3b8"
            style={styles.input}
          />

          <Text style={styles.inputLabel}>Kata Sandi</Text>
          <View style={styles.pwdWrapper}>
            <TextInput
              value={password}
              onChangeText={setPassword}
              secureTextEntry={!showPassword}
              autoCapitalize="none"
              placeholder="Masukkan kata sandi"
              placeholderTextColor="#94a3b8"
              style={styles.pwdInput}
            />
            <TouchableOpacity
              onPress={() => setShowPassword((prev) => !prev)}
              style={styles.pwdToggle}
            >
              <Text style={styles.pwdToggleText}>{showPassword ? 'Sembunyi' : 'Lihat'}</Text>
            </TouchableOpacity>
          </View>

          <TouchableOpacity
            style={[styles.loginBtn, submitting && { opacity: 0.7 }]}
            onPress={handleLogin}
            disabled={submitting}
          >
            {submitting ? (
              <ActivityIndicator color="#ffffff" />
            ) : (
              <Text style={styles.loginBtnText}>Masuk ke Sistem</Text>
            )}
          </TouchableOpacity>

          <View style={styles.quickBox}>
            <Text style={styles.quickTitle}>Akun Uji Cepat (Bagian 5.2):</Text>
            <View style={styles.quickRow}>
              {QUICK_ACCOUNTS.map((acc) => (
                <TouchableOpacity
                  key={acc.u}
                  style={styles.quickChip}
                  onPress={() => {
                    setUsername(acc.u);
                    setPassword(acc.p);
                    setErrorMsg(null);
                  }}
                >
                  <Text style={styles.quickChipText}>{acc.label}</Text>
                </TouchableOpacity>
              ))}
            </View>
          </View>
        </View>
      </ScrollView>

      <ApiSettingsModal visible={settingsOpen} onClose={() => setSettingsOpen(false)} />
    </KeyboardAvoidingView>
  );
};

const styles = StyleSheet.create({
  outer: {
    flex: 1,
    backgroundColor: '#0f2942',
  },
  scrollContent: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
  },
  brandHeader: {
    alignItems: 'center',
    marginBottom: 22,
  },
  logoCard: {
    width: 84,
    height: 84,
    borderRadius: 20,
    backgroundColor: '#ffffff',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
    padding: 8,
  },
  logoImage: {
    width: '100%',
    height: '100%',
  },
  appTitle: {
    color: '#ffffff',
    fontSize: 21,
    fontWeight: '800',
    marginBottom: 6,
  },
  appSubtitle: {
    color: '#cbd5e1',
    fontSize: 12.5,
    textAlign: 'center',
    lineHeight: 18,
    paddingHorizontal: 10,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 18,
    padding: 20,
  },
  serverBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#f8fafc',
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 9,
    marginBottom: 16,
    gap: 8,
  },
  serverLabel: {
    fontSize: 11,
    color: '#64748b',
    fontWeight: '600',
  },
  serverUrl: {
    fontSize: 12.5,
    color: '#0f172a',
    fontWeight: '700',
  },
  serverBtn: {
    backgroundColor: '#e0f2fe',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 8,
  },
  serverBtnText: {
    color: '#0369a1',
    fontSize: 12,
    fontWeight: '700',
  },
  errorBox: {
    backgroundColor: '#fee2e2',
    borderWidth: 1,
    borderColor: '#fca5a5',
    borderRadius: 10,
    padding: 11,
    marginBottom: 14,
  },
  errorText: {
    color: '#b91c1c',
    fontSize: 12.5,
    lineHeight: 18,
    fontWeight: '500',
  },
  inputLabel: {
    fontSize: 13,
    fontWeight: '600',
    color: '#1e293b',
    marginBottom: 6,
  },
  input: {
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 11,
    fontSize: 14,
    color: '#0f172a',
    marginBottom: 14,
    backgroundColor: '#ffffff',
  },
  pwdWrapper: {
    flexDirection: 'row',
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 10,
    marginBottom: 18,
    backgroundColor: '#ffffff',
  },
  pwdInput: {
    flex: 1,
    paddingHorizontal: 12,
    paddingVertical: 11,
    fontSize: 14,
    color: '#0f172a',
  },
  pwdToggle: {
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  pwdToggleText: {
    fontSize: 12.5,
    fontWeight: '700',
    color: '#0d9488',
  },
  loginBtn: {
    backgroundColor: '#0f2942',
    borderRadius: 11,
    paddingVertical: 13,
    alignItems: 'center',
  },
  loginBtnText: {
    color: '#ffffff',
    fontSize: 15,
    fontWeight: '700',
  },
  quickBox: {
    marginTop: 18,
    paddingTop: 14,
    borderTopWidth: 1,
    borderTopColor: '#e2e8f0',
  },
  quickTitle: {
    fontSize: 11.5,
    color: '#64748b',
    fontWeight: '600',
    marginBottom: 8,
  },
  quickRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
  },
  quickChip: {
    backgroundColor: '#f1f5f9',
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  quickChipText: {
    fontSize: 11.5,
    color: '#334155',
    fontWeight: '600',
  },
});
