# WHMCS-Crypto-Payment-Gateway
No KYC crypto payment gateway solution for WHMCS. Accept crypto payments self hosted on your WHMCS website.

> **The only crypto payment gateway with instant payouts for Solana (SOL), Monero (XMR), Zcash (ZEC) and Bitcoin (BTC).**
> Every payment is forwarded straight to your own wallet the moment it is confirmed: no holds, no sign up, no KYC. The same support is built into all our plugins and modules: WooCommerce, WHMCS, OpenCart, PrestaShop and Magento.

## Features

- Accept **Bitcoin, Solana, Monero, Zcash, ETH, USDT, USDC** and hundreds of other coins and tokens on BTC, BCH, LTC, DOGE, ETH, ERC20, BEP20, Polygon, Arbitrum, Base, Optimism, Avalanche-C, Solana, Tron (TRC20), TON, the XRP Ledger and more ([full list and minimums](https://paygate.to/crypto-payment-gateway-no-kyc-instant-payouts/#minimumorder)).
- **Instant payouts**: crypto is forwarded to your wallet the moment the payment is confirmed, with no delay or holds.
- **No KYC and no registration**: you and your customers stay anonymous.
- **QR code on your own site** with a unique address for every order, or one **Multicoin** option where the customer picks any coin on the hosted page.
- Payment confirmations signed by PayGate.to and verified by the module: orders are marked paid by themselves.
- Choose who pays the blockchain fee: you or the customer.
- If a customer sends the wrong token or uses the wrong network, supported tokens are still forwarded to you automatically. In Individual Coins mode the invoice is then not marked paid automatically: check it and mark it paid yourself.
- Requires a free dedicated API endpoint, plus your own checkout domain for the all-coins gateway ([custom domain guide](https://paygate.to/white-label-api-custom-domain-guide/)). The shared api.paygate.to and checkout.paygate.to no longer accept store payments.
- No domain name? Use the free `workers.dev` address of a Cloudflare worker as your checkout domain, for example `paygate-api.your-subdomain.workers.dev` ([no-domain setup with screenshots](https://paygate.to/white-label-api-custom-domain-guide/#no-domain)).
- Fees: **1% flat rate + blockchain fees**.

📘 **Step-by-step guide:** [https://paygate.to/crypto-payment-gateway-no-kyc-instant-payouts/whmcs/](https://paygate.to/crypto-payment-gateway-no-kyc-instant-payouts/whmcs/)

![Individual Coins settings in WHMCS: the required API Domain, then one wallet field per coin](screenshots/settings.png)

## Requirements

- WHMCS **9.1.3 or later** (recommended), or 8.13.9 / 9.0.11, with admin access, and FTP/SFTP or your hosting File Manager. Tested on WHMCS 9.1.3 and 8.13.9. WHMCS 8.13 reaches end of life on **January 31, 2027**: after that it gets no security fixes, so plan your upgrade to the latest WHMCS 9 release.
- **WHMCS 9.1 invoice immutability:** WHMCS 9.1 locks invoices once they leave Draft (**Invoice Immutability: Full compliance**, the default in General Settings › Invoices). The modules work with it: payments are recorded and invoices are marked paid as usual, and you can keep the default.
- PHP with cURL and OpenSSL, and outbound HTTPS from your server (the coin list is loaded live)
- Your WHMCS **System URL** set to your public https address
- A wallet address for each coin you want to accept
- A free [dedicated API endpoint](https://paygate.to/white-label-api-custom-domain-guide/#dedicated-endpoint), plus your own checkout domain (or the free `workers.dev` address of a Cloudflare worker) for the hosted multi-coin page ([custom domain guide](https://paygate.to/white-label-api-custom-domain-guide/), [no-domain setup](https://paygate.to/white-label-api-custom-domain-guide/#no-domain)).

### WHMCS security update (December 2026)

WHMCS 8.13.0 to 8.13.8, 9.0 to 9.0.10 and 9.1.0 to 9.1.2 have a critical bug (CVE-2026-138269) that can mark invoices as paid without a payment. It is in WHMCS itself, not in payment modules. Update to **8.13.9, 9.0.11, 9.1.3 or later** (Utilities › Update WHMCS); versions older than 8.13 get no fix, so upgrade. WHMCS 8.13 reaches end of life on **January 31, 2027**: after that it gets no security fixes, so plan your upgrade to the latest WHMCS 9 release. Then check recent orders and invoices for a $0.00 or negative total, or an invoice marked Paid with no payment transaction. See the [WHMCS advisory](https://help.whmcs.com/m/125386/l/2159363-whmcs-security-update-2026-12-14).

Since December 2026 this module also never marks an invoice paid when its total or balance is $0.00 or less. If the invoice grows after the client was shown the amount (for example a late fee), the payment is recorded for the amount shown and the rest stays due.

## Installation

1. **Prepare your wallets.** Crypto is forwarded to **your own wallet addresses**, one per coin or network: a Bitcoin address for BTC, a Solana address for SOL and Solana tokens, Monero and Zcash addresses for XMR and ZEC, and one `0x` address for ETH and all EVM networks (ERC20, BEP20, Polygon, Arbitrum, Base, Optimism, Avalanche-C). Use **self-custodial wallets** you control and **never exchange deposit addresses**.
2. **Download** [WHMCS-Crypto-Payment-Gateway-main.zip](https://github.com/paygate-to/WHMCS-Crypto-Payment-Gateway/archive/refs/heads/main.zip) and unzip it.
3. **Upload the `modules` folder** into your **WHMCS root** (the folder with `configuration.php`), merging it with your existing `modules` folder. Keep the `paygatecrypto` folder (`lib.php` and `keys/`): both gateways use it.

   ```
   WHMCS-Crypto-Payment-Gateway-main/       <whmcs root>/
   └── modules/            ── upload ──►    └── modules/gateways/
                                                ├── paygatecrypto.php
                                                ├── paygatecryptomulti.php
                                                ├── paygatecrypto/       (lib.php, keys, logo)
                                                ├── paygatecryptomulti/  (logo)
                                                └── callback/
                                                    ├── paygatecrypto.php
                                                    └── paygatecryptomulti.php
   ```

4. **Activate**: open **Configuration › System Settings › Payment Gateways** and click **Visit Apps & Integrations**. Search for `paygate`, click **PayGate.to Crypto Coins** (Individual Coins) and/or **PayGate.to Multicoin**, then **Activate**. In older WHMCS versions use the **All Payment Gateways** tab on the same page (WHMCS 7: **Setup › Payments › Payment Gateways**), where older module versions are listed as **Crypto Payment Gateway (Individual Coins)** and **Crypto Payment Gateway (Multicoin / Multi Mode)**.
5. **Individual Coins**: first enter your **API Domain** (required: your free [dedicated API endpoint](https://paygate.to/white-label-api-custom-domain-guide/#dedicated-endpoint) or your own API domain) and save. The settings then show one wallet field per coin, loaded live from your API endpoint. Fill in a wallet for every coin you want (Bitcoin, Solana, Monero, Zcash, USDT…) and leave the others blank. Also set **Underpaid Tolerance** (1% default) and **Customer pays blockchain fees** (off by default). **Display Name** (the module name on new installs; change it to, for example, "Cryptocurrency") is what clients see, and **Description** is shown on the invoice above the coin list. Save.
6. **Multicoin (optional)**: enter your own checkout domain in **Custom Domain** and your endpoint in **API Domain**, then fill in one wallet per network:

   | Field | Accepts |
   |---|---|
   | EVM Wallet Address | ETH and tokens on ERC20, BEP20, Polygon, Optimism, Arbitrum, Base, Avax-C |
   | Bitcoin Wallet Address (BTC) | Bitcoin |
   | Solana Wallet Address (SOL) | SOL and Solana tokens |
   | Monero Wallet Address (XMR) | Monero |
   | Zcash Wallet Address (ZEC) | Zcash |
   | BCH, LTC, DOGE, TRC20 (Tron/USDT), TON | One field each |
   | XRP Wallet Address (XRP Ledger) | XRP: `r…`, `r…?dt=TAG` with a destination tag, or an X-address |

   Required: **Custom Domain** (your own checkout domain, e.g. `checkout.yourdomain.com`) and **API Domain** (your dedicated API endpoint or your own API domain). Optional: **Custom Logo URL** and colours for the hosted page. New installs show this gateway to clients under its module name until you set the **Display Name**, for example "Cryptocurrency (all coins)".
7. **Test** with an invoice. Individual Coins: the client picks a coin and sees the QR code, amount and address on the invoice. Multicoin: the client clicks **Pay with cryptocurrency** (after placing an order, clients are sent straight to the hosted page). When the payment is confirmed the crypto is forwarded to your wallet and the invoice is marked **Paid**, with a Ledger reference starting with `pgc_` (Individual Coins) or `pgcmulti_` (Multicoin). See also **Billing › Gateway Log**.

   ![A WHMCS invoice with the QR code for USDC on Polygon](screenshots/invoice.png)

The module keeps the payment details of each invoice in its own table in the WHMCS database, not in the invoice notes. If you used our older per-coin modules, deactivate those gateways.

**Updating:** upload the `modules` folder again, overwriting the old files. Settings are kept and invoices already waiting for payment still settle. Older versions showed **Customer pays blockchain fees** ticked on a new install: check it after updating.

![A paid WHMCS invoice](screenshots/paid.png)

## Troubleshooting

- **"Coin list" error in the settings**: enter your API Domain and save, and allow outbound HTTPS from your server to it.
- **"No cryptocurrencies are currently available"**: fill in at least one coin wallet.
- **Deactivate does nothing (WHMCS 9)**: versions before November 2026 could not be deactivated. Upload the latest `modules` folder and try again.
- **Invoice stays Unpaid**: check the System URL and that `/modules/gateways/callback/` is reachable; look for "Underpaid" or "Rejected" in the Gateway Log. See [WHMCS troubleshooting](https://paygate.to/whmcs-payment-gateway-troubleshooting/).

Full product page: [https://paygate.to/crypto-payment-gateway-no-kyc-instant-payouts/](https://paygate.to/crypto-payment-gateway-no-kyc-instant-payouts/) · Support: [Telegram](https://t.me/PayGate_to)
