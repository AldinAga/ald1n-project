import { ApiError } from '@/lib/api/client';

/** Poruka za korisnika: prva greška polja iz API-ja, pa poruka greške, pa zadani tekst. */
export function apiErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof ApiError) return error.firstFieldError() ?? error.message;
  if (error instanceof Error && error.message) return error.message;
  return fallback;
}

/** Povlačenje naloga: 403 znači da nije SuperAdministrator, 422 prikazuje poruku validacije sa servera. */
export function retirementErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof ApiError && error.status === 403) return 'Samo SuperAdministrator može povući nalog.';
  return apiErrorMessage(error, fallback);
}

/** Kao apiErrorMessage, uz srpski tekst za 403 (CRM/narudžbina van dosega) i 422 za datum isporuke u budućnosti. */
export function friendlyApiErrorMessage(error: unknown, fallback: string): string {
  if (error instanceof ApiError) {
    if (error.status === 403) return 'Nemate pristup ovom zapisu. Moguće je da pripada drugom području rada.';
    if (error.status === 422 && error.errors?.delivered_at?.length) {
      return 'Datum isporuke ne može biti u budućnosti. Izaberi trenutak do sada.';
    }
  }
  return apiErrorMessage(error, fallback);
}
