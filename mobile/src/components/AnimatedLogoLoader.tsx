import React, { useEffect, useRef } from 'react';
import {
  Animated,
  Easing,
  Image,
  StyleSheet,
  Text,
  View,
} from 'react-native';

interface Props {
  message?: string;
  overlay?: boolean;
}

export const AnimatedLogoLoader: React.FC<Props> = ({
  message = 'Memuat data...',
  overlay = false,
}) => {
  const pulseScale = useRef(new Animated.Value(1)).current;
  const rippleProgress = useRef(new Animated.Value(0)).current;
  const barProgress = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    const pulseAnim = Animated.loop(
      Animated.sequence([
        Animated.timing(pulseScale, {
          toValue: 1.05,
          duration: 750,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
        Animated.timing(pulseScale, {
          toValue: 1,
          duration: 750,
          easing: Easing.inOut(Easing.ease),
          useNativeDriver: true,
        }),
      ])
    );

    const rippleAnim = Animated.loop(
      Animated.sequence([
        Animated.timing(rippleProgress, {
          toValue: 1,
          duration: 1500,
          easing: Easing.out(Easing.cubic),
          useNativeDriver: true,
        }),
        Animated.timing(rippleProgress, {
          toValue: 0,
          duration: 0,
          useNativeDriver: true,
        }),
      ])
    );

    const barAnim = Animated.loop(
      Animated.sequence([
        Animated.timing(barProgress, {
          toValue: 1,
          duration: 1100,
          easing: Easing.inOut(Easing.cubic),
          useNativeDriver: true,
        }),
        Animated.timing(barProgress, {
          toValue: 0,
          duration: 0,
          useNativeDriver: true,
        }),
      ])
    );

    pulseAnim.start();
    rippleAnim.start();
    barAnim.start();

    return () => {
      pulseAnim.stop();
      rippleAnim.stop();
      barAnim.stop();
    };
  }, [barProgress, pulseScale, rippleProgress]);

  const rippleScale = rippleProgress.interpolate({
    inputRange: [0, 1],
    outputRange: [0.92, 1.2],
  });

  const rippleOpacity = rippleProgress.interpolate({
    inputRange: [0, 0.7, 1],
    outputRange: [0.85, 0.25, 0],
  });

  const barTranslateX = barProgress.interpolate({
    inputRange: [0, 1],
    outputRange: [-48, 112],
  });

  return (
    <View
      style={[styles.base, overlay ? styles.overlayContainer : styles.fullContainer]}
      pointerEvents={overlay ? 'auto' : 'box-none'}
    >
      <View style={styles.stage}>
        <Animated.View
          style={[
            styles.rippleRing,
            {
              opacity: rippleOpacity,
              transform: [{ scale: rippleScale }],
            },
          ]}
        />
        <Animated.View
          style={[
            styles.logoCard,
            {
              transform: [{ scale: pulseScale }],
            },
          ]}
        >
          <Image
            source={require('../../assets/icon-diskominfo.jpeg')}
            style={styles.logoImage}
            resizeMode="cover"
          />
        </Animated.View>
      </View>

      <View style={styles.track}>
        <Animated.View
          style={[
            styles.bar,
            {
              transform: [{ translateX: barTranslateX }],
            },
          ]}
        />
      </View>

      {message ? <Text style={styles.caption}>{message}</Text> : null}
    </View>
  );
};

const styles = StyleSheet.create({
  base: {
    alignItems: 'center',
    justifyContent: 'center',
  },
  fullContainer: {
    flex: 1,
    backgroundColor: '#fafafa',
    padding: 24,
  },
  overlayContainer: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    backgroundColor: 'rgba(250, 250, 250, 0.9)',
    zIndex: 50,
    padding: 24,
  },
  stage: {
    width: 96,
    height: 96,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: 14,
  },
  rippleRing: {
    position: 'absolute',
    top: 0,
    right: 0,
    bottom: 0,
    left: 0,
    borderRadius: 22,
    borderWidth: 1.5,
    borderColor: 'rgba(2, 132, 199, 0.35)',
  },
  logoCard: {
    width: 84,
    height: 84,
    borderRadius: 18,
    backgroundColor: '#ffffff',
    borderWidth: 1,
    borderColor: '#e4e4e7',
    overflow: 'hidden',
    shadowColor: '#18181b',
    shadowOpacity: 0.1,
    shadowRadius: 14,
    shadowOffset: { width: 0, height: 6 },
    elevation: 4,
  },
  logoImage: {
    width: '100%',
    height: '100%',
  },
  track: {
    width: 108,
    height: 3,
    borderRadius: 999,
    backgroundColor: '#e4e4e7',
    overflow: 'hidden',
  },
  bar: {
    width: 46,
    height: 3,
    borderRadius: 999,
    backgroundColor: '#0284c7',
  },
  caption: {
    marginTop: 10,
    fontSize: 12.5,
    fontWeight: '500',
    color: '#71717a',
  },
});
