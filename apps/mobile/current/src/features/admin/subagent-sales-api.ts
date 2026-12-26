// Author: Ald1n <https://ald1n.com>
import { apiRequest } from '@/lib/api/client';

export type SubagentSalesPeriod = 'today' | '7d' | '30d' | 'month' | 'prev_month' | 'year';
export type SubagentSalesScope = 'completed' | 'active' | 'all';

export type SubagentSalesTotals = {
  orders: number;
  units: number;
  revenue: number;
  gross: number;
  margin: number;
  commission: number;
  paid: number;
  unpaid: number;
  net: number;
  avg: number;
  share: number;
  missing_lines: number;
  missing_revenue: number;
};

export type SubagentSalesRow = SubagentSalesTotals & { subagent_id: number | null; label: string };

export type SubagentSalesResponse = {
  data: SubagentSalesRow[];
  totals: SubagentSalesTotals;
  period_label: string;
  truncated: boolean;
  /** Missing until the server supports the subagent filter. */
  subagents?: Array<{ id: number; label: string }>;
};

/** subagent: '' = all, 'direct' = direct sales, otherwise a subagent id. */
export const apiSubagentSales = (period: SubagentSalesPeriod, scope: SubagentSalesScope, subagent: string) =>
  apiRequest<SubagentSalesResponse>(
    `admin/reports/subagents?period=${period}&scope=${scope}${subagent ? `&subagent=${encodeURIComponent(subagent)}` : ''}`,
  );
