export const SERVER_KEY = 'server_url';
export const SERVER_HISTORY_KEY = 'server_history';

/** Turns what a person types ("192.168.1.10", "shop-pc.local:8806") into the full API address. Throws if it is not an address. */
export function serverUrl(input: string): string {
  const text = input.trim();
  const url = new URL(/^https?:\/\//i.test(text) ? text : `http://${text}`);
  // browsers accept spaces and symbols in a host name, so check it here
  if (!/^[a-z0-9.-]+$/i.test(url.hostname)) throw new Error('not an address');
  // no port typed: the backend's port
  if (!url.port && url.protocol === 'http:') url.port = '8806';
  return `${url.protocol}//${url.host}/api/v1`;
}
