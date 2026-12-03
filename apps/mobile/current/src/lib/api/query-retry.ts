// Client errors (HTTP 400-499) repeat identically, so a retry only adds load.
export function shouldRetryQuery(failureCount: number, error: unknown, maxFailures = 1): boolean {
  const status = (error as { name?: unknown; status?: unknown } | null)?.status;
  const isClientError = (error as { name?: unknown } | null)?.name === 'ApiError'
    && typeof status === 'number' && status >= 400 && status <= 499;
  return !isClientError && failureCount < maxFailures;
}
