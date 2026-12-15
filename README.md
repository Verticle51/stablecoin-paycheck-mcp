# Stablecoin Payment Check: confirm a customer paid for an order (USDT/USDC, 7 chains)

[![npm](https://img.shields.io/npm/v/stablecoin-paycheck-mcp)](https://www.npmjs.com/package/stablecoin-paycheck-mcp)
[![PyPI](https://img.shields.io/pypi/v/stablecoin-paycheck)](https://pypi.org/project/stablecoin-paycheck/)
![zero dependencies](https://img.shields.io/badge/dependencies-0-brightgreen)
![license](https://img.shields.io/badge/license-MIT-blue)

[![Verticle51/stablecoin-paycheck-mcp MCP server](https://glama.ai/mcp/servers/Verticle51/stablecoin-paycheck-mcp/badges/score.svg)](https://glama.ai/mcp/servers/Verticle51/stablecoin-paycheck-mcp)

[![Stablecoin Payment Check MCP server](https://mcprush.com/badge/stablecoin-payment-check-mcp/card.svg)](https://mcprush.com/to/stablecoin-payment-check-mcp?ref=badge)

**Payment and order confirmation for apps, stores, bots and AI agents that accept stablecoins.**

You sent a customer an invoice or a checkout page. Did they pay? One call answers that: **paid, pending, confirming, partial or overpaid**, with the transaction, the sender, the confirmations and an explorer link. A second call **checks a recipient's address** before you send money, so funds don't go to a wrong-network, memo-less or sanctioned wallet.

### What people use it for
- **Fulfil orders safely.** Ship, unlock a download, activate a subscription or credit an account only once the payment has really arrived.
- **Live payment status** on a checkout or invoice page. Poll until it's paid; identical requests within a few seconds are cached.
- **Invoice reconciliation.** Match each expected amount to the transfer that paid it, exactly once: pass your order ID as `reference` and one transfer can never pay two orders.
- **Safe payouts and withdrawals.** Validate the recipient's details: checksum, correct network (a `0x…` address entered for TRC20, for example), required memo or destination tag, and an OFAC sanctions match.
- **AI agents.** A read-only tool to answer "did this customer pay?" from Claude, Cursor or any MCP client.

### What's underneath
- **Payment rails:** USDT and USDC on **Tron (TRC20)**, **Ethereum (ERC20)**, **Base**, **BSC (BEP20)**, **Polygon**, **Arbitrum** and **Solana**, with sensible confirmation defaults per chain.
- **Address checks:** EVM chains, Tron, Bitcoin, Litecoin, Dogecoin, Solana, XRP and TON.
- **Read-only and non-custodial.** It never holds or moves funds and needs no wallet connection. It checks stablecoin payments only, not card or bank payments.

### Ways to use it
- **MCP server** for Claude Desktop, Cursor, Windsurf, Cline and any MCP client, plus a **typed JS/TS SDK** in the same package. Zero runtime dependencies, Node 18+.
- **Python:** `pip install stablecoin-paycheck`
- **REST API** at **https://paycheck-api-2rrb.onrender.com** ([OpenAPI](https://paycheck-api-2rrb.onrender.com/openapi.json) · [docs](https://paycheck-api-2rrb.onrender.com/docs) · [llms.txt](https://paycheck-api-2rrb.onrender.com/llms.txt))
- **Works without an API key.** Calls fall back to the free `/preview` endpoint, a few real calls per day. Set `PAYCHECK_API_KEY` for production volume.

---

## Use it as an MCP server

### Claude Desktop / Cursor / Windsurf / Cline

Add this to your MCP config (`claude_desktop_config.json`, `.cursor/mcp.json`, …):

```json
{
  "mcpServers": {
    "stablecoin-paycheck": {
      "command": "npx",
      "args": ["-y", "stablecoin-paycheck-mcp"],
      "env": { "PAYCHECK_API_KEY": "" }
    }
  }
}
```

Leave `PAYCHECK_API_KEY` empty to try it on the free preview.

### Try it on Glama
On the [Glama listing](https://glama.ai/mcp/servers/Verticle51/stablecoin-paycheck-mcp) you can browse the server's tools and check its quality score, then test it online with the [MCP Inspector](https://glama.ai/mcp/inspector) before installing anything.

### Claude Code

```bash
claude mcp add stablecoin-paycheck -- npx -y stablecoin-paycheck-mcp
```

### Tools

| Tool | What it does |
|---|---|
| `verify_stablecoin_payment` | Did `amount` USDT/USDC arrive at `to` on `chain` (since `since`, or in `tx_hash`)? Returns status, tx, sender, confirmations, explorer link. |
| `check_crypto_address` | Validates EVM, Tron, Bitcoin, Litecoin, Dogecoin, Solana, XRP and TON addresses: checksum, detected networks, wrong-network and memo warnings, OFAC flag. |
| `list_supported_chains` | Chains, tokens and contract addresses supported. |

Example prompts:
- *"Did 29.99 USDT TRC20 arrive at TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE in the last hour? Order id order-1042."*
- *"Is 0xd8dA6BF26964aF9D7eEd9e03E53415D37aA96045 safe to use as a TRC20 deposit address?"*

---

## Use it as an SDK (JavaScript / TypeScript)

```bash
npm install stablecoin-paycheck-mcp
```

```ts
import { Paycheck } from "stablecoin-paycheck-mcp";

const pc = new Paycheck({ apiKey: process.env.PAYCHECK_API_KEY }); // no key = free preview

// USDT TRC20 payment verification
const r = await pc.verifyPayment({
  chain: "tron",            // tron | ethereum | base | bsc | polygon | arbitrum | solana (or trc20, erc20, bep20, sol)
  to: "TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE",
  amount: "29.99",
  reference: "order-1042",  // replay guard
});
if (r.paid) fulfil(order);  // r.status: paid | overpaid | partial | confirming | pending | failed | already_claimed

// USDC payment check on Base by transaction hash
await pc.verifyPayment({ chain: "base", to: "0xYourWallet", amount: "5", tx_hash: "0x…" });

// Crypto address validation
const a = await pc.checkAddress({ address: "0xd8dA6BF26964aF9D7eEd9e03E53415D37aA96045", network: "TRC20" });
// a.valid === true, a.valid_for_network === false, a.warnings[0] starts with "WRONG NETWORK"
```

Errors throw `PaycheckError` with `.status` and `.body`. Status 429 means the free preview limit was reached; 402 means a key is needed.

### Polling pattern (checkout page / bot)

```ts
for (let i = 0; i < 60; i++) {
  const r = await pc.verifyPayment({ chain: "tron", to, amount, reference: orderId, since: createdAt });
  if (r.paid) break;                       // paid or overpaid
  if (r.status === "failed") throw new Error("tx failed");
  await new Promise((s) => setTimeout(s, 15_000)); // identical calls within ~4 s are served from cache
}
```

---

## Configuration

| Env var | Default | Purpose |
|---|---|---|
| `PAYCHECK_API_KEY` | — | Prepaid key (`sk_live_…`). Without it, calls use the free `/preview`. |
| `PAYCHECK_BASE_URL` | `https://paycheck-api-2rrb.onrender.com` | Override the API host. |

## Pricing

- **Free preview:** a few real calls per day per IP, no sign-up.
- **Prepaid packs (card):** $15 for 5,000 calls, $39 for 15,000, $99 for 50,000. Buy at https://paycheck-api-2rrb.onrender.com/#pricing and the key is shown instantly.
- **Pay per call with x402:** $0.003 per verify and $0.001 per address check, in USDC on Base. No account needed, which makes it a good fit for autonomous agents.
- **RapidAPI:** search "Payment Check" on RapidAPI.

## Also available

- **Python:** `pip install stablecoin-paycheck` ([PyPI](https://pypi.org/project/stablecoin-paycheck/))
- **n8n:** ready-to-import workflow in [`n8n/`](n8n/)
- **REST:** `GET /v1/payment/verify`, `GET /v1/address/check`, `POST /preview`

## Limitations

Address checks validate format and checksum only. They do not prove an account exists or is funded. Payment verification is read-only: it reports what is on-chain and moves nothing.

## License

MIT
