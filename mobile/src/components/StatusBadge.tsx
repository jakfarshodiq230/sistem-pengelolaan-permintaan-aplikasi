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
      <Text style={[styles.badgeText, { color: theme.text }]}>{theme.label}</Text>
    </View>
  );
};

export const PrioritasBadge: React.FC<{ prioritas: PermintaanPrioritas }> = ({ prioritas }) => {
  if (!prioritas) {
    return null;
  }
  const theme = PRIORITAS_THEMES[prioritas];
  if (!theme) return null;

  return (
    <View style={[styles.prioBadge, { backgroundColor: theme.bg }]}>
      <Text style={[styles.prioText, { color: theme.text }]}>{theme.label}</Text>
    </View>
  );
};

const styles = StyleSheet.create({
  badge: {
    paddingHorizontal: 10,
    paddingVertical: 4,
    borderRadius: 999,
    borderWidth: 1,
    alignSelf: 'flex-start',
  },
  badgeText: {
    fontSize: 11.5,
    fontWeight: '700',
  },
  prioBadge: {
    paddingHorizontal: 8,
    paddingVertical: 3,
    borderRadius: 6,
    alignSelf: 'flex-start',
  },
  prioText: {
    fontSize: 11,
    fontWeight: '600',
  },
});
