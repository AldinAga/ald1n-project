# MCP: postprodaja, garancije i prodaja po subagentima

Tri alata samo za čitanje. Vrijede ista pravila kao za ostale: MCP token aktivnog SuperAdministratora, Gate dozvola, redakcija ličnih podataka (`MCP_REDACT_PII`), najviše 50 redova po stranici i audit zapis svakog poziva.

| Alat | Dozvola | Argumenti |
| --- | --- | --- |
| `after_sales_list` | `after_sales.manage` | `status`, `open_only`, `page`, `limit` |
| `warranties_list` | `warranties.manage` | `expiring_in_days`, `page`, `limit` |
| `subagent_sales` | `reports.view` | `period`, `date_from`, `date_to`, `scope`, `page`, `limit` |

Doseg po ulozi je isti kao na webu. `subagent_sales` koristi `SubagentSalesReportService`, pa se brojevi slažu sa stranicom izvještaja. `warranties_list` ne vraća garancije koje još čekaju isporuku.
