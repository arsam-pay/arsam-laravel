<?php

declare(strict_types=1);

use Arsam\Laravel\DTOs\Corporate\CompanySignatory;
use Arsam\Laravel\Facades\Arsam;
use Illuminate\Support\Facades\Http;

it('queries corporate info and company signatories', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/company-info' => Http::response([
            'public_id' => 'iv_corp_1',
            'request_type' => 'company_info',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'matched' => true,
                'details' => [
                    'company_id' => '10101234567',
                    'company_name' => 'فناوری اطلاعات آرسام پرداخت پیشرو',
                    'registration_number' => '589234',
                    'company_type' => 'سهامی خاص',
                    'status' => 'فعال',
                ],
            ],
        ]),
        'https://api.arsam.tech/v1/inquiries/company-signature' => Http::response([
            'public_id' => 'iv_sig_1',
            'request_type' => 'company_signature',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'matched' => true,
                'details' => [
                    'company_id' => '10101234567',
                    'company_name' => 'فناوری اطلاعات آرسام پرداخت پیشرو',
                    'signatories' => [
                        [
                            'full_name' => 'محمدرضا رضایی',
                            'national_id' => '0012345678',
                            'position' => 'مدیر عامل',
                            'has_signing_right' => true,
                        ],
                    ],
                ],
            ],
        ]),
    ]);

    $info = Arsam::corporate()->companyInfo('10101234567');
    $sig = Arsam::corporate()->companySignature('10101234567');

    expect($info->companyName)->toBe('فناوری اطلاعات آرسام پرداخت پیشرو')
        ->and($info->registrationNumber)->toBe('589234')
        ->and($sig->signatories)->toHaveCount(1)
        ->and($sig->signatories[0])->toBeInstanceOf(CompanySignatory::class)
        ->and($sig->signatories[0]->hasSigningRight)->toBeTrue();
});

it('queries postal code address details', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/postal-code' => Http::response([
            'public_id' => 'iv_post_1',
            'request_type' => 'postal_code',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'province' => 'تهران',
                'city' => 'تهران',
                'district' => 'منطقه ۶',
                'locality' => 'امیرآباد',
                'address' => 'خیابان کارگر شمالی، کوچه یکم، پلاک ۱۰',
                'postal_code' => '1999999999',
            ],
        ]),
    ]);

    $postal = Arsam::postal()->postalCode('1999999999');

    expect($postal->province)->toBe('تهران')
        ->and($postal->city)->toBe('تهران')
        ->and($postal->postalCode)->toBe('1999999999');
});

it('handles empty or malformed signatories array gracefully', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/company-signature' => Http::response([
            'public_id' => 'iv_sig_empty',
            'request_type' => 'company_signature',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'matched' => false,
                'details' => [
                    'company_id' => '10101234567',
                    'company_name' => 'شرکت نمونه',
                    'signatories' => ['invalid_item'],
                ],
            ],
        ]),
    ]);

    $sig = Arsam::corporate()->companySignature('10101234567');

    expect($sig->matched)->toBeFalse()
        ->and($sig->signatories)->toBe([]);
});
