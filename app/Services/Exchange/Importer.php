<?php

namespace App\Services\Exchange;

use App\Services\MemberColumns;
use App\Services\MemberRules;
use App\Support\Audit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Two-step import (REQ-015, REQ-018): the preview checks every row and saves
 * nothing; the confirmation saves the valid rows. Invalid rows are skipped
 * and reported, the others are imported.
 */
final class Importer
{
    /** @param array<string, list<array>> $tables table name => rows */
    public function preview(array $tables, string $source): array
    {
        $id = (string) Str::uuid();
        Cache::put('import:'.$id, ['tables' => $tables, 'source' => $source, 'user_id' => request()->user()?->id], now()->addHour());

        return ['import_id' => $id, 'source' => $source] + $this->check($tables, null, dryRun: true);
    }

    public function confirm(string $id, string $onConflict): array
    {
        $stored = Cache::pull('import:'.$id);
        if (! $stored || $stored['user_id'] !== request()->user()?->id) {
            throw ValidationException::withMessages(['import' => 'Die Vorschau ist abgelaufen. Bitte die Datei erneut hochladen.']);
        }
        $result = DB::transaction(fn () => $this->check($stored['tables'], $onConflict, dryRun: false));
        Audit::log('import.completed', null, ['source' => $stored['source'], 'on_conflict' => $onConflict,
            'tables' => collect($result['tables'])->map(fn ($t) => collect($t)->only(['table', 'added', 'changed', 'skipped', 'rejected']))->all()]);

        return $result;
    }

    private function check(array $tables, ?string $onConflict, bool $dryRun): array
    {
        $context = new ImportContext;
        $report = [];
        foreach (Tables::all() as $name => $table) {
            if (! array_key_exists($name, $tables)) {
                continue;
            }
            $entry = ['table' => $name, 'label' => $table->label(), 'rows' => 0, 'added' => 0, 'changed' => 0,
                'skipped' => 0, 'rejected' => 0, 'conflicts' => [], 'errors' => []];
            foreach (array_values($tables[$name]) as $i => $row) {
                $entry['rows']++;
                if (! is_array($row)) {
                    $entry['rejected']++;
                    $entry['errors'][] = ['row' => $i + 1, 'key' => null, 'messages' => ['Die Zeile ist kein Objekt.']];

                    continue;
                }
                $key = $table->key($row);
                $exists = $table->exists($row);
                if ($exists && $onConflict === 'skip') {
                    $entry['skipped']++;
                    $context->add($name, $key);

                    continue;
                }
                try {
                    $clean = $table->validate($row, $context);
                    if (! $dryRun) {
                        $table->save($clean, $exists);
                    }
                } catch (ValidationException $e) {
                    $entry['rejected']++;
                    $entry['errors'][] = ['row' => $i + 1, 'key' => $key, 'messages' => collect($e->errors())
                        ->map(fn ($msgs, $field) => $field.': '.implode(' ', $msgs))->values()->all()];

                    continue;
                }
                $context->add($name, $key);
                if ($exists) {
                    $entry['changed']++;
                    if (count($entry['conflicts']) < 200) {
                        $entry['conflicts'][] = $key;
                    }
                } else {
                    $entry['added']++;
                }
            }
            $report[] = $entry;
        }

        return ['tables' => $report];
    }

    /**
     * Reads an export file (REQ-018) and checks format version and table name.
     *
     * @return array<string, list<array>>
     */
    public static function parseJson(string $contents, ?string $expectedTable): array
    {
        $data = json_decode($contents, true);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['file' => 'Die Datei ist keine gültige JSON-Datei.']);
        }
        if (($data['format_version'] ?? null) !== Tables::FORMAT_VERSION) {
            throw ValidationException::withMessages(['file' => sprintf('Das Dateiformat (Version %s) passt nicht; erwartet ist Version %d.',
                json_encode($data['format_version'] ?? null), Tables::FORMAT_VERSION)]);
        }
        $entries = ($data['table'] ?? null) === 'all' ? ($data['tables'] ?? []) : [$data];
        $tables = [];
        foreach ($entries as $entry) {
            $name = $entry['table'] ?? null;
            $table = is_string($name) ? Tables::get($name) : null;
            if (! $table) {
                throw ValidationException::withMessages(['file' => 'Unbekannte Tabelle in der Datei: '.json_encode($name).'.']);
            }
            if (! $table->importable()) {
                if (($data['table'] ?? null) === 'all') {
                    continue;
                }
                throw ValidationException::withMessages(['file' => 'Die Tabelle „'.$table->label().'“ kann nicht importiert werden.']);
            }
            if ($expectedTable && $expectedTable !== 'all' && $expectedTable !== $name) {
                throw ValidationException::withMessages(['file' => sprintf('Die Datei enthält die Tabelle „%s“, gewählt wurde „%s“.', $name, $expectedTable)]);
            }
            if (! is_array($entry['rows'] ?? null)) {
                throw ValidationException::withMessages(['file' => 'Die Tabelle „'.$name.'“ enthält keine Zeilen (rows).']);
            }
            $tables[$name] = $entry['rows'];
        }

        return $tables;
    }

    /**
     * Reads a member list as CSV (REQ-015). The first row holds the field names,
     * either as in the API (member_number) or as German labels (Mitgliedsnummer).
     *
     * @return list<array<string, string|null>>
     */
    public static function parseMemberCsv(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }
        $lines = preg_split('/\r\n|\n|\r/', $contents);
        $first = $lines[0] ?? '';
        $delimiter = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        if (substr_count($first, "\t") > substr_count($first, $delimiter)) {
            $delimiter = "\t";
        }

        $handle = fopen('php://memory', 'r+');
        fwrite($handle, $contents);
        rewind($handle);
        $header = fgetcsv($handle, null, $delimiter, '"', '');
        if (! $header) {
            throw ValidationException::withMessages(['file' => 'Die CSV-Datei ist leer.']);
        }
        $map = self::headerMap();
        $fields = array_map(function ($h) use ($map) {
            $h = trim((string) $h);
            $norm = mb_strtolower($h);

            return $map[$norm] ?? $h;
        }, $header);
        if (! in_array('member_number', $fields, true)) {
            throw ValidationException::withMessages(['file' => 'In der ersten Zeile fehlt die Spalte „member_number“ (Mitgliedsnummer).']);
        }
        $rows = [];
        while (($values = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            if ($values === [null] || count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($fields as $i => $field) {
                $value = $values[$i] ?? null;
                $row[$field] = self::csvValue($field, $value);
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private static function csvValue(string $field, ?string $value): mixed
    {
        $value = $value === null ? null : trim($value);
        if ($value === '' || $value === null) {
            return null;
        }
        // Dates may be written as 31.12.2026 as well as 2026-12-31.
        if (str_ends_with($field, '_date') || str_ends_with($field, '_until') || $field === 'birth_date') {
            if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m)) {
                return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
            }
        }

        return $value;
    }

    /** German column labels accepted in CSV files. */
    private static function headerMap(): array
    {
        $map = [];
        foreach (MemberRules::attributeNames() as $field => $label) {
            $map[mb_strtolower($label)] = $field;
            $map[$field] = $field;
        }
        foreach (MemberColumns::all() as $field => $col) {
            $map[mb_strtolower($col['label'])] ??= $field;
        }
        $map['mitgliedsnr.'] = 'member_number';
        $map['mitgliedsnr'] = 'member_number';
        $map['plz'] = 'zip';
        $map['staatsangehörigkeiten'] = 'nationalities';

        return $map;
    }
}
