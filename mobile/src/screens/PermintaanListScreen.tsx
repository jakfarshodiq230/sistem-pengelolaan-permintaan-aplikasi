import { Ionicons } from '@expo/vector-icons';
import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  ActivityIndicator,
  FlatList,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  TouchableOpacity,
  View,
} from 'react-native';
import { AnimatedLogoLoader } from '../components/AnimatedLogoLoader';
import {
  PrioritasBadge,
  StatusBadge,
  StatusProgressBar,
} from '../components/StatusBadge';
import { useAuth } from '../context/AuthContext';
import {
  JENIS_LABELS,
  PermintaanItem,
  PermintaanStatus,
} from '../models/types';
import { ApiError, apiService } from '../services/apiService';

interface Props {
  initialStatusFilter: PermintaanStatus | '';
  onSelectPermintaan: (id: number) => void;
  onOpenCreate: () => void;
  onOpenServerSettings: () => void;
  refreshTrigger: number;
}

const PER_PAGE = 10;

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
  initialStatusFilter,
  onSelectPermintaan,
  onOpenCreate,
  onOpenServerSettings,
  refreshTrigger,
}) => {
  const { user, apiBaseUrl } = useAuth();
  const [items, setItems] = useState<PermintaanItem[]>([]);
  const [totalCount, setTotalCount] = useState<number>(0);
  const [currentPage, setCurrentPage] = useState<number>(1);
  const [lastPage, setLastPage] = useState<number>(1);

  const [statusFilter, setStatusFilter] = useState<PermintaanStatus | ''>(
    initialStatusFilter
  );
  const [searchInput, setSearchInput] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const loadingMoreRef = useRef(false);

  const [errorState, setErrorState] = useState<{
    message: string;
    isNetwork: boolean;
  } | null>(null);

  useEffect(() => {
    setStatusFilter(initialStatusFilter);
  }, [initialStatusFilter]);

  // Debounce input pencarian 350ms agar tidak membebani server setiap ketikan huruf
  useEffect(() => {
    const timer = setTimeout(() => {
      setDebouncedSearch(searchInput.trim());
    }, 350);
    return () => clearTimeout(timer);
  }, [searchInput]);

  const fetchPage = useCallback(
    async (pageToLoad: number, mode: 'initial' | 'refresh' | 'more') => {
      const startedAt = Date.now();
      if (mode === 'more') {
        if (loadingMoreRef.current) return;
        loadingMoreRef.current = true;
        setLoadingMore(true);
      } else if (mode === 'refresh') {
        setRefreshing(true);
        setErrorState(null);
      } else {
        setLoading(true);
        setErrorState(null);
      }

      try {
        const res = await apiService.getPermintaanList({
          status: statusFilter,
          search: debouncedSearch,
          page: pageToLoad,
          per_page: PER_PAGE,
        });

        if (mode === 'refresh') {
          const waitMs = Math.max(0, 450 - (Date.now() - startedAt));
          if (waitMs > 0) await new Promise((r) => setTimeout(r, waitMs));
        }

        const incoming = res.data || [];
        const meta = res.meta;
        const resolvedPage = meta?.page ?? pageToLoad;
        const resolvedTotal = meta?.total ?? incoming.length;
        const resolvedLastPage =
          meta?.last_page ?? Math.max(1, Math.ceil(resolvedTotal / PER_PAGE));

        if (mode === 'more') {
          setItems((prev) => {
            const existingIds = new Set(prev.map((p) => p.id));
            const uniqueNext = incoming.filter((p) => !existingIds.has(p.id));
            return [...prev, ...uniqueNext];
          });
        } else {
          setItems(incoming);
        }

        setCurrentPage(resolvedPage);
        setLastPage(resolvedLastPage);
        setTotalCount(resolvedTotal);
      } catch (err: unknown) {
        if (mode !== 'more') {
          const isNet = err instanceof ApiError ? err.isNetworkError : true;
          const msg =
            err instanceof Error
              ? err.message
              : 'Terjadi kesalahan jaringan saat mengambil daftar permintaan.';
          setErrorState({ message: msg, isNetwork: isNet });
        }
      } finally {
        if (mode === 'more') {
          loadingMoreRef.current = false;
          setLoadingMore(false);
        } else if (mode === 'refresh') {
          setRefreshing(false);
        } else {
          setLoading(false);
        }
      }
    },
    [statusFilter, debouncedSearch, apiBaseUrl]
  );

  // Muat halaman 1 setiap kali filter/pencarian/server berubah
  useEffect(() => {
    fetchPage(1, 'initial');
  }, [fetchPage, refreshTrigger]);

  // Infinite scroll: muat halaman berikutnya saat pengguna menggulir ke bawah
  const handleLoadMore = () => {
    if (loading || refreshing || loadingMoreRef.current) {
      return;
    }
    if (currentPage < lastPage) {
      fetchPage(currentPage + 1, 'more');
    }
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

      <Text style={styles.opdText} numberOfLines={1}>
        {item.perangkat_daerah || '-'} ·{' '}
        {item.jenis_label || JENIS_LABELS[item.jenis] || item.jenis}
      </Text>

      <StatusProgressBar status={item.status} />

      <View style={styles.cardFooter}>
        <PrioritasBadge prioritas={item.prioritas} />
        <Text style={styles.dateText}>Target {item.target_tanggal || '-'}</Text>
      </View>
    </TouchableOpacity>
  );

  return (
    <View style={styles.container}>
      {/* Bar Pencarian (Debounced) & Tombol Ajukan */}
      <View style={styles.topControls}>
        <View style={styles.searchBox}>
          <Ionicons
            name="search-outline"
            size={16}
            color="#71717a"
            style={{ marginRight: 6 }}
          />
          <TextInput
            value={searchInput}
            onChangeText={setSearchInput}
            placeholder="Cari nomor atau judul..."
            placeholderTextColor="#a1a1aa"
            returnKeyType="search"
            onSubmitEditing={() => setDebouncedSearch(searchInput.trim())}
            style={styles.searchInput}
          />
          {searchInput.length > 0 && (
            <TouchableOpacity
              onPress={() => {
                setSearchInput('');
                setDebouncedSearch('');
              }}
              style={styles.clearBtn}
            >
              <Text style={styles.clearText}>✕</Text>
            </TouchableOpacity>
          )}
        </View>

        {user?.peran === 'operator' && (
          <TouchableOpacity style={styles.addBtn} onPress={onOpenCreate}>
            <Text style={styles.addBtnText}>+ Ajukan</Text>
          </TouchableOpacity>
        )}
      </View>

      {/* Filter Status Horizontal */}
      <View style={styles.filterContainer}>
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

      {/* Keterangan Paginasi Bertahap */}
      {!loading && !errorState && (
        <View style={styles.countBar}>
          <Text style={styles.countText}>
            Dimuat {items.length} dari {totalCount} permintaan (Hal. {currentPage}/{lastPage})
          </Text>
          {(statusFilter !== '' || searchInput !== '') && (
            <TouchableOpacity
              onPress={() => {
                setStatusFilter('');
                setSearchInput('');
                setDebouncedSearch('');
              }}
            >
              <Text style={styles.resetFilterLink}>Reset filter</Text>
            </TouchableOpacity>
          )}
        </View>
      )}

      {/* Konten: Loading / Galat Jaringan / Kosong / Daftar Infinite Scroll */}
      {loading && !refreshing ? (
        <AnimatedLogoLoader message="Memuat data permintaan..." />
      ) : errorState ? (
        <View style={styles.stateContainer}>
          <View style={styles.errorCircle}>
            <Text style={styles.errorIcon}>!</Text>
          </View>
          <Text style={styles.stateTitle}>
            {errorState.isNetwork ? 'Tidak Dapat Terhubung' : 'Gagal Memuat Data'}
          </Text>
          <Text style={styles.stateSub}>{errorState.message}</Text>
          <View style={styles.errorBtnRow}>
            <TouchableOpacity
              style={styles.retryPrimaryBtn}
              onPress={() => fetchPage(1, 'initial')}
            >
              <Text style={styles.retryPrimaryText}>Muat Ulang</Text>
            </TouchableOpacity>
            <TouchableOpacity
              style={styles.retrySecondaryBtn}
              onPress={onOpenServerSettings}
            >
              <Text style={styles.retrySecondaryText}>Atur Server</Text>
            </TouchableOpacity>
          </View>
        </View>
      ) : (
        <FlatList
          data={items}
          keyExtractor={(item) => String(item.id)}
          renderItem={renderItem}
          onEndReached={handleLoadMore}
          onEndReachedThreshold={0.3}
          contentContainerStyle={
            items.length === 0 ? styles.emptyListContent : styles.listContent
          }
          refreshControl={
            <RefreshControl
              refreshing={refreshing}
              onRefresh={() => fetchPage(1, 'refresh')}
              colors={['#0284c7']}
            />
          }
          ListFooterComponent={
            items.length > 0 ? (
              <View style={styles.footerLoader}>
                {loadingMore ? (
                  <View style={styles.footerLoadingRow}>
                    <ActivityIndicator size="small" color="#18181b" />
                    <Text style={styles.footerText}>Memuat data berikutnya...</Text>
                  </View>
                ) : currentPage >= lastPage ? (
                  <Text style={styles.footerEndText}>
                    Seluruh {totalCount} permintaan telah ditampilkan
                  </Text>
                ) : null}
              </View>
            ) : undefined
          }
          ListEmptyComponent={
            <View style={styles.stateContainer}>
              <Text style={styles.stateTitle}>Data Tidak Ditemukan</Text>
              <Text style={styles.stateSub}>
                Tidak ada permintaan untuk filter saat ini. Tarik layar ke bawah untuk menyegarkan.
              </Text>
            </View>
          }
        />
      )}
      {refreshing && (
        <AnimatedLogoLoader overlay message="Menyegarkan daftar permintaan..." />
      )}
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  topControls: {
    flexDirection: 'row',
    paddingHorizontal: 16,
    paddingTop: 12,
    gap: 8,
  },
  searchBox: {
    flex: 1,
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#d4d4d8',
    borderRadius: 10,
    paddingHorizontal: 12,
  },
  searchInput: {
    flex: 1,
    paddingVertical: 9,
    fontSize: 13.5,
    color: '#18181b',
  },
  clearBtn: {
    paddingLeft: 8,
    paddingVertical: 4,
  },
  clearText: {
    fontSize: 13,
    color: '#71717a',
  },
  addBtn: {
    backgroundColor: '#18181b',
    borderRadius: 10,
    paddingHorizontal: 14,
    justifyContent: 'center',
  },
  addBtnText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 13,
  },
  filterContainer: {
    paddingTop: 10,
    paddingBottom: 6,
  },
  filterScroll: {
    paddingHorizontal: 16,
    gap: 7,
  },
  filterChip: {
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    paddingHorizontal: 12,
    paddingVertical: 6,
    borderRadius: 999,
  },
  filterChipActive: {
    backgroundColor: '#18181b',
    borderColor: '#18181b',
  },
  filterText: {
    fontSize: 12,
    fontWeight: '600',
    color: '#52525b',
  },
  filterTextActive: {
    color: '#ffffff',
  },
  countBar: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingHorizontal: 16,
    paddingVertical: 6,
  },
  countText: {
    fontSize: 11.5,
    color: '#71717a',
  },
  resetFilterLink: {
    fontSize: 11.5,
    color: '#18181b',
    fontWeight: '600',
  },
  listContent: {
    paddingHorizontal: 16,
    paddingTop: 4,
    paddingBottom: 24,
  },
  emptyListContent: {
    flexGrow: 1,
    justifyContent: 'center',
    padding: 20,
  },
  card: {
    backgroundColor: '#ffffff',
    borderRadius: 12,
    padding: 15,
    marginBottom: 10,
    borderWidth: 1,
    borderColor: '#e4e4e7',
  },
  cardTopRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 8,
  },
  nomor: {
    fontSize: 11.5,
    fontWeight: '600',
    color: '#3f3f46',
    backgroundColor: '#f4f4f5',
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
  },
  judul: {
    fontSize: 14.5,
    fontWeight: '700',
    color: '#18181b',
    lineHeight: 20,
    marginBottom: 4,
  },
  opdText: {
    fontSize: 12,
    color: '#71717a',
  },
  cardFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginTop: 12,
    paddingTop: 10,
    borderTopWidth: 1,
    borderTopColor: '#f4f4f5',
  },
  dateText: {
    fontSize: 11.5,
    color: '#71717a',
    fontWeight: '500',
  },
  footerLoader: {
    paddingVertical: 14,
    alignItems: 'center',
    justifyContent: 'center',
  },
  footerLoadingRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
  },
  footerText: {
    fontSize: 12,
    color: '#52525b',
    fontWeight: '500',
  },
  footerEndText: {
    fontSize: 11.5,
    color: '#a1a1aa',
  },
  stateContainer: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 26,
  },
  errorCircle: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: '#fef2f2',
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 12,
  },
  errorIcon: {
    color: '#dc2626',
    fontSize: 20,
    fontWeight: '800',
  },
  stateTitle: {
    fontSize: 15.5,
    fontWeight: '700',
    color: '#18181b',
    marginBottom: 6,
    textAlign: 'center',
  },
  stateSub: {
    fontSize: 12.5,
    color: '#71717a',
    textAlign: 'center',
    lineHeight: 18,
    marginTop: 6,
  },
  errorBtnRow: {
    flexDirection: 'row',
    gap: 10,
    marginTop: 18,
  },
  retryPrimaryBtn: {
    backgroundColor: '#18181b',
    paddingHorizontal: 18,
    paddingVertical: 10,
    borderRadius: 9,
  },
  retryPrimaryText: {
    color: '#ffffff',
    fontWeight: '600',
    fontSize: 13,
  },
  retrySecondaryBtn: {
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#d4d4d8',
    paddingHorizontal: 16,
    paddingVertical: 10,
    borderRadius: 9,
  },
  retrySecondaryText: {
    color: '#27272a',
    fontWeight: '600',
    fontSize: 13,
  },
});
