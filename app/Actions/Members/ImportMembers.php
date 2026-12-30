<?php

namespace App\Actions\Members;

use App\Enums\Gender;
use App\Models\Member;
use App\Models\User;
use App\Support\Countries;
use DateTimeImmutable;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/**
 * Creates members from a CSV file (REQ-015). Each row is checked with the
 * same rules as the form; rows with invalid data are reported and skipped,
 * the others are imported.
 */
class ImportMembers
{
    /**
     * Column headings that are understood, after lower-casing and replacing
     * anything but letters and digits with "_". English and German names.
     */
    private const HEADINGS = [
        'member_number' => ['member_number', 'member_no', 'number', 'mitgliedsnummer', 'mitglieds_nr', 'mitgliedsnr', 'mitglied_nr', 'nr'],
        'first_name' => ['first_name', 'firstname', 'vorname'],
        'last_name' => ['last_name', 'lastname', 'surname', 'nachname'],
        'birth_name' => ['birth_name', 'geburtsname'],
        'street' => ['street', 'strasse', 'straße', 'stra_e', 'adresse'],
        'zip_code' => ['zip_code', 'zip', 'postcode', 'postal_code', 'plz', 'postleitzahl'],
        'city' => ['city', 'ort', 'wohnort', 'stadt'],
        'country' => ['country', 'land'],
        'birth_date' => ['birth_date', 'date_of_birth', 'birthday', 'geburtsdatum', 'geburtstag'],
        'place_of_birth' => ['place_of_birth', 'city_of_birth', 'geburtsort'],
        'gender' => ['gender', 'sex', 'geschlecht'],
        'mother_name' => ['mother_name', 'name_of_mother', 'mutter', 'name_mutter'],
        'father_name' => ['father_name', 'name_of_father', 'vater', 'name_vater'],
        'phone' => ['phone', 'main_phone', 'telefon', 'tel'],
        'mobile_phone' => ['mobile_phone', 'mobile', 'mobil', 'handy'],
        'email' => ['email', 'main_email', 'e_mail', 'mail'],
        'mother_email' => ['mother_email', 'email_mother', 'e_mail_mutter', 'email_mutter'],
        'father_email' => ['father_email', 'email_father', 'e_mail_vater', 'email_vater'],
        'fide_id' => ['fide_id', 'fide_nr', 'fide_nummer'],
        'fide_nation' => ['fide_nation', 'fide_federation', 'fide_land'],
        'entry_date' => ['entry_date', 'date_of_entry', 'eintritt', 'eintrittsdatum'],
        'leave_date' => ['leave_date', 'date_of_leave', 'austritt', 'austrittsdatum'],
        'nationalities' => ['nationalities', 'nationality', 'staatsangehoerigkeit', 'staatsangehörigkeit', 'staatsangeh_rigkeit', 'nationalitaet', 'nationalität', 'nationalit_t'],
        'iban' => ['iban', 'bank_account_number_iban', 'bank_account_number'],
        'bic' => ['bic', 'swift'],
        'bank_name' => ['bank_name', 'bank', 'kreditinstitut'],
        'account_holder' => ['account_holder', 'bank_account_holder', 'kontoinhaber'],
    ];

    public function __construct(private SaveMember $save) {}

    /**
     * @return array{imported: int, skipped: list<array{line: int, member_number: ?string, errors: list<string>}>, ignored_columns: list<string>}
     */
    public function __invoke(string $path, User $user): array
    {
        $rows = $this->read($path);
        $header = array_shift($rows) ?? [];

        [$columns, $ignored] = $this->mapHeader($header);
        if (! in_array('member_number', $columns, true)) {
            throw new RuntimeException('The file has no member number column. The first row must hold the column names, see the template.');
        }

        $imported = 0;
        $skipped = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            if (array_filter($row, fn ($v) => trim((string) $v) !== '') === []) {
                continue;
            }

            $input = [];
            foreach ($columns as $position => $field) {
                if ($field !== null) {
                    $input[$field] = $row[$position] ?? null;
                }
            }

            [$input, $parseErrors] = $this->parse($input);
            $input = MemberRules::normalize($input);
            $input['country'] ??= 'DE';

            $validator = Validator::make($input, MemberRules::rules(null, true, $input), MemberRules::messages(), MemberRules::attributes());
            $errors = array_merge($parseErrors, $validator->errors()->all());

            if ($validator->fails() || $parseErrors !== []) {
                $skipped[] = ['line' => $line, 'member_number' => $input['member_number'] ?? null, 'errors' => array_values(array_unique($errors))];

                continue;
            }

            ($this->save)(new Member, $validator->validated(), $user, true, 'member.imported');
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'ignored_columns' => $ignored];
    }

    /** @return list<string> */
    public static function templateColumns(): array
    {
        return array_keys(self::HEADINGS);
    }

    /** @return list<list<string|null>> */
    private function read(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('The file could not be read.');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            // Excel on Windows often saves CSV files as Windows-1252.
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn ($d) => substr_count($firstLine, $d))->first();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, null, $delimiter, '"', '')) !== false) {
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    /**
     * @param  list<string|null>  $header
     * @return array{0: array<int, string|null>, 1: list<string>}
     */
    private function mapHeader(array $header): array
    {
        $lookup = [];
        foreach (self::HEADINGS as $field => $names) {
            foreach ($names as $name) {
                $lookup[$name] = $field;
            }
        }

        $columns = [];
        $ignored = [];
        foreach ($header as $position => $heading) {
            $key = trim(preg_replace('/[^a-z0-9äöüß]+/u', '_', mb_strtolower(trim((string) $heading))), '_');
            $field = $lookup[$key] ?? null;
            if ($field !== null && in_array($field, $columns, true)) {
                $field = null;
            }
            if ($field === null && trim((string) $heading) !== '') {
                $ignored[] = trim((string) $heading);
            }
            $columns[$position] = $field;
        }

        return [$columns, $ignored];
    }

    /**
     * Turn the text of a row into form values: dates, gender, countries.
     *
     * @param  array<string, string|null>  $input
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function parse(array $input): array
    {
        $errors = [];

        foreach (['birth_date', 'entry_date', 'leave_date'] as $field) {
            if (! empty(trim((string) ($input[$field] ?? '')))) {
                $date = $this->parseDate($input[$field]);
                if ($date === null) {
                    $errors[] = "The {$this->label($field)} \"{$input[$field]}\" is not a date. Use for example 31.12.2010 or 2010-12-31.";
                    unset($input[$field]);
                } else {
                    $input[$field] = $date;
                }
            }
        }

        if (! empty(trim((string) ($input['gender'] ?? '')))) {
            $gender = $this->parseGender($input['gender']);
            if ($gender === null) {
                $errors[] = "The gender \"{$input['gender']}\" is not known. Use female, male or diverse.";
                unset($input['gender']);
            } else {
                $input['gender'] = $gender;
            }
        }

        if (! empty(trim((string) ($input['country'] ?? '')))) {
            $country = Countries::find($input['country']);
            if ($country === null) {
                $errors[] = "The country \"{$input['country']}\" is not known.";
            }
            $input['country'] = $country;
        }

        if (array_key_exists('nationalities', $input)) {
            $codes = [];
            foreach (preg_split('/\s*[,;|\/]\s*/', trim((string) $input['nationalities']), -1, PREG_SPLIT_NO_EMPTY) as $value) {
                $code = Countries::find($value);
                if ($code === null) {
                    $errors[] = "The nationality \"{$value}\" is not known.";
                } else {
                    $codes[] = $code;
                }
            }
            $input['nationalities'] = $codes;
        }

        return [$input, $errors];
    }

    private function parseDate(string $value): ?string
    {
        $value = trim($value);
        foreach (['!Y-m-d', '!d.m.Y', '!j.n.Y', '!d/m/Y', '!d.m.y'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value);
            if ($date !== false && $date->format(ltrim($format, '!')) === $value) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    private function parseGender(string $value): ?string
    {
        return match (mb_strtolower(trim($value))) {
            'female', 'f', 'w', 'weiblich', 'frau' => Gender::Female->value,
            'male', 'm', 'männlich', 'maennlich', 'mann' => Gender::Male->value,
            'diverse', 'd', 'divers', 'x' => Gender::Diverse->value,
            default => null,
        };
    }

    private function label(string $field): string
    {
        return str_replace('_', ' ', $field);
    }
}
