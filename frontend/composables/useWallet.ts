/**
 * The customer's coin purse: pure client-side state. The machine's domain
 * begins when a coin enters the slot, so the backend never sees the wallet.
 */

export const COIN_VALUES = [100, 25, 10, 5] as const

export type CoinValue = (typeof COIN_VALUES)[number]

const DEFAULT_COINS: Record<CoinValue, number> = { 100: 3, 25: 6, 10: 6, 5: 6 }

export function useWallet() {
  const coins = useState<Record<CoinValue, number>>('wallet-coins', () => ({ ...DEFAULT_COINS }))

  const total = computed(() =>
    COIN_VALUES.reduce((sum, value) => sum + value * coins.value[value], 0),
  )

  /** Removes one coin to insert it into the machine. False when none is left. */
  function take(value: CoinValue): boolean {
    if (coins.value[value] <= 0) {
      return false
    }

    coins.value[value] -= 1

    return true
  }

  /** Puts coins back into the purse: change, refunds, or a failed insertion. */
  function receive(valuesInCents: number[]): void {
    for (const value of valuesInCents) {
      if (isCoinValue(value)) {
        coins.value[value] += 1
      }
    }
  }

  function refill(): void {
    coins.value = { ...DEFAULT_COINS }
  }

  return { coins, total, take, receive, refill }
}

function isCoinValue(value: number): value is CoinValue {
  return (COIN_VALUES as readonly number[]).includes(value)
}
