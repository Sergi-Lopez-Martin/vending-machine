import { FetchError } from 'ofetch'

/** Read model returned by GET /machine. Coin maps are keyed by value in cents. */
export interface MachineState {
  creditInCents: number
  products: ProductState[]
  insertedCoins: Record<string, number>
  coinInventory: Record<string, number>
}

export interface ProductState {
  selector: string
  priceInCents: number
  stock: number
}

/** What a completed purchase dispenses into the tray. */
export interface PurchaseResult {
  product: string
  changeInCents: number[]
}

/** Error contract of the API: `message` is display-ready as-is. */
interface ApiErrorBody {
  error: string
  message: string
}

/**
 * The only place that talks to the backend. Exposes the machine state, the
 * dispense tray, the display message, and one action per API endpoint.
 * Actions report failure through their return value after showing the API
 * error on the display, so callers never need try/catch.
 */
export function useVendingMachine() {
  const config = useRuntimeConfig()
  const machine = useState<MachineState | null>('machine-state', () => null)
  const tray = useState<PurchaseResult[]>('machine-tray', () => [])
  const message = useState<string>('machine-message', () => 'INSERT COIN')

  const api = $fetch.create({ baseURL: config.public.apiBase })

  async function refresh(): Promise<void> {
    try {
      machine.value = await api<MachineState>('/machine')
    } catch (error) {
      message.value = displayMessageFor(error)
    }
  }

  async function insertCoin(valueInCents: number): Promise<boolean> {
    const accepted = await interact(async () => {
      await api('/machine/coins', { method: 'POST', body: { coin: valueInCents } })

      return true
    }, () => 'COIN ACCEPTED')

    return accepted === true
  }

  async function purchase(selector: string): Promise<PurchaseResult | null> {
    const result = await interact(
      () => api<PurchaseResult>('/machine/purchase', { method: 'POST', body: { selector } }),
      dispensed => `ENJOY YOUR ${dispensed.product}`,
    )

    if (result !== null) {
      tray.value.push(result)
    }

    return result
  }

  async function returnCoins(): Promise<number[]> {
    const result = await interact(
      () => api<{ returnedCoins: number[] }>('/machine/coins/return', { method: 'POST' }),
      returned => (returned.returnedCoins.length > 0 ? 'COINS RETURNED' : 'NO COINS TO RETURN'),
    )

    return result?.returnedCoins ?? []
  }

  async function service(
    coinInventory: Record<string, number>,
    stockBySelector: Record<string, number>,
  ): Promise<boolean> {
    const done = await interact(async () => {
      await api('/machine/service', { method: 'PUT', body: { coinInventory, stockBySelector } })

      return true
    }, () => 'MACHINE SERVICED')

    return done === true
  }

  /**
   * One machine interaction: call the endpoint, show the outcome on the
   * display, then refetch the state (mutation endpoints return only what the
   * physical machine emits). Null means the mutation itself was refused.
   */
  async function interact<T>(
    action: () => Promise<T>,
    successMessage: (result: T) => string,
  ): Promise<T | null> {
    try {
      const result = await action()
      message.value = successMessage(result)
      await refresh()

      return result
    } catch (error) {
      message.value = displayMessageFor(error)

      return null
    }
  }

  return { machine, tray, message, refresh, insertCoin, purchase, returnCoins, service }
}

function displayMessageFor(error: unknown): string {
  if (error instanceof FetchError && error.data !== undefined) {
    return (error.data as ApiErrorBody).message
  }

  return 'MACHINE UNREACHABLE'
}
