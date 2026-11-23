// Pure cart maths. The server recomputes every total, so these must match the CreateSale action there.

export type CartLine = { id: number; name: string; price: number; quantity: number };

export const round2 = (value: number) => Math.round(value * 100) / 100;

export const lineTotal = (line: CartLine) => round2(line.quantity * line.price);

export function addLine(lines: CartLine[], product: Omit<CartLine, 'quantity'>, quantity = 1): CartLine[] {
  return lines.some((line) => line.id === product.id)
    ? lines.map((line) => (line.id === product.id ? { ...line, quantity: line.quantity + quantity } : line))
    : [...lines, { ...product, quantity }];
}

/** Quantity is always a whole number of at least 1. */
export function setQuantity(lines: CartLine[], id: number, quantity: number): CartLine[] {
  const safe = Math.max(1, Math.floor(quantity) || 1);
  return lines.map((line) => (line.id === id ? { ...line, quantity: safe } : line));
}

export function totals(lines: CartLine[], discountPercent: number, payment: number) {
  const subtotal = round2(lines.reduce((sum, line) => sum + lineTotal(line), 0));
  const discount = Math.min(100, Math.max(0, discountPercent || 0));
  const grandTotal = round2((subtotal * (100 - discount)) / 100);
  return { subtotal, discount, grandTotal, change: round2((payment || 0) - grandTotal) };
}

/** A product is expired from its expiry date onwards (same rule as the server). */
export const isExpired = (expirationDate: string | null, today: string) =>
  !!expirationDate && expirationDate <= today;

/** Same matching as the server: barcode equal or name contains, ignoring slashes and case. */
export function matchesSearch(product: { name: string; barcode: string | null }, search: string): boolean {
  const clean = (text: string | null) => (text ?? '').replaceAll('/', '').toLowerCase();
  const term = clean(search).trim();
  return term === '' || clean(product.barcode) === term || clean(product.name).includes(term);
}

type Scannable = { name: string; barcode: string | null; actual_quantity: number; expiration_date: string | null };

/**
 * Barcode scan on the tablet's own product list, with the server's rules: slashes and case are ignored,
 * several batches can share a barcode, the earliest-expiring good batch with stock is sold first,
 * and an expired batch is offered only when nothing else has stock.
 */
export function findByBarcode<T extends Scannable>(products: T[], code: string, today: string): { product: T | null; error: string | null } {
  const clean = (text: string | null) => (text ?? '').replaceAll('/', '').toLowerCase();
  const batches = products
    .filter((product) => product.barcode && clean(product.barcode) === clean(code.trim()))
    .sort((a, b) => (a.expiration_date ?? '9999').localeCompare(b.expiration_date ?? '9999'));

  if (batches.length === 0) return { product: null, error: 'Product not found!' };

  const inStock = batches.filter((product) => product.actual_quantity > 0);
  if (inStock.length === 0) return { product: null, error: 'Product is out of stock!' };

  return { product: inStock.find((product) => !isExpired(product.expiration_date, today)) ?? inStock[0]!, error: null };
}

/** The heads-up shown after adding a product that is fine to sell but worth a look. */
export function stockWarning(product: Scannable, today: string): string | null {
  if (product.actual_quantity <= 20) return `Warning: Product stock is low!, ${product.actual_quantity} remaining`;

  const inAMonth = new Date(`${today}T00:00:00`);
  inAMonth.setMonth(inAMonth.getMonth() + 1);
  const limit = `${inAMonth.getFullYear()}-${String(inAMonth.getMonth() + 1).padStart(2, '0')}-${String(inAMonth.getDate()).padStart(2, '0')}`;

  return product.expiration_date && product.expiration_date <= limit
    ? `Warning: Product is expiring soon!, expire on ${product.expiration_date}`
    : null;
}
