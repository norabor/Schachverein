<?php

namespace App\Console\Commands;

use App\Models\Bank;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Loads the bank directory used to suggest BIC and bank name (REQ-005).
 *
 * Accepts the Bundesbank "Bankleitzahlendatei" (download from
 * bundesbank.de, as text file with fixed columns or as CSV) or the
 * simple CSV in database/data/banks.csv (country;bank_code;bic;name).
 */
class ImportBanks extends Command
{
    protected $signature = 'banks:import {file? : Path to the file; default database/data/banks.csv}';

    protected $description = 'Import the bank directory (BIC and bank name per bank code)';

    public function handle(): int
    {
        $path = $this->argument('file') ?? database_path('data/banks.csv');
        if (! is_readable($path)) {
            $this->error("File not found: $path");

            return self::FAILURE;
        }
        $contents = file_get_contents($path);
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'ISO-8859-1');
        }
        $lines = preg_split('/\r\n|\n|\r/', trim($contents));
        $first = $lines[0] ?? '';
        $rows = match (true) {
            str_starts_with($first, 'country;') => $this->simpleCsv($lines),
            str_contains($first, 'Bankleitzahl') => $this->bundesbankCsv($lines),
            default => $this->bundesbankText($lines),
        };

        $count = 0;
        DB::transaction(function () use ($rows, &$count) {
            foreach ($rows as $row) {
                if ($row['bank_code'] === '' || $row['name'] === '') {
                    continue;
                }
                Bank::upsert([$row], ['country', 'bank_code'], ['bic', 'name']);
                $count++;
            }
        });
        $this->info("Imported $count banks.");

        return self::SUCCESS;
    }

    private function simpleCsv(array $lines): iterable
    {
        foreach (array_slice($lines, 1) as $line) {
            [$country, $code, $bic, $name] = array_pad(str_getcsv($line, ';', '"', ''), 4, '');
            yield ['country' => strtoupper(trim($country)), 'bank_code' => trim($code), 'bic' => trim($bic) ?: null, 'name' => trim($name)];
        }
    }

    /** Fixed columns: code 1-8, feature 9, name 10-67, short name 108-134, BIC 140-150. */
    private function bundesbankText(array $lines): iterable
    {
        foreach ($lines as $line) {
            if (mb_substr($line, 8, 1) !== '1') {
                continue; // only the main entry of each bank code
            }
            yield [
                'country' => 'DE',
                'bank_code' => trim(mb_substr($line, 0, 8)),
                'bic' => trim(mb_substr($line, 139, 11)) ?: null,
                'name' => trim(mb_substr($line, 107, 27)) ?: trim(mb_substr($line, 9, 58)),
            ];
        }
    }

    private function bundesbankCsv(array $lines): iterable
    {
        $header = array_map('trim', str_getcsv(array_shift($lines), ';', '"', ''));
        $idx = array_flip($header);
        foreach ($lines as $line) {
            $v = str_getcsv($line, ';', '"', '');
            if (($v[$idx['Merkmal'] ?? 1] ?? '') !== '1') {
                continue;
            }
            yield [
                'country' => 'DE',
                'bank_code' => trim($v[$idx['Bankleitzahl']] ?? ''),
                'bic' => trim($v[$idx['BIC']] ?? '') ?: null,
                'name' => trim($v[$idx['Kurzbezeichnung']] ?? '') ?: trim($v[$idx['Bezeichnung']] ?? ''),
            ];
        }
    }
}
