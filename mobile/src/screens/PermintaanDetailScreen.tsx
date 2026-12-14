import { Ionicons } from '@expo/vector-icons';
import * as DocumentPicker from 'expo-document-picker';
import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Linking,
  Modal,
  Platform,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { AnimatedLogoLoader } from '../components/AnimatedLogoLoader';
import { AttachmentPreviewModal } from '../components/AttachmentPreviewModal';
import { PrioritasBadge, StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import { useFeedback } from '../context/FeedbackContext';
import {
  JENIS_LABELS,
  LampiranItem,
  PermintaanDetail,
  PermintaanStatus,
  PermintaanTahapanItem,
  STATUS_THEMES,
} from '../models/types';
import { apiService } from '../services/apiService';

interface Props {
  permintaanId: number;
  onBack: () => void;
  onUpdated: () => void;
}

const STEPPER_STAGES: { key: Exclude<PermintaanStatus, 'ditolak'>; short: string }[] = [
  { key: 'diajukan', short: 'Diajukan' },
  { key: 'diverifikasi', short: 'Verifikasi' },
  { key: 'disetujui', short: 'Disetujui' },
  { key: 'dikerjakan', short: 'Proses' },
  { key: 'selesai', short: 'Selesai' },
];

export const PermintaanDetailScreen: React.FC<Props> = ({
  permintaanId,
  onBack,
  onUpdated,
}) => {
  const { user, apiBaseUrl } = useAuth();
  const { confirm, showToast } = useFeedback();
  const [detail, setDetail] = useState<PermintaanDetail | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [noteInput, setNoteInput] = useState('');
  const [actionLoading, setActionLoading] = useState(false);
  const [previewLampiran, setPreviewLampiran] = useState<LampiranItem | null>(null);
  const [stepTarget, setStepTarget] = useState<PermintaanTahapanItem | null>(null);
  const [stepCatatan, setStepCatatan] = useState('');
  const [stepBukti, setStepBukti] = useState<{ uri: string; name: string; mimeType: string } | null>(null);
  const [stepSubmitting, setStepSubmitting] = useState(false);

  const loadDetail = useCallback(
    async (isRefresh = false) => {
      const startedAt = Date.now();
      if (isRefresh) setRefreshing(true);
      else setLoading(true);
      setErrorMsg(null);
      try {
        const data = await apiService.getPermintaanDetail(permintaanId);
        if (isRefresh) {
          const waitMs = Math.max(0, 450 - (Date.now() - startedAt));
          if (waitMs > 0) await new Promise((r) => setTimeout(r, waitMs));
        }
        setDetail(data);
      } catch (err: any) {
        setErrorMsg(err?.message || 'Gagal memuat detail permintaan.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [permintaanId]
  );

  useEffect(() => {
    loadDetail(false);
  }, [loadDetail]);

  const handleTransition = async (targetStatus: PermintaanStatus) => {
    if (!detail) return;

    if (targetStatus === 'ditolak' && !noteInput.trim()) {
      showToast({
        type: 'warning',
        title: 'Alasan Wajib Diisi',
        message: 'Tuliskan alasan penolakan pada kolom catatan terlebih dahulu.',
      });
      return;
    }
    if (targetStatus === 'selesai' && !noteInput.trim()) {
      showToast({
        type: 'warning',
        title: 'Catatan Penyelesaian Wajib',
        message: 'Tuliskan ringkasan hasil pekerjaan pada kolom catatan.',
      });
      return;
    }

    const targetLabel = STATUS_THEMES[targetStatus]?.label || targetStatus;
    const isReject = targetStatus === 'ditolak';

    const ok = await confirm({
      title: isReject ? 'Tolak Permintaan Ini?' : `Ubah Status ke ${targetLabel}?`,
      message: isReject
        ? `Permintaan ${detail.nomor} akan ditutup dengan status Ditolak beserta alasan yang Anda tulis.`
        : `Status permintaan ${detail.nomor} akan diperbarui menjadi ${targetLabel} dan dicatat pada riwayat.`,
      confirmText: isReject ? 'Ya, Tolak' : `Ya, ${targetLabel}`,
      cancelText: 'Batal',
      tone: isReject ? 'danger' : 'default',
      icon: isReject ? 'close-circle-outline' : 'checkmark-circle-outline',
    });

    if (!ok) return;

    setActionLoading(true);
    try {
      const updated = await apiService.updateStatus(detail.id, {
        status: targetStatus,
        catatan: noteInput.trim() || undefined,
        alasan_penolakan: targetStatus === 'ditolak' ? noteInput.trim() : undefined,
        catatan_penyelesaian: targetStatus === 'selesai' ? noteInput.trim() : undefined,
      });
      setDetail(updated);
      setNoteInput('');
      onUpdated();
      showToast({
        type: 'success',
        title: 'Status Diperbarui',
        message: `${updated.nomor} kini berstatus ${updated.status_label || targetLabel}.`,
      });
    } catch (err: any) {
      showToast({
        type: 'error',
        title: 'Perubahan Ditolak',
        message: err?.message || 'Perubahan status ditolak oleh server.',
      });
    } finally {
      setActionLoading(false);
    }
  };

  const handleAddProgres = async () => {
    if (!detail) return;
    if (noteInput.trim().length < 3) {
      showToast({
        type: 'warning',
        title: 'Catatan Terlalu Pendek',
        message: 'Catatan progres minimal terdiri dari 3 karakter.',
      });
      return;
    }

    setActionLoading(true);
    try {
      const updated = await apiService.addProgres(detail.id, noteInput.trim());
      setDetail(updated);
      setNoteInput('');
      onUpdated();
      showToast({
        type: 'success',
        title: 'Progres Tersimpan',
        message: 'Catatan perkembangan berhasil ditambahkan ke riwayat.',
      });
    } catch (err: any) {
      showToast({
        type: 'error',
        title: 'Gagal Menyimpan',
        message: err?.message || 'Gagal menyimpan catatan progres.',
      });
    } finally {
      setActionLoading(false);
    }
  };

  const handleStartStep = async (tahap: PermintaanTahapanItem) => {
    if (!detail) return;
    setActionLoading(true);
    try {
      const updated = await apiService.updateTahapanStatus(detail.id, tahap.id, {
        status: 'proses',
      });
      setDetail(updated);
      onUpdated();
      showToast({
        type: 'success',
        title: 'Tahap Dimulai',
        message: `"${tahap.nama_tahapan}" ditandai sedang dikerjakan.`,
      });
    } catch (err: any) {
      showToast({
        type: 'error',
        title: 'Gagal Memperbarui',
        message: err?.message || 'Tidak dapat memulai tahapan.',
      });
    } finally {
      setActionLoading(false);
    }
  };

  const handlePickStepBukti = async () => {
    try {
      const res = await DocumentPicker.getDocumentAsync({
        type: ['application/pdf', 'image/jpeg', 'image/png'],
        multiple: false,
        copyToCacheDirectory: true,
      });
      if (res.canceled || !res.assets?.[0]) return;
      const asset = res.assets[0];
      if ((asset.size ?? 0) > 2 * 1024 * 1024) {
        showToast({
          type: 'warning',
          title: 'Ukuran Melebihi 2 MB',
          message: 'Ukuran berkas bukti maksimal 2 MB.',
        });
        return;
      }
      const ext = (asset.name.split('.').pop() || '').toLowerCase();
      const mime =
        asset.mimeType ||
        (ext === 'pdf' ? 'application/pdf' : ext === 'png' ? 'image/png' : 'image/jpeg');
      setStepBukti({ uri: asset.uri, name: asset.name, mimeType: mime });
    } catch {
      showToast({
        type: 'error',
        title: 'Gagal Membuka Berkas',
        message: 'Tidak dapat memilih berkas dari perangkat.',
      });
    }
  };

  const handleFinishStep = async () => {
    if (!detail || !stepTarget) return;
    if (!stepCatatan.trim()) {
      showToast({
        type: 'warning',
        title: 'Catatan Hasil Wajib',
        message: 'Tuliskan ringkasan hasil penyelesaian tahap ini.',
      });
      return;
    }
    if (stepTarget.wajib_bukti && !stepBukti && !stepTarget.bukti) {
      showToast({
        type: 'warning',
        title: 'Bukti Penyelesaian Wajib',
        message: 'Unggah berkas bukti penyelesaian (PDF, JPG, atau PNG) terlebih dahulu.',
      });
      return;
    }

    setStepSubmitting(true);
    try {
      const updated = await apiService.updateTahapanStatus(detail.id, stepTarget.id, {
        status: 'selesai',
        catatan_hasil: stepCatatan.trim(),
        bukti: stepBukti,
      });
      setDetail(updated);
      setStepTarget(null);
      setStepCatatan('');
      setStepBukti(null);
      onUpdated();
      showToast({
        type: 'success',
        title: 'Tahap Diselesaikan',
        message: `"${stepTarget.nama_tahapan}" selesai beserta bukti penyelesaian.`,
      });
    } catch (err: any) {
      showToast({
        type: 'error',
        title: 'Gagal Menyelesaikan Tahap',
        message: err?.message || 'Gagal memperbarui tahapan.',
      });
    } finally {
      setStepSubmitting(false);
    }
  };

  const currentStageIdx = detail
    ? STEPPER_STAGES.findIndex((s) => s.key === detail.status)
    : -1;

  return (
    <View style={styles.container}>
      {/* Sub-header bersih */}
      <View style={styles.subHeader}>
        <TouchableOpacity onPress={onBack} style={styles.backBtn}>
          <Text style={styles.backText}>← Kembali</Text>
        </TouchableOpacity>
        <Text style={styles.subHeaderCode} numberOfLines={1}>
          {detail?.nomor || 'Detail Permintaan'}
        </Text>
        <TouchableOpacity onPress={() => loadDetail(true)} style={styles.refreshBtn}>
          <Text style={styles.refreshText}>Segarkan</Text>
        </TouchableOpacity>
      </View>

      {loading && !refreshing ? (
        <AnimatedLogoLoader message="Memuat detail & riwayat status..." />
      ) : errorMsg || !detail ? (
        <View style={styles.centerBox}>
          <Text style={styles.errorTitle}>Gagal Memuat Detail</Text>
          <Text style={styles.errorDesc}>{errorMsg || 'Data tidak ditemukan.'}</Text>
          <TouchableOpacity style={styles.retryBtn} onPress={() => loadDetail(false)}>
            <Text style={styles.retryText}>Coba Lagi</Text>
          </TouchableOpacity>
        </View>
      ) : (
        <KeyboardAvoidingView
          style={{ flex: 1 }}
          behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
          keyboardVerticalOffset={Platform.OS === 'ios' ? 92 : 84}
        >
        <ScrollView
          contentContainerStyle={styles.scrollBody}
          keyboardShouldPersistTaps="handled"
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => loadDetail(true)}
              colors={['#0284c7']}
            />
          }
        >
          {/* Stepper Visual 5 Tahap */}
          <View style={styles.card}>
            <Text style={styles.stepperHeading}>Posisi Tahapan Permintaan</Text>
            {detail.status === 'ditolak' ? (
              <View style={styles.rejectedBanner}>
                <Text style={styles.rejectedBannerText}>
                  Pengajuan ditutup dengan status Ditolak
                </Text>
              </View>
            ) : (
              <View style={styles.stepperRow}>
                {STEPPER_STAGES.map((st, idx) => {
                  const passed = idx <= currentStageIdx;
                  const active = idx === currentStageIdx;
                  return (
                    <View key={st.key} style={styles.stepItem}>
                      <View
                        style={[
                          styles.stepCircle,
                          passed && styles.stepCirclePassed,
                          active && styles.stepCircleActive,
                        ]}
                      >
                        <Text
                          style={[
                            styles.stepNum,
                            passed && styles.stepNumPassed,
                          ]}
                        >
                          {idx + 1}
                        </Text>
                      </View>
                      <Text
                        style={[
                          styles.stepLabel,
                          active && styles.stepLabelActive,
                        ]}
                        numberOfLines={1}
                      >
                        {st.short}
                      </Text>
                    </View>
                  );
                })}
              </View>
            )}
          </View>

          {/* Kartu Informasi Utama */}
          <View style={styles.card}>
            <View style={styles.badgeRow}>
              <StatusBadge status={detail.status} />
              <PrioritasBadge prioritas={detail.prioritas} />
            </View>

            <Text style={styles.judul}>{detail.judul}</Text>
            <Text style={styles.jenisText}>
              {detail.jenis_label || JENIS_LABELS[detail.jenis] || detail.jenis}
            </Text>

            <View style={styles.metaGrid}>
              <View style={styles.metaCell}>
                <Text style={styles.metaLabel}>Perangkat Daerah</Text>
                <Text style={styles.metaVal}>{detail.perangkat_daerah || '-'}</Text>
              </View>
              <View style={styles.metaCell}>
                <Text style={styles.metaLabel}>Pemohon</Text>
                <Text style={styles.metaVal}>{detail.pemohon || '-'}</Text>
              </View>
              <View style={styles.metaCell}>
                <Text style={styles.metaLabel}>Target Selesai</Text>
                <Text style={styles.metaVal}>{detail.target_tanggal || '-'}</Text>
              </View>
              <View style={styles.metaCell}>
                <Text style={styles.metaLabel}>Developer</Text>
                <Text style={styles.metaVal}>{detail.developer || 'Belum ditugaskan'}</Text>
              </View>
            </View>

            <View style={styles.divider} />
            <Text style={styles.sectionTitle}>Deskripsi Kebutuhan</Text>
            <Text style={styles.descText}>{detail.deskripsi}</Text>

            {detail.status === 'ditolak' && detail.alasan_penolakan ? (
              <View style={styles.rejectAlert}>
                <Text style={styles.rejectTitle}>Alasan Penolakan</Text>
                <Text style={styles.rejectBody}>{detail.alasan_penolakan}</Text>
              </View>
            ) : null}

            {detail.status === 'selesai' && detail.catatan_penyelesaian ? (
              <View style={styles.doneAlert}>
                <Text style={styles.doneTitle}>Catatan Penyelesaian</Text>
                <Text style={styles.doneBody}>{detail.catatan_penyelesaian}</Text>
              </View>
            ) : null}
          </View>

          {/* Tahapan Pekerjaan, Sub-Step Penjadwalan & Bukti */}
          {detail.tahapan && detail.tahapan.length > 0 && (
            <View style={styles.card}>
              <View style={styles.tahapanHeaderRow}>
                <View style={{ flex: 1 }}>
                  <Text style={styles.sectionTitle}>Tahapan &amp; Penjadwalan</Text>
                  <Text style={styles.tahapanMetaText}>
                    Progres {detail.progres_persen ?? 0}% ({detail.tahapan_selesai ?? 0}/
                    {detail.tahapan_total ?? 0} tahap selesai)
                  </Text>
                </View>
                {detail.status_jadwal_label ? (
                  <View
                    style={[
                      styles.jadwalPill,
                      detail.status_jadwal === 'terlambat' && {
                        backgroundColor: '#fef2f2',
                        borderColor: '#fecaca',
                      },
                    ]}
                  >
                    <Text
                      style={[
                        styles.jadwalPillText,
                        detail.status_jadwal === 'terlambat' && { color: '#b91c1c' },
                      ]}
                    >
                      {detail.status_jadwal_label}
                    </Text>
                  </View>
                ) : null}
              </View>

              <View style={styles.progressTrack}>
                <View
                  style={[
                    styles.progressFill,
                    {
                      width: `${Math.min(100, Math.max(0, detail.progres_persen ?? 0))}%`,
                      backgroundColor:
                        (detail.progres_persen ?? 0) >= 100 ? '#059669' : '#0284c7',
                    },
                  ]}
                />
              </View>

              {detail.tahapan.map((step) => {
                const hasSub = step.sub_tahapan && step.sub_tahapan.length > 0;
                const canExec =
                  detail.status === 'dikerjakan' &&
                  (user?.peran === 'admin' || user?.peran === 'developer');
                const renderStepBox = (
                  node: PermintaanTahapanItem,
                  labelNum: string,
                  isChild: boolean
                ) => {
                  const nodeIsLeaf = isChild || !hasSub;
                  return (
                    <View
                      key={node.id}
                      style={[
                        isChild ? styles.subStepBox : styles.parentStepBox,
                      ]}
                    >
                      <View style={styles.stepTopLine}>
                        <Text style={styles.stepCodeTag}>{labelNum}</Text>
                        <Text style={styles.stepNameText}>{node.nama_tahapan}</Text>
                      </View>

                      <View style={styles.stepBadgesLine}>
                        <View
                          style={[
                            styles.miniStatusPill,
                            node.status === 'selesai'
                              ? { backgroundColor: '#dcfce7', borderColor: '#86efac' }
                              : node.status === 'proses'
                              ? { backgroundColor: '#fef3c7', borderColor: '#fcd34d' }
                              : { backgroundColor: '#f1f5f9', borderColor: '#cbd5e1' },
                          ]}
                        >
                          <Text
                            style={[
                              styles.miniStatusText,
                              {
                                color:
                                  node.status === 'selesai'
                                    ? '#15803d'
                                    : node.status === 'proses'
                                    ? '#b45309'
                                    : '#475569',
                              },
                            ]}
                          >
                            {node.status_label}
                          </Text>
                        </View>
                        {node.estimasi_mulai || node.estimasi_selesai ? (
                          <Text style={styles.stepDateRange}>
                            {node.estimasi_mulai || '—'} s.d. {node.estimasi_selesai || '—'} ·{' '}
                            {node.status_jadwal_label}
                          </Text>
                        ) : null}
                      </View>

                      {nodeIsLeaf && node.catatan_hasil ? (
                        <Text style={styles.stepResultText}>Hasil: {node.catatan_hasil}</Text>
                      ) : null}

                      <View style={styles.stepBtnRow}>
                        {nodeIsLeaf && node.bukti ? (
                          <TouchableOpacity
                            style={styles.previewBtn}
                            onPress={() => setPreviewLampiran(node.bukti)}
                          >
                            <Ionicons name="document-text-outline" size={13} color="#059669" />
                            <Text style={styles.previewBtnText}>Lihat Bukti</Text>
                          </TouchableOpacity>
                        ) : null}

                        {nodeIsLeaf && canExec && node.status !== 'selesai' ? (
                          <>
                            {node.status === 'belum' && (
                              <TouchableOpacity
                                style={styles.stepStartBtn}
                                onPress={() => handleStartStep(node)}
                                disabled={actionLoading}
                              >
                                <Text style={styles.stepStartText}>Mulai</Text>
                              </TouchableOpacity>
                            )}
                            <TouchableOpacity
                              style={styles.stepDoneBtn}
                              onPress={() => {
                                setStepTarget(node);
                                setStepCatatan(node.catatan_hasil || '');
                                setStepBukti(null);
                              }}
                              disabled={actionLoading}
                            >
                              <Text style={styles.stepDoneText}>Selesai &amp; Bukti</Text>
                            </TouchableOpacity>
                          </>
                        ) : null}
                      </View>
                    </View>
                  );
                };

                return (
                  <View key={step.id} style={styles.stepGroupWrap}>
                    {renderStepBox(step, `Step ${step.urutan}`, false)}
                    {hasSub && (
                      <View style={styles.subStepsIndent}>
                        {step.sub_tahapan.map((sub) =>
                          renderStepBox(sub, `${step.urutan}.${sub.urutan}`, true)
                        )}
                      </View>
                    )}
                  </View>
                );
              })}
            </View>
          )}

          {/* Lampiran dengan Pratinjau PDF & Gambar */}
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>
              Lampiran Pendukung ({detail.lampiran?.length || 0})
            </Text>
            {!detail.lampiran || detail.lampiran.length === 0 ? (
              <Text style={styles.emptyLampiranText}>
                Tidak ada berkas lampiran pada permintaan ini.
              </Text>
            ) : (
              detail.lampiran.map((lamp, idx) => {
                const isPdf = lamp.tipe.toLowerCase().includes('pdf');
                const isImg = lamp.tipe.toLowerCase().startsWith('image/');
                const thumbUrl =
                  isImg && lamp.preview_path ? `${apiBaseUrl}${lamp.preview_path}` : null;
                const dlUrl = lamp.preview_path
                  ? `${apiBaseUrl}${lamp.preview_path}${
                      lamp.preview_path.includes('?') ? '&' : '?'
                    }download=1`
                  : '';

                return (
                  <View
                    key={lamp.id}
                    style={[
                      styles.lampiranRow,
                      idx === detail.lampiran.length - 1 && { borderBottomWidth: 0 },
                    ]}
                  >
                    {thumbUrl ? (
                      <TouchableOpacity onPress={() => setPreviewLampiran(lamp)}>
                        <Image
                          source={{ uri: thumbUrl }}
                          style={styles.thumbImg}
                          resizeMode="cover"
                        />
                      </TouchableOpacity>
                    ) : (
                      <View
                        style={[
                          styles.fileTag,
                          { backgroundColor: isPdf ? '#fef2f2' : '#f4f4f5' },
                        ]}
                      >
                        <Ionicons
                          name={isPdf ? 'document-text-outline' : 'document-outline'}
                          size={19}
                          color={isPdf ? '#dc2626' : '#52525b'}
                        />
                      </View>
                    )}

                    <View style={{ flex: 1 }}>
                      <Text style={styles.lampiranName} numberOfLines={1}>
                        {lamp.nama_file}
                      </Text>
                      <Text style={styles.lampiranMeta}>
                        {isPdf ? 'Dokumen PDF' : isImg ? 'Gambar' : lamp.tipe} ·{' '}
                        {lamp.ukuran_format}
                      </Text>
                    </View>

                    <View style={styles.lampiranActions}>
                      {(isPdf || isImg) && lamp.preview_path ? (
                        <TouchableOpacity
                          style={styles.previewBtn}
                          onPress={() => setPreviewLampiran(lamp)}
                        >
                          <Ionicons name="eye-outline" size={14} color="#18181b" />
                          <Text style={styles.previewBtnText}>Lihat</Text>
                        </TouchableOpacity>
                      ) : null}

                      {dlUrl ? (
                        <TouchableOpacity
                          style={styles.dlIconBtn}
                          onPress={() => Linking.openURL(dlUrl).catch(() => {})}
                        >
                          <Ionicons name="download-outline" size={16} color="#52525b" />
                        </TouchableOpacity>
                      ) : null}
                    </View>
                  </View>
                );
              })
            )}
          </View>

          {/* Tindakan Cepat Sesuai Peran */}
          {((user?.peran === 'admin' && detail.status === 'diajukan') ||
            (user?.peran === 'developer' &&
              (detail.status === 'disetujui' || detail.status === 'dikerjakan'))) && (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Tindak Lanjut ({user?.peran_label})</Text>
              <TextInput
                value={noteInput}
                onChangeText={setNoteInput}
                placeholder={
                  detail.status === 'diajukan'
                    ? 'Catatan verifikasi atau alasan penolakan...'
                    : 'Catatan progres atau catatan penyelesaian...'
                }
                placeholderTextColor="#a1a1aa"
                multiline
                style={styles.noteInput}
              />

              {user?.peran === 'admin' && detail.status === 'diajukan' && (
                <View style={styles.actionRow}>
                  <TouchableOpacity
                    style={[styles.actionBtn, { backgroundColor: '#18181b' }]}
                    onPress={() => handleTransition('diverifikasi')}
                    disabled={actionLoading}
                  >
                    <Text style={styles.actionBtnText}>Verifikasi</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[
                      styles.actionBtn,
                      {
                        backgroundColor: '#ffffff',
                        borderWidth: 1,
                        borderColor: '#fecaca',
                      },
                    ]}
                    onPress={() => handleTransition('ditolak')}
                    disabled={actionLoading}
                  >
                    <Text style={[styles.actionBtnText, { color: '#dc2626' }]}>Tolak</Text>
                  </TouchableOpacity>
                </View>
              )}

              {user?.peran === 'developer' && detail.status === 'disetujui' && (
                <TouchableOpacity
                  style={[styles.actionBtn, { backgroundColor: '#18181b' }]}
                  onPress={() => handleTransition('dikerjakan')}
                  disabled={actionLoading}
                >
                  <Text style={styles.actionBtnText}>Mulai Kerjakan</Text>
                </TouchableOpacity>
              )}

              {user?.peran === 'developer' && detail.status === 'dikerjakan' && (
                <>
                  {(detail.tahapan_total ?? 0) > 0 &&
                    (detail.tahapan_selesai ?? 0) < (detail.tahapan_total ?? 0) && (
                      <View style={styles.lockWarningBox}>
                        <Text style={styles.lockWarningText}>
                          Selesaikan seluruh {(detail.tahapan_total ?? 0) - (detail.tahapan_selesai ?? 0)}{' '}
                          tahapan/sub-tahapan beserta buktinya sebelum menandai Selesai.
                        </Text>
                      </View>
                    )}
                  <View style={styles.actionRow}>
                    <TouchableOpacity
                      style={[
                        styles.actionBtn,
                        {
                          backgroundColor: '#ffffff',
                          borderWidth: 1,
                          borderColor: '#d4d4d8',
                        },
                      ]}
                      onPress={handleAddProgres}
                      disabled={actionLoading}
                    >
                      <Text style={[styles.actionBtnText, { color: '#18181b' }]}>
                        + Simpan Progres
                      </Text>
                    </TouchableOpacity>
                    <TouchableOpacity
                      style={[
                        styles.actionBtn,
                        { backgroundColor: '#18181b' },
                        (detail.tahapan_total ?? 0) > 0 &&
                          (detail.tahapan_selesai ?? 0) < (detail.tahapan_total ?? 0) && {
                            opacity: 0.45,
                          },
                      ]}
                      onPress={() => handleTransition('selesai')}
                      disabled={
                        actionLoading ||
                        ((detail.tahapan_total ?? 0) > 0 &&
                          (detail.tahapan_selesai ?? 0) < (detail.tahapan_total ?? 0))
                      }
                    >
                      <Text style={styles.actionBtnText}>Tandai Selesai</Text>
                    </TouchableOpacity>
                  </View>
                </>
              )}
            </View>
          )}

          {/* Riwayat Status Berwarna */}
          <View style={styles.card}>
            <Text style={styles.sectionTitle}>
              Riwayat Status ({detail.riwayat_status?.length || 0})
            </Text>

            {detail.riwayat_status?.map((rw, index) => {
              const isProgres = rw.status_dari === rw.status_ke;
              const keTheme = STATUS_THEMES[rw.status_ke] || STATUS_THEMES.diajukan;
              const dariTheme = rw.status_dari ? STATUS_THEMES[rw.status_dari] : null;
              return (
                <View key={rw.id} style={styles.timelineRow}>
                  <View style={styles.timelineLeft}>
                    <View
                      style={[
                        styles.dot,
                        { backgroundColor: keTheme.text, borderColor: keTheme.border },
                      ]}
                    />
                    {index < detail.riwayat_status.length - 1 && <View style={styles.line} />}
                  </View>
                  <View style={styles.timelineContent}>
                    <View style={styles.timelineHeader}>
                      {isProgres ? (
                        <View
                          style={[
                            styles.miniStatusPill,
                            { backgroundColor: keTheme.bg, borderColor: keTheme.border },
                          ]}
                        >
                          <Text style={[styles.miniStatusText, { color: keTheme.text }]}>
                            Catatan Progres · {rw.status_ke_label}
                          </Text>
                        </View>
                      ) : (
                        <View style={styles.transitionBadgesWrap}>
                          {dariTheme ? (
                            <View
                              style={[
                                styles.miniStatusPill,
                                { backgroundColor: dariTheme.bg, borderColor: dariTheme.border },
                              ]}
                            >
                              <Text style={[styles.miniStatusText, { color: dariTheme.text }]}>
                                {rw.status_dari_label}
                              </Text>
                            </View>
                          ) : (
                            <Text style={styles.initialTag}>Pengajuan Awal</Text>
                          )}
                          <Text style={styles.arrowSep}>→</Text>
                          <View
                            style={[
                              styles.miniStatusPill,
                              { backgroundColor: keTheme.bg, borderColor: keTheme.border },
                            ]}
                          >
                            <Text style={[styles.miniStatusText, { color: keTheme.text }]}>
                              {rw.status_ke_label}
                            </Text>
                          </View>
                        </View>
                      )}
                      <Text style={styles.timelineTime}>
                        {rw.waktu_format || rw.waktu.slice(0, 16).replace('T', ' ')}
                      </Text>
                    </View>
                    <Text style={styles.timelineActor}>
                      Oleh {rw.oleh || '-'}{' '}
                      {rw.peran_pelaku ? `· ${rw.peran_pelaku}` : ''}
                    </Text>
                    {rw.catatan ? (
                      <View
                        style={[
                          styles.catatanBox,
                          {
                            backgroundColor: keTheme.bg,
                            borderColor: keTheme.border,
                            borderLeftColor: keTheme.text,
                          },
                        ]}
                      >
                        <Text style={styles.catatanText}>{rw.catatan}</Text>
                      </View>
                    ) : null}
                  </View>
                </View>
              );
            })}
          </View>
        </ScrollView>
        {refreshing && (
          <AnimatedLogoLoader overlay message="Menyegarkan detail permintaan..." />
        )}
        </KeyboardAvoidingView>
      )}

      <Modal
        visible={stepTarget !== null}
        transparent
        animationType="slide"
        onRequestClose={() => {
          if (!stepSubmitting) setStepTarget(null);
        }}
      >
        <KeyboardAvoidingView
          style={styles.modalBackdrop}
          behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        >
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>Selesaikan Tahap</Text>
            <Text style={styles.modalSub} numberOfLines={2}>
              {stepTarget?.nama_tahapan}
            </Text>

            <Text style={styles.modalLabel}>Catatan Hasil Penyelesaian *</Text>
            <TextInput
              value={stepCatatan}
              onChangeText={setStepCatatan}
              placeholder="Ringkasan hasil pekerjaan tahap ini..."
              placeholderTextColor="#a1a1aa"
              multiline
              style={[styles.noteInput, { minHeight: 82 }]}
            />

            <Text style={styles.modalLabel}>
              Bukti Penyelesaian (PDF/JPG/PNG ≤ 2 MB){' '}
              {stepTarget?.wajib_bukti && !stepTarget?.bukti ? '*' : '(Opsional)'}
            </Text>
            <TouchableOpacity
              style={styles.pickProofBtn}
              onPress={handlePickStepBukti}
              disabled={stepSubmitting}
            >
              <Ionicons name="attach-outline" size={18} color="#18181b" />
              <Text style={styles.pickProofText} numberOfLines={1}>
                {stepBukti
                  ? stepBukti.name
                  : stepTarget?.bukti
                  ? `Terunggah: ${stepTarget.bukti.nama_file}`
                  : 'Pilih berkas bukti (PDF/JPG/PNG)'}
              </Text>
            </TouchableOpacity>

            <View style={styles.actionRow}>
              <TouchableOpacity
                style={[
                  styles.actionBtn,
                  { backgroundColor: '#ffffff', borderWidth: 1, borderColor: '#d4d4d8' },
                ]}
                onPress={() => setStepTarget(null)}
                disabled={stepSubmitting}
              >
                <Text style={[styles.actionBtnText, { color: '#18181b' }]}>Batal</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.actionBtn, { backgroundColor: '#18181b' }]}
                onPress={handleFinishStep}
                disabled={stepSubmitting}
              >
                {stepSubmitting ? (
                  <ActivityIndicator size="small" color="#ffffff" />
                ) : (
                  <Text style={styles.actionBtnText}>Simpan &amp; Selesai</Text>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>

      <AttachmentPreviewModal
        visible={previewLampiran !== null}
        lampiran={previewLampiran}
        apiBaseUrl={apiBaseUrl}
        onClose={() => setPreviewLampiran(null)}
      />
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  subHeader: {
    backgroundColor: '#ffffff',
    borderBottomWidth: 1,
    borderBottomColor: '#e4e4e7',
    paddingVertical: 12,
    paddingHorizontal: 16,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  backBtn: {
    paddingVertical: 3,
    paddingRight: 10,
  },
  backText: {
    color: '#18181b',
    fontWeight: '600',
    fontSize: 13.5,
  },
  subHeaderCode: {
    color: '#52525b',
    fontWeight: '600',
    fontSize: 13.5,
  },
  refreshBtn: {
    paddingVertical: 3,
    paddingLeft: 10,
  },
  refreshText: {
    color: '#71717a',
    fontSize: 12.5,
    fontWeight: '500',
  },
  centerBox: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  mutedText: {
    marginTop: 10,
    color: '#71717a',
    fontSize: 13,
  },
  errorTitle: {
    fontSize: 15.5,
    fontWeight: '700',
    color: '#18181b',
    marginBottom: 6,
  },
  errorDesc: {
    fontSize: 12.5,
    color: '#71717a',
    textAlign: 'center',
    marginBottom: 16,
    lineHeight: 18,
  },
  retryBtn: {
    backgroundColor: '#18181b',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 9,
  },
  retryText: {
    color: '#ffffff',
    fontWeight: '600',
  },
  scrollBody: {
    padding: 16,
    paddingBottom: 32,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 12,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#e4e4e7',
  },
  stepperHeading: {
    fontSize: 12,
    fontWeight: '600',
    color: '#71717a',
    marginBottom: 12,
  },
  stepperRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  stepItem: {
    alignItems: 'center',
    flex: 1,
  },
  stepCircle: {
    width: 26,
    height: 26,
    borderRadius: 13,
    backgroundColor: '#f4f4f5',
    borderWidth: 1,
    borderColor: '#d4d4d8',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 5,
  },
  stepCirclePassed: {
    backgroundColor: '#e4e4e7',
    borderColor: '#a1a1aa',
  },
  stepCircleActive: {
    backgroundColor: '#18181b',
    borderColor: '#18181b',
  },
  stepNum: {
    fontSize: 11,
    fontWeight: '700',
    color: '#71717a',
  },
  stepNumPassed: {
    color: '#ffffff',
  },
  stepLabel: {
    fontSize: 10.5,
    color: '#a1a1aa',
    fontWeight: '500',
  },
  stepLabelActive: {
    color: '#18181b',
    fontWeight: '700',
  },
  rejectedBanner: {
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 8,
    paddingVertical: 9,
    paddingHorizontal: 12,
  },
  rejectedBannerText: {
    color: '#b91c1c',
    fontSize: 12.5,
    fontWeight: '600',
  },
  badgeRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    alignItems: 'center',
    gap: 8,
    marginBottom: 10,
  },
  judul: {
    fontSize: 16.5,
    fontWeight: '700',
    color: '#18181b',
    lineHeight: 22,
  },
  jenisText: {
    fontSize: 12,
    color: '#71717a',
    fontWeight: '500',
    marginTop: 4,
    marginBottom: 14,
  },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    rowGap: 12,
    paddingVertical: 12,
    borderTopWidth: 1,
    borderBottomWidth: 1,
    borderColor: '#f4f4f5',
  },
  metaCell: {
    width: '50%',
    paddingRight: 8,
  },
  metaLabel: {
    fontSize: 11,
    color: '#71717a',
  },
  metaVal: {
    fontSize: 13,
    fontWeight: '600',
    color: '#18181b',
    marginTop: 2,
  },
  divider: {
    height: 12,
  },
  sectionTitle: {
    fontSize: 14,
    fontWeight: '700',
    color: '#18181b',
    marginBottom: 8,
  },
  descText: {
    fontSize: 13.5,
    color: '#27272a',
    lineHeight: 20,
  },
  rejectAlert: {
    marginTop: 14,
    backgroundColor: '#fef2f2',
    borderWidth: 1,
    borderColor: '#fecaca',
    borderRadius: 9,
    padding: 12,
  },
  rejectTitle: {
    fontSize: 12,
    fontWeight: '700',
    color: '#b91c1c',
    marginBottom: 3,
  },
  rejectBody: {
    fontSize: 12.5,
    color: '#7f1d1d',
    lineHeight: 18,
  },
  doneAlert: {
    marginTop: 14,
    backgroundColor: '#ecfdf5',
    borderWidth: 1,
    borderColor: '#a7f3d0',
    borderRadius: 9,
    padding: 12,
  },
  doneTitle: {
    fontSize: 12,
    fontWeight: '700',
    color: '#047857',
    marginBottom: 3,
  },
  doneBody: {
    fontSize: 12.5,
    color: '#064e3b',
    lineHeight: 18,
  },
  emptyLampiranText: {
    fontSize: 12.5,
    color: '#71717a',
  },
  lampiranRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#f4f4f5',
  },
  thumbImg: {
    width: 40,
    height: 40,
    borderRadius: 8,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    backgroundColor: '#f4f4f5',
  },
  fileTag: {
    width: 40,
    height: 40,
    borderRadius: 8,
    alignItems: 'center',
    justifyContent: 'center',
  },
  lampiranActions: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  previewBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
    backgroundColor: '#f4f4f5',
    borderWidth: 1,
    borderColor: '#d4d4d8',
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 7,
  },
  previewBtnText: {
    fontSize: 12,
    fontWeight: '600',
    color: '#18181b',
  },
  dlIconBtn: {
    width: 32,
    height: 32,
    borderRadius: 7,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    backgroundColor: '#ffffff',
    alignItems: 'center',
    justifyContent: 'center',
  },
  lampiranName: {
    fontSize: 13,
    fontWeight: '600',
    color: '#18181b',
  },
  lampiranMeta: {
    fontSize: 11.5,
    color: '#71717a',
    marginTop: 1,
  },
  noteInput: {
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 9,
    padding: 10,
    minHeight: 74,
    textAlignVertical: 'top',
    fontSize: 13.5,
    color: '#18181b',
    backgroundColor: '#fafafa',
    marginBottom: 10,
  },
  actionRow: {
    flexDirection: 'row',
    gap: 10,
  },
  actionBtn: {
    flex: 1,
    paddingVertical: 11,
    borderRadius: 9,
    alignItems: 'center',
  },
  actionBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 13,
  },
  timelineRow: {
    flexDirection: 'row',
  },
  timelineLeft: {
    width: 24,
    alignItems: 'center',
  },
  dot: {
    width: 11,
    height: 11,
    borderRadius: 6,
    borderWidth: 2,
    marginTop: 4,
  },
  line: {
    flex: 1,
    width: 2,
    backgroundColor: '#e4e4e7',
    marginVertical: 2,
  },
  timelineContent: {
    flex: 1,
    paddingBottom: 16,
  },
  timelineHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
  },
  transitionBadgesWrap: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 4,
  },
  miniStatusPill: {
    paddingHorizontal: 8,
    paddingVertical: 2,
    borderRadius: 999,
    borderWidth: 1,
  },
  miniStatusText: {
    fontSize: 11,
    fontWeight: '600',
  },
  initialTag: {
    fontSize: 11,
    color: '#52525b',
    backgroundColor: '#f4f4f5',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
    fontWeight: '600',
  },
  arrowSep: {
    fontSize: 12,
    color: '#a1a1aa',
    marginHorizontal: 2,
  },
  timelineTime: {
    fontSize: 11,
    color: '#71717a',
  },
  timelineActor: {
    fontSize: 12,
    color: '#71717a',
    marginTop: 4,
  },
  catatanBox: {
    marginTop: 6,
    borderWidth: 1,
    borderLeftWidth: 3,
    borderRadius: 8,
    padding: 9,
  },
  catatanText: {
    fontSize: 12.5,
    color: '#18181b',
    lineHeight: 18,
  },
  tahapanHeaderRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: 8,
    marginBottom: 8,
  },
  tahapanMetaText: {
    fontSize: 12,
    color: '#71717a',
    marginTop: 2,
  },
  jadwalPill: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
    backgroundColor: '#eff6ff',
    borderWidth: 1,
    borderColor: '#bfdbfe',
  },
  jadwalPillText: {
    fontSize: 11,
    fontWeight: '600',
    color: '#1d4ed8',
  },
  progressTrack: {
    height: 7,
    borderRadius: 999,
    backgroundColor: '#e4e4e7',
    overflow: 'hidden',
    marginBottom: 12,
  },
  progressFill: {
    height: '100%',
    borderRadius: 999,
  },
  stepGroupWrap: {
    marginBottom: 10,
  },
  parentStepBox: {
    backgroundColor: '#f8fafc',
    borderWidth: 1,
    borderColor: '#e2e8f0',
    borderRadius: 10,
    padding: 10,
  },
  subStepsIndent: {
    marginTop: 6,
    paddingLeft: 12,
    borderLeftWidth: 2,
    borderLeftColor: '#bfdbfe',
    gap: 6,
  },
  subStepBox: {
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    borderRadius: 8,
    padding: 9,
  },
  stepTopLine: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    flexWrap: 'wrap',
  },
  stepCodeTag: {
    fontSize: 11,
    fontWeight: '700',
    color: '#0052cc',
    backgroundColor: '#eff6ff',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
  },
  stepNameText: {
    flex: 1,
    fontSize: 13,
    fontWeight: '600',
    color: '#18181b',
  },
  stepBadgesLine: {
    flexDirection: 'row',
    alignItems: 'center',
    flexWrap: 'wrap',
    gap: 6,
    marginTop: 6,
  },
  stepDateRange: {
    fontSize: 11,
    color: '#64748b',
  },
  stepResultText: {
    marginTop: 6,
    fontSize: 12,
    color: '#27272a',
  },
  stepBtnRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    gap: 6,
    marginTop: 8,
  },
  stepStartBtn: {
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 6,
    borderWidth: 1,
    borderColor: '#d4d4d8',
    backgroundColor: '#ffffff',
  },
  stepStartText: {
    fontSize: 11.5,
    fontWeight: '600',
    color: '#18181b',
  },
  stepDoneBtn: {
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 6,
    backgroundColor: '#0052cc',
  },
  stepDoneText: {
    fontSize: 11.5,
    fontWeight: '600',
    color: '#ffffff',
  },
  lockWarningBox: {
    backgroundColor: '#fffbeb',
    borderWidth: 1,
    borderColor: '#fde68a',
    borderRadius: 8,
    padding: 9,
    marginBottom: 10,
  },
  lockWarningText: {
    fontSize: 12,
    color: '#92400e',
    lineHeight: 17,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.5)',
    justifyContent: 'center',
    padding: 18,
  },
  modalCard: {
    backgroundColor: '#ffffff',
    borderRadius: 14,
    padding: 18,
  },
  modalTitle: {
    fontSize: 16,
    fontWeight: '700',
    color: '#18181b',
  },
  modalSub: {
    fontSize: 12.5,
    color: '#52525b',
    marginTop: 2,
    marginBottom: 12,
  },
  modalLabel: {
    fontSize: 12,
    fontWeight: '600',
    color: '#3f3f46',
    marginBottom: 6,
  },
  pickProofBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    borderWidth: 1,
    borderStyle: 'dashed',
    borderColor: '#cbd5e1',
    borderRadius: 8,
    padding: 10,
    marginBottom: 14,
    backgroundColor: '#f8fafc',
  },
  pickProofText: {
    flex: 1,
    fontSize: 12.5,
    color: '#18181b',
  },
});
