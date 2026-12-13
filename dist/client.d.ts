/**
 * Stablecoin Payment Check — zero-dependency client.
 *
 * Verify USDT / USDC payments (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana)
 * and validate crypto addresses against https://paycheck-api-2rrb.onrender.com.
 *
 * With an API key (PAYCHECK_API_KEY / `apiKey`) calls go to the paid endpoints.
 * Without one, calls automatically use the free, rate-limited POST /preview endpoint.
 */
export declare const DEFAULT_BASE_URL = "https://paycheck-api-2rrb.onrender.com";
export declare const VERSION = "1.0.0";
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
    preview?: {
        remaining_today: number;
        limit_per_day: number;
    };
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
    preview?: {
        remaining_today: number;
        limit_per_day: number;
    };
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
export declare class PaycheckError extends Error {
    readonly status: number;
    readonly body: unknown;
    constructor(message: string, status: number, body: unknown);
}
export declare class Paycheck {
    readonly baseUrl: string;
    readonly apiKey?: string;
    readonly previewFallback: boolean;
    private readonly timeoutMs;
    private readonly fetchImpl;
    constructor(opts?: PaycheckOptions);
    /** True when calls use the paid endpoints (an API key is set). */
    get usesApiKey(): boolean;
    /** Did a USDT/USDC payment of `amount` reach `to`? */
    verifyPayment(params: VerifyPaymentParams): Promise<VerifyPaymentResult>;
    /** Validate a crypto address: checksum, network, wrong-network and memo warnings, OFAC flag. */
    checkAddress(params: CheckAddressParams): Promise<CheckAddressResult>;
    /** Free, rate-limited real call of either endpoint (no key needed). */
    preview<T = Record<string, unknown>>(endpoint: "verify" | "address", input: Record<string, unknown>): Promise<T>;
    /** Supported chains and tokens (free). */
    chains(): Promise<Record<string, unknown>>;
    private call;
    private request;
}
/** Convenience: `await verifyPayment({...})` with env-based config. */
export declare const verifyPayment: (p: VerifyPaymentParams, o?: PaycheckOptions) => Promise<VerifyPaymentResult>;
export declare const checkAddress: (p: CheckAddressParams, o?: PaycheckOptions) => Promise<CheckAddressResult>;
