<?php

declare(strict_types=1);

namespace Arsam\Laravel\Facades;

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\DTOs\ApiInfoResponse;
use Arsam\Laravel\DTOs\InquiryRecordResponse;
use Arsam\Laravel\Resources\BankingResource;
use Arsam\Laravel\Resources\CorporateResource;
use Arsam\Laravel\Resources\IdentityResource;
use Arsam\Laravel\Resources\PostalResource;
use Illuminate\Support\Facades\Facade;

/**
 * @method static ArsamClient withApiKey(string $apiKey)
 * @method static IdentityResource identity()
 * @method static BankingResource banking()
 * @method static CorporateResource corporate()
 * @method static PostalResource postal()
 * @method static ApiInfoResponse info()
 * @method static InquiryRecordResponse find(string $publicId)
 *
 * @see ArsamClient
 */
final class Arsam extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ArsamClient::class;
    }
}
