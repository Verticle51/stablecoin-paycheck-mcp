# stablecoin-paycheck: confirm a customer paid for an order in Python (USDT/USDC, 7 chains)

**Payment and order confirmation for Python apps, bots and agents that accept stablecoins.** One call tells you whether a customer actually paid for an order: **paid, pending, confirming, partial or overpaid**, with the transaction, sender and confirmations. A second call checks a recipient's address (checksum, correct network, memo, OFAC flag) before you send money.

Rails underneath: USDT and USDC on **Tron (TRC20), Ethereum, Base, BSC, Polygon, Arbitrum and Solana**. It's read-only and checks stablecoin payments only (not cards or banks).

- **Zero dependencies.** Standard library only, Python 3.9+.
- **Sync and async** clients (`Paycheck`, `AsyncPaycheck`).
- **No key needed to try it.** Calls fall back to the free `/preview` endpoint automatically. Set `PAYCHECK_API_KEY` for production.
- **Read-only, non-custodial**, with a **replay guard** (`reference=` your order ID).

```bash
pip install stablecoin-paycheck
```

## Verify a USDT TRC20 payment

```python
from stablecoin_paycheck import Paycheck

pc = Paycheck()  # reads PAYCHECK_API_KEY; without it uses the free preview

r = pc.verify_payment(
    chain="tron",                         # tron | ethereum | base | bsc | polygon | arbitrum | solana (or trc20, erc20, bep20, sol)
    to="TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE",
    amount="29.99",
    reference="order-1042",               # one transfer can only pay one order
)
print(r["paid"], r["status"], r.get("tx_hash"), r.get("explorer_url"))
# status: paid | overpaid | partial | confirming | pending | failed | already_claimed
```

## Check a USDC payment on Base by transaction hash

```python
pc.verify_payment(chain="base", to="0xYourWallet", amount="5", tx_hash="0x...")
```

## Crypto address validation

```python
a = pc.check_address("0xd8dA6BF26964aF9D7eEd9e03E53415D37aA96045", network="TRC20")
a["valid"]              # True: it is a valid EVM address
a["valid_for_network"]  # False: but not for TRC20
a["warnings"]           # ['WRONG NETWORK: this is an EVM (0x...) address, but 'TRC20' was requested...']
```

## Async (bots, FastAPI, Telegram/Discord bots)

```python
import asyncio
from stablecoin_paycheck import AsyncPaycheck

async def wait_for_payment(order_id, to, amount):
    pc = AsyncPaycheck()
    for _ in range(60):
        r = await pc.verify_payment("tron", to, amount, reference=order_id)
        if r["paid"]:
            return r
        await asyncio.sleep(15)
```

## Errors

Every HTTP error raises `PaycheckError` with `.status` and `.body`:
- **429:** the free preview limit was reached. Get a key at https://paycheck-api-2rrb.onrender.com/#pricing.
- **401:** bad key.
- **0:** network error or timeout.

## Configuration

| Env var | Default |
|---|---|
| `PAYCHECK_API_KEY` | unset, which means the free preview |
| `PAYCHECK_BASE_URL` | `https://paycheck-api-2rrb.onrender.com` |

## Pricing

Free preview (a few calls per day). Prepaid packs from $15 for 5,000 calls. Or pay per call with x402 (USDC on Base). Details: https://paycheck-api-2rrb.onrender.com

Also available as an MCP server and JS/TS SDK: `npx -y stablecoin-paycheck-mcp` ([GitHub](https://github.com/Verticle51/stablecoin-paycheck-mcp)).

MIT licensed.
