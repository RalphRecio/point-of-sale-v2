import { Directory, File, Paths } from 'expo-file-system';

// The tablet's own storage for offline work: one small JSON file per record, so saving a sale
// never rewrites (and can never damage) any other sale.
// shortcut: plain files, fine for a queue of hundreds; move to SQLite if a tablet must hold thousands.
const dir = new Directory(Paths.document, 'pos');
const fileFor = (key: string) => new File(dir, `${encodeURIComponent(key)}.json`);

export const kv = {
  async get<T>(key: string): Promise<T | null> {
    const file = fileFor(key);
    if (!file.exists) return null;
    try {
      return JSON.parse(await file.text()) as T;
    } catch {
      return null;
    }
  },
  async set(key: string, value: unknown): Promise<void> {
    if (!dir.exists) dir.create({ intermediates: true });
    await fileFor(key).write(JSON.stringify(value));
  },
  async remove(key: string): Promise<void> {
    const file = fileFor(key);
    if (file.exists) file.delete();
  },
  async keys(prefix: string): Promise<string[]> {
    if (!dir.exists) return [];
    return dir.list()
      .filter((entry) => entry instanceof File)
      .map((entry) => decodeURIComponent(entry.name.replace(/\.json$/, '')))
      .filter((key) => key.startsWith(prefix));
  },
};
