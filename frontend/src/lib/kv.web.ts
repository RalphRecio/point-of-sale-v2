// Browser version of the tablet's local storage (development and the admin PC).
const PREFIX = 'pos:';

export const kv = {
  async get<T>(key: string): Promise<T | null> {
    try {
      const text = localStorage.getItem(PREFIX + key);
      return text === null ? null : (JSON.parse(text) as T);
    } catch {
      return null;
    }
  },
  async set(key: string, value: unknown): Promise<void> {
    localStorage.setItem(PREFIX + key, JSON.stringify(value));
  },
  async remove(key: string): Promise<void> {
    localStorage.removeItem(PREFIX + key);
  },
  async keys(prefix: string): Promise<string[]> {
    return Object.keys(localStorage)
      .filter((key) => key.startsWith(PREFIX + prefix))
      .map((key) => key.slice(PREFIX.length));
  },
};
