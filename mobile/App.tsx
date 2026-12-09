import { StatusBar } from 'expo-status-bar';
import React, { useState } from 'react';
import { ActivityIndicator, Image, StyleSheet, Text, View } from 'react-native';
import { AuthProvider, useAuth } from './src/context/AuthContext';
import { LoginScreen } from './src/screens/LoginScreen';
import { PermintaanDetailScreen } from './src/screens/PermintaanDetailScreen';
import { PermintaanListScreen } from './src/screens/PermintaanListScreen';

const MainNavigator: React.FC = () => {
  const { token, isBootstrapping } = useAuth();
  const [selectedId, setSelectedId] = useState<number | null>(null);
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

  if (selectedId !== null) {
    return (
      <PermintaanDetailScreen
        permintaanId={selectedId}
        onBack={() => setSelectedId(null)}
        onUpdated={() => setRefreshCounter((c) => c + 1)}
      />
    );
  }

  return (
    <PermintaanListScreen
      onSelectPermintaan={(id) => setSelectedId(id)}
      refreshTrigger={refreshCounter}
    />
  );
};

export default function App() {
  return (
    <AuthProvider>
      <StatusBar style="light" />
      <MainNavigator />
    </AuthProvider>
  );
}

const styles = StyleSheet.create({
  splash: {
    flex: 1,
    backgroundColor: '#ffffff',
    alignItems: 'center',
    justifyContent: 'center',
  },
  splashLogo: {
    width: 120,
    height: 120,
    marginBottom: 16,
  },
  splashText: {
    marginTop: 12,
    color: '#52525b',
    fontSize: 13.5,
    fontWeight: '600',
  },
});
