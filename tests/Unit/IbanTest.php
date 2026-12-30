<?php

namespace Tests\Unit;

use App\Support\Iban;
use App\Support\ZipCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IbanTest extends TestCase
{
    #[DataProvider('validIbans')]
    public function test_valid_ibans_pass(string $iban): void
    {
        $this->assertNull(Iban::error($iban));
    }

    public static function validIbans(): array
    {
        return [
            'German, grouped' => ['DE89 3704 0044 0532 0130 00'],
            'German, lower case' => ['de89370400440532013000'],
            'Austrian' => ['AT611904300234573201'],
            'Dutch' => ['NL91ABNA0417164300'],
            'British' => ['GB29NWBK60161331926819'],
            'Ukrainian' => ['UA213223130000026007233566001'],
        ];
    }

    public function test_wrong_checksum_is_rejected(): void
    {
        $this->assertStringContainsString('check digits', Iban::error('DE89370400440532013001'));
    }

    public function test_wrong_length_and_format_are_rejected(): void
    {
        $this->assertStringContainsString('22 characters', Iban::error('DE8937040044053201300'));
        $this->assertNotNull(Iban::error('1234'));
        $this->assertNotNull(Iban::error('QQ89370400440532013000'));
    }

    public function test_formatting_and_bank_code(): void
    {
        $this->assertSame('DE89 3704 0044 0532 0130 00', Iban::format('de89370400440532013000'));
        $this->assertSame('37040044', Iban::bankCode('DE89370400440532013000'));
    }

    public function test_zip_codes_are_checked_for_known_countries_only(): void
    {
        $this->assertNull(ZipCode::error('10115', 'DE'));
        $this->assertNotNull(ZipCode::error('1011', 'DE'));
        $this->assertNull(ZipCode::error('1010', 'AT'));
        $this->assertNull(ZipCode::error('1011 AB', 'NL'));
        $this->assertNull(ZipCode::error('anything', 'BR'));
    }
}
