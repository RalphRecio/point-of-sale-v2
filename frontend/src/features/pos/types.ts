export type Product = {
  id: number;
  name: string;
  description: string | null;
  generic_name: string | null;
  barcode: string | null;
  selling_price: string;
  actual_quantity: number;
  expiration_date: string | null;
  classification_id: number | null;
};

export type PaymentMethod = 'cash' | 'gcash' | 'maya';

export type SaleItem = { product_id: number; name: string | null; quantity: number; price: number; subtotal: number };

export type Sale = {
  id: number;
  invoice_number: string;
  customer: string | null;
  cashier: string | null;
  total_amount: number;
  amount_paid: number;
  change: number;
  payment_method: PaymentMethod;
  sale_date: string;
  /** Set when an offline sale synced with something for the admin to check. */
  review_note?: string | null;
  /** Present on a single sale (receipt, items dialog), not in lists. */
  items?: SaleItem[];
  subtotal?: number;
};
