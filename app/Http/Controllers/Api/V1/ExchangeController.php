<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Exchange\Importer;
use App\Services\Exchange\Tables;
use App\Services\Exchange\TabularFile;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** JSON export and import of all tables (REQ-018) and the member CSV import (REQ-015). */
class ExchangeController extends Controller
{
    public function tables(): JsonResponse
    {
        $this->authorize('exports.run');

        return response()->json(['data' => collect(Tables::all())->map(fn ($t, $name) => [
            'table' => $name, 'label' => $t->label(), 'importable' => $t->importable(),
        ])->values()]);
    }

    public function export(string $table): Response
    {
        $this->authorize('exports.run');
        $meta = ['format' => 'schachverein', 'format_version' => Tables::FORMAT_VERSION, 'exported_at' => now()->toIso8601String()];
        if ($table === 'all') {
            $payload = $meta + ['table' => 'all', 'tables' => collect(Tables::all())->map(fn ($t) => Tables::export($t))->values()->all()];
            $names = array_keys(Tables::all());
        } else {
            $definition = Tables::get($table);
            abort_unless($definition, 404, 'Unbekannte Tabelle.');
            $payload = $meta + Tables::export($definition);
            $names = [$table];
        }
        Audit::log('export.json', null, ['tables' => $names]);
        if (array_intersect($names, ['members'])) {
            Audit::log('bank.viewed', null, ['view' => 'json_export']);
        }

        return TabularFile::json(sprintf('schachverein-%s-%s.json', $table, now()->format('Y-m-d')), $payload);
    }

    public function previewJson(Request $request): JsonResponse
    {
        $this->authorize('imports.run');
        $request->validate(['file' => ['required', 'file', 'max:20480'], 'table' => ['nullable', 'string']], [], ['file' => 'Datei']);
        $tables = Importer::parseJson($request->file('file')->get(), $request->input('table'));

        return response()->json(['data' => app(Importer::class)->preview($tables, 'json')]);
    }

    public function previewMemberCsv(Request $request): JsonResponse
    {
        $this->authorize('imports.run');
        $request->validate(['file' => ['required', 'file', 'max:20480']], [], ['file' => 'Datei']);
        $rows = Importer::parseMemberCsv($request->file('file')->get());

        return response()->json(['data' => app(Importer::class)->preview(['members' => $rows], 'csv')]);
    }

    public function confirm(Request $request, string $import): JsonResponse
    {
        $this->authorize('imports.run');
        $data = $request->validate(['on_conflict' => ['required', 'in:update,skip']], [], ['on_conflict' => 'Vorhandene Zeilen']);

        return response()->json(['data' => app(Importer::class)->confirm($import, $data['on_conflict'])]);
    }

    public function memberCsvTemplate(): Response
    {
        $this->authorize('imports.run');
        $fields = ['member_number', 'first_name', 'last_name', 'birth_name', 'street', 'zip', 'city', 'country', 'birth_date',
            'place_of_birth', 'nationalities', 'gender', 'mother_name', 'father_name', 'phone', 'mobile', 'email',
            'email_mother', 'email_father', 'iban', 'bic', 'bank_name', 'account_holder', 'entry_date', 'leave_date',
            'fide_id', 'fide_nation', 'membership_type', 'reduced_reason', 'reduced_valid_until', 'bonn_pass',
            'bonn_pass_valid_until', 'comments'];

        return TabularFile::csv('mitglieder-vorlage.csv', $fields, [[
            '1001', 'Erika', 'Mustermann', '', 'Musterstraße 1', '53111', 'Bonn', 'DE', '1980-05-17', 'Köln', 'DE', 'female',
            '', '', '+49 228 123456', '', 'erika@example.org', '', '', 'DE89370400440532013000', 'COBADEFFXXX',
            'Commerzbank', 'Erika Mustermann', '2020-01-15', '', '', 'GER', 'active', '', '', 'nein', '', '',
        ]]);
    }
}
