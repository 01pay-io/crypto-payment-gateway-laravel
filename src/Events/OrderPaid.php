<?php
declare(strict_types=1);

namespace OnePay\Laravel\Events;

/** The order is paid in full: the signature is checked and the invoice has been read again from the API. */
final class OrderPaid
{
    public readonly string $orderId;
    /** What the order was opened for, in dollars. */
    public readonly float $amountUsd;
    /** The order's own price when it was opened in another currency, or null. */
    public readonly ?float $priceAmount;
    public readonly ?string $priceCurrency;
    /** A payment made with a test key, without money. */
    public readonly bool $test;

    public function __construct(public readonly array $invoice)
    {
        $this->orderId = (string) $invoice['order_id'];
        $this->amountUsd = (float) $invoice['amount_usd'];
        $this->priceAmount = isset($invoice['price_amount']) ? (float) $invoice['price_amount'] : null;
        $this->priceCurrency = isset($invoice['price_currency']) ? (string) $invoice['price_currency'] : null;
        $this->test = !empty($invoice['test']);
    }

    /** Is it enough for an order of this total, in dollars or in the currency it was opened in? Check it before you deliver. */
    public function covers(float|int|string $total, string $currency = 'USD'): bool
    {
        $currency = strtoupper(trim($currency));
        if ($currency !== 'USD' && $currency !== $this->priceCurrency) {
            return false;
        }

        return $currency === 'USD'
            ? round($this->amountUsd * 100) >= round((float) $total * 100)
            : round($this->priceAmount * 1000) >= round((float) $total * 1000);
    }
}
