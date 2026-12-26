// Shared with the PHP wizard preview.
export function parsePrice(value) {
  if (value === null || value === undefined) return null;
  const clean = String(value)
    .replace(/[\s  ]/g, "")
    .replace(",", ".");
  if (clean === "") return null;
  return /^\d+(\.\d{1,2})?$/.test(clean) ? Number(clean) : NaN;
}

export function formatAmount(n, lang) {
  if (n === null || n === undefined || Number.isNaN(n)) return "";
  const [int, dec] = (Math.round(n * 100) / 100)
    .toFixed(Number.isInteger(n) ? 0 : 2)
    .split(".");
  const grouped = int.replace(/\B(?=(\d{3})+(?!\d))/g, " ");
  return dec ? grouped + (lang === "fr" ? "," : ".") + dec : grouped;
}
