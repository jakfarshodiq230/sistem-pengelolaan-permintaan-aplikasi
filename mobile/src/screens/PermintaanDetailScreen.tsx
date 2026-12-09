import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { PrioritasBadge, StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import {
  JENIS_LABELS,
  PermintaanDetail,
  PermintaanStatus,
  STATUS_THEMES,
} from '../models/types';
import { apiService } from '../services/apiService';

interface Props {
  permintaanId: number;
  onBack: () => void;
  onUpdated: () => void;
}

export const PermintaanDetailScreen: React.FC<Props> = ({
  permintaanId,
  onBack,
  onUpdated,
}) => {
  const { user } = useAuth();
  const [detail, setDetail] = useState<PermintaanDetail | null>(null);
  const [loading, setLoading] = useState(true);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);
  const [noteInput, setNoteInput] = useState('');
  const [actionLoading, setActionLoading] = useState(false);

  const loadDetail = useCallback(async () => {
    setLoading(true);
    setErrorMsg(null);
    try {
      const data = await apiService.getPermintaanDetail(permintaanId);
      setDetail(data);
    } catch (err: any) {
      setErrorMsg(err?.message || 'Gagal memuat detail permintaan.');
    } finally {
      setLoading(false);
    }
  }, [permintaanId]);

  useEffect(() => {
    loadDetail();
  }, [loadDetail]);

  const handleTransition = async (targetStatus: PermintaanStatus) => {
    if (!detail) return;

    if (targetStatus === 'ditolak' && !noteInput.trim()) {
      Alert.alert('Validasi', 'Alasan penolakan wajib diisi pada kolom catatan.');
      return;
    }
    if (targetStatus === 'selesai' && !noteInput.trim()) {
      Alert.alert('Validasi', 'Catatan penyelesaian wajib diisi pada kolom catatan.');
      return;
    }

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
      Alert.alert('Berhasil', `Status diperbarui menjadi ${updated.status_label || updated.status}.`);
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Perubahan status ditolak oleh server.');
    } finally {
      setActionLoading(false);
    }
  };

  const handleAddProgres = async () => {
    if (!detail) return;
    if (noteInput.trim().length < 3) {
      Alert.alert('Validasi', 'Catatan progres minimal 3 karakter.');
      return;
    }

    setActionLoading(true);
    try {
      const updated = await apiService.addProgres(detail.id, noteInput.trim());
      setDetail(updated);
      setNoteInput('');
      onUpdated();
      Alert.alert('Berhasil', 'Catatan progres berhasil disimpan.');
    } catch (err: any) {
      Alert.alert('Gagal', err?.message || 'Gagal menyimpan catatan progres.');
    } finally {
      setActionLoading(false);
    }
  };

  return (
    <View style={styles.container}>
      <View style={styles.header}>
        <TouchableOpacity onPress={onBack} style={styles.backBtn}>
          <Text style={styles.backText}>← Kembali</Text>
        </TouchableOpacity>
        <Text style={styles.headerTitle} numberOfLines={1}>
          Detail Permintaan
        </Text>
        <TouchableOpacity onPress={loadDetail} style={styles.refreshBtn}>
          <Text style={styles.refreshText}>Muat Ulang</Text>
        </TouchableOpacity>
      </View>

      {loading ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color="#0f2942" />
          <Text style={styles.mutedText}>Memuat detail & riwayat status...</Text>
        </View>
      ) : errorMsg || !detail ? (
        <View style={styles.centerBox}>
          <Text style={styles.errorTitle}>Gagal Memuat Data</Text>
          <Text style={styles.errorDesc}>{errorMsg || 'Data tidak ditemukan.'}</Text>
          <TouchableOpacity style={styles.retryBtn} onPress={loadDetail}>
            <Text style={styles.retryText}>Coba Lagi</Text>
          </TouchableOpacity>
        </View>
      ) : (
        <ScrollView contentContainerStyle={styles.scrollBody}>
          {/* Kartu Informasi Utama */}
          <View style={styles.card}>
            <View style={styles.badgeRow}>
              <Text style={styles.nomorCode}>{detail.nomor}</Text>
              <StatusBadge status={detail.status} />
              <PrioritasBadge prioritas={detail.prioritas} />
            </View>

            <Text style={styles.judul}>{detail.judul}</Text>
            <Text style={styles.jenisText}>
              {detail.jenis_label || JENIS_LABELS[detail.jenis] || detail.jenis}
            </Text>

            <View style={styles.metaGrid}>
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Perangkat Daerah</Text>
                <Text style={styles.metaVal}>{detail.perangkat_daerah || '-'}</Text>
              </View>
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Pemohon</Text>
                <Text style={styles.metaVal}>{detail.pemohon || '-'}</Text>
              </View>
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Target Penyelesaian</Text>
                <Text style={styles.metaVal}>{detail.target_tanggal || '-'}</Text>
              </View>
              <View style={styles.metaItem}>
                <Text style={styles.metaLabel}>Developer Ditugaskan</Text>
                <Text style={styles.metaVal}>{detail.developer || 'Belum Ditugaskan'}</Text>
              </View>
            </View>

            <View style={styles.divider} />
            <Text style={styles.sectionTitle}>Deskripsi Kebutuhan</Text>
            <Text style={styles.descText}>{detail.deskripsi}</Text>

            {detail.status === 'ditolak' && detail.alasan_penolakan ? (
              <View style={styles.rejectAlert}>
                <Text style={styles.rejectTitle}>Alasan Penolakan:</Text>
                <Text style={styles.rejectBody}>{detail.alasan_penolakan}</Text>
              </View>
            ) : null}

            {detail.status === 'selesai' && detail.catatan_penyelesaian ? (
              <View style={styles.doneAlert}>
                <Text style={styles.doneTitle}>Catatan Penyelesaian:</Text>
                <Text style={styles.doneBody}>{detail.catatan_penyelesaian}</Text>
              </View>
            ) : null}
          </View>

          {/* Lampiran */}
          {detail.lampiran && detail.lampiran.length > 0 && (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>
                Lampiran Pendukung ({detail.lampiran.length})
              </Text>
              {detail.lampiran.map((lamp) => (
                <View key={lamp.id} style={styles.lampiranRow}>
                  <Text style={styles.lampiranName}>{lamp.nama_file}</Text>
                  <Text style={styles.lampiranMeta}>
                    {lamp.ukuran_format} • {lamp.tipe}
                  </Text>
                </View>
              ))}
            </View>
          )}

          {/* Tindakan Cepat Sesuai Peran (Nilai Tambah Mobile) */}
          {((user?.peran === 'admin' && detail.status === 'diajukan') ||
            (user?.peran === 'developer' &&
              (detail.status === 'disetujui' || detail.status === 'dikerjakan'))) && (
            <View style={styles.card}>
              <Text style={styles.sectionTitle}>Tindakan Cepat ({user?.peran_label})</Text>
              <TextInput
                value={noteInput}
                onChangeText={setNoteInput}
                placeholder={
                  detail.status === 'diajukan'
                    ? 'Catatan verifikasi atau alasan penolakan (wajib bila ditolak)...'
                    : 'Tulis catatan progres atau catatan penyelesaian...'
                }
                multiline
                style={styles.noteInput}
              />

              {user?.peran === 'admin' && detail.status === 'diajukan' && (
                <View style={styles.actionRow}>
                  <TouchableOpacity
                    style={[styles.actionBtn, { backgroundColor: '#0284c7' }]}
                    onPress={() => handleTransition('diverifikasi')}
                    disabled={actionLoading}
                  >
                    <Text style={styles.actionBtnText}>Verifikasi</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[styles.actionBtn, { backgroundColor: '#dc2626' }]}
                    onPress={() => handleTransition('ditolak')}
                    disabled={actionLoading}
                  >
                    <Text style={styles.actionBtnText}>Tolak</Text>
                  </TouchableOpacity>
                </View>
              )}

              {user?.peran === 'developer' && detail.status === 'disetujui' && (
                <TouchableOpacity
                  style={[styles.actionBtn, { backgroundColor: '#d97706' }]}
                  onPress={() => handleTransition('dikerjakan')}
                  disabled={actionLoading}
                >
                  <Text style={styles.actionBtnText}>Mulai Kerjakan (Status: Dikerjakan)</Text>
                </TouchableOpacity>
              )}

              {user?.peran === 'developer' && detail.status === 'dikerjakan' && (
                <View style={styles.actionRow}>
                  <TouchableOpacity
                    style={[styles.actionBtn, { backgroundColor: '#334155' }]}
                    onPress={handleAddProgres}
                    disabled={actionLoading}
                  >
                    <Text style={styles.actionBtnText}>+ Catatan Progres</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    style={[styles.actionBtn, { backgroundColor: '#16a34a' }]}
                    onPress={() => handleTransition('selesai')}
                    disabled={actionLoading}
                  >
                    <Text style={styles.actionBtnText}>Tandai Selesai</Text>
                  </TouchableOpacity>
                </View>
              )}
            </View>
          )}

          {/* Riwayat Perubahan Status */}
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
                      Oleh: {rw.oleh || '-'}{' '}
                      {rw.peran_pelaku ? `(${rw.peran_pelaku})` : ''}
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
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f1f5f9',
  },
  header: {
    backgroundColor: '#0f2942',
    paddingTop: 42,
    paddingBottom: 14,
    paddingHorizontal: 16,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
  },
  backBtn: {
    paddingVertical: 4,
    paddingRight: 10,
  },
  backText: {
    color: '#5eead4',
    fontWeight: '700',
    fontSize: 14,
  },
  headerTitle: {
    color: '#ffffff',
    fontWeight: '700',
    fontSize: 16,
    flex: 1,
    textAlign: 'center',
  },
  refreshBtn: {
    paddingVertical: 4,
    paddingLeft: 10,
  },
  refreshText: {
    color: '#cbd5e1',
    fontSize: 12.5,
    fontWeight: '600',
  },
  centerBox: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
  },
  mutedText: {
    marginTop: 10,
    color: '#64748b',
    fontSize: 13.5,
  },
  errorTitle: {
    fontSize: 16,
    fontWeight: '700',
    color: '#b91c1c',
    marginBottom: 6,
  },
  errorDesc: {
    fontSize: 13,
    color: '#475569',
    textAlign: 'center',
    marginBottom: 16,
    lineHeight: 19,
  },
  retryBtn: {
    backgroundColor: '#0f2942',
    paddingHorizontal: 20,
    paddingVertical: 10,
    borderRadius: 10,
  },
  retryText: {
    color: '#ffffff',
    fontWeight: '700',
  },
  scrollBody: {
    padding: 14,
    paddingBottom: 32,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 14,
    padding: 16,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  badgeRow: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    alignItems: 'center',
    gap: 8,
    marginBottom: 10,
  },
  nomorCode: {
    backgroundColor: '#0f172a',
    color: '#ffffff',
    fontSize: 11.5,
    fontWeight: '700',
    paddingHorizontal: 8,
    paddingVertical: 4,
    borderRadius: 6,
  },
  judul: {
    fontSize: 17,
    fontWeight: '700',
    color: '#0f172a',
    lineHeight: 23,
  },
  jenisText: {
    fontSize: 12.5,
    color: '#0d9488',
    fontWeight: '600',
    marginTop: 4,
    marginBottom: 12,
  },
  metaGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    rowGap: 10,
  },
  metaItem: {
    width: '50%',
    paddingRight: 8,
  },
  metaLabel: {
    fontSize: 11,
    color: '#64748b',
  },
  metaVal: {
    fontSize: 13,
    fontWeight: '600',
    color: '#1e293b',
    marginTop: 1,
  },
  divider: {
    height: 1,
    backgroundColor: '#e2e8f0',
    marginVertical: 14,
  },
  sectionTitle: {
    fontSize: 14.5,
    fontWeight: '700',
    color: '#0f172a',
    marginBottom: 8,
  },
  descText: {
    fontSize: 13.5,
    color: '#334155',
    lineHeight: 20,
  },
  rejectAlert: {
    marginTop: 12,
    backgroundColor: '#fee2e2',
    borderRadius: 10,
    padding: 12,
  },
  rejectTitle: {
    fontSize: 12.5,
    fontWeight: '700',
    color: '#991b1b',
    marginBottom: 3,
  },
  rejectBody: {
    fontSize: 12.5,
    color: '#7f1d1d',
    lineHeight: 18,
  },
  doneAlert: {
    marginTop: 12,
    backgroundColor: '#dcfce7',
    borderRadius: 10,
    padding: 12,
  },
  doneTitle: {
    fontSize: 12.5,
    fontWeight: '700',
    color: '#166534',
    marginBottom: 3,
  },
  doneBody: {
    fontSize: 12.5,
    color: '#14532d',
    lineHeight: 18,
  },
  lampiranRow: {
    paddingVertical: 8,
    borderBottomWidth: 1,
    borderBottomColor: '#f1f5f9',
  },
  lampiranName: {
    fontSize: 13,
    fontWeight: '600',
    color: '#1e293b',
  },
  lampiranMeta: {
    fontSize: 11.5,
    color: '#64748b',
    marginTop: 2,
  },
  noteInput: {
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 10,
    padding: 10,
    minHeight: 72,
    textAlignVertical: 'top',
    fontSize: 13.5,
    color: '#0f172a',
    backgroundColor: '#f8fafc',
    marginBottom: 10,
  },
  actionRow: {
    flexDirection: 'row',
    gap: 10,
  },
  actionBtn: {
    flex: 1,
    paddingVertical: 11,
    borderRadius: 10,
    alignItems: 'center',
  },
  actionBtnText: {
    color: '#ffffff',
    fontWeight: '700',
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
    width: 12,
    height: 12,
    borderRadius: 6,
    backgroundColor: '#0d9488',
    borderWidth: 2,
    borderColor: '#99f6e4',
    marginTop: 4,
  },
  line: {
    flex: 1,
    width: 2,
    backgroundColor: '#e2e8f0',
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
    fontWeight: '700',
  },
  initialTag: {
    fontSize: 11,
    color: '#475569',
    backgroundColor: '#f1f5f9',
    paddingHorizontal: 6,
    paddingVertical: 2,
    borderRadius: 4,
    fontWeight: '600',
  },
  arrowSep: {
    fontSize: 12,
    color: '#94a3b8',
    marginHorizontal: 2,
  },
  timelineTransition: {
    fontSize: 13,
    fontWeight: '700',
    color: '#0f172a',
  },
  timelineTime: {
    fontSize: 11,
    color: '#64748b',
  },
  timelineActor: {
    fontSize: 12,
    color: '#475569',
    marginTop: 4,
  },
  catatanBox: {
    marginTop: 6,
    backgroundColor: '#f8fafc',
    borderWidth: 1,
    borderLeftWidth: 3,
    borderColor: '#e2e8f0',
    borderRadius: 8,
    padding: 9,
  },
  catatanText: {
    fontSize: 12.5,
    color: '#1e293b',
    lineHeight: 18,
  },
});
