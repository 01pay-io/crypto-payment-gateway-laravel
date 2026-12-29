<?php
declare(strict_types=1);

namespace OnePay\Laravel\Events;

/** A customer sent money to their permanent address. Credit it once per $id. */
final class DepositReceived
{
    public readonly string $id;
    public readonly string $customerId;
    /** For example "25.00". */
    public readonly string $amountUsd;

    public function __construct(public readonly array $deposit)
    {
        $this->id = (string) $deposit['id'];
        $this->customerId = (string) $deposit['customer_id'];
        $this->amountUsd = (string) $deposit['amount_usd'];
    }
}
