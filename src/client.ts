/**
 * Stablecoin Payment Check — zero-dependency client.
 *
 * Verify USDT / USDC payments (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana)
 * and validate crypto addresses against https://paycheck-api-2rrb.onrender.com.
 *
 * With an API key (PAYCHECK_API_KEY / `apiKey`) calls go to the paid endpoints.
 * Without one, calls automatically use the free, rate-limited POST /preview endpoint.
 */

export const DEFAULT_BASE_URL = "https://paycheck-api-2rrb.onrender.com";
export const VERSION = "1.0.0";

export type Chain = "tron" | "ethereum" | "base" | "bsc" | "polygon" | "arbitrum" | "solana" | (string & {});
export type PaymentStatus = "paid" | "overpaid" | "confirming" | "partial" | "already_claimed" | "failed" | "pending";

export interface VerifyPaymentParams {
  /** Network. Aliases accepted: trc20, erc20, bep20, sol. */
  chain: Chain;
  /** Your receiving address. */
  to: string;
  /** Expected amount in token units, e.g. "29.99". */
  amount: string | number;
  /** "USDT" or "USDC". Default: USDT on tron/ethereum/bsc, USDC elsewhere. */
  token?: "USDT" | "USDC" | (string & {});
  /** Accept amount ± tolerance (default 0). */
  tolerance?: string | number;
  /** Only count transfers after this time: unix seconds/ms or ISO-8601. Default: last 60 minutes. */
  since?: string | number;
  /** Check one specific transaction instead of scanning. */
  tx_hash?: string;
  /** Your order id. Enables the replay guard: one transfer can only satisfy one order. */
  reference?: string;
  /** Override required confirmations (default per chain). */
  min_confirmations?: number;
  /** Sum several transfers (split payments). */
  aggregate?: boolean;
}

export interface VerifyPaymentResult {
  paid: boolean;
  status: PaymentStatus;
  chain?: string;
  token?: string;
  expected_amount?: string;
  received_amount?: string;
  tx_hash?: string | null;
  from?: string | null;
  confirmations?: number | null;
  required_confirmations?: number;
  explorer_url?: string | null;
  reference?: string | null;
  transfers?: unknown[];
  preview?: { remaining_today: number; limit_per_day: number };
  [key: string]: unknown;
}

export interface CheckAddressParams {
  address: string;
  /** What the sender intends to use: ERC20, TRC20, BEP20, SOL, BTC, XRP, TON... */
  network?: string;
  /** Memo / destination tag, if any. */
  memo?: string;
}

export interface CheckAddressResult {
  address: string;
  valid: boolean;
  family?: string | null;
  networks?: string[];
  format?: string;
  checksum?: string;
  normalized?: string;
  network_requested?: string | null;
  valid_for_network?: boolean | null;
  warnings?: string[];
  requires_memo?: boolean | string;
  sanctioned?: boolean;
  preview?: { remaining_today: number; limit_per_day: number };
  [key: string]: unknown;
}

export interface PaycheckOptions {
  /** Prepaid key (sk_live_...). Defaults to process.env.PAYCHECK_API_KEY. */
  apiKey?: string;
  /** Defaults to process.env.PAYCHECK_BASE_URL or the public API. */
  baseUrl?: string;
  /** Use the free /preview endpoint when no key is set (default true). */
  previewFallback?: boolean;
  /** Request timeout in ms (default 20000). */
  timeoutMs?: number;
  /** Custom fetch (tests, proxies). Defaults to global fetch (Node 18+). */
  fetch?: typeof fetch;
}

export class PaycheckError extends Error {
  constructor(message: string, public readonly status: number, public readonly body: unknown) {
    super(message);
    this.name = "PaycheckError";
  }
}

const env = (name: string): string | undefined =>
  typeof process !== "undefined" && process.env ? process.env[name]?.trim() || undefined : undefined;

export class Paycheck {
  readonly baseUrl: string;
  readonly apiKey?: string;
  readonly previewFallback: boolean;
  private readonly timeoutMs: number;
  private readonly fetchImpl: typeof fetch;

  constructor(opts: PaycheckOptions = {}) {
    this.baseUrl = (opts.baseUrl ?? env("PAYCHECK_BASE_URL") ?? DEFAULT_BASE_URL).replace(/\/+$/, "");
    this.apiKey = opts.apiKey ?? env("PAYCHECK_API_KEY");
    this.previewFallback = opts.previewFallback ?? true;
    this.timeoutMs = opts.timeoutMs ?? 20_000;
    const f = opts.fetch ?? (globalThis as { fetch?: typeof fetch }).fetch;
    if (!f) throw new Error("No fetch available: use Node 18+ or pass options.fetch");
    this.fetchImpl = f;
  }

  /** True when calls use the paid endpoints (an API key is set). */
  get usesApiKey(): boolean {
    return Boolean(this.apiKey);
  }

  /** Did a USDT/USDC payment of `amount` reach `to`? */
  verifyPayment(params: VerifyPaymentParams): Promise<VerifyPaymentResult> {
    return this.call<VerifyPaymentResult>("/v1/payment/verify", "verify", params as unknown as Record<string, unknown>);
  }

  /** Validate a crypto address: checksum, network, wrong-network and memo warnings, OFAC flag. */
  checkAddress(params: CheckAddressParams): Promise<CheckAddressResult> {
    return this.call<CheckAddressResult>("/v1/address/check", "address", params as unknown as Record<string, unknown>);
  }

  /** Free, rate-limited real call of either endpoint (no key needed). */
  preview<T = Record<string, unknown>>(endpoint: "verify" | "address", input: Record<string, unknown>): Promise<T> {
    return this.request<T>("POST", "/preview", undefined, { endpoint, input: clean(input) });
  }

  /** Supported chains and tokens (free). */
  chains(): Promise<Record<string, unknown>> {
    return this.request("GET", "/v1/chains");
  }

  private call<T>(path: string, previewName: "verify" | "address", params: Record<string, unknown>): Promise<T> {
    if (!this.apiKey && this.previewFallback) return this.preview<T>(previewName, params);
    return this.request<T>("GET", path, clean(params));
  }

  private async request<T>(method: "GET" | "POST", path: string, query?: Record<string, unknown>, body?: unknown): Promise<T> {
    const url = new URL(this.baseUrl + path);
    for (const [k, v] of Object.entries(query ?? {})) url.searchParams.set(k, String(v));
    const headers: Record<string, string> = {
      Accept: "application/json",
      "User-Agent": `stablecoin-paycheck-js/${VERSION}`,
    };
    if (this.apiKey) headers.Authorization = `Bearer ${this.apiKey}`;
    if (body !== undefined) headers["Content-Type"] = "application/json";

    const ctrl = new AbortController();
    const timer = setTimeout(() => ctrl.abort(), this.timeoutMs);
    let res: Response;
    try {
      res = await this.fetchImpl(url, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
        signal: ctrl.signal,
      });
    } catch (err) {
      const reason = (err as Error)?.name === "AbortError" ? `timed out after ${this.timeoutMs} ms` : String(err);
      throw new PaycheckError(`Request to ${path} failed: ${reason}`, 0, null);
    } finally {
      clearTimeout(timer);
    }
    const text = await res.text();
    let data: unknown = text;
    try {
      data = text ? JSON.parse(text) : {};
    } catch {
      /* keep raw text */
    }
    if (!res.ok) throw new PaycheckError(describeError(res.status, data), res.status, data);
    return data as T;
  }
}

function clean(obj: Record<string, unknown>): Record<string, unknown> {
  const out: Record<string, unknown> = {};
  for (const [k, v] of Object.entries(obj ?? {})) if (v !== undefined && v !== null && v !== "") out[k] = v;
  return out;
}

function describeError(status: number, data: unknown): string {
  const d = (data && typeof data === "object" ? data : {}) as Record<string, unknown>;
  const detail = d.message ?? d.detail ?? d.error ?? (typeof data === "string" ? data.slice(0, 200) : "");
  const msg = typeof detail === "string" ? detail : JSON.stringify(detail);
  if (status === 429)
    return `Free preview limit reached for today. Get a key at ${DEFAULT_BASE_URL}/#pricing and set PAYCHECK_API_KEY. ${msg}`.trim();
  if (status === 402)
    return `Payment required: set PAYCHECK_API_KEY (prepaid key from ${DEFAULT_BASE_URL}/#pricing). ${msg}`.trim();
  if (status === 401) return `Invalid API key. ${msg}`.trim();
  return `HTTP ${status}: ${msg}`;
}

/** Convenience: `await verifyPayment({...})` with env-based config. */
export const verifyPayment = (p: VerifyPaymentParams, o?: PaycheckOptions) => new Paycheck(o).verifyPayment(p);
export const checkAddress = (p: CheckAddressParams, o?: PaycheckOptions) => new Paycheck(o).checkAddress(p);
