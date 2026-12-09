import { Ionicons } from '@expo/vector-icons';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { useAuth } from '../context/AuthContext';
import { useFeedback } from '../context/FeedbackContext';
import { apiService } from '../services/apiService';

export const ProfileServerScreen: React.FC = () => {
  const { user, apiBaseUrl, updateApiBaseUrl, logout } = useAuth();
  const { confirm, showToast } = useFeedback();
  const [urlInput, setUrlInput] = useState(apiBaseUrl);
  const [testing, setTesting] = useState(false);
  const [feedback, setFeedback] = useState<{ ok: boolean; text: string } | null>(null);

  const initials = (user?.nama || 'U')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join('');

  const handleTest = async () => {
    setTesting(true);
    setFeedback(null);
    try {
      const msg = await apiService.testConnection(urlInput);
      setFeedback({ ok: true, text: msg });
      showToast({ type: 'success', title: 'Server Terhubung', message: msg });
    } catch (err: any) {
      const msg = err?.message || 'Gagal menghubungi server.';
      setFeedback({ ok: false, text: msg });
      showToast({ type: 'error', title: 'Koneksi Gagal', message: msg });
    } finally {
      setTesting(false);
    }
  };

  const handleSave = async () => {
    const saved = await updateApiBaseUrl(urlInput);
    setUrlInput(saved);
    setFeedback({ ok: true, text: `Alamat server disimpan ke ${saved}` });
    showToast({
      type: 'success',
      title: 'Alamat Server Disimpan',
      message: `Aplikasi kini terhubung ke ${saved}`,
    });
  };

  const confirmLogout = async () => {
    const ok = await confirm({
      title: 'Keluar dari Akun?',
      message: 'Sesi token pada perangkat ini akan dihapus dan dicabut dari server.',
      confirmText: 'Ya, Keluar',
      cancelText: 'Batal',
      tone: 'danger',
      icon: 'log-out-outline',
    });

    if (!ok) return;
    await logout();
    showToast({
      type: 'info',
      title: 'Berhasil Keluar',
      message: 'Sesi akun Anda telah diakhiri.',
    });
  };

  return (
    <KeyboardAvoidingView
      style={{ flex: 1 }}
      behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      keyboardVerticalOffset={Platform.OS === 'ios' ? 92 : 84}
    >
    <ScrollView style={styles.scroll} contentContainerStyle={styles.content} keyboardShouldPersistTaps="handled">
      {/* Kartu Profil Pengguna */}
      <View style={styles.panel}>
        <View style={styles.profileTop}>
          <View style={styles.avatar}>
            <Text style={styles.avatarText}>{initials}</Text>
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.name}>{user?.nama}</Text>
            <Text style={styles.role}>{user?.peran_label}</Text>
          </View>
        </View>

        <View style={styles.infoList}>
          <View style={styles.infoRow}>
            <Text style={styles.infoKey}>Username</Text>
            <Text style={styles.infoVal}>{user?.username}</Text>
          </View>
          <View style={styles.infoRow}>
            <Text style={styles.infoKey}>Email</Text>
            <Text style={styles.infoVal}>{user?.email}</Text>
          </View>
          <View style={[styles.infoRow, { borderBottomWidth: 0 }]}>
            <Text style={styles.infoKey}>Perangkat Daerah</Text>
            <Text style={styles.infoVal}>{user?.perangkat_daerah || 'Diskominfo'}</Text>
          </View>
        </View>
      </View>

      {/* Kartu Pengaturan Alamat Server API */}
      <View style={styles.panel}>
        <Text style={styles.sectionTitle}>Koneksi Server API</Text>
        <Text style={styles.sectionSub}>
          Sesuaikan alamat IP server Laravel lokal tanpa perlu mengubah kode aplikasi.
        </Text>

        <TextInput
          value={urlInput}
          onChangeText={setUrlInput}
          autoCapitalize="none"
          autoCorrect={false}
          keyboardType="url"
          placeholder="http://192.168.1.10:8000"
          style={styles.input}
        />

        <View style={styles.presetRow}>
          <TouchableOpacity
            style={styles.presetChip}
            onPress={() => setUrlInput('http://10.163.55.175:8000')}
          >
            <Text style={styles.presetText}>Wi-Fi Laptop (10.163.55.175)</Text>
          </TouchableOpacity>
          <TouchableOpacity
            style={styles.presetChip}
            onPress={() => setUrlInput('http://10.0.2.2:8000')}
          >
            <Text style={styles.presetText}>Emulator (10.0.2.2)</Text>
          </TouchableOpacity>
        </View>

        {feedback && (
          <View
            style={[
              styles.feedbackBox,
              { backgroundColor: feedback.ok ? '#ecfdf5' : '#fef2f2' },
            ]}
          >
            <Text
              style={{
                color: feedback.ok ? '#047857' : '#b91c1c',
                fontSize: 12.5,
                lineHeight: 18,
              }}
            >
              {feedback.text}
            </Text>
          </View>
        )}

        <View style={styles.btnRow}>
          <TouchableOpacity style={styles.neutralBtn} onPress={handleTest} disabled={testing}>
            {testing ? (
              <ActivityIndicator size="small" color="#18181b" />
            ) : (
              <Text style={styles.neutralBtnText}>Uji Koneksi</Text>
            )}
          </TouchableOpacity>
          <TouchableOpacity style={styles.primaryBtn} onPress={handleSave}>
            <Text style={styles.primaryBtnText}>Simpan URL</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Tombol Logout */}
      <TouchableOpacity style={styles.logoutCardBtn} onPress={confirmLogout}>
        <Ionicons name="log-out-outline" size={18} color="#dc2626" />
        <Text style={styles.logoutCardText}>Keluar dari Akun</Text>
      </TouchableOpacity>
    </ScrollView>
    </KeyboardAvoidingView>
  );
};

const styles = StyleSheet.create({
  scroll: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  content: {
    padding: 16,
    paddingBottom: 32,
  },
  panel: {
    backgroundColor: '#ffffff',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    padding: 16,
    marginBottom: 14,
  },
  profileTop: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 12,
    paddingBottom: 14,
    borderBottomWidth: 1,
    borderBottomColor: '#f4f4f5',
  },
  avatar: {
    width: 48,
    height: 48,
    borderRadius: 12,
    backgroundColor: '#18181b',
    alignItems: 'center',
    justifyContent: 'center',
  },
  avatarText: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '700',
  },
  name: {
    fontSize: 16,
    fontWeight: '700',
    color: '#18181b',
  },
  role: {
    fontSize: 12.5,
    color: '#71717a',
    marginTop: 2,
  },
  infoList: {
    marginTop: 6,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f4f4f5',
  },
  infoKey: {
    fontSize: 12.5,
    color: '#71717a',
  },
  infoVal: {
    fontSize: 13,
    fontWeight: '600',
    color: '#18181b',
  },
  sectionTitle: {
    fontSize: 14.5,
    fontWeight: '700',
    color: '#18181b',
  },
  sectionSub: {
    fontSize: 12,
    color: '#71717a',
    marginTop: 2,
    marginBottom: 12,
    lineHeight: 17,
  },
  input: {
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 9,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13.5,
    color: '#18181b',
    backgroundColor: '#fafafa',
  },
  presetRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginTop: 10,
    marginBottom: 12,
  },
  presetChip: {
    backgroundColor: '#f4f4f5',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 7,
  },
  presetText: {
    fontSize: 11.5,
    color: '#3f3f46',
    fontWeight: '600',
  },
  feedbackBox: {
    padding: 10,
    borderRadius: 8,
    marginBottom: 12,
  },
  btnRow: {
    flexDirection: 'row',
    gap: 10,
  },
  neutralBtn: {
    flex: 1,
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 9,
    paddingVertical: 10.5,
    alignItems: 'center',
    backgroundColor: '#ffffff',
  },
  neutralBtnText: {
    color: '#27272a',
    fontWeight: '600',
    fontSize: 13,
  },
  primaryBtn: {
    flex: 1,
    backgroundColor: '#18181b',
    borderRadius: 9,
    paddingVertical: 10.5,
    alignItems: 'center',
  },
  primaryBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 13,
  },
  logoutCardBtn: {
    flexDirection: 'row',
    justifyContent: 'center',
    gap: 7,
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 12,
    paddingVertical: 13,
    alignItems: 'center',
  },
  logoutCardText: {
    color: '#dc2626',
    fontWeight: '700',
    fontSize: 13.5,
  },
});
