import { File, Paths } from 'expo-file-system';
import * as Sharing from 'expo-sharing';

import { apiUrl, authHeaders } from './api';

/** Downloads an export from the server, then opens the tablet's share sheet so it can be saved or sent. */
export async function downloadFile(path: string, filename: string) {
  const file = await File.downloadFileAsync(apiUrl(path), new File(Paths.cache, filename), {
    headers: authHeaders(),
    idempotent: true,
  });
  await Sharing.shareAsync(file.uri);
}
