import * as Crypto from 'expo-crypto';

import { api } from '@/lib/api';
import { kv } from '@/lib/kv';

import { setStatus } from './status';

type Device = { uuid: string; prefix: string | null; key: string | null; counter: number };

let device: Device | null = null;

export async function loadDevice(): Promise<Device> {
  if (!device) {
    device = (await kv.get<Device>('device')) ?? { uuid: newUuid(), prefix: null, key: null, counter: 0 };
    await kv.set('device', device);
    setStatus({ isRegistered: device.key !== null, prefix: device.prefix });
  }
  return device;
}

/** Called with an admin logged in: the server gives this tablet its receipt prefix and sync key. */
export async function registerDevice(): Promise<void> {
  const current = await loadDevice();
  if (current.key) return;

  const { data } = await api<{ data: { prefix: string; key: string } }>('devices/register', { method: 'POST', body: { uuid: current.uuid } });
  device = { ...current, prefix: data.prefix, key: data.key };
  await kv.set('device', device);
  setStatus({ isRegistered: true, prefix: data.prefix });
}

/** The server no longer knows this tablet (switched off by an admin, or the database was restored). */
export async function forgetRegistration(): Promise<void> {
  const current = await loadDevice();
  device = { ...current, key: null };
  await kv.set('device', device);
  setStatus({ isRegistered: false });
}

export async function deviceHeaders(): Promise<Record<string, string>> {
  const current = await loadDevice();
  return { 'X-Device-Uuid': current.uuid, 'X-Device-Key': current.key ?? '' };
}

/** The next receipt number of this tablet, for example T1-000123. Saved before it is used. */
export async function takeInvoiceNumber(): Promise<string> {
  const current = await loadDevice();
  device = { ...current, counter: current.counter + 1 };
  await kv.set('device', device);
  return `${device.prefix}-${String(device.counter).padStart(6, '0')}`;
}

/** Gives a number back when the server refused the sale, so receipt numbers have no gaps. */
export async function releaseInvoiceNumber(invoiceNumber: string): Promise<void> {
  const current = await loadDevice();
  if (invoiceNumber === `${current.prefix}-${String(current.counter).padStart(6, '0')}`) {
    device = { ...current, counter: current.counter - 1 };
    await kv.set('device', device);
  }
}

/** Random id. Not Crypto.randomUUID(): browsers turn that off on plain-http pages. */
export function newUuid(): string {
  const bytes = Crypto.getRandomBytes(16);
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}
