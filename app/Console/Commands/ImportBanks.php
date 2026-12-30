<?php

namespace App\Console\Commands;

use App\Models\Bank;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Loads the Deutsche Bundesbank bank code file (Bankleitzahlendatei) so
 * that BIC and bank name can be suggested from a German IBAN (REQ-005).
 *
 * Download the file in "TXT" or "CSV" format from
 * https://www.bundesbank.de/de/aufgaben/unbarer-zahlungsverkehr/serviceangebot/bankleitzahlen
 * and run this command again whenever the Bundesbank publishes a new one
 * (every three months).
 */
class ImportBanks extends Command
{
    protected $signature = 'banks:import {file : Path to the Bundesbank bank code file (TXT or CSV)}';

    protected $description = 'Import the Bundesbank bank code file to suggest BIC and bank name from IBANs';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_readable($path)) {
            $this->error("Cannot read {$path}.");

            return self::FAILURE;
        }

        $content = file_get_contents($path);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', $content, -1, PREG_SPLIT_NO_EMPTY);

        $banks = str_contains($lines[0] ?? '', 'Bankleitzahl')
            ? $this->parseCsv($lines)
            : $this->parseFixedWidth($lines);

        if ($banks === []) {
            $this->error('No banks found. Is this the Bundesbank bank code file?');

            return self::FAILURE;
        }

        DB::transaction(function () use ($banks) {
            Bank::where('country', 'DE')->delete();
            $now = now();
            foreach (array_chunk(array_values($banks), 500) as $chunk) {
                Bank::insert(array_map(fn (array $bank) => [...$bank, 'country' => 'DE', 'created_at' => $now, 'updated_at' => $now], $chunk));
            }
        });

        $this->info(count($banks).' banks imported.');

        return self::SUCCESS;
    }

    /**
     * Fixed-width TXT file: bank code in columns 1-8, "1" in column 9 for the
     * bank's main entry, name in 10-67 and BIC in 140-150.
     *
     * @param  list<string>  $lines
     * @return array<string, array{bank_code: string, bic: ?string, name: string}>
     */
    private function parseFixedWidth(array $lines): array
    {
        $banks = [];
        foreach ($lines as $line) {
            if (mb_strlen($line) < 150 || ! preg_match('/^\d{8}$/', mb_substr($line, 0, 8))) {
                continue;
            }
            $this->add($banks, mb_substr($line, 0, 8), mb_substr($line, 8, 1), mb_substr($line, 9, 58), mb_substr($line, 139, 11));
        }

        return $banks;
    }

    /**
     * CSV file with a heading row: Bankleitzahl;Merkmal;Bezeichnung;...;BIC;...
     *
     * @param  list<string>  $lines
     * @return array<string, array{bank_code: string, bic: ?string, name: string}>
     */
    private function parseCsv(array $lines): array
    {
        $header = array_map(fn ($h) => trim($h, " \"\t"), str_getcsv(array_shift($lines), ';', '"', ''));
        $index = array_flip($header);
        foreach (['Bankleitzahl', 'Merkmal', 'Bezeichnung', 'BIC'] as $column) {
            if (! isset($index[$column])) {
                return [];
            }
        }

        $banks = [];
        foreach ($lines as $line) {
            $row = str_getcsv($line, ';', '"', '');
            $this->add($banks, $row[$index['Bankleitzahl']] ?? '', $row[$index['Merkmal']] ?? '', $row[$index['Bezeichnung']] ?? '', $row[$index['BIC']] ?? '');
        }

        return $banks;
    }

    /** @param  array<string, array{bank_code: string, bic: ?string, name: string}>  $banks */
    private function add(array &$banks, string $code, string $feature, string $name, string $bic): void
    {
        $code = trim($code);
        $bic = trim($bic) ?: null;
        if (! preg_match('/^\d{8}$/', $code)) {
            return;
        }

        // The main entry (feature 1) wins over branch entries of the same bank code.
        if (! isset($banks[$code]) || trim($feature) === '1') {
            $banks[$code] = ['bank_code' => $code, 'bic' => $bic ?? ($banks[$code]['bic'] ?? null), 'name' => trim($name)];
        }
    }
}
