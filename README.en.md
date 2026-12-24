# VibePay for WooCommerce — Alipay Vibe Pay DIRECT (buyout) gateway


## Download & Install

- **[Download vibepay-for-woocommerce.zip](https://github.com/jbuildweb-services/vibepay-for-woocommerce/releases/latest/download/vibepay-for-woocommerce.zip)** (latest release asset)
- Releases page: https://github.com/jbuildweb-services/vibepay-for-woocommerce/releases

In WordPress admin go to **Plugins → Add New → Upload Plugin**, choose the downloaded `.zip` file (no need to unzip) and activate.
Collect your **first CNY payment** on a WooCommerce store **without a business license** — via Alipay's *Jike Shou* (即刻收, Vibe Pay DIRECT), Alipay's official collection product for individual creators and one-person companies (OPC).

Open-sourced and maintained by [JBuildWeb](https://jbuildweb.com). MIT licensed.

---

## Why this exists

Every one-person company hits the same wall on day one: **getting paid**. Chinese payment providers traditionally demanded a business license, leaving solo founders with workarounds. Alipay's Vibe Pay changed that — individuals sign up inside the Alipay mini-program, and money settles straight to a personal Alipay account.

Think of it as the same unlock PayPal gave domestic individuals when it opened personal online acquiring: the moment the first-payment barrier falls, a whole wave of new businesses becomes possible. This plugin removes that barrier for WordPress stores.

## What it does

- Sells a **fixed-price buyout product** (ONE_TIME) or duration package (ONE_TIME_DURATION) configured in the 即刻收 mini-program — the plugin never sends amounts, Alipay charges the tier you configured.
- Buyer checks out → redirected to Alipay's **hosted purchase page**. If the returned link is not `https://`, the plugin falls back to an on-site QR page with live polling.
- **Per-order entitlement**: each order maps to a unique entitlement holder ID, so repeat buyers and multi-item carts are unaffected by the "existing owners can't re-purchase" rule.
- Payment confirmation relies **only** on `purchase.consult` returning `decision=ALLOW` (DIRECT mode has **no async notify**).
- Buyer closed the tab? A scheduled re-check every 10 minutes (up to 6 times = 1 hour) completes the order automatically once funds arrive.
- Compatible with WooCommerce Blocks checkout and HPOS.

> Docs (Chinese): https://aipay.alipay.com/docs/vibe-pay/nowpay/direct/nowpay-direct.html

## Requirements

- WordPress 6.0+, WooCommerce 7.0+, PHP 8.0+
- An Alipay Open Platform app with the **即刻收 DIRECT** API permissions
- A 即刻收 product in `ENABLED` state and its `DIRECT_` product ID (mini-program → product detail page)

## Install & configure

Upload the ZIP at Plugins → Add New → Upload. Then WooCommerce → Settings → Payments → **即刻收买断（Vibe Pay DIRECT）**:

| Field | Value |
|---|---|
| APPID | Your Alipay Open Platform app ID |
| App private key (RSA2) | PEM private key from the Alipay key tool |
| Alipay public key (RSA2) | The platform public key Alipay returns after you upload your app public key |
| 即刻收商品 ID | The `DIRECT_…` product ID from the mini-program |

See [README.md](README.md) (Chinese) for the full step-by-step onboarding guide, including how to apply for 即刻收 as an individual.

## FAQ

**The actual charge doesn't match my WooCommerce product price.**
By design — the DIRECT product price is fixed in the mini-program and is what the buyer pays. Keep the WooCommerce price consistent with it to avoid confusion.

**Refunds?**
DIRECT mode exposes no refund API; handle refunds in the mini-program / Alipay bill flow.

## The full toolkit

This is the single-gateway open-source edition. The full **[PayKit](https://jbuildweb.com/product/paykit/)** plugin ships five gateways in one: Epay aggregators (Alipay/WeChat/QQ), USDT (TRON), Alipay Face-to-Face, Vibe Pay web cashier, and Vibe Pay DIRECT buyout — plus real-time exchange rates, surcharge passthrough and Telegram order notifications.

## License

MIT © 2026 [JBuildWeb](https://jbuildweb.com)
