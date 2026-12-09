import { Ionicons } from '@expo/vector-icons';
import React, { useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Linking,
  Modal,
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';
import { WebView } from 'react-native-webview';
import { LampiranItem } from '../models/types';

interface Props {
  visible: boolean;
  lampiran: LampiranItem | null;
  apiBaseUrl: string;
  onClose: () => void;
}

export const AttachmentPreviewModal: React.FC<Props> = ({
  visible,
  lampiran,
  apiBaseUrl,
  onClose,
}) => {
  const [imgLoading, setImgLoading] = useState(true);

  if (!lampiran) {
    return null;
  }

  const isImg = lampiran.tipe.toLowerCase().startsWith('image/');
  const rawPreviewUrl = lampiran.preview_path
    ? `${apiBaseUrl}${lampiran.preview_path}`
    : '';
  const pdfViewerUrl = lampiran.viewer_path
    ? `${apiBaseUrl}${lampiran.viewer_path}`
    : rawPreviewUrl;
  const downloadUrl = rawPreviewUrl
    ? `${rawPreviewUrl}${rawPreviewUrl.includes('?') ? '&' : '?'}download=1`
    : '';

  const handleOpenExternal = () => {
    if (downloadUrl) {
      Linking.openURL(downloadUrl).catch(() => {});
    }
  };

  return (
    <Modal visible={visible} animationType="slide" onRequestClose={onClose}>
      <View style={styles.container}>
        {/* Header Modal Pratinjau */}
        <View style={styles.header}>
          <TouchableOpacity onPress={onClose} style={styles.closeBtn}>
            <Ionicons name="close" size={22} color="#18181b" />
          </TouchableOpacity>

          <View style={{ flex: 1, paddingHorizontal: 8 }}>
            <Text style={styles.title} numberOfLines={1}>
              {lampiran.nama_file}
            </Text>
            <Text style={styles.subtitle}>
              {isImg ? 'Pratinjau Gambar' : 'Pratinjau Dokumen PDF'} · {lampiran.ukuran_format}
            </Text>
          </View>

          {downloadUrl ? (
            <TouchableOpacity style={styles.downloadBtn} onPress={handleOpenExternal}>
              <Ionicons name="download-outline" size={16} color="#ffffff" />
              <Text style={styles.downloadText}>Unduh</Text>
            </TouchableOpacity>
          ) : null}
        </View>

        {/* Isi Pratinjau: Gambar atau PDF.js WebView */}
        <View style={styles.body}>
          {!rawPreviewUrl ? (
            <View style={styles.center}>
              <Text style={styles.errorText}>Tautan pratinjau tidak tersedia.</Text>
            </View>
          ) : isImg ? (
            <View style={styles.imageContainer}>
              {imgLoading && (
                <View style={styles.loadingOverlay}>
                  <ActivityIndicator size="large" color="#18181b" />
                  <Text style={styles.loadingText}>Memuat gambar...</Text>
                </View>
              )}
              <Image
                source={{ uri: rawPreviewUrl }}
                style={styles.fullImage}
                resizeMode="contain"
                onLoadStart={() => setImgLoading(true)}
                onLoadEnd={() => setImgLoading(false)}
              />
            </View>
          ) : (
            <WebView
              source={{ uri: pdfViewerUrl }}
              style={styles.webview}
              originWhitelist={['*']}
              javaScriptEnabled
              domStorageEnabled
              mixedContentMode="always"
              startInLoadingState
              renderLoading={() => (
                <View style={styles.loadingOverlay}>
                  <ActivityIndicator size="large" color="#18181b" />
                  <Text style={styles.loadingText}>Memuat halaman PDF...</Text>
                </View>
              )}
            />
          )}
        </View>
      </View>
    </Modal>
  );
};

const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: '#f4f4f5',
  },
  header: {
    backgroundColor: '#ffffff',
    paddingTop: Platform.OS === 'android' ? 18 : 48,
    paddingBottom: 12,
    paddingHorizontal: 14,
    borderBottomWidth: 1,
    borderBottomColor: '#e4e4e7',
    flexDirection: 'row',
    alignItems: 'center',
  },
  closeBtn: {
    width: 36,
    height: 36,
    borderRadius: 9,
    backgroundColor: '#f4f4f5',
    alignItems: 'center',
    justifyContent: 'center',
  },
  title: {
    fontSize: 14,
    fontWeight: '700',
    color: '#18181b',
  },
  subtitle: {
    fontSize: 11.5,
    color: '#71717a',
    marginTop: 1,
  },
  downloadBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 5,
    backgroundColor: '#18181b',
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 8,
  },
  downloadText: {
    color: '#ffffff',
    fontSize: 12,
    fontWeight: '600',
  },
  body: {
    flex: 1,
  },
  center: {
    flex: 1,
    alignItems: 'center',
    justifyContent: 'center',
    padding: 20,
  },
  errorText: {
    fontSize: 13.5,
    color: '#71717a',
  },
  imageContainer: {
    flex: 1,
    backgroundColor: '#18181b',
    alignItems: 'center',
    justifyContent: 'center',
    padding: 12,
  },
  fullImage: {
    width: '100%',
    height: '100%',
  },
  webview: {
    flex: 1,
    backgroundColor: '#f4f4f5',
  },
  loadingOverlay: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: '#f4f4f5',
    zIndex: 5,
  },
  loadingText: {
    marginTop: 10,
    fontSize: 12.5,
    color: '#52525b',
  },
});
