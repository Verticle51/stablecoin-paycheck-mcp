# Listing & launch copy pack

All copy points to **https://paycheck-api-2rrb.onrender.com**. Package names:
- npm: `stablecoin-paycheck-mcp`
- PyPI: `stablecoin-paycheck`
- MCP Registry: `io.github.Verticle51/stablecoin-paycheck`

---

## 1. Official MCP Registry
Nothing to paste: `server.json` in this repo is the listing. Publish with `mcp-publisher publish` (see PUBLISH.md).

## 2. Smithery (smithery.ai → Publish server → connect GitHub repo)
`smithery.yaml` is in the repo root.
- **Display name:** Stablecoin Payment Check
- **Short description:** Verify USDT/USDC payments on Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum and Solana, and validate crypto addresses. Free preview, no key needed.
- **Tags:** payments, crypto, usdt, usdc, stablecoin, tron, solana, base, finance, verification

## 3. Glama (glama.ai/mcp/servers → Add server → paste the GitHub URL)
`glama.json` in the repo claims it for GitHub user `Verticle51`.
- **Description:** MCP server that checks whether a USDT or USDC payment arrived (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana) and validates crypto addresses (checksum, wrong-network, memo, OFAC). Read-only, zero dependencies, works without an API key via a free preview.
- After it's listed, copy the **badge** Glama shows into README.md. awesome-mcp-servers requires it.

## 4. mcp.so (mcp.so → Submit)
Use the free submission. Skip any paid "featured" option.
- **Name:** Stablecoin Payment Check
- **URL:** https://github.com/Verticle51/stablecoin-paycheck-mcp
- **Description:** Verify USDT/USDC stablecoin payments on 7 chains (Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum, Solana) and validate crypto addresses before sending. One tool call returns paid / pending / partial / overpaid with tx hash, confirmations and explorer link. Replay-safe order references. `npx -y stablecoin-paycheck-mcp`. No key needed to try.
- **Category:** Finance

## 5. awesome-mcp-servers (github.com/punkpeye/awesome-mcp-servers)
**Section:** 💰 Finance & Fintech. Insert in alphabetical order (by `Verticle51`).
```markdown
- [Verticle51/stablecoin-paycheck-mcp](https://github.com/Verticle51/stablecoin-paycheck-mcp) 📇 ☁️ - Verify USDT/USDC payments on Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum and Solana (paid/pending/partial, tx hash, confirmations, replay-safe order refs) and validate crypto addresses (checksum, wrong-network, memo, OFAC). Free preview, no key needed.
```
**PR title:** `Add Stablecoin Payment Check MCP server`
**PR body:**
```
Adds Stablecoin Payment Check (Finance & Fintech): an MCP server + zero-dependency SDK that verifies USDT/USDC payments on 7 chains and validates crypto addresses.

- Repo: https://github.com/Verticle51/stablecoin-paycheck-mcp (MIT, TypeScript)
- npm: https://www.npmjs.com/package/stablecoin-paycheck-mcp
- Glama listing (badge in README): <PASTE GLAMA URL>
```

## 6. x402 ecosystem
The official x402 repo (now `x402-foundation/x402`) no longer accepts ecosystem PRs. Its CONTRIBUTING sends project showcases to the x402 Slack (slack.x402.org). Two zero-cost routes:

**a) Community directory, `x402eco/website`.** Add a file at `data/ecosystem/services-endpoints/stablecoin-payment-check.json`:
```json
{
  "name": "Stablecoin Payment Check",
  "description": "Pay-per-call API that verifies USDT/USDC payments on Tron, Ethereum, Base, BSC, Polygon, Arbitrum and Solana and validates crypto addresses. $0.003 per verify, $0.001 per address check, USDC on Base.",
  "url": "https://paycheck-api-2rrb.onrender.com",
  "category": "services-endpoints",
  "logo": "/logos/stablecoin-payment-check.svg"
}
```
Copy `docs/logo.svg` to `public/logos/stablecoin-payment-check.svg`.
- **Commit message:** `feat(ecosystem): add Stablecoin Payment Check`
- **PR body:**
```
Adds Stablecoin Payment Check to Services/Endpoints.

- Live x402 endpoints (Base mainnet, CDP facilitator): GET /v1/payment/verify ($0.003), GET /v1/address/check ($0.001)
- Discovery manifest: https://paycheck-api-2rrb.onrender.com/.well-known/x402
- OpenAPI: https://paycheck-api-2rrb.onrender.com/openapi.json
- Free preview (no payment): POST https://paycheck-api-2rrb.onrender.com/preview
Only static files added (JSON + logo).
```

**b) x402 Slack, #showcase (or the closest channel):**
```
Built a pay-per-call x402 API: Stablecoin Payment Check. One GET tells an agent/merchant whether a USDT/USDC payment arrived on Tron, Ethereum, Base, BSC, Polygon, Arbitrum or Solana (paid/pending/partial + tx + confirmations, replay-safe order refs), plus crypto address validation with wrong-network + OFAC flags. $0.003/verify in USDC on Base via the CDP facilitator, Bazaar discovery enabled.
Manifest: https://paycheck-api-2rrb.onrender.com/.well-known/x402 · MCP: npx -y stablecoin-paycheck-mcp · feedback welcome
```

**CDP Bazaar (automatic).** The API already declares the Bazaar discovery extension on both routes. Coinbase's facilitator indexes it after the first settled x402 payment, so nothing to submit.

## 7. public-apis (github.com/public-apis/public-apis)
**Section:** Cryptocurrency, in alphabetical order. They require a free tier; `/preview` and `/v1/chains` qualify. The API sends no CORS headers, so CORS is `No`.
```markdown
| [Stablecoin Payment Check](https://paycheck-api-2rrb.onrender.com/docs) | Verify USDT/USDC payments on 7 chains and validate crypto addresses | `apiKey` | Yes | No |
```
**PR title:** `Add Stablecoin Payment Check API`
**PR body:**
```
Adds Stablecoin Payment Check to Cryptocurrency.
Free tier: POST /preview (no key, a few real calls per IP per day) and GET /v1/chains. Paid volume uses an API key.
Docs: https://paycheck-api-2rrb.onrender.com/docs
```
Expect a slow or no merge: that repo has thousands of open PRs. It costs nothing to try.

---

## 8. Show HN
**Title** (under 80 characters):
```
Show HN: One API call to check if a USDT/USDC payment arrived (7 chains)
```
**URL:** `https://paycheck-api-2rrb.onrender.com`
**Text:**
```
I kept seeing the same question from people selling things for USDT: "how do I know the customer actually paid?" The usual answers are run your own node, juggle three block-explorer APIs, or use a payment processor that takes custody and a percentage.

So I built a stateless check: GET /v1/payment/verify?chain=tron&to=<your wallet>&amount=29.99&reference=order-1042 returns paid / pending / confirming / partial / overpaid with the tx hash, sender, confirmations and an explorer link. It covers Tron (TRC20), Ethereum, Base, BSC, Polygon, Arbitrum and Solana, USDT and USDC.

Details that took the most work:
- Replay guard: pass your order id as `reference` and one on-chain transfer can only ever satisfy one order.
- Polling-friendly: identical queries within a few seconds share one upstream lookup, so a checkout page polling every 2 s doesn't hammer RPCs.
- Per-chain finality defaults (19 blocks on Tron, 1 on Base, etc.).
- A companion /v1/address/check catches a 0x address pasted into a TRC20 field, missing memos, bad checksums and OFAC-listed wallets.

It's read-only and never touches funds. You can try it free in the browser (live tester on the page) or via `npx -y stablecoin-paycheck-mcp` as an MCP server for Claude/Cursor, `pip install stablecoin-paycheck`, or an n8n template. Paid usage is prepaid packs or pay-per-call over x402 (USDC on Base), so AI agents can use it without an account.

I'd love feedback on edge cases: exchanges that batch withdrawals, Solana token accounts, anything that broke for you.
```

## 9. Product Hunt
- **Name:** Stablecoin Payment Check
- **Tagline** (60 characters max): `Know instantly if a USDT/USDC payment arrived on any chain` (58)
- **Description** (260 characters max):
```
One API call (or MCP tool) tells you if a USDT/USDC payment reached your wallet on Tron, Ethereum, Base, BSC, Polygon, Arbitrum or Solana, with tx, confirmations and replay-safe order refs. Plus address validation. Free preview; no custody.
```
- **Topics:** Payments, Crypto, Developer Tools, API, Artificial Intelligence
- **Links:**
  - https://paycheck-api-2rrb.onrender.com
  - https://github.com/Verticle51/stablecoin-paycheck-mcp
- **Maker comment:**
```
Hey PH! I built this because accepting stablecoins is easy and confirming them is not. Every small shop, Telegram bot and AI agent ends up writing the same fragile explorer-scraping code.

Stablecoin Payment Check is one stateless call: send the chain, your address and the amount, and get back paid / pending / partial with the transaction details. Pass your order id and the same transfer can never be counted twice.

Try it free on the site, no sign-up. Developers: npm, PyPI and an MCP server for Claude/Cursor. No-code: an n8n template. Agents: pay per call in USDC via x402.
```
- **Gallery:** (1) screenshot of the live tester showing a "paid" result, (2) the curl example plus JSON response, (3) Claude Desktop calling `verify_stablecoin_payment`, (4) the n8n workflow canvas.

## 10. n8n Community Templates
- **Title:** `Verify USDT/USDC Crypto Payments (TRC20, Base, Solana) and Route Paid vs Pending`
- **Description:**
```
Accept stablecoin payments without a payment processor. This workflow receives an order on a webhook, checks the blockchain for a matching USDT or USDC payment on Tron (TRC20), Ethereum, Base, BSC, Polygon, Arbitrum or Solana, and routes it: paid -> fulfil the order, pending -> retry or notify.

How it works
1. Webhook Trigger receives {chain, to, amount, reference}.
2. Verify Stablecoin Payment calls the Stablecoin Payment Check API (read-only, never touches funds).
3. IF Paid / Pending sends paid and overpaid orders down the true branch, everything else down false.

Set up
- Get an API key (instant, from $15 for 5,000 checks): https://paycheck-api-2rrb.onrender.com/#pricing
- Create a Header Auth credential: Name `Authorization`, Value `Bearer sk_live_...`
- Activate and POST your orders to the webhook.

The `reference` field (your order id) guarantees one on-chain transfer can never pay two orders.
Ideas: mark Shopify/WooCommerce orders paid, unlock digital downloads, Telegram/Discord bot payments, invoice reconciliation.
```
- **Categories:** Finance, Crypto / Web3, Sales
