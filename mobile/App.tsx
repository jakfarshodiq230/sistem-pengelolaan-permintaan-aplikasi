import { StatusBar } from 'expo-status-bar';
import React, { useState } from 'react';
import { ActivityIndicator, StyleSheet, Text, View } from 'react-native';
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
        <ActivityIndicator size="large" color="#2dd4bf" />
        <Text style={styles.splashText}>Memuat SIPP-APP Diskominfo...</Text>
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
    backgroundColor: '#0f2942',
    alignItems: 'center',
    justifyContent: 'center',
  },
  splashText: {
    marginTop: 12,
    color: '#cbd5e1',
    fontSize: 14,
    fontWeight: '600',
  },
});
