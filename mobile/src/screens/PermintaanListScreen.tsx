import React, { useCallback, useEffect, useState } from 'react';
import {
  ActivityIndicator,
  Alert,
  FlatList,
  Image,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { ApiSettingsModal } from '../components/ApiSettingsModal';
import { PrioritasBadge, StatusBadge } from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import {
  DashboardSummary,
  JENIS_LABELS,
  PermintaanItem,
  PermintaanStatus,
} from '../models/types';
import { ApiError, apiService } from '../services/apiService';
import { CreatePermintaanModal } from './CreatePermintaanModal';

interface Props {
  onSelectPermintaan: (id: number) => void;
  refreshTrigger: number;
}

const FILTER_TABS: { key: PermintaanStatus | ''; label: string }[] = [
  { key: '', label: 'Semua' },
  { key: 'diajukan', label: 'Diajukan' },
  { key: 'diverifikasi', label: 'Diverifikasi' },
  { key: 'disetujui', label: 'Disetujui' },
  { key: 'dikerjakan', label: 'Dikerjakan' },
  { key: 'selesai', label: 'Selesai' },
  { key: 'ditolak', label: 'Ditolak' },
];

export const PermintaanListScreen: React.FC<Props> = ({
  onSelectPermintaan,
  refreshTrigger,
}) => {
  const { user, logout, apiBaseUrl } = useAuth();
  const [items, setItems] = useState<PermintaanItem[]>([]);
  const [summary, setSummary] = useState<DashboardSummary | null>(null);
  const [statusFilter, setStatusFilter] = useState<PermintaanStatus | ''>('');
  const [searchQuery, setSearchQuery] = useState('');
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [errorState, setErrorState] = useState<{
    message: string;
    isNetwork: boolean;
  } | null>(null);
  const [settingsOpen, setSettingsOpen] = useState(false);
  const [createOpen, setCreateOpen] = useState(false);

  const fetchData = useCallback(
    async (isPullRefresh = false) => {
      if (isPullRefresh) {
        setRefreshing(true);
      } else {
        setLoading(true);
      }
      setErrorState(null);

      try {
        const [listRes, dashRes] = await Promise.all([
          apiService.getPermintaanList({
            status: statusFilter,
            search: searchQuery,
            page: 1,
            per_page: 50,
          }),
          apiService.getDashboard().catch(() => null),
        ]);

        setItems(listRes.data || []);
        if (dashRes) {
          setSummary(dashRes);
        }
      } catch (err: unknown) {
        const isNet = err instanceof ApiError ? err.isNetworkError : true;
        const msg =
          err instanceof Error
            ? err.message
            : 'Terjadi kesalahan jaringan saat mengambil daftar permintaan.';
        setErrorState({ message: msg, isNetwork: isNet });
      } finally {
        setLoading(false);
        setRefreshing(false);
      }
    },
    [statusFilter, searchQuery, apiBaseUrl]
  );

  useEffect(() => {
    fetchData(false);
  }, [fetchData, refreshTrigger]);

  const confirmLogout = () => {
    Alert.alert('Keluar Sistem', 'Apakah Anda yakin ingin keluar dan mencabut sesi token?', [
      { text: 'Batal', style: 'cancel' },
      {
        text: 'Keluar',
        style: 'destructive',
        onPress: () => logout(),
      },
    ]);
  };

  const renderItem = ({ item }: { item: PermintaanItem }) => (
    <TouchableOpacity
      style={styles.card}
      activeOpacity={0.75}
      onPress={() => onSelectPermintaan(item.id)}
    >
      <View style={styles.cardTopRow}>
        <Text style={styles.nomor}>{item.nomor}</Text>
        <StatusBadge status={item.status} />
      </View>

      <Text style={styles.judul} numberOfLines={2}>
        {item.judul}
      </Text>

      <Text style={styles.opdText}>
        {item.perangkat_daerah || '-'} •{' '}
        {item.jenis_label || JENIS_LABELS[item.jenis] || item.jenis}
      </Text>

      <View style={styles.cardBottomRow}>
        <PrioritasBadge prioritas={item.prioritas} />
        <Text style={styles.dateText}>
          Target: {item.target_tanggal || '-'}
        </Text>
      </View>
    </TouchableOpacity>
  );

  return (
    <View style={styles.container}>
      {/* Header Utama */}
      <View style={styles.header}>
        <View style={styles.headerBrandBox}>
          <Image
            source={require('../../assets/logo-mark.png')}
            style={styles.headerLogo}
            resizeMode="contain"
          />
        </View>
        <View style={{ flex: 1 }}>
          <Text style={styles.greeting} numberOfLines={1}>
            {user?.nama || 'Pengguna'}
          </Text>
          <Text style={styles.roleInfo} numberOfLines={1}>
            {user?.peran_label}
            {user?.perangkat_daerah ? ` • ${user.perangkat_daerah}` : ''}
          </Text>
        </View>

        <View style={styles.headerActions}>
          <TouchableOpacity
            style={styles.iconBtn}
            onPress={() => setSettingsOpen(true)}
          >
            <Text style={styles.iconBtnText}>Server</Text>
          </TouchableOpacity>
          <TouchableOpacity style={styles.logoutBtn} onPress={confirmLogout}>
            <Text style={styles.logoutBtnText}>Keluar</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Ringkasan Cepat Ponsel (Skenario Kepala Bidang / Operator / Developer) */}
      {summary && (
        <View style={styles.summaryStrip}>
          <View style={styles.summaryCell}>
            <Text style={styles.summaryNum}>{summary.total}</Text>
            <Text style={styles.summaryLbl}>Total</Text>
          </View>
          <View style={styles.summaryCell}>
            <Text style={[styles.summaryNum, { color: '#0369a1' }]}>
              {(summary.per_status?.diajukan || 0) + (summary.per_status?.diverifikasi || 0)}
            </Text>
            <Text style={styles.summaryLbl}>Antrean</Text>
          </View>
          <View style={styles.summaryCell}>
            <Text style={[styles.summaryNum, { color: '#b45309' }]}>
              {(summary.per_status?.disetujui || 0) + (summary.per_status?.dikerjakan || 0)}
            </Text>
            <Text style={styles.summaryLbl}>Proses</Text>
          </View>
          <View style={styles.summaryCell}>
            <Text style={[styles.summaryNum, { color: '#15803d' }]}>
              {summary.per_status?.selesai || 0}
            </Text>
            <Text style={styles.summaryLbl}>Selesai</Text>
          </View>
        </View>
      )}

      {/* Pencarian & Tombol Ajukan (Operator) */}
      <View style={styles.searchBarRow}>
        <TextInput
          value={searchQuery}
          onChangeText={setSearchQuery}
          placeholder="Cari nomor atau judul permintaan..."
          placeholderTextColor="#94a3b8"
          returnKeyType="search"
          onSubmitEditing={() => fetchData(false)}
          style={styles.searchInput}
        />
        {user?.peran === 'operator' && (
          <TouchableOpacity
            style={styles.addBtn}
            onPress={() => setCreateOpen(true)}
          >
            <Text style={styles.addBtnText}>+ Ajukan</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* Filter Tab Status */}
      <View style={styles.filterWrapper}>
        <ScrollView
          horizontal
          showsHorizontalScrollIndicator={false}
          contentContainerStyle={styles.filterScroll}
        >
          {FILTER_TABS.map((tab) => {
            const active = statusFilter === tab.key;
            return (
              <TouchableOpacity
                key={tab.label}
                style={[styles.filterChip, active && styles.filterChipActive]}
                onPress={() => setStatusFilter(tab.key)}
              >
                <Text style={[styles.filterText, active && styles.filterTextActive]}>
                  {tab.label}
                </Text>
              </TouchableOpacity>
            );
          })}
        </ScrollView>
      </View>

      {/* Konten Utama: Loading / Galat Jaringan / Data Kosong / Daftar Permintaan */}
      {loading && !refreshing ? (
        <View style={styles.stateContainer}>
          <ActivityIndicator size="large" color="#0f2942" />
          <Text style={styles.stateSub}>Memuat daftar permintaan...</Text>
        </View>
      ) : errorState ? (
        <View style={styles.stateContainer}>
          <View style={styles.errorCircle}>
            <Text style={styles.errorIcon}>!</Text>
          </View>
          <Text style={styles.stateTitle}>
            {errorState.isNetwork ? 'Galat Koneksi Jaringan' : 'Gagal Memuat Data'}
          </Text>
          <Text style={styles.stateSub}>{errorState.message}</Text>
          <View style={styles.errorBtnRow}>
            <TouchableOpacity
              style={styles.retryPrimaryBtn}
              onPress={() => fetchData(false)}
            >
              <Text style={styles.retryPrimaryText}>Muat Ulang</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.retrySecondaryBtn}
              onPress={() => setSettingsOpen(true)}
            >
              <Text style={styles.retrySecondaryText}>Atur Server API</Text>
            </TouchableOpacity>
          </View>
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(item) => String(item.id)}
          renderItem={renderItem}
          contentContainerStyle={
            items.length === 0 ? styles.emptyListContent : styles.listContent
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => fetchData(true)}
              colors={['#0f2942', '#0d9488']}
            />
          }
          ListEmptyComponent={
            <View style={styles.stateContainer}>
              <Text style={styles.stateTitle}>Tidak Ada Data Permintaan</Text>
              <Text style={styles.stateSub}>
                Belum ditemukan permintaan aplikasi untuk filter yang dipilih. Tarik layar ke bawah untuk memuat ulang.
              </Text>
            </View>
          }
        />
      )}

      <ApiSettingsModal visible={settingsOpen} onClose={() => setSettingsOpen(false)} />
      <CreatePermintaanModal
        visible={createOpen}
        onClose={() => setCreateOpen(false)}
        onCreated={() => fetchData(false)}
      />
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
    gap: 10,
  },
  headerBrandBox: {
    width: 36,
    height: 36,
    borderRadius: 9,
    backgroundColor: '#ffffff',
    alignItems: 'center',
    justifyContent: 'center',
    padding: 4,
  },
  headerLogo: {
    width: '100%',
    height: '100%',
  },
  greeting: {
    color: '#ffffff',
    fontSize: 16,
    fontWeight: '700',
  },
  roleInfo: {
    color: '#94a3b8',
    fontSize: 12,
    marginTop: 2,
  },
  headerActions: {
    flexDirection: 'row',
    gap: 8,
  },
  iconBtn: {
    backgroundColor: 'rgba(255,255,255,0.14)',
    paddingHorizontal: 10,
    paddingVertical: 7,
    borderRadius: 8,
  },
  iconBtnText: {
    color: '#e2e8f0',
    fontSize: 12,
    fontWeight: '600',
  },
  logoutBtn: {
    backgroundColor: '#dc2626',
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: 8,
  },
  logoutBtnText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '700',
  },
  summaryStrip: {
    flexDirection: 'row',
    backgroundColor: '#ffffff',
    paddingVertical: 10,
    paddingHorizontal: 12,
    borderBottomWidth: 1,
    borderBottomColor: '#e2e8f0',
  },
  summaryCell: {
    flex: 1,
    alignItems: 'center',
  },
  summaryNum: {
    fontSize: 18,
    fontWeight: '800',
    color: '#0f172a',
  },
  summaryLbl: {
    fontSize: 11,
    color: '#64748b',
    fontWeight: '600',
  },
  searchBarRow: {
    flexDirection: 'row',
    paddingHorizontal: 14,
    paddingTop: 12,
    gap: 8,
  },
  searchInput: {
    flex: 1,
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#cbd5e1',
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 9,
    fontSize: 13.5,
    color: '#0f172a',
  },
  addBtn: {
    backgroundColor: '#0d9488',
    borderRadius: 10,
    paddingHorizontal: 14,
    justifyContent: 'center',
  },
  addBtnText: {
    color: '#ffffff',
    fontWeight: '700',
    fontSize: 13,
  },
  filterWrapper: {
    paddingVertical: 10,
  },
  filterScroll: {
    paddingHorizontal: 14,
    gap: 8,
  },
  filterChip: {
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#cbd5e1',
    paddingHorizontal: 13,
    paddingVertical: 6,
    borderRadius: 999,
  },
  filterChipActive: {
    backgroundColor: '#0f2942',
    borderColor: '#0f2942',
  },
  filterText: {
    fontSize: 12.5,
    fontWeight: '600',
    color: '#475569',
  },
  filterTextActive: {
    color: '#ffffff',
  },
  listContent: {
    paddingHorizontal: 14,
    paddingBottom: 24,
  },
  emptyListContent: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 14,
    padding: 14,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#e2e8f0',
  },
  cardTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  nomor: {
    fontSize: 12,
    fontWeight: '700',
    color: '#0f2942',
    backgroundColor: '#e2e8f0',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
  },
  judul: {
    fontSize: 15,
    fontWeight: '700',
    color: '#0f172a',
    marginBottom: 5,
    lineHeight: 21,
  },
  opdText: {
    fontSize: 12.5,
    color: '#64748b',
    marginBottom: 10,
  },
  cardBottomRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  dateText: {
    fontSize: 11.5,
    color: '#475569',
    fontWeight: '500',
  },
  stateContainer: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 26,
  },
  errorCircle: {
    width: 48,
    height: 48,
    borderRadius: 24,
    backgroundColor: '#fee2e2',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  errorIcon: {
    color: '#dc2626',
    fontSize: 22,
    fontWeight: '800',
  },
  stateTitle: {
    fontSize: 16,
    fontWeight: '700',
    color: '#0f172a',
    marginBottom: 6,
    textAlign: 'center',
  },
  stateSub: {
    fontSize: 13,
    color: '#64748b',
    textAlign: 'center',
    lineHeight: 19,
  },
  errorBtnRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 18,
  },
  retryPrimaryBtn: {
    backgroundColor: '#0f2942',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 10,
  },
  retryPrimaryText: {
    color: '#ffffff',
    fontWeight: '700',
    fontSize: 13,
  },
  retrySecondaryBtn: {
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#cbd5e1',
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 10,
  },
  retrySecondaryText: {
    color: '#334155',
    fontWeight: '600',
    fontSize: 13,
  },
});
