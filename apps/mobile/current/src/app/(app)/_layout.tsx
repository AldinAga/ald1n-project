// MOBILE_GLOBAL_APP_SHELL_V06
import * as Application from 'expo-application';
import { Redirect, Stack } from 'expo-router';
import { Linking, Platform, StyleSheet, Text, View, useWindowDimensions } from 'react-native';

import { AppBottomNav } from '@/components/layout/app-bottom-nav';
import { useAppFeedback } from '@/components/ui/app-feedback';
import { Button } from '@/components/ui/button';
import { BrandMark } from '@/components/ui/brand-mark';
import { LoadingState } from '@/components/ui/states';
import { spacing, typography, type AppColors } from '@/constants/theme';
import { useAuth } from '@/features/auth/auth-provider';
import { compareVersions } from '@/lib/formatters';
import { useAppTheme, useThemedStyles } from '@/theme/app-theme';

function isAllowedStoreUrl(url: string | null | undefined): url is string {
  return typeof url === 'string' && (url.startsWith('https://play.google.com/') || url.startsWith('market://'));
}

async function openStoreUrl(url: string | null | undefined, onError: () => void): Promise<void> {
  if (!isAllowedStoreUrl(url)) return;
  try { await Linking.openURL(url); } catch { onError(); }
}

export default function AppLayout() {
  const { colors: themeColors } = useAppTheme();
  const styles = useThemedStyles(createStyles);
  const { status, bootstrap } = useAuth();
  const feedback = useAppFeedback();
  const { width: viewportWidth } = useWindowDimensions();
  const useNavigationRail = viewportWidth >= 600;

  if (status === 'hydrating') return <LoadingState />;
  if (status !== 'authenticated') return <Redirect href="/login" />;

  const platformConfig = Platform.OS === 'ios'
    ? bootstrap?.app.ios
    : bootstrap?.app.android;
  const version = Application.nativeApplicationVersion ?? '1.0.0';
  const blocked = platformConfig
    ? compareVersions(version, platformConfig.minimum_supported_version) < 0
    : false;

  if (blocked) {
    return (
      <View style={styles.blocked}>
        <BrandMark size={64} />
        <Text style={styles.title}>Potrebno je ažuriranje</Text>
        <Text style={styles.copy}>
          Ova verzija aplikacije više nije podržana. Minimalna verzija je{' '}
          {platformConfig?.minimum_supported_version}.
        </Text>
        {platformConfig?.store_url ? (
          <Button onPress={() => void openStoreUrl(platformConfig.store_url, () => feedback.notify({ tone: 'danger', title: 'Prodavnica nije otvorena', message: 'Otvori prodavnicu ručno i ažuriraj aplikaciju.' }))}>
            Otvori prodavnicu
          </Button>
        ) : null}
      </View>
    );
  }

  return (
    <View style={[styles.shell, useNavigationRail ? styles.shellRail : null]}>
      {useNavigationRail ? <AppBottomNav variant="rail" /> : null}
      <View style={styles.stack}>
        <Stack
          screenOptions={{
            headerShown: false,
            contentStyle: { backgroundColor: themeColors.background },
          }}
        />
      </View>
      {!useNavigationRail ? <AppBottomNav variant="bottom" /> : null}
    </View>
  );
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    shell: {
      flex: 1,
      backgroundColor: theme.background,
    },
    shellRail: {
      flexDirection: 'row',
    },
    stack: {
      flex: 1,
      minHeight: 0,
      backgroundColor: theme.background,
    },
    blocked: {
      flex: 1,
      padding: spacing.xxxl,
      alignItems: 'center',
      justifyContent: 'center',
      gap: spacing.lg,
      backgroundColor: theme.background,
    },
    title: {
      ...typography.h1,
      color: theme.ink,
      textAlign: 'center',
    },
    copy: {
      ...typography.body,
      color: theme.muted,
      textAlign: 'center',
    },
  });
}
