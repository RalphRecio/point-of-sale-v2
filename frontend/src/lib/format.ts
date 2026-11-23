export const money = (value: number) =>
  value.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export const peso = (value: number) => `\u20b1${money(value)}`;

/** Today as YYYY-MM-DD in the tablet's own time zone. */
export function today(): string {
  const now = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

/** Now as YYYY-MM-DD HH:MM:SS in the tablet's own time zone, the format the server stores. */
export function nowString(): string {
  const now = new Date();
  const pad = (n: number) => String(n).padStart(2, '0');
  return `${today()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}
