[![Crypto payment gateway for Laravel by 01Pay](.github/banner.png)](https://01pay.io)

# Crypto payment gateway for Laravel

Accept USDT, USDC, Bitcoin, Ethereum, Solana and other coins in a Laravel app. The package adds a facade, a ready webhook route and an `OrderPaid` event that fires only after the signature is checked and the invoice is read again from the API. Laravel 10, 11, 12 and 13, PHP 8.1+.

[Download](https://github.com/01pay-io/crypto-payment-gateway-laravel/releases/latest) · [API reference](https://app.01pay.io/docs) · [Create an account](https://app.01pay.io/?lang=en#register) · [01pay.io](https://01pay.io)

## Install

```bash
composer config repositories.01pay vcs https://github.com/01pay-io/crypto-payment-gateway-laravel
composer require 01pay/laravel
```

Add to `.env`:

```ini
ONEPAY_API_KEY=01p_test_…
ONEPAY_WEBHOOK_SECRET=whsec_…
```

In the 01Pay dashboard open **Webhooks** and set `https://your-site.example/onepay/webhook`. The route is already there. With a test key you can also pass the address as `callback_url`.

## Take a payment

```php
use OnePay\Laravel\OnePay;

$checkout = OnePay::createCheckout([
    'order_id' => (string) $order->id,
    'amount_usd' => $order->total_usd,
    'success_url' => route('orders.show', $order),
]);

return redirect()->away($checkout['pay_url']);
```

The same `order_id` gives the same checkout, so the buyer can come back to the payment. After it has expired, use a new id, for example `1001-2`.

## Deliver the order

```php
use Illuminate\Support\Facades\Event;
use OnePay\Laravel\Events\OrderPaid;

// app/Providers/AppServiceProvider.php, boot()
Event::listen(function (OrderPaid $paid) {
    $order = Order::find($paid->orderId);
    if ($order && !$order->paid_at && $paid->covers($order->total_usd)) {
        $order->update(['paid_at' => now()]);
        // deliver
    }
});
```

If your code throws an exception, 01Pay sends the notice again, so check that the order is not paid yet, as above.

| Event | When |
|---|---|
| `OrderPaid` | An invoice is paid in full or more |
| `DepositReceived` | Money arrived at a customer's permanent address |
| `WebhookReceived` | Everything else: `invoice.expired`, `invoice.late_payment`, `payout.sent` |

With several servers use a shared cache (redis or database), so that a notice is handled once. To change the address or the cache store run `php artisan vendor:publish --tag=onepay-config`.

## Prices in another currency

If your prices are not in dollars, send them as they are. 01Pay converts the price at the current rate when the order is opened, and the buyer sees your price and the exact amount in the coin.

```php
$checkout = OnePay::createCheckout(['order_id' => (string) $order->id, 'price_amount' => $order->total, 'price_currency' => 'CZK']);

// in the OrderPaid listener
$paid->covers($order->total, 'CZK')
```

`OnePay::currencies()` lists the currencies available now.

## Test without money

Create a test key (`01p_test_…`) in the [dashboard](https://app.01pay.io), under **API keys**. It comes with its own webhook secret. Create a payment as usual, then finish it with one request, or with a button on the payment page:

```bash
curl -s https://app.01pay.io/v1/test/payments/chk_… \
  -H "Authorization: Bearer $ONEPAY_TEST_KEY" -H "Content-Type: application/json" \
  -d '{"result":"paid"}'
```

You get the same signed webhook as for a real payment. Before you launch, replace both the key and the secret with live ones.

## All methods

| Task | Call | API |
|---|---|---|
| Open a hosted payment page | `OnePay::createCheckout()` | `POST /v1/checkouts` |
| Read a checkout | `OnePay::getCheckout()` | `GET /v1/checkouts/:id` |
| Pick a coin on your own page | `OnePay::pickCoin()` | `POST /v1/checkouts/:id/coin` |
| Coins, networks and minimums | `OnePay::coins()` | `GET /v1/coins` |
| Currencies a price may be in | `OnePay::currencies()` | `GET /v1/currencies` |
| Invoice in a chosen coin (H2H) | `OnePay::createInvoice()` | `POST /v1/invoices` |
| Read an invoice | `OnePay::getInvoice()` | `GET /v1/invoices/:id` |
| Find invoices | `OnePay::listInvoices()` | `GET /v1/invoices` |
| Permanent address for a customer | `OnePay::staticWallet()` | `POST /v1/static-wallets` |
| Issued addresses of a customer | `OnePay::getStaticWallet()` | `GET /v1/static-wallets` |
| Deposits to permanent addresses | `OnePay::staticDeposits()` | `GET /v1/static-wallets/deposits` |
| Balance | `OnePay::balances()` | `GET /v1/balances` |
| Saved withdrawal addresses | `OnePay::addresses()` | `GET /v1/addresses` |
| Request a withdrawal | `OnePay::createPayout()` | `POST /v1/payouts` |
| Withdrawal status | `OnePay::getPayout()` | `GET /v1/payouts/:id` |

Withdrawals go only to addresses you saved in the dashboard and need a key with the "Withdraw" permission. Errors come as `OnePay\OnePayException`.

## Payment statuses

| Status | Meaning |
|---|---|
| `pending` | No confirmed payment yet |
| `partial` | Less arrived; the buyer can add the rest to the same address |
| `paid`, `overpaid` | Paid. Deliver the order |
| `expired` | The time to pay ran out |
| `late` | Money arrived after that: it is on your balance, the order is not paid |

## Three rules

- **The API key stays on your server.** Never in a browser, a mobile app or a public repository.
- **The buyer coming back is not proof of payment.** Ask the API.
- **Verify every webhook** against the raw body, before any JSON parsing. The function for it is in this SDK.

## Coins and minimum amounts

| Coin | Network | Invoices from |
|---|---|---|
| USDT, USDC | Polygon | $1 |
| USDT, USDC, BNB | BNB Smart Chain | $2 |
| USDT, USDC, SOL | Solana | $2 |
| USDC, ETH | Base | $1 / $2 |
| USDT | TRON (TRC-20) | $10 |
| BTC | Bitcoin Lightning | $1 |
| BTC | Bitcoin | $20 |
| LTC, DOGE, BCH, DASH | own networks | $5 |
| ETH | Ethereum | $20 |

The [full list](https://01pay.io/accept/) has more than 30 coins on 24 networks. `GET /v1/coins` returns the ones that are available now.

## FAQ

### Do I have to exclude the webhook from CSRF protection?

No. The package registers the route without the `web` middleware.

### Does it replace Laravel Cashier?

No. Cashier charges a saved card; with crypto the customer confirms every payment.

### How much does 01Pay cost?

The SDK is free. The fee is 0.4% of each credited payment, with no monthly cost. See [pricing](https://01pay.io/pricing/).

## Help

Bugs and ideas: open an issue, without API keys and customer data. Your account or a payment: [support@01pay.io](mailto:support@01pay.io). Vulnerabilities: see [SECURITY.md](SECURITY.md).

## More from 01Pay

- Shops: [WooCommerce](https://github.com/01pay-io/woocommerce-crypto-payment-gateway) · [PrestaShop](https://github.com/01pay-io/prestashop-crypto-payment-gateway) · [Magento 2](https://github.com/01pay-io/magento-2-crypto-payment-gateway) · [OpenCart](https://github.com/01pay-io/opencart-crypto-payment-gateway) · [Easy Digital Downloads](https://github.com/01pay-io/easy-digital-downloads-crypto-payment-gateway) · [Paid Memberships Pro](https://github.com/01pay-io/paid-memberships-pro-crypto-payment-gateway)
- Hosting billing: [WHMCS](https://github.com/01pay-io/whmcs-crypto-payment-gateway) · [Blesta](https://github.com/01pay-io/blesta-crypto-payment-gateway) · [WISECP](https://github.com/01pay-io/wisecp-crypto-payment-gateway) · [FOSSBilling](https://github.com/01pay-io/fossbilling-crypto-payment-gateway) · [Paymenter](https://github.com/01pay-io/paymenter-crypto-payment-gateway)
- Forums and game servers: [XenForo](https://github.com/01pay-io/xenforo-crypto-payment-gateway) · [Invision Community](https://github.com/01pay-io/invision-community-crypto-payment-gateway) · [Azuriom](https://github.com/01pay-io/azuriom-crypto-payment-gateway)
- SDKs: [Node.js and TypeScript](https://github.com/01pay-io/crypto-payment-gateway-nodejs) · [Python](https://github.com/01pay-io/crypto-payment-gateway-python) · [PHP](https://github.com/01pay-io/crypto-payment-gateway-php) · [Go](https://github.com/01pay-io/crypto-payment-gateway-go) · [C# and .NET](https://github.com/01pay-io/crypto-payment-gateway-dotnet) · [Java and Kotlin](https://github.com/01pay-io/crypto-payment-gateway-java) · [Ruby](https://github.com/01pay-io/crypto-payment-gateway-ruby)
- Telegram bots: [Python](https://github.com/01pay-io/telegram-crypto-payments-python) · [Node.js](https://github.com/01pay-io/telegram-crypto-payments-nodejs)
- [MCP server for AI agents](https://github.com/01pay-io/crypto-payments-mcp-server) · [Postman collection](https://github.com/01pay-io/crypto-payment-api-postman)

## License

[MIT](LICENSE). Made by [01Pay](https://01pay.io).
