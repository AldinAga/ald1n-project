import { memo } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { router, type Href } from 'expo-router';
import { Pressable, RefreshControl, StyleSheet, Text, View } from 'react-native';
import { PageHeader } from '@/components/layout/page-header';
import { Screen } from '@/components/layout/screen';
import { Card } from '@/components/ui/card';
import { Glyph, type GlyphName } from '@/components/ui/glyph';
import { OperatorRow } from '@/components/ui/operator-row';
import { EmptyState } from '@/components/ui/states';
import { radii, spacing, typography, type AppColors } from '@/constants/theme';
import { hasAdminAccess } from '@/features/admin/admin-access';
import { apiAdmin } from '@/features/admin/admin-api';
import { adminQueryKeys } from '@/features/admin/admin-query-keys';
import { apiAdminOrders } from '@/features/admin/orders-admin-api';
import { shouldRetryQuery } from '@/lib/api/query-retry';
import {
  apiAdminReports,
  type AdminReportTrendPoint,
} from '@/features/admin/reports-admin-api';
import { useAuth, useNotificationUnread } from '@/features/auth/auth-provider';
import { useMoneyPresentation } from '@/features/preferences/money-presentation';
import { useCart } from '@/features/cart/cart-provider';
import { useAppTheme, useThemedStyles } from '@/theme/app-theme';

// MOBILE_V0_6_HOME_DASHBOARD_PARITY_V1
// MOBILE_BUILD16_HOME_REDESIGN_BATCH125

// MOBILE_V0_7_COMMISSION_RELEASE_CRITICAL_VISIBILITY
const HOME_REPORT_PARAMS = {
  report_type: 'management_summary' as const,
};

type HomeAction = {
  title: string;
  copy: string;
  glyph: GlyphName;
  route: '/catalog' | '/admin/catalog/create' | '/cart' | '/orders' | '/commissions' | '/warranties' | '/after-sales' | '/portal/messages' | '/admin' | '/account';
};

export default function HomeScreen() {
  const { colors: themeColors } = useAppTheme();
  const styles = useThemedStyles(createStyles);
  const { formatPrimaryMoney } = useMoneyPresentation();

  const { bootstrap, refreshBootstrap, hasFeature, can } = useAuth();
  const queryClient = useQueryClient();
  const { itemCount } = useCart();
  const unread = useNotificationUnread();
  const user = bootstrap?.user;
  const adminAllowed = hasAdminAccess({
    permissions: bootstrap?.permissions ?? [],
    roleSlug: bootstrap?.user.role?.slug,
  });
  const reportsAllowed = can('reports.view');
  const isSuperAdmin = bootstrap?.user.role?.slug === 'superadmin';
  const foundationQuery = useQuery({
    queryKey: adminQueryKeys.foundation(),
    queryFn: apiAdmin.foundation,
    enabled: isSuperAdmin,
    staleTime: 60_000,
  });
  const reportQuery = useQuery({
    queryKey: adminQueryKeys.managementReport(HOME_REPORT_PARAMS),
    queryFn: () => apiAdminReports.management(HOME_REPORT_PARAMS),
    enabled: reportsAllowed,
    staleTime: 60_000,
  });
  const report = reportQuery.data?.data;
  const inventoryValuation = isSuperAdmin ? foundationQuery.data?.inventory_valuation ?? null : null;

  // MOBILE_V0_9_HOME_INFORMATION_ARCHITECTURE_BATCH5C
  const quickActions = [
    can('catalog.manage_products') ? { title: 'Dodaj artikal', copy: 'Kreiraj novi artikal', glyph: 'add' as const, route: '/admin/catalog/create' as const } : null,
    hasFeature('order_create') ? { title: 'Korpa', copy: itemCount ? `${itemCount} komada spremno` : 'Pripremi novu porudžbinu', glyph: 'cart' as const, route: '/cart' as const } : null,
  ].filter(Boolean) as HomeAction[];

  const myActivities = [
    // SubAgent has no Nalog tab; the header avatar and this shortcut both open /account.
    bootstrap?.user.role?.slug === 'user' ? { title: 'Moj nalog', copy: 'Profil, sigurnost, uređaji i brisanje naloga', glyph: 'account' as const, route: '/account' as const } : null,
    can('commissions.view_own') ? { title: 'Moje provizije', copy: 'Obračun i status isplate', glyph: 'commission' as const, route: '/commissions' as const } : null,
    can('warranties.view_own') ? { title: 'Moje garancije', copy: 'Garantni listovi i održavanje', glyph: 'warranty' as const, route: '/warranties' as const } : null,
    can('after_sales.view_own') ? { title: 'Reklamacije i servis', copy: 'Postprodajni slučajevi i komunikacija', glyph: 'service' as const, route: '/after-sales' as const } : null,
    hasFeature('customer_portal') ? { title: 'Poruke podršci', copy: 'Razgovori sa podrškom i pitanja uz porudžbine', glyph: 'messages' as const, route: '/portal/messages' as const } : null,
  ].filter(Boolean) as HomeAction[];

  // MOBILE_BATCH518B_HOME_ADMIN_ENTRY
  const adminActions = [
    adminAllowed ? { title: 'Administracija', copy: 'Otvori grupisani administratorski radni prostor', glyph: 'admin' as const, route: '/admin' as const } : null,
  ].filter(Boolean) as HomeAction[];

  const refreshHome = () => {
    void refreshBootstrap().catch(() => undefined);
    void queryClient.invalidateQueries({ queryKey: adminQueryKeys.adminShippingSummary() });
    if (reportsAllowed) void reportQuery.refetch();
    if (isSuperAdmin) void foundationQuery.refetch();
  };

  return (
    <Screen
      refreshControl={(
        <RefreshControl
          refreshing={(reportsAllowed && reportQuery.isFetching) || (isSuperAdmin && foundationQuery.isFetching)}
          onRefresh={refreshHome}
          tintColor={themeColors.primary}
        />
      )}
    >
      <PageHeader title="Početna" eyebrow="Ald1n CMS" name={user?.name} />

      {can('orders.manage') ? <ShippingCards /> : null}

      <View style={styles.hero}>
        <View style={styles.heroAccent} />
        <View style={styles.workspaceState}>
          <View style={styles.workspaceDot} />
          <Text style={styles.workspaceLabel} numberOfLines={1} ellipsizeMode="tail">Aktivan radni prostor</Text>
        </View>
        <Text style={styles.greeting}>
          Dobro došli, {user?.first_name ?? user?.name?.split(' ')[0] ?? 'korisniče'}.
        </Text>
        <Text style={styles.heroCopy}>
          Najvažniji poslovni podaci, obaveze i radni tokovi na jednom mestu.
        </Text>
        <View style={styles.heroMeta}>
          <Text style={styles.heroMetaLabel} numberOfLines={1}>Uloga</Text>
          <Text style={styles.heroMetaValue} numberOfLines={1} ellipsizeMode="tail">{user?.role?.name ?? 'Korisnik'}</Text>
        </View>
      </View>

      {/* MOBILE_V0_9_HOME_FOCUS_SECTION_BATCH5C */}
      <HomeFocusPanel
        unread={unread}
        itemCount={itemCount}
        completedOrders={report?.summary.orders_count ?? null}
        receivablesOpen={reportsAllowed && can('receivables.manage') ? report?.receivables.open_orders ?? null : null}
        notificationsAllowed={hasFeature('notifications')}
        cartAllowed={hasFeature('order_create')}
        // Broj je iz izveštaja za sve porudžbine, pa pločica ima smisla samo uz admin listu.
        ordersRoute={can('orders.manage') ? { pathname: '/admin/orders', params: { status: 'completed' } } : null}
      />

      {reportsAllowed ? (
        <View style={styles.dashboardSection}>
          <View style={styles.sectionHead}>
            <View style={styles.sectionCopy}>
              <Text style={styles.sectionEyebrow}>Poslovni pregled</Text>
              <Text style={styles.sectionTitle}>Dashboard</Text>
              <Text style={styles.sectionSubtitle}>
                {report?.period_label ?? 'Tekući mesec'}
              </Text>
            </View>
            <Pressable
              accessibilityRole="button"
              accessibilityLabel="Detalji poslovnog pregleda"
              onPress={() => router.push('/admin/reports')}
              style={({ pressed }) => [styles.sectionLinkTarget, pressed && styles.pressed]}
            >
              <Text style={styles.sectionLink} numberOfLines={1}>Detalji ›</Text>
            </Pressable>
          </View>

          {reportQuery.isLoading ? (
            <DashboardSkeleton />
          ) : reportQuery.isError ? (
            <Card muted style={styles.stateCard}>
              <Text style={styles.stateTitle}>Dashboard trenutno nije dostupan</Text>
              <Text style={styles.stateCopy}>Ostatak aplikacije radi normalno. Povuci nadole za novi pokušaj.</Text>
              <Pressable
                accessibilityRole="button"
                accessibilityLabel="Pokušaj ponovo učitati dashboard"
                onPress={() => void reportQuery.refetch()}
                style={({ pressed }) => [styles.retry, pressed && styles.pressed]}
              >
                <Text style={styles.retryLabel} numberOfLines={1}>Pokušaj ponovo</Text>
              </Pressable>
            </Card>
          ) : report ? (
            <>
              <View style={styles.kpiGrid}>
                <DashboardMetric
                  label="Prihod ovog meseca"
                  value={formatPrimaryMoney(report.summary.revenue_rsd, 'RSD')}
                  meta={`${report.summary.orders_count} završenih porudžbina`}
                  tone="primary"
                />
                <DashboardMetric
                  label="Bruto dobit"
                  value={formatPrimaryMoney(report.summary.gross_profit_rsd, 'RSD')}
                  meta={`Marža ${report.summary.gross_margin_percent.toFixed(1)}%`}
                  tone="success"
                />
                <DashboardMetric
                  label="Neto doprinos"
                  value={formatPrimaryMoney(report.summary.net_contribution_rsd, 'RSD')}
                  meta={`Pokrivenost troška ${report.summary.cost_coverage_percent.toFixed(1)}%`}
                  tone="accent"
                />
                <DashboardMetric
                  label="Otvoreno potraživanje"
                  value={formatPrimaryMoney(report.summary.outstanding_rsd, 'RSD')}
                  meta={`${report.receivables.open_orders} otvorenih porudžbina`}
                  tone="danger"
                />
              {/* MOBILE_V0_9_SUPERADMIN_HOME_INVENTORY_VALUE_KPIS */}
              {inventoryValuation ? (
                <>
                  <DashboardMetric
                    label="Vrednost lagera po nabavnoj ceni"
                    value={formatPrimaryMoney(inventoryValuation.purchase_value_rsd, 'RSD')}
                    meta={inventoryValuation.missing_cost_items === 0 ? 'Sve stavke sa lagerom imaju nabavnu cenu' : String(inventoryValuation.missing_cost_items) + ' artikala sa lagerom bez nabavne cene'}
                    tone="accent"
                    route="/admin/inventory"
                  />
                  <DashboardMetric
                    label="Vrednost robe po prodajnoj ceni"
                    value={formatPrimaryMoney(inventoryValuation.sale_value_rsd, 'RSD')}
                    meta={inventoryValuation.missing_sale_value_items === 0 ? 'Prodajna vrednost kompletnog pozitivnog lagera' : String(inventoryValuation.missing_sale_value_items) + ' artikala bez obračunate prodajne vrednosti'}
                    tone="primary"
                    route="/admin/inventory"
                  />
                </>
              ) : null}
              </View>

              <SalesPulse points={report.trend} periodLabel={report.period_label} />

              <Card style={styles.focusCard}>
                <View style={styles.focusHeading}>
                  <View>
                    <Text style={styles.sectionEyebrow}>Operativni signal</Text>
                    <Text style={styles.focusTitle}>Operativni signal</Text>
                  </View>
                  <Glyph name="info" size={22} color={themeColors.primary} />
                </View>
                <FocusRow
                  label="Porudžbine"
                  value={`${report.summary.orders_count} završeno · ${report.summary.units_count} komada`}
                  last={false}
                />
                <FocusRow
                  label="Postprodaja"
                  value={`${report.after_sales.open} otvoreno · ${report.after_sales.overdue} preko roka`}
                  last={false}
                />
                <FocusRow
                  label="Lager"
                  value={`${report.inventory.items_count} stavki · ${report.inventory.slow_items} sporo obrtnih`}
                  last
                />
              </Card>
            </>
          ) : null}
        </View>
      ) : (
        <View style={styles.metrics}>
          <HomeUnreadMetric />
          <Metric value={String(bootstrap?.permissions.length ?? 0)} label="Dozvole" tone="accent" />
          <Metric value={bootstrap?.app.api_version ?? 'v1'} label="API" tone="success" />
        </View>
      )}

      {quickActions.length > 0 ? (
        <>
          <View style={styles.sectionHead}>
            <Text style={styles.sectionTitle}>Brze akcije</Text>
            <Text style={styles.sectionMeta}>{quickActions.length} dostupno</Text>
          </View>
          <View style={styles.actions}>
            <HomeActionList actions={quickActions} variant="primary" />
          </View>
        </>
      ) : null}

      {/* MOBILE_V0_9_HOME_MY_ACTIVITIES_BATCH5C */}
      {myActivities.length > 0 ? (
        <>
          <View style={styles.sectionHead}>
            <Text style={styles.sectionTitle}>Moje aktivnosti</Text>
            <Text style={styles.sectionMeta}>{myActivities.length} dostupno</Text>
          </View>
          <View style={styles.actions}>
            <HomeActionList actions={myActivities} variant="soft" />
          </View>
        </>
      ) : null}

      {/* MOBILE_V0_9_HOME_ADMINISTRATION_BATCH5C */}
      {adminActions.length > 0 ? (
        <>
          <View style={styles.sectionHead}>
            <Text style={styles.sectionTitle}>Administracija</Text>
            <Text style={styles.sectionMeta}>Radni prostor</Text>
          </View>
          <View style={styles.actions}>
            <HomeActionList actions={adminActions} variant="soft" />
          </View>
        </>
      ) : null}

      {!reportsAllowed && quickActions.length + myActivities.length + adminActions.length === 0 ? (
        <EmptyState title="Još nema radnih akcija" message="Kada ti administrator dodeli dozvole, brze akcije će se pojaviti ovde." />
      ) : null}
    </Screen>
  );
}

function ShippingCards() {
  const styles = useThemedStyles(createStyles);
  const query = useQuery({
    queryKey: adminQueryKeys.adminShippingSummary(),
    queryFn: apiAdminOrders.shippingSummary,
    retry: (failureCount, error) => shouldRetryQuery(failureCount, error),
  });
  const summary = query.data?.data;
  // Server bez ove rute vraća 404: kartice se ne prikazuju.
  if (!summary || query.isError) return null;

  const cards = [
    { status: 'confirmed', label: 'Za slanje', count: summary.to_ship, late: 0 },
    { status: 'shipped', label: 'U isporuci', count: summary.in_transit, late: summary.overdue },
  ];

  return (
    <View style={styles.focusGrid}>
      {cards.map((card) => (
        <Pressable
          key={card.status}
          accessibilityRole="button"
          accessibilityLabel={`${card.label}: ${card.count}${card.late > 0 ? `, kasni ${card.late}` : ''}. Otvori spisak.`}
          onPress={() => router.push({ pathname: '/admin/orders', params: { status: card.status } })}
          style={({ pressed }) => [styles.focusSignal, styles.shippingCard, pressed && styles.pressed]}
        >
          <Text style={styles.focusSignalValue}>{card.label} ({card.count})</Text>
          {card.late > 0 ? <Text style={styles.lateLabel}>Kasni: {card.late}</Text> : null}
        </Pressable>
      ))}
    </View>
  );
}

function DashboardSkeleton() {
  const styles = useThemedStyles(createStyles);
  return (
    <View accessibilityRole="progressbar" accessibilityLabel="Učitavanje poslovnih podataka" accessibilityLiveRegion="polite" style={styles.kpiGrid}>
      {[0, 1, 2, 3].map((key) => (
        <View key={key} style={[styles.kpiPressable, styles.skeletonCard]}>
          <View style={[styles.skeletonLine, styles.skeletonShort]} />
          <View style={[styles.skeletonLine, styles.skeletonValue]} />
          <View style={[styles.skeletonLine, styles.skeletonMid]} />
        </View>
      ))}
    </View>
  );
}

function HomeActionList({ actions, variant = 'standard' }: { actions: HomeAction[]; variant?: 'standard' | 'primary' | 'soft' }) {
  const styles = useThemedStyles(createStyles);

  return (
    <View style={styles.operatorList}>
      {actions.map((action, index) => (
        <OperatorRow
          variant={variant}
          key={action.title}
          title={action.title}
          copy={action.copy}
          glyph={action.glyph}
          divider={index < actions.length - 1}
          onPress={() => router.push(action.route)}
        />
      ))}
    </View>
  );
}

function HomeFocusPanel({
  unread,
  itemCount,
  completedOrders,
  receivablesOpen,
  notificationsAllowed,
  cartAllowed,
  ordersRoute,
}: {
  unread: number;
  itemCount: number;
  completedOrders: number | null;
  receivablesOpen: number | null;
  notificationsAllowed: boolean;
  cartAllowed: boolean;
  ordersRoute: Href | null;
}) {
  const { colors: themeColors } = useAppTheme();
  const styles = useThemedStyles(createStyles);
  const signals: Array<{
    label: string;
    value: string;
    glyph: GlyphName;
    color: string;
    surface: string;
    route: Href;
  }> = [
    ...(notificationsAllowed ? [{
      label: 'Obaveštenja',
      value: String(unread),
      glyph: 'bell' as const,
      color: themeColors.info,
      surface: themeColors.infoSoft,
      route: '/notifications' as const,
    }] : []),
    ...(cartAllowed ? [{
      label: 'Korpa',
      value: String(itemCount),
      glyph: 'cart' as const,
      color: themeColors.primary,
      surface: themeColors.primarySoft,
      route: '/cart' as const,
    }] : []),
  ];

  if (completedOrders !== null && ordersRoute) {
    signals.push({
      label: 'Završene porudžbine',
      value: String(completedOrders),
      glyph: 'orders',
      color: themeColors.success,
      surface: themeColors.successSoft,
      route: ordersRoute,
    });
  }

  if (receivablesOpen !== null) {
    signals.push({
      label: 'Otvorena potraživanja',
      value: String(receivablesOpen),
      glyph: 'report',
      color: themeColors.warning,
      surface: themeColors.warningSoft,
      route: '/admin/receivables',
    });
  }

  return (
    <>
      <View style={styles.sectionHead}>
        <Text style={styles.sectionTitle} numberOfLines={1}>Fokus danas</Text>
        <Text style={styles.sectionMeta} numberOfLines={1} ellipsizeMode="tail">
          {unread > 0 ? `${unread} novih` : 'Sve pod kontrolom'}
        </Text>
      </View>
      <View style={styles.focusGrid}>
        {signals.map((signal) => (
          <Pressable
            key={signal.label}
            accessibilityRole="button"
            accessibilityLabel={`${signal.label}: ${signal.value}. Otvori pregled.`}
            onPress={() => router.push(signal.route)}
            style={({ pressed }) => [styles.focusSignal, pressed && styles.pressed]}
          >
            <View style={[styles.focusSignalIcon, { backgroundColor: signal.surface }]}>
              <Glyph name={signal.glyph} size={20} color={signal.color} />
            </View>
            <Text style={styles.focusSignalValue} numberOfLines={1}>{signal.value}</Text>
            <Text style={styles.focusSignalLabel} numberOfLines={2} ellipsizeMode="tail">{signal.label}</Text>
          </Pressable>
        ))}
      </View>
    </>
  );
}

const HomeUnreadMetric = memo(function HomeUnreadMetric() {
  const unread = useNotificationUnread();

  return <Metric value={String(unread)} label="Nepročitano" tone="primary" />;
});

function DashboardMetric({
  value,
  label,
  meta,
  tone,
  route = '/admin/reports',
}: {
  value: string;
  label: string;
  meta: string;
  tone: 'primary' | 'accent' | 'success' | 'danger';
  route?: '/admin/reports' | '/admin/inventory';
}) {
  const toneStyles = useThemedStyles(createToneStyles);
  const styles = useThemedStyles(createStyles);

  return (
    <Pressable
      accessibilityRole="button"
      accessibilityLabel={`${label}: ${value}. ${meta}`}
      onPress={() => router.push(route)}
      style={({ pressed }) => [styles.kpiPressable, pressed && styles.pressed]}
    >
      <Card style={styles.dashboardMetricCard}>
        <View style={styles.metricHead}>
          <View style={[styles.metricDot, toneStyles[tone]]} />
          <Text style={styles.dashboardMetricLabel} numberOfLines={3} ellipsizeMode="tail">{label}</Text>
        </View>
        <Text style={styles.dashboardMetricValue} numberOfLines={2} adjustsFontSizeToFit minimumFontScale={0.8}>{value}</Text>
        <Text style={styles.dashboardMetricMeta} numberOfLines={3} ellipsizeMode="tail">{meta}</Text>
      </Card>
    </Pressable>
  );
}

function SalesPulse({
  points,
  periodLabel,
}: {
  points: AdminReportTrendPoint[];
  periodLabel: string;
}) {
  const styles = useThemedStyles(createStyles);
  const visible = points.slice(-7);
  const maximum = Math.max(1, ...visible.map((point) => point.revenue_rsd));

  return (
    <Card style={styles.pulseCard}>
      <View style={styles.pulseHeading}>
        <View>
          <Text style={styles.sectionEyebrow}>Finansijski puls</Text>
          <Text style={styles.focusTitle}>Trend prodaje</Text>
        </View>
        <Text style={styles.sectionMeta}>{periodLabel}</Text>
      </View>

      {visible.length > 0 ? (
        <View style={styles.chart}>
          {visible.map((point) => {
            const height = Math.max(6, Math.round((point.revenue_rsd / maximum) * 72));
            const label = point.period.length >= 5 ? point.period.slice(-5) : point.period;

            return (
              <View key={point.period} style={styles.chartColumn}>
                <View style={[styles.chartBar, { height }]} />
                <Text style={styles.chartLabel}>{label}</Text>
              </View>
            );
          })}
        </View>
      ) : (
        <Text style={styles.stateCopy}>Trend će se pojaviti kada postoje završene porudžbine.</Text>
      )}
    </Card>
  );
}

function FocusRow({
  label,
  value,
  last,
}: {
  label: string;
  value: string;
  last: boolean;
}) {
  const styles = useThemedStyles(createStyles);

  return (
    <View style={[styles.focusRow, !last && styles.focusRowBorder]}>
      <Text style={styles.focusLabel}>{label}</Text>
      <Text style={styles.focusValue}>{value}</Text>
    </View>
  );
}

function Metric({
  value,
  label,
  tone,
}: {
  value: string;
  label: string;
  tone: 'primary' | 'accent' | 'success';
}) {
  const toneStyles = useThemedStyles(createToneStyles);
  const styles = useThemedStyles(createStyles);

  return (
    <Card style={styles.metricCard}>
      <View style={[styles.metricDot, toneStyles[tone]]} />
      <Text style={styles.metricValue} numberOfLines={2} adjustsFontSizeToFit minimumFontScale={0.8}>{value}</Text>
      <Text style={styles.metricLabel} numberOfLines={1} ellipsizeMode="tail">{label}</Text>
    </Card>
  );
}

function createToneStyles(theme: AppColors) {
  return StyleSheet.create({
    primary: { backgroundColor: theme.primary },
    accent: { backgroundColor: theme.accent },
    success: { backgroundColor: theme.success },
    danger: { backgroundColor: theme.danger },
  });
}

function createStyles(theme: AppColors) {
  return StyleSheet.create({
    hero: {
      position: 'relative',
      overflow: 'hidden',
      minHeight: 168,
      borderRadius: radii.xl,
      padding: spacing.xl,
      backgroundColor: theme.hero,
      borderWidth: 1,
      borderColor: theme.heroMuted + '33',
      justifyContent: 'center',
      gap: spacing.sm,
    },
    heroAccent: {
      position: 'absolute',
      left: 0,
      top: 0,
      bottom: 0,
      width: 4,
      backgroundColor: theme.accent,
    },
    workspaceState: {
      alignSelf: 'flex-start',
      flexDirection: 'row',
      alignItems: 'center',
      gap: spacing.sm,
      marginBottom: spacing.xs,
    },
    workspaceDot: {
      width: 8,
      height: 8,
      borderRadius: 4,
      backgroundColor: theme.success,
    },
    workspaceLabel: {
      ...typography.small,
      flexShrink: 1,
      color: theme.heroMuted,
      fontWeight: '700',
    },
    greeting: { ...typography.h1, color: theme.white },
    heroCopy: { ...typography.body, color: theme.heroMuted },
    heroMeta: {
      alignSelf: 'flex-start',
      flexDirection: 'row',
      gap: spacing.sm,
      alignItems: 'center',
      marginTop: spacing.xs,
      paddingHorizontal: spacing.md,
      paddingVertical: spacing.sm,
      maxWidth: '100%',
      borderRadius: radii.md,
      backgroundColor: theme.heroMuted + '22',
    },
    heroMetaLabel: { ...typography.small, flexShrink: 0, color: theme.heroMuted },
    heroMetaValue: { ...typography.label, flexShrink: 1, color: theme.white, fontWeight: '700' },
    dashboardSection: { gap: spacing.md },
    sectionHead: {
      flexDirection: 'row',
      justifyContent: 'space-between',
      alignItems: 'center',
      gap: spacing.md,
    },
    sectionCopy: { flex: 1 },
    sectionEyebrow: {
      ...typography.small,
      color: theme.primary,
      fontWeight: '700',
      letterSpacing: 0.2,
    },
    sectionTitle: { ...typography.h2, color: theme.ink, flexShrink: 1 },
    sectionSubtitle: { ...typography.small, color: theme.muted, marginTop: 2 },
    sectionLinkTarget: { minHeight: 44, minWidth: 44, flexShrink: 0, justifyContent: 'center', alignItems: 'flex-end' },
    sectionLink: { ...typography.label, color: theme.primary },
    sectionMeta: { ...typography.small, color: theme.muted, flexShrink: 0 },
    focusGrid: {
      flexDirection: 'row',
      flexWrap: 'wrap',
      gap: spacing.sm,
    },
    focusSignal: {
      width: '48%',
      flexGrow: 1,
      minHeight: 112,
      padding: spacing.md,
      borderRadius: radii.lg,
      borderWidth: 1,
      borderColor: theme.line,
      backgroundColor: theme.surface,
    },
    focusSignalIcon: {
      width: 36,
      height: 36,
      borderRadius: radii.md,
      alignItems: 'center',
      justifyContent: 'center',
      marginBottom: spacing.md,
    },
    focusSignalValue: {
      ...typography.h2,
      color: theme.ink,
      fontVariant: ['tabular-nums'],
    },
    focusSignalLabel: {
      ...typography.small,
      color: theme.muted,
      marginTop: 2,
    },
    shippingCard: { minHeight: 72, justifyContent: 'center' },
    lateLabel: { ...typography.small, color: theme.danger, fontWeight: '700' },
    stateCard: { gap: spacing.xs },
    stateTitle: { ...typography.label, color: theme.ink },
    stateCopy: { ...typography.small, color: theme.muted },
    retry: {
      alignSelf: 'flex-start',
      minHeight: 44,
      justifyContent: 'center',
      paddingHorizontal: spacing.lg,
      borderRadius: radii.lg,
      borderWidth: 1,
      borderColor: theme.primary,
      backgroundColor: theme.primarySoft,
    },
    retryLabel: { ...typography.label, color: theme.primary, flexShrink: 0 },
    skeletonCard: {
      minHeight: 128,
      gap: spacing.sm,
      padding: spacing.md,
      borderRadius: radii.lg,
      borderWidth: 1,
      borderColor: theme.line,
      backgroundColor: theme.surface,
    },
    skeletonLine: { height: 10, borderRadius: radii.sm, backgroundColor: theme.primarySoft },
    skeletonShort: { width: '50%' },
    skeletonValue: { width: '80%', height: 18, marginTop: spacing.xs },
    skeletonMid: { width: '65%' },
    metricHead: { flexDirection: 'row', alignItems: 'center', gap: spacing.sm },
    kpiGrid: {
      flexDirection: 'row',
      flexWrap: 'wrap',
      gap: spacing.sm,
    },
    kpiPressable: { width: '48%', flexGrow: 1 },
    dashboardMetricCard: {
      minHeight: 128,
      gap: spacing.xs,
      borderRadius: radii.lg,
      padding: spacing.md,
    },
    dashboardMetricLabel: { ...typography.small, flex: 1, minWidth: 0, color: theme.muted },
    dashboardMetricValue: { ...typography.h3, color: theme.ink, marginTop: spacing.xs },
    dashboardMetricMeta: { ...typography.small, color: theme.muted },
    pulseCard: { gap: spacing.md },
    pulseHeading: {
      flexDirection: 'row',
      justifyContent: 'space-between',
      alignItems: 'flex-start',
      gap: spacing.md,
    },
    chart: {
      minHeight: 98,
      flexDirection: 'row',
      alignItems: 'flex-end',
      gap: spacing.sm,
      paddingTop: spacing.sm,
    },
    chartColumn: {
      flex: 1,
      height: 90,
      minWidth: 0,
      alignItems: 'center',
      justifyContent: 'flex-end',
      gap: 5,
    },
    chartBar: {
      width: '72%',
      minHeight: 6,
      borderRadius: radii.pill,
      backgroundColor: theme.primary,
    },
    chartLabel: { fontSize: 9, lineHeight: 12, color: theme.muted },
    focusCard: { gap: 0 },
    focusHeading: {
      flexDirection: 'row',
      justifyContent: 'space-between',
      alignItems: 'center',
      paddingBottom: spacing.sm,
    },
    focusTitle: { ...typography.h3, color: theme.ink, marginTop: 2 },
    focusRow: {
      minHeight: 54,
      flexDirection: 'row',
      justifyContent: 'space-between',
      alignItems: 'center',
      gap: spacing.md,
    },
    focusRowBorder: { borderBottomWidth: 1, borderBottomColor: theme.line },
    focusLabel: { ...typography.small, color: theme.muted },
    focusValue: { ...typography.label, color: theme.ink, flex: 1, textAlign: 'right' },
    metrics: { flexDirection: 'row', gap: spacing.sm },
    metricCard: { flex: 1, padding: spacing.md, gap: 3, borderRadius: radii.lg },
    metricDot: { width: 10, height: 10, borderRadius: 5, flexShrink: 0 },
    metricValue: { ...typography.h2, color: theme.ink },
    metricLabel: { ...typography.small, color: theme.muted },
    actions: { gap: spacing.md },
    operatorList: {
      overflow: 'hidden',
      borderRadius: radii.xl,
      borderWidth: 1,
      borderColor: theme.line,
      backgroundColor: theme.surface,
    },
    pressed: { transform: [{ scale: 0.99 }], opacity: 0.92 },

  });
}
