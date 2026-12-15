import { useMemo, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { router, useLocalSearchParams, type Href } from 'expo-router';
import { Pressable, StyleSheet, Text, TextInput, View } from 'react-native';

import { PageHeader } from '@/components/layout/page-header';
import { Screen } from '@/components/layout/screen';
import { useAppFeedback } from '@/components/ui/app-feedback';
import { ErrorState, LoadingState, UnavailableState } from '@/components/ui/states';
import { spacing, typography, type AppColors } from '@/constants/theme';
import { adminQueryKeys } from '@/features/admin/admin-query-keys';
import {
  apiAdminUsers,
  type AdminUserInput,
  type AdminUserMutationResponse,
} from '@/features/admin/users-admin-api';
import { AdminUserForm } from '@/features/admin/users-admin-form';
import { useAuth } from '@/features/auth/auth-provider';
import { ApiError } from '@/lib/api/client';
import { retirementErrorMessage } from '@/lib/api/error-message';
import { useAppTheme } from '@/theme/app-theme';

function fieldErrors(error: unknown): Record<string, string> {
  if (!(error instanceof ApiError)) return {};
  const result: Record<string, string> = {};
  for (const [field, messages] of Object.entries(error.errors)) {
    const first = messages[0];
    if (first) result[field] = first;
  }
  return result;
}

// MOBILE_V0_8_COMPLETE_USER_MANAGEMENT_BATCH12
export default function AdminUsersDetailScreen() {
  const { colors: theme } = useAppTheme();
  const styles = useMemo(() => createStyles(theme), [theme]);
  const feedback = useAppFeedback();
  const client = useQueryClient();
  const {
    can,
    bootstrap,
    refreshBootstrap,
    requireReauthentication,
  } = useAuth();
  const allowed = can('system.manage_users');
  const params = useLocalSearchParams<{ id?: string | string[] }> ();
  const rawId = Array.isArray(params.id) ? params.id[0] : params.id;
  const userId = Number(rawId);
  const validId = Number.isInteger(userId) && userId > 0;
  const [errors, setErrors] = useState<Record<string, string>> ({});
  const [formRevision, setFormRevision] = useState(0);
  const [showRetirement, setShowRetirement] = useState(false);
  const [retirementConfirmation, setRetirementConfirmation] = useState('');
  const [retirementReason, setRetirementReason] = useState('');
  const [retirementPassword, setRetirementPassword] = useState('');

  const userQuery = useQuery({
    queryKey: adminQueryKeys.user(userId),
    queryFn: () => apiAdminUsers.detail(userId),
    enabled: allowed && validId,
  });

  const optionsQuery = useQuery({
    queryKey: adminQueryKeys.userOptions(),
    queryFn: apiAdminUsers.options,
    enabled: allowed,
    staleTime: 60_000,
  });

  const retirementPreview = useQuery({
    queryKey: [...adminQueryKeys.user(userId), 'retirement-preview'],
    queryFn: () => apiAdminUsers.retirementPreview(userId),
    enabled: allowed && validId && showRetirement,
    staleTime: 0,
  });

  const retirementMutation = useMutation({
    mutationFn: (input: { reason: string; current_password: string }) => apiAdminUsers.retire(userId, input),
    onSuccess: async (result) => {
      setRetirementConfirmation('');
      setRetirementReason('');
      setShowRetirement(false);
      await client.invalidateQueries({ queryKey: adminQueryKeys.users() });
      await client.invalidateQueries({ queryKey: adminQueryKeys.user(userId) });
      feedback.notify({
        tone: 'success',
        title: 'Nalog je deaktiviran',
        message: `Preneto porudžbina: ${result.data.orders}; aktivnih zaduženja: ${result.data.supplier_orders + result.data.after_sales_cases + result.data.after_sales_actions + result.data.portal_assignments + result.data.receivable_cases}. Istorija je sačuvana.`,
      });
      router.replace('/admin/users' as Href);
    },
    // Password is cleared after every attempt, success or failure.
    onSettled: () => setRetirementPassword(''),
    onError: (error) => {
      feedback.notify({
        tone: 'danger',
        title: 'Deaktivacija nije izvršena',
        message: retirementErrorMessage(error, 'Proveri stanje naloga i pokušaj ponovo.'),
      });
      void retirementPreview.refetch();
    },
  });

  const mutation = useMutation({
    mutationFn: (input: AdminUserInput) => apiAdminUsers.update(userId, input),
    onSuccess: async (response: AdminUserMutationResponse) => {
      client.setQueryData(adminQueryKeys.user(userId), {
        data: response.data,
        capabilities: userQuery.data?.capabilities ?? optionsQuery.data?.capabilities,
      });
      await client.invalidateQueries({ queryKey: adminQueryKeys.users() });
      setErrors({});
      setFormRevision((current) => current + 1);

      if (response.reauthenticate) {
        feedback.notify({
          tone: 'success',
          title: 'Lozinka je promenjena',
          message: 'Svi tokeni su opozvani. Prijavi se ponovo novom lozinkom.',
          durationMs: 5200,
        });
        await requireReauthentication();
        return;
      }

      if (bootstrap?.user.id === response.data.id) {
        try {
          await refreshBootstrap();
        } catch {
          await requireReauthentication();
          return;
        }
      }

      feedback.notify({
        tone: 'success',
        title: 'Korisnik je sačuvan',
        message: `${response.data.name} · ${response.data.status}`,
      });
    },
    onError: (error) => {
      setErrors(fieldErrors(error));
      feedback.notify({
        tone: 'danger',
        title: 'Korisnik nije sačuvan',
        message: error instanceof Error ? error.message : 'Server je odbio izmenu. Svi podaci ostaju u formi.',
      });
    },
  });

  if (!allowed) return <UnavailableState title="Upravljanje korisnicima nije dostupno" />;
  if (!validId) return <UnavailableState title="Korisnik nije validan" />;
  if (userQuery.isLoading || optionsQuery.isLoading) {
    return <LoadingState label="Učitavanje korisnika…" />;
  }
  if (userQuery.isError || !userQuery.data) {
    return <ErrorState error={userQuery.error} onRetry={() => void userQuery.refetch()} />;
  }
  if (optionsQuery.isError || !optionsQuery.data) {
    return <ErrorState error={optionsQuery.error} onRetry={() => void optionsQuery.refetch()} />;
  }

  const user = userQuery.data.data;
  if (user.can_manage === false) {
    return (
      <UnavailableState
        title={user.role?.slug === 'superadmin'
          ? 'Nalog SuperAdministratora može da menja samo SuperAdministrator'
          : 'Nalog drugog administratora može da menja samo SuperAdministrator.'}
      />
    );
  }

  return (
    <Screen contentStyle={styles.content} keyboardShouldPersistTaps="handled">
      <Pressable accessibilityRole="button" onPress={() => router.back()}>
        <Text style={styles.back}>‹ Korisnici</Text>
      </Pressable>
      <PageHeader
        title={user.name}
        eyebrow="Admin · Uredi korisnika"
        name={bootstrap?.user.name}
      />
      <Text style={styles.copy}>
        Izmena koristi centralni Laravel User Manager. Nova lozinka opoziva sve postojeće API tokene korisnika.
      </Text>
      {bootstrap?.user.role?.slug === 'superadmin'
        && bootstrap.user.id !== user.id
        && user.role?.slug !== 'superadmin'
        && user.status !== 'blocked' ? (
        <View style={styles.retirement}>
          <Pressable
            accessibilityRole="button"
            accessibilityLabel="Pregled bezbednog uklanjanja korisnika"
            onPress={() => {
              setRetirementConfirmation('');
              setRetirementReason('');
              setRetirementPassword('');
              setShowRetirement((current) => !current);
            }}
            disabled={retirementMutation.isPending}
          >
            <Text style={styles.dangerAction}>Bezbedno uklanjanje korisnika · pregled posledica</Text>
          </Pressable>
          {showRetirement ? (
            <>
              <Text style={styles.copy}>
                Nalog se deaktivira; njegove porudžbine prelaze na aktivnog SuperAdministratora.
                Finansijska i poslovna istorija ostaje povezana sa originalnim nalogom.
              </Text>
              {retirementPreview.isPending ? <Text style={styles.copy}>Učitavanje posledica…</Text> : null}
              {retirementPreview.isError ? (
                <Text style={styles.dangerAction}>Pregled nije dostupan. Operacija je blokirana.</Text>
              ) : null}
              {retirementPreview.data ? (
                <>
                  <Text style={styles.copy}>
                    Porudžbine: {retirementPreview.data.data.orders} · Provizije: {retirementPreview.data.data.commissions}
                    {' · '}Garancije: {retirementPreview.data.data.warranties}
                    {' · '}Razgovori: {retirementPreview.data.data.conversations}
                    {' · '}Dodeljivanja: {retirementPreview.data.data.assignments}
                    {' · '}Provereno relacija: {retirementPreview.data.data.foreign_keys} FK + {retirementPreview.data.data.unconstrained_history} istorijskih kolona
                  </Text>
                  <Text style={styles.copy}>
                    Prenos aktivnih zaduženja: dobavljačke porudžbine {retirementPreview.data.data.supplier_orders},
                    reklamacije {retirementPreview.data.data.after_sales_cases},
                    postprodajne radnje {retirementPreview.data.data.after_sales_actions},
                    razgovori {retirementPreview.data.data.portal_assignments},
                    potraživanja {retirementPreview.data.data.receivable_cases}.
                    Provizije, garancije i istorijske dodele ostaju na originalnom korisniku.
                  </Text>
                  <Text style={styles.copy}>
                    Lični podaci (ime, e-pošta, telefon, adresa) brišu se posle {retirementPreview.data.personal_data_erased_after_days ?? 30} dana.
                  </Text>
                  <Text style={styles.copy}>Za potvrdu upiši OBRISI (velikim slovima):</Text>
                  <TextInput
                    style={styles.confirmInput}
                    value={retirementConfirmation}
                    onChangeText={setRetirementConfirmation}
                    autoCapitalize="characters"
                    autoCorrect={false}
                    placeholder="OBRISI"
                    accessibilityLabel="Potvrda uklanjanja korisnika"
                  />
                  <Text style={styles.copy}>Razlog povlačenja (najmanje 5 znakova):</Text>
                  <TextInput
                    style={[styles.confirmInput, styles.reasonInput]}
                    value={retirementReason}
                    onChangeText={setRetirementReason}
                    multiline
                    maxLength={500}
                    textAlignVertical="top"
                    accessibilityLabel="Razlog povlačenja naloga"
                  />
                  <Text style={styles.copy}>Tvoja lozinka za potvrdu:</Text>
                  <TextInput
                    style={styles.confirmInput}
                    value={retirementPassword}
                    onChangeText={setRetirementPassword}
                    secureTextEntry
                    autoCapitalize="none"
                    autoCorrect={false}
                    autoComplete="off"
                    textContentType="none"
                    importantForAutofill="no"
                    accessibilityLabel="Tvoja lozinka za potvrdu povlačenja"
                  />
                  <Pressable
                    accessibilityRole="button"
                    disabled={retirementConfirmation !== 'OBRISI' || retirementReason.trim().length < 5 || retirementPassword === '' || retirementMutation.isPending || retirementPreview.isFetching}
                    onPress={() => retirementMutation.mutate({ reason: retirementReason.trim(), current_password: retirementPassword })}
                  >
                    <Text style={styles.dangerAction}>
                      {retirementMutation.isPending ? 'Deaktivacija u toku…' : 'Potvrdi deaktivaciju naloga'}
                    </Text>
                  </Pressable>
                  <Text style={styles.copy}>
                    Nema fizičkog brisanja. Server ponovo proverava svih 121 FK, 7 istorijskih kolona
                    i prenose pre izvršavanja. Ako se šema ili zaduženja promene, operacija se zaustavlja.
                  </Text>
                </>
              ) : null}
            </>
          ) : null}
        </View>
      ) : null}
      <AdminUserForm
        key={`${user.id}:${user.status}:${user.role?.id ?? 0}:${user.group?.id ?? 0}:${formRevision}`}
        mode="edit"
        options={optionsQuery.data.data}
        initial={user}
        isSelf={bootstrap?.user.id === user.id}
        serverErrors={errors}
        busy={mutation.isPending}
        onSubmit={(input) => { setErrors({}); mutation.mutate(input); }}
      />
    </Screen>
  );
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    content: { paddingBottom: 140, gap: spacing.lg },
    back: { ...typography.label, color: theme.primary, paddingVertical: spacing.sm },
    copy: { ...typography.body, color: theme.muted },
    retirement: { gap: spacing.md, paddingVertical: spacing.lg },
    dangerAction: { ...typography.label, color: theme.danger, paddingVertical: spacing.sm },
    reasonInput: { minHeight: 96 },
    confirmInput: { ...typography.body, color: theme.ink, borderWidth: 1, borderColor: theme.line, padding: spacing.md },
  });
}
