import assert from 'node:assert/strict';
import { test } from 'node:test';

import { addLine, findByBarcode, isExpired, lineTotal, matchesSearch, setQuantity, stockWarning, totals, type CartLine } from './cart.ts';

const syrup = { id: 1, name: 'Tempra Syrup', price: 99 };

test('adding the same product twice merges into one line', () => {
  const lines = addLine(addLine([], syrup), syrup, 2);
  assert.equal(lines.length, 1);
  assert.equal(lines[0]!.quantity, 3);
  assert.equal(lineTotal(lines[0]!), 297);
});

test('quantity can never go below 1 or be a fraction', () => {
  const lines: CartLine[] = [{ ...syrup, quantity: 2 }];
  assert.equal(setQuantity(lines, 1, 0)[0]!.quantity, 1);
  assert.equal(setQuantity(lines, 1, -5)[0]!.quantity, 1);
  assert.equal(setQuantity(lines, 1, 2.9)[0]!.quantity, 2);
  assert.equal(setQuantity(lines, 1, NaN)[0]!.quantity, 1);
});

test('totals match the server: 2 x 99 with 10% off and 200 paid', () => {
  assert.deepEqual(totals([{ ...syrup, quantity: 2 }], 10, 200), {
    subtotal: 198, discount: 10, grandTotal: 178.2, change: 21.8,
  });
});

test('discount is kept between 0 and 100', () => {
  const lines: CartLine[] = [{ ...syrup, quantity: 1 }];
  assert.equal(totals(lines, 150, 0).grandTotal, 0);
  assert.equal(totals(lines, -50, 0).grandTotal, 99);
  assert.equal(totals(lines, NaN, 0).grandTotal, 99);
});

test('cents do not drift: 3 x 0.10', () => {
  assert.equal(totals([{ id: 2, name: 'x', price: 0.1, quantity: 3 }], 0, 1).grandTotal, 0.3);
});

test('a product is expired on its expiry date, and never when it has none', () => {
  assert.equal(isExpired('2026-11-19', '2026-11-19'), true);
  assert.equal(isExpired('2026-11-20', '2026-11-19'), false);
  assert.equal(isExpired(null, '2026-11-19'), false);
});

test('search ignores slashes and case, like the server', () => {
  const product = { name: 'Asmalin 1mg/ml', barcode: 'ASMALIN1MG/ML' };
  assert.equal(matchesSearch(product, '1mg/ml'), true);
  assert.equal(matchesSearch(product, 'asmalin1mgml'), true);
  assert.equal(matchesSearch(product, 'biogesic'), false);
  assert.equal(matchesSearch(product, ''), true);
});

const batch = (id: number, actual_quantity: number, expiration_date: string | null, barcode = 'ALCI/FLORA') =>
  ({ id, name: `Batch ${id}`, barcode, actual_quantity, expiration_date });
const TODAY = '2026-11-19';

test('scan picks the earliest-expiring good batch that has stock, ignoring slashes and case', () => {
  const products = [batch(1, 0, '2027-01-01'), batch(2, 5, '2027-06-01'), batch(3, 5, '2027-03-01'), batch(4, 9, '2025-01-01')];
  assert.equal(findByBarcode(products, ' alciflora ', TODAY).product?.id, 3);
});

test('scan offers an expired batch only when nothing else has stock', () => {
  assert.equal(findByBarcode([batch(1, 0, '2027-01-01'), batch(2, 4, '2025-01-01')], 'ALCI/FLORA', TODAY).product?.id, 2);
});

test('scan reports not found and out of stock', () => {
  assert.equal(findByBarcode([batch(1, 0, '2027-01-01')], 'ALCIFLORA', TODAY).error, 'Product is out of stock!');
  assert.equal(findByBarcode([batch(1, 5, '2027-01-01')], 'NOPE', TODAY).error, 'Product not found!');
  assert.equal(findByBarcode([{ ...batch(1, 5, null), barcode: null }], '', TODAY).error, 'Product not found!');
});

test('warns about low stock first, then about expiry within a month', () => {
  assert.match(stockWarning(batch(1, 7, '2027-01-01'), TODAY)!, /stock is low!, 7 remaining/);
  assert.match(stockWarning(batch(1, 50, '2026-12-10'), TODAY)!, /expiring soon!, expire on 2026-12-10/);
  assert.equal(stockWarning(batch(1, 50, '2027-01-01'), TODAY), null);
  assert.equal(stockWarning(batch(1, 50, null), TODAY), null);
});
