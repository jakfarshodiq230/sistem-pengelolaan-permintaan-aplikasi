import React, { useEffect, useState } from 'react';
import {
  ActivityIndicator,
  KeyboardAvoidingView,
  Modal,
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

interface Props {
  visible: boolean;
  onClose: () => void;
}

export const ApiSettingsModal: React.FC<Props> = ({ visible, onClose }) => {
  const { apiBaseUrl, updateApiBaseUrl } = useAuth();
  const { showToast } = useFeedback();
  const [urlInput, setUrlInput] = useState(apiBaseUrl);
  const [testing, setTesting] = useState(false);
  const [feedback, setFeedback] = useState<{ ok: boolean; text: string } | null>(null);

  useEffect(() => {
    if (visible) {
      setUrlInput(apiBaseUrl);
      setFeedback(null);
    }
  }, [visible, apiBaseUrl]);

  const handleTest = async () => {
    setTesting(true);
    setFeedback(null);
    try {
      const msg = await apiService.testConnection(urlInput);
      setFeedback({ ok: true, text: msg });
    } catch (err: any) {
      setFeedback({ ok: false, text: err?.message || 'Gagal menghubungi server.' });
    } finally {
      setTesting(false);
    }
  };

  const handleSave = async () => {
    const saved = await updateApiBaseUrl(urlInput);
    setUrlInput(saved);
    showToast({
      type: 'success',
      title: 'Alamat Server Disimpan',
      message: `Aplikasi terhubung ke ${saved}`,
    });
    onClose();
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <KeyboardAvoidingView
        style={styles.backdrop}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <ScrollView
          contentContainerStyle={styles.scrollWrap}
          keyboardShouldPersistTaps="handled"
          showsVerticalScrollIndicator={false}
        >
        <View style={styles.sheet}>
          <Text style={styles.title}>Pengaturan Alamat Server API</Text>
          <Text style={styles.subtitle}>
            Ubah alamat server backend tanpa perlu memodifikasi kode atau membangun ulang APK.
          </Text>

          <Text style={styles.label}>Base URL Server Laravel</Text>
          <TextInput
            value={urlInput}
            onChangeText={setUrlInput}
            autoCapitalize="none"
            autoCorrect={false}
            keyboardType="url"
            placeholder="Contoh: http://192.168.1.10:8000"
            style={styles.input}
          />

          <View style={styles.presetRow}>
            <TouchableOpacity
              style={styles.presetChip}
              onPress={() => setUrlInput('http://10.0.2.2:8000')}
            >
              <Text style={styles.presetText}>Emulator (10.0.2.2)</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.presetChip}
              onPress={() => setUrlInput('http://192.168.1.10:8000')}
            >
              <Text style={styles.presetText}>Contoh LAN Wi-Fi</Text>
            </TouchableOpacity>
          </View>

          {feedback && (
            <View
              style={[
                styles.feedbackBox,
                { backgroundColor: feedback.ok ? '#dcfce7' : '#fee2e2' },
              ]}
            >
              <Text
                style={{
                  color: feedback.ok ? '#166534' : '#991b1b',
                  fontSize: 12.5,
                  lineHeight: 18,
                }}
              >
                {feedback.text}
              </Text>
            </View>
          )}

          <TouchableOpacity
            style={styles.testBtn}
            onPress={handleTest}
            disabled={testing}
          >
            {testing ? (
              <ActivityIndicator size="small" color="#0f2942" />
            ) : (
              <Text style={styles.testBtnText}>Uji Koneksi Server</Text>
            )}
          </TouchableOpacity>

          <View style={styles.footerRow}>
            <TouchableOpacity style={styles.cancelBtn} onPress={onClose}>
              <Text style={styles.cancelText}>Batal</Text>
            </TouchableOpacity>
            <TouchableOpacity style={styles.saveBtn} onPress={handleSave}>
              <Text style={styles.saveText}>Simpan Alamat</Text>
            </TouchableOpacity>
          </View>
        </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </Modal>
  );
};

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.55)',
  },
  scrollWrap: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 18,
  },
  sheet: {
    backgroundColor: '#ffffff',
    borderRadius: 16,
    padding: 20,
  },
  title: {
    fontSize: 17,
    fontWeight: '700',
    color: '#0f172a',
    marginBottom: 4,
  },
  subtitle: {
    fontSize: 12.5,
    color: '#64748b',
    marginBottom: 14,
    lineHeight: 18,
  },
  label: {
    fontSize: 12.5,
    fontWeight: '600',
    color: '#334155',
    marginBottom: 6,
  },
  input: {
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
    color: '#0f172a',
    backgroundColor: '#f8fafc',
  },
  presetRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginTop: 10,
    marginBottom: 12,
  },
  presetChip: {
    backgroundColor: '#f1f5f9',
    borderRadius: 8,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  presetText: {
    fontSize: 11.5,
    color: '#334155',
    fontWeight: '600',
  },
  feedbackBox: {
    padding: 10,
    borderRadius: 8,
    marginBottom: 12,
  },
  testBtn: {
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 10,
    paddingVertical: 10,
    alignItems: 'center',
    marginBottom: 14,
  },
  testBtnText: {
    color: '#18181b',
    fontWeight: '600',
    fontSize: 13.5,
  },
  footerRow: {
    flexDirection: 'row',
    gap: 10,
  },
  cancelBtn: {
    flex: 1,
    paddingVertical: 11,
    borderRadius: 10,
    backgroundColor: '#f1f5f9',
    alignItems: 'center',
  },
  cancelText: {
    color: '#475569',
    fontWeight: '600',
  },
  saveBtn: {
    flex: 1,
    paddingVertical: 11,
    borderRadius: 10,
    backgroundColor: '#18181b',
    alignItems: 'center',
  },
  saveText: {
    color: '#ffffff',
    fontWeight: '700',
  },
});
