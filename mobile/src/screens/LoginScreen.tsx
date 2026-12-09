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
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { ApiSettingsModal } from '../components/ApiSettingsModal';
import { useAuth } from '../context/AuthContext';
import { useFeedback } from '../context/FeedbackContext';

const QUICK_ACCOUNTS = [
  { label: 'Admin', role: 'Diskominfo', u: 'admin', p: 'Admin#2026' },
  { label: 'Developer 1', role: 'Tim Teknis', u: 'dev1', p: 'Dev#2026' },
  { label: 'Developer 2', role: 'Tim Teknis', u: 'dev2', p: 'Dev#2026' },
  { label: 'Operator Dinas', role: 'Dinas Contoh A', u: 'operator.dinas', p: 'Operator#2026' },
  { label: 'Operator Kec.', role: 'Kec. Contoh B', u: 'operator.kecamatan', p: 'Operator#2026' },
];

export const LoginScreen: React.FC = () => {
  const insets = useSafeAreaInsets();
  const { login, apiBaseUrl } = useAuth();
  const { showToast } = useFeedback();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [showPassword, setShowPassword] = useState(false);
  const [showDemoList, setShowDemoList] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [settingsOpen, setSettingsOpen] = useState(false);

  const handleLogin = async () => {
    setErrorMsg(null);
    if (!username.trim()) {
      setErrorMsg('Masukkan username atau alamat email Anda.');
      return;
    }
    if (!password) {
      setErrorMsg('Masukkan kata sandi Anda.');
      return;
    }

    setSubmitting(true);
    try {
      await login(username, password);
      showToast({
        type: 'success',
        title: 'Berhasil Masuk',
        message: 'Selamat datang di SIPP Aplikasi Diskominfo.',
      });
    } catch (err: any) {
      const msg = err?.message || 'Gagal masuk ke sistem. Periksa akun atau alamat server.';
      setErrorMsg(msg);
      showToast({
        type: 'error',
        title: 'Gagal Masuk',
        message: msg,
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <KeyboardAvoidingView
      style={styles.outer}
      behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
    >
      <ScrollView
        contentContainerStyle={[
          styles.scrollContent,
          {
            paddingTop: Math.max(insets.top, 16) + 12,
            paddingBottom: Math.max(insets.bottom, 16) + 24,
          },
        ]}
        keyboardShouldPersistTaps="handled"
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.card}>
          {/* Brand Lockup Resmi Diskominfo */}
          <View style={styles.brandSection}>
            <Image
              source={require('../../assets/logo.png')}
              style={styles.logoImage}
              resizeMode="contain"
            />
            <Text style={styles.appTitle}>Masuk ke SIPP Aplikasi</Text>
            <Text style={styles.appSubtitle}>
              Pengelolaan permintaan pengembangan aplikasi perangkat daerah Kabupaten Lampung Utara.
            </Text>
          </View>

          {/* Status Server API */}
          <TouchableOpacity
            style={styles.serverBar}
            activeOpacity={0.7}
            onPress={() => setSettingsOpen(true)}
          >
            <View style={styles.serverDot} />
            <View style={{ flex: 1 }}>
              <Text style={styles.serverLabel}>Server API</Text>
              <Text style={styles.serverUrl} numberOfLines={1}>
                {apiBaseUrl}
              </Text>
            </View>
            <Text style={styles.serverAction}>Atur →</Text>
          </TouchableOpacity>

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
            placeholder="nama.pengguna"
            placeholderTextColor="#a1a1aa"
            style={styles.input}
          />

          <View style={styles.labelRow}>
            <Text style={styles.inputLabel}>Kata Sandi</Text>
            <TouchableOpacity onPress={() => setShowPassword((prev) => !prev)}>
              <Text style={styles.pwdToggleText}>
                {showPassword ? 'Sembunyikan' : 'Tampilkan'}
              </Text>
            </TouchableOpacity>
          </View>
          <TextInput
            value={password}
            onChangeText={setPassword}
            secureTextEntry={!showPassword}
            autoCapitalize="none"
            placeholder="••••••••"
            placeholderTextColor="#a1a1aa"
            style={[styles.input, { marginBottom: 18 }]}
          />

          <TouchableOpacity
            style={[styles.loginBtn, submitting && { opacity: 0.7 }]}
            onPress={handleLogin}
            disabled={submitting}
          >
            {submitting ? (
              <ActivityIndicator color="#ffffff" size="small" />
            ) : (
              <Text style={styles.loginBtnText}>Masuk</Text>
            )}
          </TouchableOpacity>

          {/* Daftar Akun Pengujian Ringkas */}
          <View style={styles.demoSection}>
            <TouchableOpacity
              style={styles.demoHeader}
              onPress={() => setShowDemoList((v) => !v)}
            >
              <Text style={styles.demoHeaderText}>Akun pengujian cepat</Text>
              <Text style={styles.demoHeaderArrow}>{showDemoList ? 'Tutup ▴' : 'Pilih ▾'}</Text>
            </TouchableOpacity>

            {showDemoList && (
              <View style={styles.demoList}>
                {QUICK_ACCOUNTS.map((acc) => (
                  <TouchableOpacity
                    key={acc.u}
                    style={styles.demoRow}
                    onPress={() => {
                      setUsername(acc.u);
                      setPassword(acc.p);
                      setErrorMsg(null);
                    }}
                  >
                    <View>
                      <Text style={styles.demoUser}>{acc.u}</Text>
                      <Text style={styles.demoRole}>{acc.role}</Text>
                    </View>
                    <Text style={styles.demoBadge}>{acc.label}</Text>
                  </TouchableOpacity>
                ))}
              </View>
            )}
          </View>
        </View>

        <Text style={styles.footerText}>Diskominfo Kabupaten Lampung Utara</Text>
      </ScrollView>

      <ApiSettingsModal visible={settingsOpen} onClose={() => setSettingsOpen(false)} />
    </KeyboardAvoidingView>
  );
};

const styles = StyleSheet.create({
  outer: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  scrollContent: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
    paddingTop: 48,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 14,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    padding: 22,
  },
  brandSection: {
    marginBottom: 18,
  },
  logoImage: {
    width: 82,
    height: 82,
    marginBottom: 12,
  },
  appTitle: {
    color: '#18181b',
    fontSize: 19,
    fontWeight: '700',
    letterSpacing: -0.3,
    marginBottom: 4,
  },
  appSubtitle: {
    color: '#71717a',
    fontSize: 12.5,
    lineHeight: 18,
  },
  serverBar: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#fafafa',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 9,
    marginBottom: 16,
    gap: 9,
  },
  serverDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: '#10b981',
  },
  serverLabel: {
    fontSize: 10.5,
    color: '#71717a',
    fontWeight: '500',
  },
  serverUrl: {
    fontSize: 12,
    color: '#18181b',
    fontWeight: '600',
  },
  serverAction: {
    color: '#3f3f46',
    fontSize: 12,
    fontWeight: '600',
  },
  errorBox: {
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 9,
    padding: 11,
    marginBottom: 14,
  },
  errorText: {
    color: '#b91c1c',
    fontSize: 12.5,
    lineHeight: 18,
  },
  labelRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  inputLabel: {
    fontSize: 12.5,
    fontWeight: '600',
    color: '#3f3f46',
    marginBottom: 6,
  },
  pwdToggleText: {
    fontSize: 12,
    color: '#71717a',
    fontWeight: '500',
    marginBottom: 6,
  },
  input: {
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 9,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
    color: '#18181b',
    marginBottom: 14,
    backgroundColor: '#ffffff',
  },
  loginBtn: {
    backgroundColor: '#18181b',
    borderRadius: 9,
    paddingVertical: 12.5,
    alignItems: 'center',
  },
  loginBtnText: {
    color: '#ffffff',
    fontSize: 14.5,
    fontWeight: '600',
  },
  demoSection: {
    marginTop: 18,
    paddingTop: 14,
    borderTopWidth: 1,
    borderTopColor: '#f4f4f5',
  },
  demoHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  demoHeaderText: {
    fontSize: 12,
    color: '#71717a',
    fontWeight: '500',
  },
  demoHeaderArrow: {
    fontSize: 12,
    color: '#52525b',
    fontWeight: '600',
  },
  demoList: {
    marginTop: 10,
    gap: 6,
  },
  demoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 11,
    paddingVertical: 8,
    borderRadius: 8,
    backgroundColor: '#fafafa',
    borderWidth: 1,
    borderColor: '#e4e4e7',
  },
  demoUser: {
    fontSize: 12.5,
    fontWeight: '600',
    color: '#18181b',
  },
  demoRole: {
    fontSize: 11,
    color: '#71717a',
  },
  demoBadge: {
    fontSize: 11,
    fontWeight: '600',
    color: '#3f3f46',
    backgroundColor: '#f4f4f5',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
  },
  footerText: {
    marginTop: 16,
    textAlign: 'center',
    fontSize: 11.5,
    color: '#a1a1aa',
  },
});
