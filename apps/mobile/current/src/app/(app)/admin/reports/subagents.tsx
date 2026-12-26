// Author: Ald1n <https://ald1n.com>
import { useMemo, useState } from 'react';
import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { StyleSheet, Text, View } from 'react-native';

import { PageHeader } from '@/components/layout/page-header';
import { Screen } from '@/components/layout/screen';
import { Card } from '@/components/ui/card';
import { FilterBar, FilterChip } from '@/components/ui/filter-bar';
import { SegmentedChoice } from '@/components/ui/segmented-choice';
import { SelectSheet } from '@/components/ui/select-sheet';
import { ErrorState, LoadingState, UnavailableState } from '@/components/ui/states';
import { spacing, typography, type AppColors } from '@/constants/theme';
import { adminQueryKeys } from '@/features/admin/admin-query-keys';
import {
  apiSubagentSales,
  type SubagentSalesPeriod,
  type SubagentSalesScope,
  type SubagentSalesTotals,
} from '@/features/admin/subagent-sales-api';
import { useAuth } from '@/features/auth/auth-provider';
import { formatDecimal, formatMoney } from '@/lib/formatters';
import { useAppTheme } from '@/theme/app-theme';

const PERIODS: Array<{ value: SubagentSalesPeriod; label: string }> = [
  { value: 'today', label: 'Danas' },
  { value: '7d', label: '7 dana' },
  { value: '30d', label: '30 dana' },
  { value: 'month', label: 'Ovaj mesec' },
  { value: 'prev_month', label: 'Prošli mesec' },
  { value: 'year', label: 'Ova godina' },
];

const SCOPES: Array<{ value: SubagentSalesScope; label: string }> = [
  { value: 'completed', label: 'Završene' },
  { value: 'active', label: 'Bez otkazanih' },
  { value: 'all', label: 'Sve' },
];

export default function AdminSubagentSalesScreen() {
  const { colors: theme } = useAppTheme();
  const styles = useMemo(() => createStyles(theme), [theme]);
  const { can, bootstrap } = useAuth();
  const role = bootstrap?.user.role?.slug;
  const allowed = can('reports.view') && (role === 'admin' || role === 'superadmin');

  const [period, setPeriod] = useState<SubagentSalesPeriod>('month');
  const [scope, setScope] = useState<SubagentSalesScope>('completed');

  const [subagent, setSubagent] = useState('');

  const query = useQuery({
    queryKey: adminQueryKeys.subagentSales({ period, scope, subagent }),
    queryFn: () => apiSubagentSales(period, scope, subagent),
    enabled: allowed,
    placeholderData: keepPreviousData,
  });

  if (!allowed) return <UnavailableState title="Izveštaj nije dostupan" />;

  const report = query.data;

  const figures = (row: SubagentSalesTotals) => (
    <>
      {([
        ['Promet', formatMoney(row.revenue)],
        ['Zarada', `${formatMoney(row.gross)} (${formatDecimal(row.margin)}%)`],
        ['Provizija', formatMoney(row.commission)],
        ['Isplaćeno / neisplaćeno', `${formatMoney(row.paid)} / ${formatMoney(row.unpaid)}`],
        ['Neto posle provizije', formatMoney(row.net)],
        ['Porudžbina / komada', `${row.orders} / ${row.units}`],
        ['Prosečna porudžbina', formatMoney(row.avg)],
      ] as const).map(([label, value]) => (
        <View key={label} style={styles.line}>
          <Text style={styles.label}>{label}</Text>
          <Text style={styles.value}>{value}</Text>
        </View>
      ))}
    </>
  );

  return (
    <Screen>
      <PageHeader title="Prodaja po subagentima" eyebrow="Ald1n CMS · Izveštaji" name={bootstrap?.user.name} />

      <FilterBar scroll>
        {PERIODS.map((option) => (
          <FilterChip key={option.value} label={option.label} active={period === option.value} onPress={() => setPeriod(option.value)} />
        ))}
      </FilterBar>
      <SegmentedChoice
        accessibilityLabel="Obuhvat porudžbina"
        value={scope}
        options={SCOPES}
        onChange={(value) => setScope(value as SubagentSalesScope)}
      />
      {subagent !== '' || report?.subagents ? (
        <SelectSheet
          label="Subagent"
          value={subagent}
          onChange={setSubagent}
          options={[
            { value: '', label: 'Svi subagenti' },
            { value: 'direct', label: 'Direktna prodaja' },
            ...(report?.subagents ?? []).map((item) => ({ value: String(item.id), label: item.label })),
          ]}
        />
      ) : null}

      {query.isLoading ? <LoadingState label="Učitavanje izveštaja…" /> : null}
      {query.isError ? <ErrorState error={query.error} onRetry={() => void query.refetch()} /> : null}

      {report && !query.isError ? (
        <View style={[styles.results, query.isPlaceholderData ? styles.stale : null]}>
          <Card style={styles.card}>
            <Text style={styles.title}>Ukupno · {report.period_label}</Text>
            {figures(report.totals)}
            {report.totals.missing_lines > 0 ? (
              <Text style={styles.label}>
                Bez nabavne cene: {report.totals.missing_lines} stavki ({formatMoney(report.totals.missing_revenue)}), nisu u zaradi.
              </Text>
            ) : null}
          </Card>

          {report.data.length === 0 ? <Text style={styles.label}>Nema prodaje za izabrani period.</Text> : null}
          {report.data.map((row) => (
            <Card key={`${row.subagent_id ?? row.label}`} style={styles.card}>
              <Text style={styles.title}>{row.label}</Text>
              <Text style={styles.label}>Udeo u prometu {formatDecimal(row.share)}%</Text>
              {figures(row)}
            </Card>
          ))}
          {report.truncated ? <Text style={styles.label}>Prikazani su samo najveći redovi po prometu.</Text> : null}
        </View>
      ) : null}
    </Screen>
  );
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    results: { gap: spacing.md },
    stale: { opacity: 0.55 },
    card: { gap: spacing.xs },
    title: { ...typography.h3, color: theme.ink },
    line: { flexDirection: 'row', flexWrap: 'wrap', justifyContent: 'space-between', gap: spacing.sm },
    label: { ...typography.small, color: theme.muted },
    value: { ...typography.label, color: theme.ink },
  });
}
