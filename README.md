# Stablecoin Payment Check — MCP server & SDK (USDT TRC20 verify, USDC payment check, crypto address validation)

[![npm](https://img.shields.io/npm/v/stablecoin-paycheck-mcp)](https://www.npmjs.com/package/stablecoin-paycheck-mcp)
[![PyPI](https://img.shields.io/pypi/v/stablecoin-paycheck)](https://pypi.org/project/stablecoin-paycheck/)
![zero dependencies](https://img.shields.io/badge/dependencies-0-brightgreen)
![license](https://img.shields.io/badge/license-MIT-blue)

**Did the customer actually pay?** One call verifies a **USDT or USDC payment** on **Tron (TRC20)**, **Ethereum (ERC20)**, **Base**, **BSC (BEP20)**, **Polygon**, **Arbitrum** and **Solana**. You get `paid`, `partial`, `overpaid`, `confirming`, `pending`, `failed` or `already_claimed`, plus the tx hash, sender, confirmations and an explorer link.

A second tool **validates crypto addresses** before you send: checksum, which networks the address belongs to, a **wrong-network warning** (a `0x…` address given for TRC20, for example), memo/destination-tag requirements and an **OFAC sanctioned-wallet** match.

- **MCP server** for Claude Desktop, Cursor, Windsurf, Cline and any MCP client, plus a **typed JS/TS SDK** in the same package
- **Zero runtime dependencies.** Node 18+.
- **Works without an API key.** It falls back to the free `/preview` endpoint (a few real calls per day per IP). Set `PAYCHECK_API_KEY` for production volume.
- **Read-only and non-custodial.** It never touches wallets or funds.
- **Replay guard.** Pass `reference` (your order ID) and one on-chain transfer can only ever pay one order.

Backed by the hosted API at **https://paycheck-api-2rrb.onrender.com** ([OpenAPI](https://paycheck-api-2rrb.onrender.com/openapi.json) · [docs](https://paycheck-api-2rrb.onrender.com/docs) · [llms.txt](https://paycheck-api-2rrb.onrender.com/llms.txt)).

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
