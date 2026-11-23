import { money } from '@/lib/format';

import { printHtml } from './printHtml';

import type { Sale } from './types';

const escapeHtml = (text: string | null | undefined) =>
  (text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]!);

const METHOD_LABEL = { cash: 'Cash', gcash: 'Gcash', maya: 'Maya' } as const;

/** Same layout as the web receipt, plus a discount line when one was given. */
export function receiptHtml(sale: Sale): string {
  const subtotal = sale.subtotal ?? sale.total_amount;
  const discount = Math.round((subtotal - sale.total_amount) * 100) / 100;
  const row = (label: string, value: string, bold = false) =>
    `<div class="row">${bold ? '<strong>' : ''}<span>${label}</span><span>${value}</span>${bold ? '</strong>' : ''}</div>`;

  return `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
    body { font-family: "Courier New", Courier, monospace; margin: 20px; font-size: 18px; }
    h1 { text-align: center; font-size: 26px; margin-bottom: 4px; }
    .center { text-align: center; font-size: 16px; }
    hr { border: 0; border-top: 2px dashed #000; margin: 12px 0; }
    .row, .row strong { display: flex; justify-content: space-between; width: 100%; }
    .item { display: flex; justify-content: space-between; gap: 8px; }
    .item span:first-child { flex: 2; } .item span:nth-child(2) { flex: 1; text-align: center; } .item span:last-child { flex: 1; text-align: right; }
  </style></head><body>
    <h1>Baby Angelic Pharmacy</h1>
    <div class="center">167 Country Drive Street, Country Homes Subdv., 4024</div>
    <p><strong>Invoice Number:</strong> ${escapeHtml(sale.invoice_number)}</p>
    <p><strong>Customer:</strong> ${escapeHtml(sale.customer)}</p>
    <p><strong>Sale Date:</strong> ${escapeHtml(sale.sale_date)}</p>
    <hr>
    ${(sale.items ?? []).map((item) => `<div class="item"><span>${escapeHtml(item.name)}</span><span>${item.quantity} x ${money(item.price)}</span><span>${money(item.subtotal)}</span></div>`).join('')}
    <hr>
    ${discount > 0 ? row('Sub Total', money(subtotal)) + row('Discount', `-${money(discount)}`) : ''}
    ${row('Total', money(sale.total_amount), true)}
    ${row(METHOD_LABEL[sale.payment_method], money(sale.amount_paid))}
    ${row('Change', money(sale.change))}
  </body></html>`;
}

export const printReceipt = (sale: Sale) => printHtml(receiptHtml(sale));
