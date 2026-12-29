<?php
declare(strict_types=1);

namespace OnePay\Laravel;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use OnePay\Client;
use OnePay\Laravel\Events\DepositReceived;
use OnePay\Laravel\Events\OrderPaid;
use OnePay\Laravel\Events\WebhookReceived;
use OnePay\OnePayException;

/**
 * Checks a notice, reads the invoice again from the API and fires the events.
 * A notice counts as handled only after every listener has finished: if one fails, 01Pay sends it again.
 */
final class WebhookController
{
    private const MAX_BYTES = 65536;
    private const REMEMBER_DAYS = 7; // 01Pay retries for about 3 days

    public function __invoke(Request $request): Response
    {
        $secret = (string) config('onepay.webhook_secret');
        if ($secret === '') return response('ONEPAY_WEBHOOK_SECRET is not set', 503);
        $raw = (string) $request->getContent();
        if (strlen($raw) > self::MAX_BYTES) return response('Too large', 413);

        $headers = [];
        foreach (['X-01Pay-Timestamp', 'X-01Pay-Signature', 'X-01Pay-Event-Id'] as $h) $headers[$h] = (string) $request->header($h, '');
        try {
            $event = Client::verifyWebhook($raw, $headers, $secret);
        } catch (OnePayException) {
            return response('Bad signature', 401);
        }

        $cache = Cache::store(config('onepay.cache_store'));
        $key = 'onepay:event:' . hash('sha256', (string) $event['id']);
        if ($cache->has($key)) return response('Already handled');
        $lock = $cache->lock($key . ':lock', 120);
        if (!$lock->get()) return response('Being handled', 409);
        try {
            if ($cache->has($key)) return response('Already handled');
            $answer = $this->handle($event);
            if ($answer->isSuccessful()) $cache->put($key, 1, now()->addDays(self::REMEMBER_DAYS));
            return $answer;
        } finally {
            $lock->release();
        }
    }

    private function handle(array $event): Response
    {
        $type = (string) ($event['type'] ?? '');
        if ($type === 'invoice.paid') {
            try {
                $invoice = app(Client::class)->getInvoice((string) ($event['data']['id'] ?? ''));
            } catch (OnePayException $e) {
                report($e);
                return response('Cannot read the invoice, try again', 503);
            }
            if (in_array($invoice['status'] ?? '', ['paid', 'overpaid'], true)) event(new OrderPaid($invoice));
        } elseif ($type === 'deposit.received') {
            event(new DepositReceived((array) $event['data']));
        }
        event(new WebhookReceived($event));
        return response('OK');
    }
}
