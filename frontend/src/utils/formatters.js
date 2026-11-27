export const fmtPrice = (price, txn) => {
  if (price == null) return 'Price on request';
  if (txn === 'rent' || txn === 'pg') return `₹${inr(price)}${txn === 'pg' ? '/mo' : '/mo'}`;
  if (price >= 10000000) return `₹${(price / 10000000).toFixed(2)} Cr`;
  if (price >= 100000) return `₹${(price / 100000).toFixed(2)} L`;
  return `₹${inr(price)}`;
};

export const inr = (n) => new Intl.NumberFormat('en-IN').format(Math.round(n));

export const fmtArea = (p) => {
  if (!p?.area_value) return null;
  const units = { sqft: 'sq.ft', sqyd: 'sq.yd', acre: 'acres' };
  return `${inr(p.area_value)} ${units[p.area_unit] || p.area_unit}`;
};

export const fmtDate = (d) => (d ? new Date(d).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '');

export const BHK_LABELS = { 1: '1 BHK', 2: '2 BHK', 3: '3 BHK', 4: '4 BHK', 5: '5 BHK' };

export const INTENTS = [
  { key: 'buy', label: 'Buy', tab: 'buy' },
  { key: 'rent', label: 'Rent', tab: 'rent' },
  { key: 'pg', label: 'PG', tab: 'pg' },
  { key: 'commercial', label: 'Commercial', tab: 'commercial' },
];
