<?php
declare(strict_types=1);

namespace OnePay\Laravel\Events;

/** The order is paid in full: the signature is checked and the invoice has been read again from the API. */
final class OrderPaid
{
    public readonly string $orderId;
    /** What the order was opened for, in dollars. */
    public readonly float $amountUsd;
    /** A payment made with a test key, without money. */
    public readonly bool $test;

    public function __construct(public readonly array $invoice)
    {
        $this->orderId = (string) $invoice['order_id'];
        $this->amountUsd = (float) $invoice['amount_usd'];
        $this->test = !empty($invoice['test']);
    }

    /** Is it enough for an order of this total? Check it before you deliver. */
    public function covers(float|int|string $totalUsd): bool
    {
        return round($this->amountUsd * 100) >= round((float) $totalUsd * 100);
    }
}
