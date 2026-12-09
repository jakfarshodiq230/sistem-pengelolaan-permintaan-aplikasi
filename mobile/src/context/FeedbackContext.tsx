import { Ionicons } from '@expo/vector-icons';
import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useRef,
  useState,
} from 'react';
import {
  Animated,
  Modal,
  Platform,
  StyleSheet,
  Text,
  TouchableOpacity,
  View,
} from 'react-native';

export type ToastType = 'success' | 'error' | 'warning' | 'info';

export interface ToastOptions {
  type?: ToastType;
  title: string;
  message?: string;
  duration?: number;
}

export interface ConfirmOptions {
  title: string;
  message: string;
  confirmText?: string;
  cancelText?: string;
  tone?: 'default' | 'danger';
  icon?: keyof typeof Ionicons.glyphMap;
}

interface FeedbackContextValue {
  showToast: (options: ToastOptions) => void;
  confirm: (options: ConfirmOptions) => Promise<boolean>;
}

const FeedbackContext = createContext<FeedbackContextValue | undefined>(undefined);

const TOAST_THEME: Record<
  ToastType,
  { bg: string; iconColor: string; border: string; icon: keyof typeof Ionicons.glyphMap }
> = {
  success: {
    bg: '#ecfdf5',
    iconColor: '#059669',
    border: '#a7f3d0',
    icon: 'checkmark-circle',
  },
  error: {
    bg: '#fef2f2',
    iconColor: '#dc2626',
    border: '#fecaca',
    icon: 'alert-circle',
  },
  warning: {
    bg: '#fffbeb',
    iconColor: '#d97706',
    border: '#fde68a',
    icon: 'warning',
  },
  info: {
    bg: '#f4f4f5',
    iconColor: '#18181b',
    border: '#e4e4e7',
    icon: 'information-circle',
  },
};

export const FeedbackProvider: React.FC<{ children: React.ReactNode }> = ({
  children,
}) => {
  // Toast State
  const [toast, setToast] = useState<ToastOptions | null>(null);
  const translateY = useRef(new Animated.Value(-90)).current;
  const opacity = useRef(new Animated.Value(0)).current;
  const hideTimer = useRef<ReturnType<typeof setTimeout> | null>(null);

  // Confirm Dialog State
  const [confirmState, setConfirmState] = useState<ConfirmOptions | null>(null);
  const confirmResolver = useRef<((result: boolean) => void) | null>(null);

  const hideToast = useCallback(() => {
    if (hideTimer.current) {
      clearTimeout(hideTimer.current);
      hideTimer.current = null;
    }
    Animated.parallel([
      Animated.timing(translateY, {
        toValue: -90,
        duration: 180,
        useNativeDriver: true,
      }),
      Animated.timing(opacity, {
        toValue: 0,
        duration: 180,
        useNativeDriver: true,
      }),
    ]).start(() => {
      setToast(null);
    });
  }, [opacity, translateY]);

  const showToast = useCallback(
    (options: ToastOptions) => {
      if (hideTimer.current) {
        clearTimeout(hideTimer.current);
      }

      setToast(options);
      translateY.setValue(-70);
      opacity.setValue(0);

      Animated.parallel([
        Animated.spring(translateY, {
          toValue: 0,
          friction: 8,
          tension: 75,
          useNativeDriver: true,
        }),
        Animated.timing(opacity, {
          toValue: 1,
          duration: 180,
          useNativeDriver: true,
        }),
      ]).start();

      hideTimer.current = setTimeout(() => {
        hideToast();
      }, options.duration ?? 3200);
    },
    [hideToast, opacity, translateY]
  );

  useEffect(() => {
    return () => {
      if (hideTimer.current) clearTimeout(hideTimer.current);
    };
  }, []);

  const confirm = useCallback((options: ConfirmOptions): Promise<boolean> => {
    return new Promise<boolean>((resolve) => {
      confirmResolver.current = resolve;
      setConfirmState(options);
    });
  }, []);

  const resolveConfirm = (value: boolean) => {
    setConfirmState(null);
    if (confirmResolver.current) {
      const fn = confirmResolver.current;
      confirmResolver.current = null;
      fn(value);
    }
  };

  const activeTheme = TOAST_THEME[toast?.type || 'info'];
  const isDangerConfirm = confirmState?.tone === 'danger';
  const confirmIcon: keyof typeof Ionicons.glyphMap =
    confirmState?.icon ||
    (isDangerConfirm ? 'alert-circle-outline' : 'help-circle-outline');

  return (
    <FeedbackContext.Provider value={{ showToast, confirm }}>
      {children}

      {/* Global Toast Notification Banner */}
      {toast && (
        <Animated.View
          pointerEvents="box-none"
          style={[
            styles.toastWrapper,
            {
              opacity,
              transform: [{ translateY }],
            },
          ]}
        >
          <View style={styles.toastCard}>
            <View
              style={[
                styles.toastIconBox,
                {
                  backgroundColor: activeTheme.bg,
                  borderColor: activeTheme.border,
                },
              ]}
            >
              <Ionicons
                name={activeTheme.icon}
                size={19}
                color={activeTheme.iconColor}
              />
            </View>

            <View style={{ flex: 1 }}>
              <Text style={styles.toastTitle} numberOfLines={1}>
                {toast.title}
              </Text>
              {toast.message ? (
                <Text style={styles.toastMessage} numberOfLines={2}>
                  {toast.message}
                </Text>
              ) : null}
            </View>

            <TouchableOpacity onPress={hideToast} style={styles.toastCloseBtn}>
              <Ionicons name="close" size={17} color="#71717a" />
            </TouchableOpacity>
          </View>
        </Animated.View>
      )}

      {/* Global Minimalist Confirmation Dialog */}
      <Modal
        visible={confirmState !== null}
        transparent
        animationType="fade"
        onRequestClose={() => resolveConfirm(false)}
      >
        <View style={styles.confirmBackdrop}>
          <View style={styles.confirmCard}>
            <View
              style={[
                styles.confirmIconBadge,
                {
                  backgroundColor: isDangerConfirm ? '#fef2f2' : '#f4f4f5',
                  borderColor: isDangerConfirm ? '#fecaca' : '#e4e4e7',
                },
              ]}
            >
              <Ionicons
                name={confirmIcon}
                size={23}
                color={isDangerConfirm ? '#dc2626' : '#18181b'}
              />
            </View>

            <Text style={styles.confirmTitle}>{confirmState?.title}</Text>
            <Text style={styles.confirmMessage}>{confirmState?.message}</Text>

            <View style={styles.confirmActions}>
              <TouchableOpacity
                style={styles.cancelBtn}
                activeOpacity={0.75}
                onPress={() => resolveConfirm(false)}
              >
                <Text style={styles.cancelBtnText}>
                  {confirmState?.cancelText || 'Batal'}
                </Text>
              </TouchableOpacity>

              <TouchableOpacity
                style={[
                  styles.confirmBtn,
                  {
                    backgroundColor: isDangerConfirm ? '#dc2626' : '#18181b',
                  },
                ]}
                activeOpacity={0.8}
                onPress={() => resolveConfirm(true)}
              >
                <Text style={styles.confirmBtnText}>
                  {confirmState?.confirmText || 'Lanjutkan'}
                </Text>
              </TouchableOpacity>
            </View>
          </View>
        </View>
      </Modal>
    </FeedbackContext.Provider>
  );
};

export function useFeedback(): FeedbackContextValue {
  const ctx = useContext(FeedbackContext);
  if (!ctx) {
    throw new Error('useFeedback harus digunakan di dalam FeedbackProvider.');
  }
  return ctx;
}

const styles = StyleSheet.create({
  toastWrapper: {
    position: 'absolute',
    top: Platform.OS === 'android' ? 42 : 54,
    left: 14,
    right: 14,
    zIndex: 9999,
    elevation: 20,
  },
  toastCard: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 11,
    backgroundColor: '#ffffff',
    borderRadius: 13,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    paddingVertical: 11,
    paddingHorizontal: 13,
    shadowColor: '#09090b',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.1,
    shadowRadius: 14,
    elevation: 8,
  },
  toastIconBox: {
    width: 34,
    height: 34,
    borderRadius: 9,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
  },
  toastTitle: {
    fontSize: 13.5,
    fontWeight: '700',
    color: '#18181b',
  },
  toastMessage: {
    fontSize: 12,
    color: '#52525b',
    marginTop: 1.5,
    lineHeight: 16.5,
  },
  toastCloseBtn: {
    padding: 4,
  },
  confirmBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(24, 24, 27, 0.48)',
    alignItems: 'center',
    justifyContent: 'center',
    padding: 22,
  },
  confirmCard: {
    width: '100%',
    maxWidth: 360,
    backgroundColor: '#ffffff',
    borderRadius: 16,
    borderWidth: 1,
    borderColor: '#e4e4e7',
    padding: 20,
    shadowColor: '#09090b',
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.14,
    shadowRadius: 20,
    elevation: 12,
  },
  confirmIconBadge: {
    width: 44,
    height: 44,
    borderRadius: 12,
    borderWidth: 1,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  confirmTitle: {
    fontSize: 16.5,
    fontWeight: '700',
    color: '#18181b',
    letterSpacing: -0.2,
    marginBottom: 6,
  },
  confirmMessage: {
    fontSize: 13,
    color: '#52525b',
    lineHeight: 19,
    marginBottom: 20,
  },
  confirmActions: {
    flexDirection: 'row',
    gap: 10,
  },
  cancelBtn: {
    flex: 1,
    backgroundColor: '#f4f4f5',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    borderRadius: 10,
    paddingVertical: 11,
    alignItems: 'center',
  },
  cancelBtnText: {
    fontSize: 13.5,
    fontWeight: '600',
    color: '#3f3f46',
  },
  confirmBtn: {
    flex: 1.15,
    borderRadius: 10,
    paddingVertical: 11,
    alignItems: 'center',
  },
  confirmBtnText: {
    fontSize: 13.5,
    fontWeight: '600',
    color: '#ffffff',
  },
});
