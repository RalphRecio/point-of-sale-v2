import { apiUrl, authHeaders } from './api';

/** In the browser the export is saved as a normal download. */
export async function downloadFile(path: string, filename: string) {
  const response = await fetch(apiUrl(path), { headers: authHeaders() });
  if (!response.ok) throw new Error(`Export failed (${response.status}).`);

  const link = document.createElement('a');
  link.href = URL.createObjectURL(await response.blob());
  link.download = filename;
  link.click();
  URL.revokeObjectURL(link.href);
}
