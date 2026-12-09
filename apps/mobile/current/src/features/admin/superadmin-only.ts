import { ApiError } from '@/lib/api/client';

export const SUPERADMIN_ONLY_MESSAGE = 'Ovu radnju može da izvrši samo SuperAdministrator.';

/** Server vraća 403 za radnje rezervisane za SuperAdministratora: prikaži jasnu poruku umesto sirove greške. */
export function superAdminAwareMessage(error: unknown, fallback = 'Greška.'): string {
  if (error instanceof ApiError && error.status === 403) return SUPERADMIN_ONLY_MESSAGE;
  return error instanceof Error ? error.message : fallback;
}
