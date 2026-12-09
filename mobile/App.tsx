import { StatusBar } from 'expo-status-bar';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { AuthProvider, useAuth } from './src/context/AuthContext';
import { PermintaanStatus } from './src/models/types';
import { CreatePermintaanModal } from './src/screens/CreatePermintaanModal';
import { DashboardMobileScreen } from './src/screens/DashboardMobileScreen';
import { LoginScreen } from './src/screens/LoginScreen';
import { PermintaanDetailScreen } from './src/screens/PermintaanDetailScreen';
import { PermintaanListScreen } from './src/screens/PermintaanListScreen';
import { ProfileServerScreen } from './src/screens/ProfileServerScreen';

type ActiveTab = 'dashboard' | 'list' | 'profile';

const MainShell: React.FC = () => {
  const { user, token, isBootstrapping } = useAuth();
  const [activeTab, setActiveTab] = useState<ActiveTab>('dashboard');
  const [listFilter, setListFilter] = useState<PermintaanStatus | ''>('');
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [createOpen, setCreateOpen] = useState<boolean>(false);
  const [refreshCounter, setRefreshCounter] = useState<number>(0);

  if (isBootstrapping) {
    return (
      <View style={styles.splash}>
        <Image
          source={require('./assets/logo.png')}
          style={styles.splashLogo}
          resizeMode="contain"
        />
        <ActivityIndicator size="large" color="#18181b" />
        <Text style={styles.splashText}>Memuat SIPP Diskominfo...</Text>
      </View>
    );
  }

  if (!token) {
    return <LoginScreen />;
  }

  return (
    <View style={styles.shell}>
      {/* Topbar Minimalis Seragam dengan Web */}
      <View style={styles.topbar}>
        <Image
          source={require('./assets/logo-mark.png')}
          style={styles.brandIcon}
          resizeMode="contain"
        />
        <View style={{ flex: 1 }}>
          <Text style={styles.brandTitle} numberOfLines={1}>
            SIPP Aplikasi
          </Text>
          <Text style={styles.brandSub} numberOfLines={1}>
            {user?.peran_label}
            {user?.perangkat_daerah ? ` · ${user.perangkat_daerah}` : ''}
          </Text>
        </View>
        <TouchableOpacity
          style={styles.profilePill}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('profile');
          }}
        >
          <Text style={styles.profilePillText} numberOfLines={1}>
            {user?.username}
          </Text>
        </TouchableOpacity>
      </View>

      {/* Area Konten Utama */}
      <View style={{ flex: 1 }}>
        {selectedId !== null ? (
          <PermintaanDetailScreen
            permintaanId={selectedId}
            onBack={() => setSelectedId(null)}
            onUpdated={() => setRefreshCounter((c) => c + 1)}
          />
        ) : activeTab === 'dashboard' ? (
          <DashboardMobileScreen
            onNavigateToList={(st = '') => {
              setListFilter(st);
              setActiveTab('list');
            }}
            onSelectPermintaan={(id) => setSelectedId(id)}
            onOpenCreate={() => setCreateOpen(true)}
            refreshTrigger={refreshCounter}
          />
        ) : activeTab === 'list' ? (
          <PermintaanListScreen
            initialStatusFilter={listFilter}
            onSelectPermintaan={(id) => setSelectedId(id)}
            onOpenCreate={() => setCreateOpen(true)}
            onOpenServerSettings={() => setActiveTab('profile')}
            refreshTrigger={refreshCounter}
          />
        ) : (
          <ProfileServerScreen />
        )}
      </View>

      {/* Navigasi Bawah 3 Tab yang Mudah Dijangkau */}
      <View style={styles.bottomBar}>
        <TouchableOpacity
          style={styles.tabItem}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('dashboard');
          }}
        >
          <View
            style={[
              styles.tabIndicator,
              activeTab === 'dashboard' && selectedId === null && styles.tabIndicatorActive,
            ]}
          />
          <Text
            style={[
              styles.tabLabel,
              activeTab === 'dashboard' && selectedId === null && styles.tabLabelActive,
            ]}
          >
            Ringkasan
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.tabItem}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('list');
          }}
        >
          <View
            style={[
              styles.tabIndicator,
              (activeTab === 'list' || selectedId !== null) && styles.tabIndicatorActive,
            ]}
          />
          <Text
            style={[
              styles.tabLabel,
              (activeTab === 'list' || selectedId !== null) && styles.tabLabelActive,
            ]}
          >
            Permintaan
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.tabItem}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('profile');
          }}
        >
          <View
            style={[
              styles.tabIndicator,
              activeTab === 'profile' && selectedId === null && styles.tabIndicatorActive,
            ]}
          />
          <Text
            style={[
              styles.tabLabel,
              activeTab === 'profile' && selectedId === null && styles.tabLabelActive,
            ]}
          >
            Akun & Server
          </Text>
        </TouchableOpacity>
      </View>

      <CreatePermintaanModal
        visible={createOpen}
        onClose={() => setCreateOpen(false)}
        onCreated={() => {
          setRefreshCounter((c) => c + 1);
          setListFilter('');
          setActiveTab('list');
        }}
      />
    </View>
  );
};

export default function App() {
  return (
    <AuthProvider>
      <StatusBar style="dark" />
      <MainShell />
    </AuthProvider>
  );
}

const styles = StyleSheet.create({
  shell: {
    flex: 1,
    backgroundColor: '#fafafa',
  },
  topbar: {
    backgroundColor: '#ffffff',
    paddingTop: Platform.OS === 'android' ? 38 : 48,
    paddingBottom: 12,
    paddingHorizontal: 16,
    borderBottomWidth: 1,
    borderBottomColor: '#e4e4e7',
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },
  brandIcon: {
    width: 30,
    height: 30,
  },
  brandTitle: {
    fontSize: 15,
    fontWeight: '700',
    color: '#18181b',
    letterSpacing: -0.2,
  },
  brandSub: {
    fontSize: 11.5,
    color: '#71717a',
  },
  profilePill: {
    backgroundColor: '#f4f4f5',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    maxWidth: 120,
  },
  profilePillText: {
    fontSize: 11.5,
    fontWeight: '600',
    color: '#27272a',
  },
  bottomBar: {
    flexDirection: 'row',
    backgroundColor: '#ffffff',
    borderTopWidth: 1,
    borderTopColor: '#e4e4e7',
    paddingBottom: Platform.OS === 'ios' ? 20 : 10,
    paddingTop: 6,
  },
  tabItem: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: 4,
  },
  tabIndicator: {
    width: 24,
    height: 3,
    borderRadius: 2,
    backgroundColor: 'transparent',
    marginBottom: 5,
  },
  tabIndicatorActive: {
    backgroundColor: '#18181b',
  },
  tabLabel: {
    fontSize: 12,
    fontWeight: '500',
    color: '#71717a',
  },
  tabLabelActive: {
    color: '#18181b',
    fontWeight: '700',
  },
  splash: {
    flex: 1,
    backgroundColor: '#ffffff',
    alignItems: 'center',
    justifyContent: 'center',
  },
  splashLogo: {
    width: 110,
    height: 110,
    marginBottom: 16,
  },
  splashText: {
    marginTop: 12,
    color: '#52525b',
    fontSize: 13.5,
    fontWeight: '600',
  },
});
