=== Stablecoin Payment Check – USDT & USDC Crypto Payments for WooCommerce ===
Contributors: verticle51
Tags: crypto, usdt, usdc, cryptocurrency, payment gateway
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept USDT (TRC20) and USDC crypto payments in WooCommerce. 0% fees, paid straight to your own wallet, orders confirmed automatically.

== Description ==

**Accept USDT and USDC crypto payments with 0% transaction fees, straight to your own wallet, and let WooCommerce confirm every payment for you.**

No payment processor, no KYC, no account that can be frozen, and no percentage taken from your sales. A crypto payment gateway that charges 1% costs you $10 on a $1,000 order; confirming the same order with this plugin costs a few cents.

Customers choose a stablecoin and network at checkout, see the exact amount and your wallet address, and pay from any wallet or exchange. The plugin watches for that payment and **marks the order paid automatically** as soon as it is confirmed on the blockchain. No more refreshing a block explorer or asking customers for screenshots.

= Why store owners use it =

* **0% transaction fees.** You keep 100% of every payment. Confirming a payment costs a few cents per order, not a percentage.
* **Non-custodial, no KYC.** No sign-up with a payment processor, no identity checks, no frozen balances or payout holds.
* **Paid straight to your wallet.** Funds never pass through this plugin or any payment processor. There is nothing to withdraw and no account to be frozen.
* **Automatic order confirmation.** The order moves to Processing by itself once the payment has enough confirmations, and the transaction link is saved in the order notes.
* **One payment, one order.** Every order gets a unique amount (for example 29.990347 USDT), so payments are matched to the right customer, and a transaction can never complete two orders.
* **Safe by default.** A payment that does not match exactly is never auto-accepted; you get an order note to review instead. Your wallet addresses are checked for typos, wrong networks and sanctioned wallets when you save settings.
* **Late payments are caught.** If a customer pays after the payment window, the order is restored automatically (up to 24 hours).
* **Works with the classic checkout and the new block checkout**, plus High-Performance Order Storage.

= Accept USDT TRC20 in WooCommerce =

USDT on Tron (TRC20) is the most used stablecoin payment rail in the world because fees are low and transfers settle in seconds. Most WooCommerce crypto gateways either skip Tron or route payments through their own custody. This plugin accepts USDT TRC20 directly to your Tron wallet and waits for Tron's 19-block (solidified) finality before marking an order paid.

= Supported coins and networks =

* USDT on Tron (TRC20), Ethereum (ERC20), BNB Smart Chain (BEP20), Polygon, Arbitrum, Base and Solana
* USDC on Ethereum, Base, BNB Smart Chain, Polygon, Arbitrum and Solana

Your store currency must be USD (USDT and USDC are US-dollar stablecoins).

= How it works =

1. The customer picks, for example, "USDT on Tron (TRC20)" at checkout.
2. The order-received page shows the exact amount, your address and copy buttons, and updates live.
3. The plugin checks the blockchain through the Stablecoin Payment Check service (see External services below). When the exact amount arrives with enough confirmations, the order is marked paid.
4. A background check every 5 minutes keeps confirming orders even if the customer closed the page.

= Pricing =

The plugin is free. Payment checks run on the Stablecoin Payment Check API:

* **Trial mode (no key):** a few free checks per day, for testing.
* **Live stores:** prepaid packs from $15 for 5,000 checks, bought by card at [paycheck-api-2rrb.onrender.com](https://paycheck-api-2rrb.onrender.com/#pricing). A typical order uses about 5–30 checks while the customer pays, so confirming an order costs roughly 2–9 cents. No monthly fee and no percentage of your sales.

== External services ==

This plugin relies on the **Stablecoin Payment Check API** (https://paycheck-api-2rrb.onrender.com), operated by the plugin author, to read public blockchain data. Without it the plugin cannot confirm payments.

What is sent and when:

* **When an order is waiting for payment** (while the order-received page is open, and every 5 minutes in the background until the order is paid or expires): the network, token, your receiving wallet address, the order's expected amount and the time the order was created. No customer names, emails, addresses or other personal data are sent.
* **When you save the plugin settings:** each receiving wallet address and its network, to check the address is valid.
* **With every request:** your API key (if you entered one) and your site URL in the User-Agent header.

The service only reads public blockchain data; it never holds, moves or has access to funds.

* Terms and pricing: https://paycheck-api-2rrb.onrender.com
* API documentation: https://paycheck-api-2rrb.onrender.com/docs
* Privacy: the service stores only what is needed to bill API usage (a hash of your API key and usage counts). It does not store wallet lookups beyond a short cache.

== Installation ==

1. Install and activate the plugin (WooCommerce must be active).
2. Go to **WooCommerce → Settings → Payments → Stablecoin Payment Check (USDT / USDC)**.
3. Paste your wallet address for each network you want to accept (leave the rest empty).
4. Optional: paste your API key (sk_live_...) for live use. Without it the plugin runs in trial mode.
5. Tick **Enable** and save. Place a small test order to see it working.

== Frequently Asked Questions ==

= How much does it cost per order? =

The plugin is free. Each order uses about 5–30 payment checks while the customer pays; at $15 per 5,000 checks that is roughly 2–9 cents per order, whatever the order value. There are no transaction fees and no monthly fee.

= Do I need KYC or a merchant account? =

No. You only need a wallet address you control on each network you want to accept. There is no processor account to open, verify or have frozen.

= How is this different from a crypto payment processor? =

Processors such as CoinGate or NOWPayments receive the money first and pay you out, usually for a percentage fee. With this plugin the customer pays your own wallet directly and the plugin only confirms that the payment arrived.

= Does the plugin or the service hold my money? =

No. Customers pay directly to your wallet address. The service only reads the public blockchain to confirm the payment arrived.

= Why is the amount not a round number? =

Each order gets a unique amount (a few extra millionths of a dollar) so that two customers paying the same price at the same time are never confused. Customers must send the exact amount shown.

= What if a customer sends the wrong amount? =

The order is not completed automatically. You get an order note with the transaction details so you can check your wallet and mark the order paid manually.

= Can I use an exchange deposit address? =

It is better to use a personal wallet. Exchange addresses that require a memo or tag will not work, and the plugin warns you about them when you save.

= My store is not in USD. =

The payment method only shows when the store currency is USD.

== Screenshots ==

1. Checkout: the customer picks a stablecoin and network.
2. Order-received page with the exact amount, address, copy buttons and live status.
3. Settings: your wallet addresses per network.

== Changelog ==

= 1.0.0 =
* First release: USDT/USDC on 7 networks, classic and block checkout, automatic confirmation, background sweep, late-payment recovery, wallet address checks.
