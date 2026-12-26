<?php

namespace Tests\Feature;

use App\Models\Bank;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportBanksTest extends TestCase
{
    use RefreshDatabase;

    private function line(string $code, string $feature, string $name, string $bic): string
    {
        return $code.$feature.str_pad($name, 58).str_pad('10117', 5).str_pad('Berlin', 35)
            .str_pad(substr($name, 0, 27), 27).str_pad('', 5).str_pad($bic, 11).'09'.'000001'.'U'.'0'.'00000000';
    }

    public function test_the_bundesbank_text_file_is_imported(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'blz');
        file_put_contents($file, mb_convert_encoding(implode("\r\n", [
            $this->line('37040044', '1', 'Commerzbank', 'COBADEFFXXX'),
            $this->line('37040044', '2', 'Commerzbank Köln Filiale', ''),
            $this->line('10050000', '1', 'Berliner Sparkasse', 'BELADEBEXXX'),
        ]), 'ISO-8859-1', 'UTF-8'));

        $this->artisan('banks:import', ['file' => $file])->expectsOutput('2 banks imported.')->assertSuccessful();

        $bank = Bank::forIban('DE89370400440532013000');
        $this->assertSame('COBADEFFXXX', $bank->bic);
        $this->assertSame('Commerzbank', $bank->name);
    }

    public function test_the_bundesbank_csv_file_is_imported(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'blz');
        file_put_contents($file, "\"Bankleitzahl\";\"Merkmal\";\"Bezeichnung\";\"PLZ\";\"Ort\";\"Kurzbezeichnung\";\"PAN\";\"BIC\"\n"
            ."\"10050000\";\"1\";\"Landesbank Berlin - Berliner Sparkasse\";\"10889\";\"Berlin\";\"LBB Berlin\";\"\";\"BELADEBEXXX\"\n");

        $this->artisan('banks:import', ['file' => $file])->assertSuccessful();

        $this->assertSame('BELADEBEXXX', Bank::firstWhere('bank_code', '10050000')->bic);
    }
}
