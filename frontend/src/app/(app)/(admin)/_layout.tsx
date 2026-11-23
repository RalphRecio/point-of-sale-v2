import { Redirect, Slot } from 'expo-router';

import { useAuth } from '@/lib/auth';

/** Admin modules. A cashier who lands here is sent back to the till; the server refuses them as well. */
export default function AdminLayout() {
  const { user } = useAuth();
  return user?.role === 'admin' ? <Slot /> : <Redirect href="/pos" />;
}
