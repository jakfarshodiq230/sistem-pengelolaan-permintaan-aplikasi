import React, { useState } from 'react';
import {
  ActivityIndicator,
  Modal,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { JENIS_LABELS, PermintaanJenis } from '../models/types';
import { apiService } from '../services/apiService';

interface Props {
  visible: boolean;
  onClose: () => void;
  onCreated: () => void;
}

const JENIS_OPTIONS: PermintaanJenis[] = [
  'aplikasi_baru',
  'pengembangan_fitur',
  'perbaikan_bug',
];

export const CreatePermintaanModal: React.FC<Props> = ({
  visible,
  onClose,
  onCreated,
}) => {
  const defaultTarget = new Date(Date.now() + 30 * 86400000)
    .toISOString()
    .slice(0, 10);

  const [judul, setJudul] = useState('');
  const [jenis, setJenis] = useState<PermintaanJenis>('aplikasi_baru');
  const [targetTanggal, setTargetTanggal] = useState(defaultTarget);
  const [deskripsi, setDeskripsi] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handleSubmit = async () => {
    setErrorMsg(null);
    if (judul.trim().length < 5) {
      setErrorMsg('Judul permintaan minimal 5 karakter.');
      return;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(targetTanggal.trim())) {
      setErrorMsg('Format target tanggal harus YYYY-MM-DD (misal 2027-02-15).');
      return;
    }
    if (deskripsi.trim().length < 10) {
      setErrorMsg('Deskripsi kebutuhan minimal 10 karakter.');
      return;
    }

    setSubmitting(true);
    try {
      await apiService.createPermintaan({
        judul: judul.trim(),
        jenis,
        target_tanggal: targetTanggal.trim(),
        deskripsi: deskripsi.trim(),
      });
      setJudul('');
      setDeskripsi('');
      onCreated();
      onClose();
    } catch (err: any) {
      setErrorMsg(err?.message || 'Gagal mengajukan permintaan.');
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <View style={styles.backdrop}>
        <View style={styles.sheet}>
          <ScrollView keyboardShouldPersistTaps="handled">
            <Text style={styles.title}>Ajukan Permintaan Baru</Text>
            <Text style={styles.subtitle}>
              Permintaan akan tercatat otomatis dengan status Diajukan.
            </Text>

            {errorMsg && (
              <View style={styles.errorBox}>
                <Text style={styles.errorText}>{errorMsg}</Text>
              </View>
            )}

            <Text style={styles.label}>Judul Permintaan *</Text>
            <TextInput
              value={judul}
              onChangeText={setJudul}
              placeholder="Contoh: Aplikasi Antrean Layanan Kecamatan"
              style={styles.input}
            />

            <Text style={styles.label}>Jenis Permintaan *</Text>
            <View style={styles.chipRow}>
              {JENIS_OPTIONS.map((opt) => {
                const active = jenis === opt;
                return (
                  <TouchableOpacity
                    key={opt}
                    style={[styles.chip, active && styles.chipActive]}
                    onPress={() => setJenis(opt)}
                  >
                    <Text style={[styles.chipText, active && styles.chipTextActive]}>
                      {JENIS_LABELS[opt]}
                    </Text>
                  </TouchableOpacity>
                );
              })}
            </View>

            <Text style={styles.label}>Target Tanggal (YYYY-MM-DD) *</Text>
            <TextInput
              value={targetTanggal}
              onChangeText={setTargetTanggal}
              placeholder="2027-02-15"
              autoCapitalize="none"
              style={styles.input}
            />

            <Text style={styles.label}>Deskripsi Kebutuhan *</Text>
            <TextInput
              value={deskripsi}
              onChangeText={setDeskripsi}
              placeholder="Uraikan kebutuhan fitur atau perbaikan..."
              multiline
              numberOfLines={4}
              textAlignVertical="top"
              style={[styles.input, { minHeight: 96 }]}
            />

            <View style={styles.btnRow}>
              <TouchableOpacity style={styles.cancelBtn} onPress={onClose} disabled={submitting}>
                <Text style={styles.cancelText}>Batal</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={styles.submitBtn}
                onPress={handleSubmit}
                disabled={submitting}
              >
                {submitting ? (
                  <ActivityIndicator color="#ffffff" size="small" />
                ) : (
                  <Text style={styles.submitText}>Kirim Permintaan</Text>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </View>
      </View>
    </Modal>
  );
};

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.55)',
    justifyContent: 'flex-end',
  },
  sheet: {
    backgroundColor: '#ffffff',
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    padding: 20,
    maxHeight: '88%',
  },
  title: {
    fontSize: 17,
    fontWeight: '700',
    color: '#0f172a',
  },
  subtitle: {
    fontSize: 12.5,
    color: '#64748b',
    marginTop: 2,
    marginBottom: 14,
  },
  errorBox: {
    backgroundColor: '#fee2e2',
    borderRadius: 8,
    padding: 10,
    marginBottom: 12,
  },
  errorText: {
    color: '#b91c1c',
    fontSize: 12.5,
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
    marginBottom: 12,
    backgroundColor: '#f8fafc',
  },
  chipRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 8,
    marginBottom: 14,
  },
  chip: {
    paddingHorizontal: 10,
    paddingVertical: 7,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#cbd5e1',
    backgroundColor: '#f8fafc',
  },
  chipActive: {
    backgroundColor: '#18181b',
    borderColor: '#18181b',
  },
  chipText: {
    fontSize: 12,
    fontWeight: '600',
    color: '#334155',
  },
  chipTextActive: {
    color: '#ffffff',
  },
  btnRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 6,
  },
  cancelBtn: {
    flex: 1,
    paddingVertical: 12,
    borderRadius: 10,
    backgroundColor: '#f1f5f9',
    alignItems: 'center',
  },
  cancelText: {
    color: '#475569',
    fontWeight: '600',
  },
  submitBtn: {
    flex: 1.3,
    paddingVertical: 12,
    borderRadius: 10,
    backgroundColor: '#18181b',
    alignItems: 'center',
  },
  submitText: {
    color: '#ffffff',
    fontWeight: '700',
  },
});
