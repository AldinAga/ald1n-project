import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { router } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';

import { PageHeader } from '@/components/layout/page-header';
import { Screen } from '@/components/layout/screen';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { OperatorRow } from '@/components/ui/operator-row';
import { EmptyState, ErrorState, LoadingState, UnavailableState } from '@/components/ui/states';
import { spacing, typography, type AppColors } from '@/constants/theme';
import { apiAdminOrders } from '@/features/admin/orders-admin-api';
import { useAuth } from '@/features/auth/auth-provider';
import { formatDate } from '@/lib/formatters';
import { useThemedStyles } from '@/theme/app-theme';

function moneyRsd(value: number): string {
  return `${Number(value).toLocaleString('sr-RS', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} RSD`;
}

export default function AdminPendingPaymentsScreen() {
  const styles = useThemedStyles(createStyles);
  const { bootstrap, can } = useAuth();
  // Potvrda i odbijanje su na detalju porudžbine, koji traži orders.manage.
  const allowed = can('payments.manage') && can('orders.manage');
  const [page, setPage] = useState(1);

  // Ključ počinje sa ['admin', 'orders'], pa ga potvrda ili odbijanje na detalju osvežava.
  const query = useQuery({
    queryKey: ['admin', 'orders', 'pending-payments', page],
    queryFn: () => apiAdminOrders.pendingPayments(page),
    enabled: allowed,
  });

  if (!allowed) return <UnavailableState title="Uplate nisu dostupne" />;
  if (query.isLoading) return <LoadingState label="Učitavanje uplata…" />;
  if (query.isError || !query.data) return <ErrorState error={query.error} onRetry={() => void query.refetch()} />;

  const { data, meta } = query.data;

  return (
    <Screen>
      <PageHeader title="Uplate na čekanju" eyebrow="Ald1n CMS · Admin" name={bootstrap?.user.name} />
      <Text style={styles.copy}>{meta.total} uplata čeka provjeru. Potvrda i odbijanje su na detalju porudžbine.</Text>

      {data.length === 0 ? (
        <EmptyState title="Nema uplata na čekanju" message="Sve prijavljene uplate su obrađene." />
      ) : (
        <Card style={styles.list}>
          {data.map((payment) => (
            <OperatorRow
              key={payment.id}
              variant="soft"
              title={`${payment.order.order_number} · ${moneyRsd(payment.amount_rsd)}`}
              copy={`${payment.payment_number} · ${payment.order.customer_name} · ${formatDate(payment.paid_at, true)}`}
              glyph="orders"
              onPress={() => router.push({ pathname: '/admin/orders/[id]', params: { id: String(payment.order.id) } })}
              divider
            />
          ))}
        </Card>
      )}

      {meta.last_page > 1 ? (
        <View style={styles.pagination}>
          {meta.current_page > 1 ? <Button variant="ghost" onPress={() => setPage(meta.current_page - 1)}>‹ Prethodna</Button> : null}
          {meta.current_page < meta.last_page ? <Button variant="secondary" onPress={() => setPage(meta.current_page + 1)}>Sledeća ›</Button> : null}
        </View>
      ) : null}
      <Button variant="ghost" onPress={() => void query.refetch()}>Osveži</Button>
    </Screen>
  );
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    copy: { ...typography.body, color: theme.muted },
    list: { overflow: 'hidden' },
    pagination: { flexDirection: 'row', justifyContent: 'center', gap: spacing.sm },
  });
}
