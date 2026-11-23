import { useEffect, useState } from 'react';

import { api, errorMessage } from './api';

type Query = Record<string, string | number | undefined | null>;

/**
 * Loads one GET endpoint and reloads when the path or query changes, or when reload() is called.
 * isLoading is derived: the answer we hold is for a different request than the current one.
 */
export function useRequest<T>(path: string, query: Query = {}) {
  const [attempt, setAttempt] = useState(0);
  const [result, setResult] = useState<{ key: string; data: T | null; error: string }>({ key: '', data: null, error: '' });

  const key = JSON.stringify([path, query, attempt]);

  useEffect(() => {
    let cancelled = false;
    api<T>(path, { query })
      .then((data) => !cancelled && setResult({ key, data, error: '' }))
      .catch((e) => !cancelled && setResult({ key, data: null, error: errorMessage(e) }));
    return () => {
      cancelled = true;
    };
    // key already covers path, query and attempt
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [key]);

  return { data: result.data, error: result.error, isLoading: result.key !== key, reload: () => setAttempt((n) => n + 1) };
}
