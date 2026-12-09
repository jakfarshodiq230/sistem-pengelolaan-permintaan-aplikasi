import { Ionicons } from '@expo/vector-icons';
import { StatusBar } from 'expo-status-bar';
import React, { useEffect, useState } from 'react';
import {
  Image,
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { AnimatedLogoLoader } from './src/components/AnimatedLogoLoader';
import {
  SafeAreaProvider,
  useSafeAreaInsets,
} from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from './src/context/AuthContext';
import { FeedbackProvider } from './src/context/FeedbackContext';
import { PermintaanStatus } from './src/models/types';
import { CreatePermintaanModal } from './src/screens/CreatePermintaanModal';
import { DashboardMobileScreen } from './src/screens/DashboardMobileScreen';
import { LoginScreen } from './src/screens/LoginScreen';
import { PermintaanDetailScreen } from './src/screens/PermintaanDetailScreen';
import { PermintaanListScreen } from './src/screens/PermintaanListScreen';
import { ProfileServerScreen } from './src/screens/ProfileServerScreen';

type ActiveTab = 'dashboard' | 'list' | 'profile';

const MainShell: React.FC = () => {
  const insets = useSafeAreaInsets();
  const { user, token, isBootstrapping } = useAuth();
  const [activeTab, setActiveTab] = useState<ActiveTab>('dashboard');
  const [listFilter, setListFilter] = useState<PermintaanStatus | ''>('');
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [createOpen, setCreateOpen] = useState<boolean>(false);
  const [refreshCounter, setRefreshCounter] = useState<number>(0);

  // Pastikan setiap kali login baru / logout, halaman selalu mengarah ke tab Ringkasan
  useEffect(() => {
    setActiveTab('dashboard');
    setSelectedId(null);
    setListFilter('');
    setCreateOpen(false);
  }, [token]);

  if (isBootstrapping) {
    return <AnimatedLogoLoader message="Memuat SIPP Diskominfo..." />;
  }

  if (!token) {
    return <LoginScreen />;
  }

  const isDashActive = activeTab === 'dashboard' && selectedId === null;
  const isListActive = activeTab === 'list' || selectedId !== null;
  const isProfileActive = activeTab === 'profile' && selectedId === null;

  return (
    <View style={styles.shell}>
      {/* Topbar Minimalis (aman dari status bar / notch) */}
      <View
        style={[
          styles.topbar,
          { paddingTop: Math.max(insets.top, Platform.OS === 'android' ? 24 : 44) + 8 },
        ]}
      >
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
          <Ionicons name="person-circle-outline" size={15} color="#27272a" />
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

      {/* Navigasi Bawah Modern (aman dari tombol navigasi sistem Android / Home Indicator) */}
      <View
        style={[
          styles.bottomBar,
          { paddingBottom: Math.max(insets.bottom, 10) + 4 },
        ]}
      >
        <TouchableOpacity
          style={styles.tabItem}
          activeOpacity={0.75}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('dashboard');
          }}
        >
          <View style={[styles.iconPill, isDashActive && styles.iconPillActive]}>
            <Ionicons
              name={isDashActive ? 'grid' : 'grid-outline'}
              size={20}
              color={isDashActive ? '#18181b' : '#71717a'}
            />
          </View>
          <Text style={[styles.tabLabel, isDashActive && styles.tabLabelActive]}>
            Ringkasan
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.tabItem}
          activeOpacity={0.75}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('list');
          }}
        >
          <View style={[styles.iconPill, isListActive && styles.iconPillActive]}>
            <Ionicons
              name={isListActive ? 'documents' : 'documents-outline'}
              size={20}
              color={isListActive ? '#18181b' : '#71717a'}
            />
          </View>
          <Text style={[styles.tabLabel, isListActive && styles.tabLabelActive]}>
            Permintaan
          </Text>
        </TouchableOpacity>

        <TouchableOpacity
          style={styles.tabItem}
          activeOpacity={0.75}
          onPress={() => {
            setSelectedId(null);
            setActiveTab('profile');
          }}
        >
          <View style={[styles.iconPill, isProfileActive && styles.iconPillActive]}>
            <Ionicons
              name={isProfileActive ? 'settings' : 'settings-outline'}
              size={20}
              color={isProfileActive ? '#18181b' : '#71717a'}
            />
          </View>
          <Text style={[styles.tabLabel, isProfileActive && styles.tabLabelActive]}>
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
    <SafeAreaProvider>
      <FeedbackProvider>
        <AuthProvider>
          <StatusBar style="dark" />
          <MainShell />
        </AuthProvider>
      </FeedbackProvider>
    </SafeAreaProvider>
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
    paddingBottom: 11,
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
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#f4f4f5',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    paddingHorizontal: 10,
    paddingVertical: 5,
    borderRadius: 999,
    maxWidth: 135,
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
    paddingBottom: Platform.OS === 'ios' ? 22 : 10,
    paddingTop: 8,
  },
  tabItem: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  iconPill: {
    width: 54,
    height: 30,
    borderRadius: 15,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 3,
  },
  iconPillActive: {
    backgroundColor: '#f4f4f5',
  },
  tabLabel: {
    fontSize: 11.5,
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
