/** Formats an integer-cent amount as neutral credit units, e.g. 65 -> "0.65 cr". */
export function formatCredit(cents: number): string {
  return `${(cents / 100).toFixed(2)} cr`
}
