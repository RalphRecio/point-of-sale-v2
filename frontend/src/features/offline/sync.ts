import type { Product, Sale } from '@/features/pos/types';
import { api, ApiError } from '@/lib/api';
import { kv } from '@/lib/kv';

import { deviceHeaders, forgetRegistration, loadDevice, releaseInvoiceNumber } from './device';
import { getStatus, setStatus } from './status';

/** What the server needs to record a sale made on the tablet. */
export type SalePayload = {
  uuid: string;
  invoice_number: string;
  cashier_id: number;
  sold_at: string;
  customer: string | null;
  payment_method: Sale['payment_method'];
  discount: number;
  amount: number;
  total: number;
  lines: { id: number; quantity: number; price: number }[];
};

/** A sale kept on the tablet: the payload to send, plus what is needed to reprint its receipt. */
export type QueuedSale = { payload: SalePayload; receipt: Sale };

export type Cashier = { id: number; name: string; role: 'admin' | 'user'; pin_salt: string; pin_hash: string };

const QUEUE = 'queue:';

export async function listQueue(): Promise<QueuedSale[]> {
  const sales = await Promise.all((await kv.keys(QUEUE)).map((key) => kv.get<QueuedSale>(key)));
  return sales.filter((sale): sale is QueuedSale => sale !== null).sort((a, b) => a.payload.sold_at.localeCompare(b.payload.sold_at));
}

const refreshPending = async () => setStatus({ pending: (await kv.keys(QUEUE)).length });

export const loadCatalog = () => kv.get<Product[]>('catalog');
export const saveCatalog = (products: Product[]) => kv.set('catalog', products);
export const loadCashiers = async () => (await kv.get<Cashier[]>('cashiers')) ?? [];

/**
 * Records a sale from this tablet. It is written to the tablet first, then offered to the server.
 * Returns 'online' when the server has it, 'offline' when it is waiting on the tablet.
 * Throws when the server is reachable and refuses the sale (not enough stock, price changed).
 */
export async function recordSale(sale: QueuedSale): Promise<'online' | 'offline'> {
  const key = QUEUE + sale.payload.uuid;
  await kv.set(key, sale);

  try {
    await api('device/sales', {
      method: 'POST',
      body: { strict: true, sales: [sale.payload], pending: getStatus().pending },
      headers: await deviceHeaders(),
      timeoutMs: 6000,
    });
    await kv.remove(key);
    setStatus({ isOnline: true });
    return 'online';
  } catch (e) {
    if (e instanceof ApiError && e.status === 422) {
      // Refused while online: nothing was sold, so it must not stay in the queue.
      await kv.remove(key);
      await releaseInvoiceNumber(sale.payload.invoice_number);
      setStatus({ isOnline: true });
      throw e;
    }
    // Unreachable or failing server: the sale stays on the tablet and syncs later.
    setStatus({ isOnline: false });
    await refreshPending();
    return 'offline';
  }
}

let running: Promise<void> | null = null;

/** Sends waiting sales, then refreshes the tablet's copy of products and cashiers. Safe to call any time. */
export function syncNow(): Promise<void> {
  running ??= doSync().finally(() => {
    running = null;
  });
  return running;
}

async function doSync(): Promise<void> {
  const device = await loadDevice();
  await refreshPending();
  if (!device.key) return;

  try {
    const headers = await deviceHeaders();
    const queue = await listQueue();

    if (queue.length > 0) {
      const { data } = await api<{ data: { uuid: string }[] }>('device/sales', {
        method: 'POST',
        body: { sales: queue.map((sale) => sale.payload), pending: 0 },
        headers,
        timeoutMs: 20000,
      });
      await Promise.all(data.map((saved) => kv.remove(QUEUE + saved.uuid)));
    }

    const { data } = await api<{ data: { products: Product[]; cashiers: Cashier[] } }>('device/bootstrap', { headers, timeoutMs: 20000 });
    await saveCatalog(data.products);
    await kv.set('cashiers', data.cashiers);

    setStatus({ isOnline: true, version: getStatus().version + 1 });
  } catch (e) {
    setStatus({ isOnline: !(e instanceof ApiError && e.status === 0) });
    // Waiting sales stay on the tablet; the next admin login registers it again and they sync then.
    if (e instanceof ApiError && e.status === 401) await forgetRegistration();
  } finally {
    await refreshPending();
  }
}
