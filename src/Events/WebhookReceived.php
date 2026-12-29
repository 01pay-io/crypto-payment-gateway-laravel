<?php
declare(strict_types=1);

namespace OnePay\Laravel\Events;

/** Any notice with a good signature: invoice.expired, invoice.late_payment, payout.sent and so on. */
final class WebhookReceived
{
    public readonly string $type;
    public readonly array $data;

    public function __construct(public readonly array $event)
    {
        $this->type = (string) ($event['type'] ?? '');
        $this->data = (array) ($event['data'] ?? []);
    }
}
