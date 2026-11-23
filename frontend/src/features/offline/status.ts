import { useSyncExternalStore } from 'react';

export type SyncStatus = {
  /** False until an admin has logged in once on this tablet. */
  isRegistered: boolean;
  prefix: string | null;
  /** Whether the last attempt to reach the server worked. */
  isOnline: boolean;
  /** Sales saved on this tablet that the server does not have yet. */
  pending: number;
  /** Counts completed syncs, so screens can reload their local data. */
  version: number;
};

let status: SyncStatus = { isRegistered: false, prefix: null, isOnline: true, pending: 0, version: 0 };
const listeners = new Set<() => void>();

export const getStatus = () => status;

export function setStatus(change: Partial<SyncStatus>) {
  status = { ...status, ...change };
  listeners.forEach((listener) => listener());
}

const subscribe = (listener: () => void) => {
  listeners.add(listener);
  return () => void listeners.delete(listener);
};

export const useSyncStatus = () => useSyncExternalStore(subscribe, getStatus, getStatus);
