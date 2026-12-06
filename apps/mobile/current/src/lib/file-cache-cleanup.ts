import { Directory, File, Paths } from 'expo-file-system';

// Names of private downloads written to Paths.cache by the export/document/attachment callers.
export const PRIVATE_CACHE_PREFIXES = [
  'admin-',
  'data-quality-',
  'order-private-',
  'warranty-',
  'after-sales-',
  'field-work-',
] as const;

export function isPrivateCacheFileName(name: string): boolean {
  return PRIVATE_CACHE_PREFIXES.some((prefix) => name.startsWith(prefix));
}

// Never call right after shareAsync: the receiving app may still read the file.
export function clearPrivateFileCache(): void {
  try {
    for (const entry of new Directory(Paths.cache).list()) {
      if (!(entry instanceof File) || !isPrivateCacheFileName(entry.name)) continue;
      try {
        entry.delete();
      } catch {
        // Best effort: one locked file must not stop the rest.
      }
    }
  } catch {
    // Cache directory unreadable: nothing to clean.
  }
}
