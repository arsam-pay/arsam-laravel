<?php

declare(strict_types=1);

use Arsam\Laravel\Facades\Arsam;
use Illuminate\Support\Facades\Http;

it('queries banking card, card-to-iban, iban, iban-owner, and card-mobile-match', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/card' => Http::response([
            'public_id' => 'iv_card_1',
            'request_type' => 'card_inquiry',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'matched' => true,
                'bank_name' => 'بانک ملی ایران',
                'owner_name' => 'علی رضایی',
                'card_status' => 'فعال',
            ],
        ]),
        'https://api.arsam.tech/v1/inquiries/card-to-iban' => Http::response([
            'public_id' => 'iv_c2i_1',
            'request_type' => 'card_to_iban',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'iban' => 'IR120170000000123456789012',
                'bank_name' => 'بانک کشاورزی',
                'owner_name' => 'محمد صادقی',
                'deposit_number' => '1234567890',
            ],
        ]),
        'https://api.arsam.tech/v1/inquiries/iban' => Http::response([
            'public_id' => 'iv_iban_1',
            'request_type' => 'iban',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'iban' => 'IR120170000000123456789012',
                'bank_name' => 'بانک ملی ایران',
                'owner_name' => 'علی رضایی',
            ],
        ]),
        'https://api.arsam.tech/v1/inquiries/iban-owner' => Http::response([
            'public_id' => 'iv_ibano_1',
            'request_type' => 'iban_owner',
            'status' => 'completed',
            'billable' => true,
            'result' => ['matched' => true, 'bank_name' => 'بانک ملی ایران'],
        ]),
        'https://api.arsam.tech/v1/inquiries/card-mobile-match' => Http::response([
            'public_id' => 'iv_cmm_1',
            'request_type' => 'card_mobile_match',
            'status' => 'completed',
            'billable' => true,
            'result' => ['matched' => false, 'bank_name' => 'بانک ملی ایران'],
        ]),
    ]);

    expect(Arsam::banking()->card('6037991122334455')->ownerName)->toBe('علی رضایی')
        ->and(Arsam::banking()->cardToIban('6037991122334455')->iban)->toBe('IR120170000000123456789012')
        ->and(Arsam::banking()->iban('IR120170000000123456789012')->bankName)->toBe('بانک ملی ایران')
        ->and(Arsam::banking()->ibanOwner('IR120170000000123456789012', '0012345678')->matched)->toBeTrue()
        ->and(Arsam::banking()->cardMobileMatch('6037991122334455', '09123456789')->matched)->toBeFalse();
});
