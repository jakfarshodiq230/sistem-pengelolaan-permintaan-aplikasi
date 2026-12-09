import React from 'react';
import { StyleSheet, Text, View } from 'react-native';
import {
  PRIORITAS_THEMES,
  PermintaanPrioritas,
  PermintaanStatus,
  STATUS_THEMES,
} from '../models/types';

export const StatusBadge: React.FC<{ status: PermintaanStatus }> = ({ status }) => {
  const theme = STATUS_THEMES[status] || STATUS_THEMES.diajukan;
  return (
    <View style={[styles.badge, { backgroundColor: theme.bg, borderColor: theme.border }]}>
      <View style={[styles.dot, { backgroundColor: theme.text }]} />
      <Text style={[styles.badgeText, { color: theme.text }]}>{theme.label}</Text>
    </View>
  );
};

export const PrioritasBadge: React.FC<{ prioritas: PermintaanPrioritas }> = ({ prioritas }) => {
  if (!prioritas) {
    return (
      <View style={styles.unsetBadge}>
        <Text style={styles.unsetText}>Prioritas belum diset</Text>
      </View>
    );
  }
  const theme = PRIORITAS_THEMES[prioritas];
  if (!theme) return null;

  return (
    <View style={[styles.prioBadge, { backgroundColor: theme.bg }]}>
      <View style={[styles.dot, { backgroundColor: theme.text }]} />
      <Text style={[styles.prioText, { color: theme.text }]}>{theme.label}</Text>
    </View>
  );
};

/**
 * Indikator progres visual 5 tahap agar posisi permintaan langsung terbaca sekilas.
 */
export const StatusProgressBar: React.FC<{ status: PermintaanStatus }> = ({ status }) => {
  if (status === 'ditolak') {
    return (
      <View style={styles.progressWrap}>
        <View style={[styles.progressTrack, { backgroundColor: '#fee2e2' }]}>
          <View style={[styles.progressFill, { width: '100%', backgroundColor: '#dc2626' }]} />
        </View>
        <Text style={[styles.progressCaption, { color: '#b91c1c' }]}>Pengajuan ditolak</Text>
      </View>
    );
  }

  const stageMap: Record<Exclude<PermintaanStatus, 'ditolak'>, { pct: number; step: string; color: string }> = {
    diajukan: { pct: 20, step: 'Tahap 1/5 · Menunggu verifikasi', color: '#64748b' },
    diverifikasi: { pct: 40, step: 'Tahap 2/5 · Lolos verifikasi awal', color: '#0284c7' },
    disetujui: { pct: 60, step: 'Tahap 3/5 · Disetujui & ditugaskan', color: '#4f46e5' },
    dikerjakan: { pct: 80, step: 'Tahap 4/5 · Sedang dikerjakan developer', color: '#d97706' },
    selesai: { pct: 100, step: 'Tahap 5/5 · Selesai diserahkan', color: '#059669' },
  };

  const info = stageMap[status] || stageMap.diajukan;

  return (
    <View style={styles.progressWrap}>
      <View style={styles.progressTrack}>
        <View
          style={[
            styles.progressFill,
            { width: `${info.pct}%`, backgroundColor: info.color },
          ]}
        />
      </View>
      <Text style={styles.progressCaption}>{info.step}</Text>
    </View>
  );
};

const styles = StyleSheet.create({
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 9,
    paddingVertical: 3.5,
    borderRadius: 999,
    borderWidth: 1,
    alignSelf: 'flex-start',
  },
  dot: {
    width: 5.5,
    height: 5.5,
    borderRadius: 3,
  },
  badgeText: {
    fontSize: 11.5,
    fontWeight: '600',
  },
  prioBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
    alignSelf: 'flex-start',
  },
  prioText: {
    fontSize: 11,
    fontWeight: '600',
  },
  unsetBadge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 999,
    backgroundColor: '#fafafa',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    alignSelf: 'flex-start',
  },
  unsetText: {
    fontSize: 10.5,
    color: '#a1a1aa',
    fontWeight: '500',
  },
  progressWrap: {
    marginTop: 10,
  },
  progressTrack: {
    height: 5,
    borderRadius: 999,
    backgroundColor: '#f1f5f9',
    overflow: 'hidden',
  },
  progressFill: {
    height: '100%',
    borderRadius: 999,
  },
  progressCaption: {
    fontSize: 11,
    color: '#71717a',
    marginTop: 4,
  },
});
