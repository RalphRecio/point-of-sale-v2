import { createContext, use, useEffect, useRef, useState, type ReactNode } from 'react';

import { deviceHeaders, loadDevice, registerDevice } from '@/features/offline/device';
import { sha256 } from '@/features/offline/sha256';
import { getStatus, setStatus, useSyncStatus } from '@/features/offline/status';
import { syncNow, type Cashier } from '@/features/offline/sync';

import { api, ApiError, hasToken, setBaseUrl, setToken, setUnauthorizedHandler } from './api';
import { SERVER_KEY } from './serverUrl';
import { storage } from './storage';

export type User = { id: number; name: string; email: string; role: 'admin' | 'user' };

type Auth = {
  user: User | null;
  /** True while the saved login is being checked at start-up. */
  isLoading: boolean;
  login: (email: string, password: string) => Promise<void>;
  /** Till login by PIN. Works with no connection, against the cashier list saved on the tablet. */
  loginWithPin: (cashier: Cashier, pin: string) => Promise<void>;
  logout: () => Promise<void>;
};

const TOKEN_KEY = 'auth_token';
const AuthContext = createContext<Auth | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const { isOnline } = useSyncStatus();
  // Kept in memory only, to fetch a server token once the connection is back after an offline PIN login.
  const offlinePin = useRef<{ cashier: Cashier; pin: string } | null>(null);

  const clear = async () => {
    offlinePin.current = null;
    setToken(null);
    setUser(null);
    await storage.remove(TOKEN_KEY);
  };

  const signIn = async (token: string, signedIn: User) => {
    setToken(token);
    await storage.set(TOKEN_KEY, token);
    setUser(signedIn);
    // The first admin login on a tablet sets it up for offline selling.
    if (signedIn.role === 'admin') await registerDevice().catch(() => {});
    void syncNow();
  };

  const pinLoginOnline = async (cashier: Cashier, pin: string) =>
    api<{ token: string; user: User }>('device/pin-login', {
      method: 'POST',
      body: { user_id: cashier.id, pin },
      headers: await deviceHeaders(),
      timeoutMs: 5000,
    });

  useEffect(() => {
    setUnauthorizedHandler(() => void clear());

    (async () => {
      setBaseUrl(await storage.get(SERVER_KEY));
      await loadDevice();
      const saved = await storage.get(TOKEN_KEY);
      if (saved) {
        setToken(saved);
        try {
          const me = (await api<{ user: User }>('me', { timeoutMs: 5000 })).user;
          setUser(me);
          if (me.role === 'admin') await registerDevice().catch(() => {});
        } catch (e) {
          // Only a rejected token logs the user out. With no connection the login screen offers the PIN.
          setToken(null);
          if (e instanceof ApiError && e.status === 401) await storage.remove(TOKEN_KEY);
        }
      }
      setIsLoading(false);
      void syncNow();
    })();

    const timer = setInterval(() => void syncNow(), 30000);
    return () => clearInterval(timer);
  }, []);

  // Back online after an offline PIN login: get a real token so Transaction and the other screens work.
  useEffect(() => {
    const pending = offlinePin.current;
    if (isOnline && user && pending && !hasToken()) {
      pinLoginOnline(pending.cashier, pending.pin)
        .then((result) => {
          offlinePin.current = null;
          setToken(result.token);
          // Screens that showed "cannot reach the server" reload now that there is a token.
          setStatus({ version: getStatus().version + 1 });
          return storage.set(TOKEN_KEY, result.token);
        })
        .catch(() => {});
    }
    // only the connection coming back matters here
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isOnline]);

  const login = async (email: string, password: string) => {
    const result = await api<{ token: string; user: User }>('login', {
      method: 'POST',
      body: { email, password, device_name: getStatus().prefix ?? 'tablet' },
    });
    await signIn(result.token, result.user);
  };

  const loginWithPin = async (cashier: Cashier, pin: string) => {
    try {
      const result = await pinLoginOnline(cashier, pin);
      await signIn(result.token, result.user);
    } catch (e) {
      if (!(e instanceof ApiError) || e.status === 422 || e.status === 429) throw e;

      // Server unreachable: check the PIN against the copy saved on this tablet.
      if (sha256(cashier.pin_salt + pin) !== cashier.pin_hash) {
        throw new ApiError('Wrong PIN.', 422);
      }
      offlinePin.current = { cashier, pin };
      setUser({ id: cashier.id, name: cashier.name, email: '', role: cashier.role });
    }
  };

  const logout = async () => {
    if (hasToken()) await api('logout', { method: 'POST', timeoutMs: 4000 }).catch(() => {});
    await clear();
  };

  return <AuthContext value={{ user, isLoading, login, loginWithPin, logout }}>{children}</AuthContext>;
}

export function useAuth(): Auth {
  const auth = use(AuthContext);
  if (!auth) throw new Error('useAuth must be used inside AuthProvider');
  return auth;
}
