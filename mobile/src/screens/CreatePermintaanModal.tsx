import { Ionicons } from '@expo/vector-icons';
import * as DocumentPicker from 'expo-document-picker';
import React, { useState } from 'react';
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
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useFeedback } from '../context/FeedbackContext';
import { JENIS_LABELS, PermintaanJenis } from '../models/types';
import { apiService } from '../services/apiService';

interface Props {
  visible: boolean;
  onClose: () => void;
  onCreated: () => void;
}

interface PickedAttachment {
  uri: string;
  name: string;
  size: number;
  mimeType: string;
}

const JENIS_OPTIONS: PermintaanJenis[] = [
  'aplikasi_baru',
  'pengembangan_fitur',
  'perbaikan_bug',
  'it_support',
  'lainnya',
];

const MAX_FILE_BYTES = 2 * 1024 * 1024; // 2 MB
const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png'];

function formatSize(bytes: number): string {
  if (bytes >= 1048576) {
    return (bytes / 1048576).toFixed(2) + ' MB';
  }
  return (bytes / 1024).toFixed(1) + ' KB';
}

export const CreatePermintaanModal: React.FC<Props> = ({
  visible,
  onClose,
  onCreated,
}) => {
  const insets = useSafeAreaInsets();
  const { showToast } = useFeedback();
  const defaultTarget = new Date(Date.now() + 30 * 86400000)
    .toISOString()
    .slice(0, 10);

  const [judul, setJudul] = useState('');
  const [jenis, setJenis] = useState<PermintaanJenis>('aplikasi_baru');
  const [targetTanggal, setTargetTanggal] = useState(defaultTarget);
  const [deskripsi, setDeskripsi] = useState('');
  const [files, setFiles] = useState<PickedAttachment[]>([]);
  const [submitting, setSubmitting] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const handlePickFiles = async () => {
    try {
      const res = await DocumentPicker.getDocumentAsync({
        type: ALLOWED_MIMES,
        multiple: true,
        copyToCacheDirectory: true,
      });

      if (res.canceled || !res.assets) {
        return;
      }

      const nextFiles = [...files];
      for (const asset of res.assets) {
        if (nextFiles.length >= 5) {
          showToast({
            type: 'warning',
            title: 'Batas Jumlah Lampiran',
            message: 'Maksimal 5 berkas lampiran dalam satu pengajuan.',
          });
          break;
        }

        const size = asset.size ?? 0;
        const mime = (asset.mimeType || '').toLowerCase();
        const ext = (asset.name.split('.').pop() || '').toLowerCase();
        const extOk = ['pdf', 'jpg', 'jpeg', 'png'].includes(ext);

        if (!extOk || (mime && !ALLOWED_MIMES.includes(mime))) {
          showToast({
            type: 'warning',
            title: 'Format Tidak Didukung',
            message: `"${asset.name}" ditolak. Gunakan PDF, JPG, atau PNG.`,
          });
          continue;
        }

        if (size > MAX_FILE_BYTES) {
          showToast({
            type: 'warning',
            title: 'Ukuran Melebihi 2 MB',
            message: `"${asset.name}" (${formatSize(size)}) melebihi batas 2 MB.`,
          });
          continue;
        }

        const inferredMime =
          mime ||
          (ext === 'pdf'
            ? 'application/pdf'
            : ext === 'png'
            ? 'image/png'
            : 'image/jpeg');

        if (!nextFiles.some((f) => f.name === asset.name && f.size === size)) {
          nextFiles.push({
            uri: asset.uri,
            name: asset.name,
            size,
            mimeType: inferredMime,
          });
        }
      }

      setFiles(nextFiles);
    } catch {
      showToast({
        type: 'error',
        title: 'Gagal Membuka Pemilih Berkas',
        message: 'Tidak dapat membaca berkas dari perangkat.',
      });
    }
  };

  const removeFile = (index: number) => {
    setFiles((prev) => prev.filter((_, idx) => idx !== index));
  };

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
      const created = await apiService.createPermintaan({
        judul: judul.trim(),
        jenis,
        target_tanggal: targetTanggal.trim(),
        deskripsi: deskripsi.trim(),
        files: files.map((f) => ({
          uri: f.uri,
          name: f.name,
          mimeType: f.mimeType,
        })),
      });
      setJudul('');
      setDeskripsi('');
      setFiles([]);
      onCreated();
      onClose();
      showToast({
        type: 'success',
        title: 'Permintaan Diajukan',
        message: `Usulan ${created.nomor} telah tercatat dengan status Diajukan.`,
      });
    } catch (err: any) {
      const msg = err?.message || 'Gagal mengajukan permintaan.';
      setErrorMsg(msg);
      showToast({
        type: 'error',
        title: 'Pengajuan Gagal',
        message: msg,
      });
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <Modal visible={visible} transparent animationType="slide" onRequestClose={onClose}>
      <KeyboardAvoidingView
        style={styles.backdrop}
        behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      >
        <View
          style={[
            styles.sheet,
            { paddingBottom: Math.max(insets.bottom, 16) + 8 },
          ]}
        >
          <ScrollView
            keyboardShouldPersistTaps="handled"
            showsVerticalScrollIndicator={false}
            contentContainerStyle={{ paddingBottom: 12 }}
          >
            <View style={styles.sheetHeader}>
              <View style={{ flex: 1 }}>
                <Text style={styles.title}>Ajukan Permintaan Baru</Text>
                <Text style={styles.subtitle}>
                  Usulan akan tercatat otomatis dengan status Diajukan.
                </Text>
              </View>
              <TouchableOpacity onPress={onClose} style={styles.closeIconBtn}>
                <Ionicons name="close" size={20} color="#52525b" />
              </TouchableOpacity>
            </View>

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
              placeholderTextColor="#a1a1aa"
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
              placeholderTextColor="#a1a1aa"
              autoCapitalize="none"
              style={styles.input}
            />

            <Text style={styles.label}>Deskripsi Kebutuhan *</Text>
            <TextInput
              value={deskripsi}
              onChangeText={setDeskripsi}
              placeholder="Uraikan kebutuhan fitur atau perbaikan..."
              placeholderTextColor="#a1a1aa"
              multiline
              numberOfLines={4}
              textAlignVertical="top"
              style={[styles.input, { minHeight: 92 }]}
            />

            {/* Unggah Lampiran Pendukung (Opsional) */}
            <Text style={styles.label}>
              Lampiran Pendukung <Text style={styles.optionalTag}>(opsional)</Text>
            </Text>
            <TouchableOpacity
              style={styles.uploadPickerBtn}
              activeOpacity={0.75}
              onPress={handlePickFiles}
            >
              <Ionicons name="attach-outline" size={19} color="#18181b" />
              <View style={{ flex: 1 }}>
                <Text style={styles.uploadPickerTitle}>Pilih Berkas PDF atau Gambar</Text>
                <Text style={styles.uploadPickerHint}>
                  PDF, JPG, PNG · Maks. 2 MB per berkas (hingga 5 berkas)
                </Text>
              </View>
              <Text style={styles.uploadBrowseBadge}>Pilih</Text>
            </TouchableOpacity>

            {files.length > 0 && (
              <View style={styles.pickedList}>
                {files.map((f, idx) => {
                  const isPdf = f.mimeType.includes('pdf');
                  return (
                    <View
                      key={`${f.name}-${idx}`}
                      style={[
                        styles.pickedRow,
                        idx < files.length - 1 && styles.pickedRowBorder,
                      ]}
                    >
                      <Ionicons
                        name={isPdf ? 'document-text-outline' : 'image-outline'}
                        size={18}
                        color={isPdf ? '#dc2626' : '#0284c7'}
                      />
                      <View style={{ flex: 1 }}>
                        <Text style={styles.pickedName} numberOfLines={1}>
                          {f.name}
                        </Text>
                        <Text style={styles.pickedSize}>{formatSize(f.size)}</Text>
                      </View>
                      <TouchableOpacity
                        onPress={() => removeFile(idx)}
                        style={styles.removeFileBtn}
                      >
                        <Ionicons name="close-circle" size={19} color="#a1a1aa" />
                      </TouchableOpacity>
                    </View>
                  );
                })}
              </View>
            )}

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
                  <Text style={styles.submitText}>Kirim Pengajuan</Text>
                )}
              </TouchableOpacity>
            </View>
          </ScrollView>
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
};

const styles = StyleSheet.create({
  backdrop: {
    flex: 1,
    backgroundColor: 'rgba(24, 24, 27, 0.5)',
    justifyContent: 'flex-end',
  },
  sheet: {
    backgroundColor: '#ffffff',
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    padding: 20,
    maxHeight: '92%',
  },
  sheetHeader: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    marginBottom: 14,
    gap: 10,
  },
  closeIconBtn: {
    width: 32,
    height: 32,
    borderRadius: 8,
    backgroundColor: '#f4f4f5',
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: {
    fontSize: 17,
    fontWeight: '700',
    color: '#18181b',
  },
  subtitle: {
    fontSize: 12,
    color: '#71717a',
    marginTop: 2,
  },
  errorBox: {
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 9,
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
    color: '#3f3f46',
    marginBottom: 6,
  },
  optionalTag: {
    fontWeight: '400',
    color: '#71717a',
  },
  input: {
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 9,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 14,
    color: '#18181b',
    marginBottom: 12,
    backgroundColor: '#fafafa',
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
    borderColor: '#d4d4d8',
    backgroundColor: '#fafafa',
  },
  chipActive: {
    backgroundColor: '#18181b',
    borderColor: '#18181b',
  },
  chipText: {
    fontSize: 12,
    fontWeight: '600',
    color: '#3f3f46',
  },
  chipTextActive: {
    color: '#ffffff',
  },
  uploadPickerBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: '#a1a1aa',
    backgroundColor: '#fafafa',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 11,
    marginBottom: 10,
  },
  uploadPickerTitle: {
    fontSize: 13,
    fontWeight: '600',
    color: '#18181b',
  },
  uploadPickerHint: {
    fontSize: 11,
    color: '#71717a',
    marginTop: 1,
  },
  uploadBrowseBadge: {
    fontSize: 11.5,
    fontWeight: '600',
    color: '#18181b',
    backgroundColor: '#e4e4e7',
    paddingHorizontal: 9,
    paddingVertical: 4,
    borderRadius: 6,
  },
  pickedList: {
    borderWidth: 1,
    borderColor: '#e4e4e7',
    borderRadius: 10,
    backgroundColor: '#ffffff',
    marginBottom: 12,
  },
  pickedRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 9,
    paddingHorizontal: 11,
    paddingVertical: 8.5,
  },
  pickedRowBorder: {
    borderBottomWidth: 1,
    borderBottomColor: '#f4f4f5',
  },
  pickedName: {
    fontSize: 12.5,
    fontWeight: '600',
    color: '#18181b',
  },
  pickedSize: {
    fontSize: 11,
    color: '#71717a',
  },
  removeFileBtn: {
    padding: 3,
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
    backgroundColor: '#f4f4f5',
    alignItems: 'center',
  },
  cancelText: {
    color: '#3f3f46',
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
    fontWeight: '600',
  },
});
