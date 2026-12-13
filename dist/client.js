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
export class PaycheckError extends Error {
    status;
    body;
    constructor(message, status, body) {
        super(message);
        this.status = status;
        this.body = body;
        this.name = "PaycheckError";
    }
}
const env = (name) => typeof process !== "undefined" && process.env ? process.env[name]?.trim() || undefined : undefined;
export class Paycheck {
    baseUrl;
    apiKey;
    previewFallback;
    timeoutMs;
    fetchImpl;
    constructor(opts = {}) {
        this.baseUrl = (opts.baseUrl ?? env("PAYCHECK_BASE_URL") ?? DEFAULT_BASE_URL).replace(/\/+$/, "");
        this.apiKey = opts.apiKey ?? env("PAYCHECK_API_KEY");
        this.previewFallback = opts.previewFallback ?? true;
        this.timeoutMs = opts.timeoutMs ?? 20_000;
        const f = opts.fetch ?? globalThis.fetch;
        if (!f)
            throw new Error("No fetch available: use Node 18+ or pass options.fetch");
        this.fetchImpl = f;
    }
    /** True when calls use the paid endpoints (an API key is set). */
    get usesApiKey() {
        return Boolean(this.apiKey);
    }
    /** Did a USDT/USDC payment of `amount` reach `to`? */
    verifyPayment(params) {
        return this.call("/v1/payment/verify", "verify", params);
    }
    /** Validate a crypto address: checksum, network, wrong-network and memo warnings, OFAC flag. */
    checkAddress(params) {
        return this.call("/v1/address/check", "address", params);
    }
    /** Free, rate-limited real call of either endpoint (no key needed). */
    preview(endpoint, input) {
        return this.request("POST", "/preview", undefined, { endpoint, input: clean(input) });
    }
    /** Supported chains and tokens (free). */
    chains() {
        return this.request("GET", "/v1/chains");
    }
    call(path, previewName, params) {
        if (!this.apiKey && this.previewFallback)
            return this.preview(previewName, params);
        return this.request("GET", path, clean(params));
    }
    async request(method, path, query, body) {
        const url = new URL(this.baseUrl + path);
        for (const [k, v] of Object.entries(query ?? {}))
            url.searchParams.set(k, String(v));
        const headers = {
            Accept: "application/json",
            "User-Agent": `stablecoin-paycheck-js/${VERSION}`,
        };
        if (this.apiKey)
            headers.Authorization = `Bearer ${this.apiKey}`;
        if (body !== undefined)
            headers["Content-Type"] = "application/json";
        const ctrl = new AbortController();
        const timer = setTimeout(() => ctrl.abort(), this.timeoutMs);
        let res;
        try {
            res = await this.fetchImpl(url, {
                method,
                headers,
                body: body === undefined ? undefined : JSON.stringify(body),
                signal: ctrl.signal,
            });
        }
        catch (err) {
            const reason = err?.name === "AbortError" ? `timed out after ${this.timeoutMs} ms` : String(err);
            throw new PaycheckError(`Request to ${path} failed: ${reason}`, 0, null);
        }
        finally {
            clearTimeout(timer);
        }
        const text = await res.text();
        let data = text;
        try {
            data = text ? JSON.parse(text) : {};
        }
        catch {
            /* keep raw text */
        }
        if (!res.ok)
            throw new PaycheckError(describeError(res.status, data), res.status, data);
        return data;
    }
}
function clean(obj) {
    const out = {};
    for (const [k, v] of Object.entries(obj ?? {}))
        if (v !== undefined && v !== null && v !== "")
            out[k] = v;
    return out;
}
function describeError(status, data) {
    const d = (data && typeof data === "object" ? data : {});
    const detail = d.message ?? d.detail ?? d.error ?? (typeof data === "string" ? data.slice(0, 200) : "");
    const msg = typeof detail === "string" ? detail : JSON.stringify(detail);
    if (status === 429)
        return `Free preview limit reached for today. Get a key at ${DEFAULT_BASE_URL}/#pricing and set PAYCHECK_API_KEY. ${msg}`.trim();
    if (status === 402)
        return `Payment required: set PAYCHECK_API_KEY (prepaid key from ${DEFAULT_BASE_URL}/#pricing). ${msg}`.trim();
    if (status === 401)
        return `Invalid API key. ${msg}`.trim();
    return `HTTP ${status}: ${msg}`;
}
/** Convenience: `await verifyPayment({...})` with env-based config. */
export const verifyPayment = (p, o) => new Paycheck(o).verifyPayment(p);
export const checkAddress = (p, o) => new Paycheck(o).checkAddress(p);
