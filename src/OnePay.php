<?php
declare(strict_types=1);

namespace OnePay\Laravel;

use Illuminate\Support\Facades\Facade;
use OnePay\Client;

/**
 * @method static array coins()
 * @method static array currencies()
 * @method static array createCheckout(array $params)
 * @method static array getCheckout(string $id)
 * @method static array pickCoin(string $checkoutId, string $network, string $coin)
 * @method static array createInvoice(array $params)
 * @method static array getInvoice(string $id)
 * @method static array listInvoices(array $query = [])
 * @method static array staticWallet(string $customerId, string $network)
 * @method static array getStaticWallet(string $customerId)
 * @method static array staticDeposits(array $query = [])
 * @method static array balances()
 * @method static array addresses()
 * @method static array createPayout(string $addressId, string $amountUsd, string $idempotencyKey, ?string $coin = null)
 * @method static array getPayout(string $id)
 *
 * @see \OnePay\Client
 */
final class OnePay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
