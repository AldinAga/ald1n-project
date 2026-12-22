import { File, Paths } from 'expo-file-system';
import { Platform } from 'react-native';

import { apiDownload } from '@/lib/api/client';

async function openPdf(path: string, name: string, title: string): Promise<void> {
  const response = await apiDownload(path);
  const bytes = response.bytes;

  if (bytes.byteLength === 0) throw new Error('Server je vratio prazan PDF.');
  if (response.contentLength !== null && response.contentLength !== bytes.byteLength) {
    throw new Error('PDF nije preuzet u celosti.');
  }

  const contentType = (response.contentType ?? '').split(';', 1)[0]?.trim().toLowerCase() ?? '';
  const signed = bytes[0] === 0x25 && bytes[1] === 0x50 && bytes[2] === 0x44 && bytes[3] === 0x46 && bytes[4] === 0x2d;
  if (contentType !== 'application/pdf' || !signed) throw new Error('Server nije vratio ispravan PDF.');

  if (Platform.OS === 'web') throw new Error('Otvaranje PDF-a je dostupno u mobilnoj aplikaciji.');

  const file = new File(Paths.cache, name);
  file.create({ overwrite: true, intermediates: true });
  await file.write(bytes);
  if (!file.exists || file.size !== bytes.byteLength) {
    if (file.exists) file.delete();
    throw new Error('PDF nije moguće bezbedno sačuvati u privremeni prostor aplikacije.');
  }

  const Sharing = await import('expo-sharing');
  if (!await Sharing.isAvailableAsync()) {
    throw new Error('Sistemsko otvaranje PDF dokumenta nije dostupno na ovom uređaju.');
  }
  await Sharing.shareAsync(file.uri, { mimeType: 'application/pdf', dialogTitle: title });
}

export async function openCommissionStatementPdf(month: string): Promise<void> {
  if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(month)) throw new Error('Mesec mora biti u formatu YYYY-MM.');
  await openPdf(`commissions/statement.pdf?month=${month}`, `obracun-provizija-${month}.pdf`, 'Obračun provizija');
}

export async function openCommissionPayoutPdf(payoutId: number): Promise<void> {
  if (!Number.isInteger(payoutId) || payoutId <= 0) throw new Error('Neispravan identifikator isplate.');
  await openPdf(`commissions/payouts/${payoutId}.pdf`, `potvrda-isplate-${payoutId}.pdf`, 'Potvrda isplate');
}
