# Listing & launch copy

**Positioning:** payment and order confirmation for apps, stores, bots and AI agents that accept stablecoins. Lead with the job (did the customer pay for this order? is this recipient address safe?), then explain the rails: USDT/USDC on Tron, Ethereum, Base, BSC, Polygon, Arbitrum and Solana. Always say "stablecoin" early. It does not verify card or bank payments.

**Live details**
- **API:** https://paycheck-api-2rrb.onrender.com. Free `POST /preview` (5 real calls per day per IP).
- **npm:** `stablecoin-paycheck-mcp`, which is the MCP server plus a JS/TS SDK (`npx -y stablecoin-paycheck-mcp`)
- **PyPI:** `stablecoin-paycheck`
- **MCP Registry:** `io.github.Verticle51/stablecoin-paycheck`
- **Pricing:**
  - Prepaid packs by card: $15 for 5,000 checks, $39 for 15,000, $99 for 50,000
  - RapidAPI "Payment Check": Basic free (50/mo), Pro $15 (5,000/mo), Ultra $39 (20,000/mo)
  - x402: $0.003 per payment check, $0.001 per address check, USDC on Base

Skipped: n8n, Smithery, mcp.so, x402eco, public-apis.

---

## 1. Official MCP Registry ✅ (published)
`server.json` is the listing. For new versions, see PUBLISH.md.

## 2. Glama (submitted, pending review)
Repo readiness:
- **`glama.json`:** claims the listing for `Verticle51`.
- **`Dockerfile`:** `node:22-alpine`, starts the stdio server with no key, in free-preview mode.

If Glama emails asking for a Dockerfile, reply that it's in the repo root.

**Description used:**
```
Confirm a customer paid for an order: checks USDT/USDC payments on Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum and Solana (paid/pending/partial, tx, confirmations, replay-safe order refs) and validates recipient addresses (checksum, wrong-network, memo, OFAC). Read-only. Free preview, no key needed.
```

**After approval, add the badge:**
1. On your Glama server page, copy the badge Markdown (under "Badge" or "Share").
2. Open github.com/Verticle51/stablecoin-paycheck-mcp/blob/main/README.md and click ✏️.
3. Paste the badge on the line after the PyPI badge.
4. Click **Commit changes**.

## 3. awesome-mcp-servers (after the Glama badge is in the README)
1. Open github.com/punkpeye/awesome-mcp-servers/blob/main/README.md and click ✏️. GitHub forks it for you.
2. Press Cmd+F, search **Finance & Fintech**, and add this line in alphabetical order:
```markdown
- [Verticle51/stablecoin-paycheck-mcp](https://github.com/Verticle51/stablecoin-paycheck-mcp) 📇 ☁️ - Confirm a customer paid for an order: verifies USDT/USDC payments on Tron TRC20, Ethereum, Base, BSC, Polygon, Arbitrum and Solana (paid/pending/partial, tx, confirmations, replay-safe order refs) and validates recipient addresses (checksum, wrong-network, memo, OFAC). Free preview, no key needed.
```
3. Click **Commit changes → Propose changes → Create pull request**.
   - **Title:** `Add Stablecoin Payment Check MCP server`
   - **Body:**
```
Adds Stablecoin Payment Check (Finance & Fintech): an MCP server + zero-dependency SDK for payment and order confirmation. It verifies whether a customer's USDT/USDC payment arrived (7 chains) and validates recipient addresses before sending.

- Repo: https://github.com/Verticle51/stablecoin-paycheck-mcp (MIT, TypeScript)
- npm: https://www.npmjs.com/package/stablecoin-paycheck-mcp
- Glama: <PASTE YOUR GLAMA URL> (badge in README)
```

## 4. x402 Slack, #showcase (slack.x402.org)
```
Built a pay-per-call x402 API for payment & order confirmation: Stablecoin Payment Check.

One GET tells an app, store or agent whether a customer actually paid for an order: paid / pending / confirming / partial / overpaid, with tx hash, sender, confirmations and explorer link. Pass your order id as `reference` and one on-chain transfer can never pay two orders. A second endpoint validates recipient addresses before you send (checksum, wrong-network, memo, OFAC).

Rails: USDT/USDC on Tron, Ethereum, Base, BSC, Polygon, Arbitrum, Solana.
• $0.003 per payment check, $0.001 per address check, USDC on Base via the CDP facilitator
• Manifest: https://paycheck-api-2rrb.onrender.com/.well-known/x402
• MCP: npx -y stablecoin-paycheck-mcp (free preview without a key)
• Read-only, never touches funds

Feedback welcome, especially edge cases with exchange batch withdrawals and Solana token accounts.
```
**Coinbase Bazaar:** there's nothing to submit. The 402 responses already carry valid discovery metadata (a test in paycheck-api guards it). The listing appears after the first *settled* x402 payment through the CDP facilitator, followed by Coinbase's screening.

---

## 5. Show HN
**Title** (80 characters, the HN maximum):
```
Show HN: An API that tells your app if a customer paid for an order in USDT/USDC
```
**URL:** `https://paycheck-api-2rrb.onrender.com`

**Text:**
```
More small shops, SaaS tools, Telegram bots and freelancers now take payment in stablecoins (USDT/USDC), usually by showing a wallet address on an invoice. The hard part comes next: knowing, reliably and automatically, that this customer paid this order, so you can ship, unlock the download or activate the account. Most people end up refreshing a block explorer, writing scraping code for three different explorer APIs, or handing custody and a percentage to a payment processor.

I built a small API that does just the confirmation step:

  GET /v1/payment/verify?chain=tron&to=<your wallet>&amount=29.99&reference=order-1042

It answers paid / pending / confirming / partial / overpaid / failed / already_claimed, with the transaction, sender, confirmations and an explorer link. Your checkout page polls it, and your backend fulfils the order when it flips to paid.

Things that turned out to matter:
- Exactly-once matching: pass your order id as `reference` and one transfer can never be counted for two orders. Partial and overpaid payments are reported as such, not silently accepted.
- Confirmation rules per chain (19 blocks on Tron, 3 on Ethereum, 1 on Base…) so "paid" means final enough to ship, overridable per call.
- Built for polling: identical requests within a few seconds share one lookup, with automatic fallback across RPC providers, so a checkout page polling every few seconds doesn't hit rate limits.
- Recipient checks: /v1/address/check catches the classic mistakes before you send a payout: an Ethereum-style 0x address entered for a Tron (TRC20) transfer, a missing memo on XRP/TON, a bad checksum, or a wallet on the OFAC sanctions list.

Rails underneath: USDT and USDC on Tron, Ethereum, Base, BSC, Polygon, Arbitrum and Solana. It's read-only and never holds funds (and it doesn't do cards or bank transfers).

Try it free in the browser, no signup. For code: npm i stablecoin-paycheck-mcp (JS/TS SDK + MCP server for Claude/Cursor) or pip install stablecoin-paycheck, both zero dependencies. Production use: prepaid packs by card ($15 for 5,000 checks), RapidAPI, or pay-per-call over x402 (USDC on Base) so AI agents can pay without an account.

I'd love to hear where it breaks: exchange withdrawals that batch many payouts into one transaction, Solana token accounts, or a confirmation rule you'd set differently.
```

## 6. Product Hunt
- **Name:** Stablecoin Payment Check
- **Tagline** (60 characters, the maximum):
```
Confirm a customer paid for an order in USDT/USDC, instantly
```
- **Description** (under 260 characters):
```
Payment and order confirmation for apps, stores, bots and AI agents that accept stablecoins. One call says paid / pending / partial with the transaction and confirmations; another checks payout addresses. 7 chains. Free preview, never holds funds.
```
- **Topics:** Payments, Developer Tools, E-Commerce, API, Artificial Intelligence
- **Links:**
  - https://paycheck-api-2rrb.onrender.com
  - https://github.com/Verticle51/stablecoin-paycheck-mcp
- **Maker comment:**
```
Hey Product Hunt! 👋

Taking payment in stablecoins is easy: put a wallet address on the invoice. Knowing the customer actually paid, and that it's safe to ship, is the part every shop, SaaS app and bot ends up hacking together.

Stablecoin Payment Check does just that step. Send the order's amount, your receiving address and the chain, and get back paid / pending / confirming / partial / overpaid with the transaction details. Pass your order id and the same payment can never be counted twice. A second check validates a recipient's address before you send a payout (wrong network, missing memo, bad checksum, sanctioned wallet).

• Works with USDT and USDC on Tron, Ethereum, Base, BSC, Polygon, Arbitrum and Solana
• Try it free on the site, no signup
• Developers: npm (stablecoin-paycheck-mcp), PyPI (stablecoin-paycheck), REST + OpenAPI
• AI assistants: MCP server for Claude, Cursor and Windsurf
• Pricing: packs from $15 for 5,000 checks, RapidAPI plans, or $0.003 per check in USDC via x402

It's read-only and never holds funds. Which chain or checkout tool should it plug into next?
```
- **Gallery:**
  1. The live tester showing an order flipping to "paid".
  2. A checkout or invoice mock-up with a "Payment received ✓" state.
  3. The curl request plus the JSON response.
  4. Claude Desktop answering "did order 1042 get paid?" with `verify_stablecoin_payment`.
