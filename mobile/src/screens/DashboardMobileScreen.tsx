import React, { useCallback, useEffect, useState } from 'react';
import {
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { AnimatedLogoLoader } from '../components/AnimatedLogoLoader';
import { StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import {
  DashboardSummary,
  JENIS_LABELS,
  PermintaanItem,
  PermintaanStatus,
  STATUS_THEMES,
} from '../models/types';
import { apiService } from '../services/apiService';

interface Props {
  onNavigateToList: (statusFilter?: PermintaanStatus | '') => void;
  onSelectPermintaan: (id: number) => void;
  onOpenCreate: () => void;
  refreshTrigger: number;
}

const STATUS_ORDER: { key: PermintaanStatus; barColor: string }[] = [
  { key: 'diajukan', barColor: '#64748b' },
  { key: 'diverifikasi', barColor: '#0284c7' },
  { key: 'disetujui', barColor: '#4f46e5' },
  { key: 'dikerjakan', barColor: '#d97706' },
  { key: 'selesai', barColor: '#059669' },
  { key: 'ditolak', barColor: '#dc2626' },
];

export const DashboardMobileScreen: React.FC<Props> = ({
  onNavigateToList,
  onSelectPermintaan,
  onOpenCreate,
  refreshTrigger,
}) => {
  const { user, apiBaseUrl } = useAuth();
  const [summary, setSummary] = useState<DashboardSummary | null>(null);
  const [recentItems, setRecentItems] = useState<PermintaanItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorMsg, setErrorMsg] = useState<string | null>(null);

  const loadSummary = useCallback(
    async (isPull = false) => {
      const startedAt = Date.now();
      if (isPull) setRefreshing(true);
      else setLoading(true);
      setErrorMsg(null);

      try {
        const [dashData, recentRes] = await Promise.all([
          apiService.getDashboard(),
          apiService.getPermintaanList({ page: 1, per_page: 4 }),
        ]);
        if (isPull) {
          const waitMs = Math.max(0, 450 - (Date.now() - startedAt));
          if (waitMs > 0) await new Promise((r) => setTimeout(r, waitMs));
        }
        setSummary(dashData);
        setRecentItems(recentRes.data || []);
      } catch (err: any) {
        setErrorMsg(err?.message || 'Gagal memuat ringkasan data dari server.');
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [apiBaseUrl]
  );

  useEffect(() => {
    loadSummary(false);
  }, [loadSummary, refreshTrigger]);

  if (loading && !refreshing) {
    return <AnimatedLogoLoader message="Menyiapkan ringkasan data..." />;
  }

  if (errorMsg || !summary) {
    return (
      <View style={styles.centerState}>
        <Text style={styles.errorTitle}>Ringkasan Belum Dapat Dimuat</Text>
        <Text style={styles.errorSub}>{errorMsg}</Text>
        <TouchableOpacity style={styles.primaryBtn} onPress={() => loadSummary(false)}>
          <Text style={styles.primaryBtnText}>Coba Lagi</Text>
        </TouchableOpacity>
      </View>
    );
  }

  const total = summary.total || 0;
  const antrean = (summary.per_status?.diajukan || 0) + (summary.per_status?.diverifikasi || 0);
  const diproses = (summary.per_status?.disetujui || 0) + (summary.per_status?.dikerjakan || 0);
  const selesai = summary.per_status?.selesai || 0;
  const ditolak = summary.per_status?.ditolak || 0;
  const rasioSelesai = total > 0 ? Math.round((selesai / total) * 100) : 0;

  const prioTinggi = summary.per_prioritas?.tinggi || 0;
  const prioSedang = summary.per_prioritas?.sedang || 0;
  const prioRendah = summary.per_prioritas?.rendah || 0;
  const totalPrio = prioTinggi + prioSedang + prioRendah;

  return (
    <View style={{ flex: 1 }}>
      <ScrollView
        style={styles.scroll}
        contentContainerStyle={styles.content}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={() => loadSummary(true)}
            colors={['#0284c7']}
          />
        }
      >
      {/* Sapaan & Konteks Peran */}
      <View style={styles.welcomeRow}>
        <View style={{ flex: 1 }}>
          <Text style={styles.welcomeTitle}>Ringkasan Permintaan</Text>
          <Text style={styles.welcomeSub}>
            {user?.peran === 'admin'
              ? 'Rekapitulasi seluruh perangkat daerah'
              : user?.peran === 'developer'
              ? `Penugasan aktif untuk ${user.nama}`
              : `Data pengajuan ${user?.perangkat_daerah || 'Perangkat Daerah'}`}
          </Text>
        </View>
        {user?.peran === 'operator' && (
          <TouchableOpacity style={styles.newReqBtn} onPress={onOpenCreate}>
            <Text style={styles.newReqBtnText}>+ Ajukan</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* Grid 2x2 Kartu KPI Utama */}
      <View style={styles.kpiGrid}>
        <TouchableOpacity
          style={styles.kpiCard}
          activeOpacity={0.75}
          onPress={() => onNavigateToList('')}
        >
          <Text style={styles.kpiLabel}>Total Usulan</Text>
          <Text style={styles.kpiValue}>{total}</Text>
          <Text style={styles.kpiFoot}>Semua permintaan</Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.kpiCard}
          activeOpacity={0.75}
          onPress={() => onNavigateToList('diajukan')}
        >
          <Text style={styles.kpiLabel}>Antrean Verifikasi</Text>
          <Text style={[styles.kpiValue, { color: '#0369a1' }]}>{antrean}</Text>
          <Text style={styles.kpiFoot}>
            {summary.per_status?.diajukan || 0} baru · {summary.per_status?.diverifikasi || 0} cek
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.kpiCard}
          activeOpacity={0.75}
          onPress={() => onNavigateToList('dikerjakan')}
        >
          <Text style={styles.kpiLabel}>Sedang Diproses</Text>
          <Text style={[styles.kpiValue, { color: '#b45309' }]}>{diproses}</Text>
          <Text style={styles.kpiFoot}>
            {summary.per_status?.dikerjakan || 0} dikerjakan · {prioTinggi} prio tinggi
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.kpiCard}
          activeOpacity={0.75}
          onPress={() => onNavigateToList('selesai')}
        >
          <View style={styles.kpiTopBetween}>
            <Text style={styles.kpiLabel}>Selesai</Text>
            <View style={styles.ratePill}>
              <Text style={styles.ratePillText}>{rasioSelesai}%</Text>
            </View>
          </View>
          <Text style={[styles.kpiValue, { color: '#047857' }]}>{selesai}</Text>
          <Text style={styles.kpiFoot}>{ditolak} usulan ditolak</Text>
        </TouchableOpacity>
      </View>

      {/* Grafik Batang Distribusi 6 Status (Ketuk baris untuk filter) */}
      <View style={styles.panel}>
        <View style={styles.panelHeader}>
          <View>
            <Text style={styles.panelTitle}>Sebaran Tahapan Status</Text>
            <Text style={styles.panelSub}>Ketuk salah satu status untuk membuka daftar</Text>
          </View>
        </View>

        {STATUS_ORDER.map(({ key, barColor }) => {
          const count = summary.per_status?.[key] || 0;
          const pct = total > 0 ? Math.round((count / total) * 100) : 0;
          const label = STATUS_THEMES[key].label;
          return (
            <TouchableOpacity
              key={key}
              style={styles.barRow}
              activeOpacity={0.7}
              onPress={() => onNavigateToList(key)}
            >
              <View style={styles.barLabelRow}>
                <View style={styles.barLabelLeft}>
                  <View style={[styles.colorDot, { backgroundColor: barColor }]} />
                  <Text style={styles.barName}>{label}</Text>
                </View>
                <Text style={styles.barCount}>
                  {count} <Text style={styles.barPct}>({pct}%)</Text>
                </Text>
              </View>
              <View style={styles.barTrack}>
                <View
                  style={[
                    styles.barFill,
                    { width: `${Math.max(count > 0 ? 4 : 0, pct)}%`, backgroundColor: barColor },
                  ]}
                />
              </View>
            </TouchableOpacity>
          );
        })}
      </View>

      {/* Visualisasi Komposisi Prioritas */}
      <View style={styles.panel}>
        <Text style={styles.panelTitle}>Tingkat Prioritas Penugasan</Text>
        <Text style={[styles.panelSub, { marginBottom: 12 }]}>
          Perbandingan urgensi permintaan yang telah disetujui
        </Text>

        {/* Segmented Horizontal Bar */}
        <View style={styles.segmentedTrack}>
          {totalPrio > 0 ? (
            <>
              {prioTinggi > 0 && (
                <View style={{ flex: prioTinggi, backgroundColor: '#dc2626' }} />
              )}
              {prioSedang > 0 && (
                <View style={{ flex: prioSedang, backgroundColor: '#d97706' }} />
              )}
              {prioRendah > 0 && (
                <View style={{ flex: prioRendah, backgroundColor: '#64748b' }} />
              )}
            </>
          ) : (
            <View style={{ flex: 1, backgroundColor: '#e4e4e7' }} />
          )}
        </View>

        <View style={styles.prioLegendRow}>
          <View style={styles.prioLegendItem}>
            <View style={[styles.colorDot, { backgroundColor: '#dc2626' }]} />
            <Text style={styles.prioLegendText}>Tinggi ({prioTinggi})</Text>
          </View>
          <View style={styles.prioLegendItem}>
            <View style={[styles.colorDot, { backgroundColor: '#d97706' }]} />
            <Text style={styles.prioLegendText}>Sedang ({prioSedang})</Text>
          </View>
          <View style={styles.prioLegendItem}>
            <View style={[styles.colorDot, { backgroundColor: '#64748b' }]} />
            <Text style={styles.prioLegendText}>Rendah ({prioRendah})</Text>
          </View>
        </View>
      </View>

      {/* Pembaruan Permintaan Terkini */}
      <View style={styles.panel}>
        <View style={styles.panelHeaderRow}>
          <Text style={styles.panelTitle}>Pembaruan Terakhir</Text>
          <TouchableOpacity onPress={() => onNavigateToList('')}>
            <Text style={styles.linkText}>Lihat semua →</Text>
          </TouchableOpacity>
        </View>

        {recentItems.length === 0 ? (
          <Text style={styles.mutedCaption}>Belum ada permintaan tercatat.</Text>
        ) : (
          recentItems.map((item, idx) => (
            <TouchableOpacity
              key={item.id}
              style={[
                styles.recentRow,
                idx < recentItems.length - 1 && styles.recentRowBorder,
              ]}
              onPress={() => onSelectPermintaan(item.id)}
            >
              <View style={{ flex: 1, paddingRight: 10 }}>
                <Text style={styles.recentNomor}>{item.nomor}</Text>
                <Text style={styles.recentJudul} numberOfLines={1}>
                  {item.judul}
                </Text>
                <Text style={styles.recentMeta} numberOfLines={1}>
                  {item.perangkat_daerah || '-'} ·{' '}
                  {item.jenis_label || JENIS_LABELS[item.jenis] || item.jenis}
                </Text>
              </View>
              <StatusBadge status={item.status} />
            </TouchableOpacity>
          ))
        )}
      </View>
      </ScrollView>
      {refreshing && (
        <AnimatedLogoLoader overlay message="Menyegarkan ringkasan..." />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  scroll: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  content: {
    padding: 16,
    paddingBottom: 28,
  },
  centerState: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 24,
    backgroundColor: '#fafafa',
  },
  mutedCaption: {
    marginTop: 10,
    fontSize: 13,
    color: '#71717a',
  },
  errorTitle: {
    fontSize: 15.5,
    fontWeight: '700',
    color: '#18181b',
    marginBottom: 6,
  },
  errorSub: {
    fontSize: 13,
    color: '#71717a',
    textAlign: 'center',
    marginBottom: 16,
    lineHeight: 19,
  },
  primaryBtn: {
    backgroundColor: '#18181b',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 9,
  },
  primaryBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 13,
  },
  welcomeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: 14,
    gap: 10,
  },
  welcomeTitle: {
    fontSize: 18,
    fontWeight: '700',
    color: '#18181b',
    letterSpacing: -0.3,
  },
  welcomeSub: {
    fontSize: 12.5,
    color: '#71717a',
    marginTop: 2,
  },
  newReqBtn: {
    backgroundColor: '#18181b',
    paddingHorizontal: 13,
    paddingVertical: 8.5,
    borderRadius: 9,
  },
  newReqBtnText: {
    color: '#ffffff',
    fontSize: 12.5,
    fontWeight: '600',
  },
  kpiGrid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
    rowGap: 10,
    marginBottom: 14,
  },
  kpiCard: {
    width: '48.6%',
    backgroundColor: '#ffffff',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    padding: 14,
  },
  kpiTopBetween: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  kpiLabel: {
    fontSize: 12,
    color: '#71717a',
    fontWeight: '500',
  },
  kpiValue: {
    fontSize: 24,
    fontWeight: '700',
    color: '#18181b',
    marginTop: 6,
    letterSpacing: -0.5,
  },
  kpiFoot: {
    fontSize: 11,
    color: '#71717a',
    marginTop: 6,
  },
  ratePill: {
    backgroundColor: '#ecfdf5',
    paddingHorizontal: 7,
    paddingVertical: 2,
    borderRadius: 999,
  },
  ratePillText: {
    fontSize: 10.5,
    fontWeight: '700',
    color: '#047857',
  },
  panel: {
    backgroundColor: '#ffffff',
    borderRadius: 12,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    padding: 16,
    marginBottom: 14,
  },
  panelHeader: {
    marginBottom: 14,
  },
  panelHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 10,
  },
  panelTitle: {
    fontSize: 14.5,
    fontWeight: '700',
    color: '#18181b',
  },
  panelSub: {
    fontSize: 11.5,
    color: '#71717a',
    marginTop: 2,
  },
  linkText: {
    fontSize: 12,
    color: '#52525b',
    fontWeight: '600',
  },
  barRow: {
    marginBottom: 11,
  },
  barLabelRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 5,
  },
  barLabelLeft: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 7,
  },
  colorDot: {
    width: 8,
    height: 8,
    borderRadius: 2.5,
  },
  barName: {
    fontSize: 12.5,
    color: '#27272a',
    fontWeight: '500',
  },
  barCount: {
    fontSize: 12.5,
    fontWeight: '700',
    color: '#18181b',
  },
  barPct: {
    fontWeight: '400',
    color: '#71717a',
    fontSize: 11.5,
  },
  barTrack: {
    height: 7,
    backgroundColor: '#f4f4f5',
    borderRadius: 999,
    overflow: 'hidden',
  },
  barFill: {
    height: '100%',
    borderRadius: 999,
  },
  segmentedTrack: {
    height: 10,
    borderRadius: 999,
    overflow: 'hidden',
    flexDirection: 'row',
    backgroundColor: '#f4f4f5',
    marginBottom: 12,
  },
  prioLegendRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    flexWrap: 'wrap',
    gap: 8,
  },
  prioLegendItem: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
  },
  prioLegendText: {
    fontSize: 12,
    color: '#3f3f46',
    fontWeight: '500',
  },
  recentRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: 10,
  },
  recentRowBorder: {
    borderBottomWidth: 1,
    borderBottomColor: '#f4f4f5',
  },
  recentNomor: {
    fontSize: 11,
    fontWeight: '600',
    color: '#71717a',
    marginBottom: 2,
  },
  recentJudul: {
    fontSize: 13.5,
    fontWeight: '600',
    color: '#18181b',
  },
  recentMeta: {
    fontSize: 11.5,
    color: '#71717a',
    marginTop: 2,
  },
});
