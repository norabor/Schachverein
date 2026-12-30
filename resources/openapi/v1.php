<?php

/*
 * OpenAPI 3.1 description of API v1 (REQ-017). Kept in step with
 * routes/api.php: tests/Feature/OpenApiTest.php fails when a route is
 * missing here or a path here has no route.
 */

$ref = fn (string $name) => ['$ref' => '#/components/schemas/'.$name];
$json = fn (array $schema) => ['content' => ['application/json' => ['schema' => $schema]]];
$ok = fn (array $schema, string $description = 'OK') => [$description === 'Created' ? '201' : '200' => ['description' => $description] + $json($schema)];
$data = fn (array $schema) => ['type' => 'object', 'properties' => ['data' => $schema]];
$errors = [
    '401' => ['$ref' => '#/components/responses/Unauthenticated'],
    '403' => ['$ref' => '#/components/responses/Forbidden'],
    '422' => ['$ref' => '#/components/responses/ValidationError'],
];
$noContent = ['204' => ['description' => 'Gelöscht']];
$pathParam = fn (string $name, string $description, string $type = 'integer') => [
    'name' => $name, 'in' => 'path', 'required' => true, 'description' => $description, 'schema' => ['type' => $type],
];
$member = $pathParam('member', 'ID des Mitglieds');
$year = $pathParam('feeYear', 'Beitragsjahr, zum Beispiel 2027');
$fee = $pathParam('fee', 'ID des Beitrags');
$body = fn (array $schema, bool $required = true) => ['requestBody' => ['required' => $required] + $json($schema)];
$file = ['requestBody' => ['required' => true, 'content' => ['multipart/form-data' => ['schema' => [
    'type' => 'object', 'required' => ['file'],
    'properties' => ['file' => ['type' => 'string', 'format' => 'binary'], 'table' => ['type' => 'string', 'description' => 'Erwartete Tabelle oder all']],
]]]]];
$op = fn (string $tag, string $summary, array $extra = []) => ['tags' => [$tag], 'summary' => $summary] + $extra;

$memberFilterParams = [
    ['name' => 'q', 'in' => 'query', 'description' => 'Suche in Name, Geburtsname, Mitgliedsnummer, E-Mail, Telefon, Ort, FIDE-ID und Bemerkungen (ohne Groß- und Kleinschreibung)', 'schema' => ['type' => 'string']],
    ['name' => 'status', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['active', 'archived', 'all'], 'default' => 'active']],
    ['name' => 'under18', 'in' => 'query', 'schema' => ['type' => 'boolean']],
    ['name' => 'joined_in', 'in' => 'query', 'description' => 'Eintrittsjahr', 'schema' => ['type' => 'integer']],
    ['name' => 'left_in', 'in' => 'query', 'description' => 'Austrittsjahr', 'schema' => ['type' => 'integer']],
    ['name' => 'without_email', 'in' => 'query', 'schema' => ['type' => 'boolean']],
    ['name' => 'without_mandate', 'in' => 'query', 'schema' => ['type' => 'boolean']],
    ['name' => 'open_fees', 'in' => 'query', 'description' => 'Mitglieder mit offenen Beiträgen: all oder ein Jahr', 'schema' => ['type' => 'string']],
    ['name' => 'f', 'in' => 'query', 'style' => 'deepObject', 'explode' => true,
        'description' => 'Spaltenfilter, zum Beispiel f[city][contains]=Bonn, f[email][empty]=1, f[birth_date][from]=2010-01-01, f[gender][in]=female,diverse',
        'schema' => ['type' => 'object', 'additionalProperties' => ['type' => 'object', 'properties' => [
            'contains' => ['type' => 'string'], 'empty' => ['type' => 'boolean'], 'from' => ['type' => 'string'],
            'to' => ['type' => 'string'], 'in' => ['type' => 'string'],
        ]]]],
    ['name' => 'sort', 'in' => 'query', 'description' => 'Spalte, mit - davor absteigend, zum Beispiel -birth_date', 'schema' => ['type' => 'string']],
    ['name' => 'columns', 'in' => 'query', 'description' => 'Sichtbare Spalten in Reihenfolge, durch Komma getrennt', 'schema' => ['type' => 'string']],
];

$nullableString = fn (?int $max = null, ?string $format = null) => array_filter([
    'type' => ['string', 'null'], 'maxLength' => $max, 'format' => $format,
]);

return [
    'openapi' => '3.1.0',
    'info' => [
        'title' => 'Schachverein Mitgliederverwaltung API',
        'version' => '1.0.0',
        'description' => "Jede Funktion der Website ist über diese API erreichbar; die Oberfläche nutzt nur sie (REQ-017).\n\n"
            .'Anmeldung: entweder mit Sitzungs-Cookie (Oberfläche: POST /auth/login, dann /auth/two-factor) oder mit einem persönlichen API-Token '
            .'(Profil > API-Tokens) im Header `Authorization: Bearer <token>`. Es gelten dieselben Rollen und Rechte wie in der Oberfläche. '
            .'Fehlerhafte Eingaben werden mit 422 und einer Meldung pro Feld abgelehnt. Beträge sind ganze Cent (amount_cents).',
    ],
    'servers' => [['url' => '/api/v1']],
    'security' => [['session' => []], ['token' => []]],
    'tags' => array_map(fn ($t) => ['name' => $t], ['Anmeldung', 'Mitglieder', 'SEPA-Mandate', 'Familien', 'Beiträge', 'Zahlungen', 'Konten', 'Export und Import', 'Protokoll', 'Allgemein']),
    'paths' => [
        '/openapi.json' => ['get' => $op('Allgemein', 'Diese API-Beschreibung', ['security' => [], 'responses' => ['200' => ['description' => 'OpenAPI-Dokument']]])],

        '/auth/login' => ['post' => $op('Anmeldung', 'Schritt 1: E-Mail und Passwort prüfen', ['security' => []]
            + $body(['type' => 'object', 'required' => ['email', 'password'], 'properties' => ['email' => ['type' => 'string', 'format' => 'email'], 'password' => ['type' => 'string']]])
            + ['responses' => $ok(['type' => 'object', 'properties' => ['status' => ['type' => 'string', 'enum' => ['two_factor_required', 'two_factor_setup_required']]]]) + ['422' => $errors['422']]])],
        '/auth/two-factor/setup' => [
            'get' => $op('Anmeldung', 'Zwei-Faktor-Einrichtung starten (Schlüssel und QR-Code)', ['security' => [], 'responses' => $ok(['type' => 'object', 'properties' => [
                'secret' => ['type' => 'string'], 'otpauth_url' => ['type' => 'string'], 'qr_svg' => ['type' => 'string']]])]),
            'post' => $op('Anmeldung', 'Zwei-Faktor-Einrichtung mit erstem Code bestätigen und anmelden', ['security' => []]
                + $body(['type' => 'object', 'required' => ['code'], 'properties' => ['code' => ['type' => 'string']]]) + ['responses' => $ok($ref('SignedIn')) + ['422' => $errors['422']]]),
        ],
        '/auth/two-factor' => ['post' => $op('Anmeldung', 'Schritt 2: Code aus der Authenticator-App prüfen und anmelden', ['security' => []]
            + $body(['type' => 'object', 'required' => ['code'], 'properties' => ['code' => ['type' => 'string']]]) + ['responses' => $ok($ref('SignedIn')) + ['422' => $errors['422']]])],
        '/auth/logout' => ['post' => $op('Anmeldung', 'Abmelden (bei Token: Token löschen)', ['responses' => ['200' => ['description' => 'Abgemeldet']]])],
        '/auth/me' => ['get' => $op('Anmeldung', 'Angemeldetes Konto mit Rechten', ['responses' => $ok($data($ref('Me'))) + $errors])],
        '/auth/password' => ['put' => $op('Anmeldung', 'Eigenes Passwort ändern', $body(['type' => 'object', 'required' => ['current_password', 'password', 'password_confirmation'], 'properties' => [
            'current_password' => ['type' => 'string'], 'password' => ['type' => 'string', 'minLength' => 12], 'password_confirmation' => ['type' => 'string']]]) + ['responses' => ['200' => ['description' => 'Geändert']] + $errors])],
        '/auth/tokens' => [
            'get' => $op('Anmeldung', 'Eigene API-Tokens', ['responses' => ['200' => ['description' => 'Liste']] + $errors]),
            'post' => $op('Anmeldung', 'API-Token erstellen (wird nur einmal angezeigt)', $body(['type' => 'object', 'required' => ['name'], 'properties' => ['name' => ['type' => 'string']]]) + ['responses' => ['201' => ['description' => 'Token erstellt']] + $errors]),
        ],
        '/auth/tokens/{id}' => ['delete' => $op('Anmeldung', 'API-Token löschen', ['parameters' => [$pathParam('id', 'ID des Tokens')], 'responses' => $noContent + $errors])],

        '/options' => ['get' => $op('Allgemein', 'Auswahllisten: Länder, FIDE-Föderationen, Spalten der Mitgliedertabelle', ['responses' => ['200' => ['description' => 'Listen']] + $errors])],
        '/dashboard' => ['get' => $op('Allgemein', 'Kennzahlen für die Startseite', ['responses' => ['200' => ['description' => 'Kennzahlen']] + $errors])],
        '/retention/due' => ['get' => $op('Mitglieder', 'Ehemalige Mitglieder nach Ablauf der Aufbewahrungsfrist (nur Administrator)', ['responses' => ['200' => ['description' => 'Liste']] + $errors])],
        '/banks/lookup' => ['get' => $op('Mitglieder', 'IBAN prüfen und BIC und Bank vorschlagen', [
            'parameters' => [['name' => 'iban', 'in' => 'query', 'required' => true, 'schema' => ['type' => 'string']]],
            'responses' => $ok($data(['type' => 'object', 'properties' => ['iban' => ['type' => 'string'], 'valid' => ['type' => 'boolean'],
                'bic' => ['type' => ['string', 'null']], 'bank_name' => ['type' => ['string', 'null']], 'found' => ['type' => 'boolean']]])) + $errors])],

        '/members' => [
            'get' => $op('Mitglieder', 'Mitgliedertabelle mit Suche, Filtern, Sortierung und Seiten', [
                'parameters' => [...$memberFilterParams,
                    ['name' => 'page', 'in' => 'query', 'schema' => ['type' => 'integer']],
                    ['name' => 'per_page', 'in' => 'query', 'schema' => ['type' => 'integer', 'maximum' => 500]]],
                'responses' => $ok(['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => $ref('Member')], 'meta' => ['type' => 'object']]]) + $errors]),
            'post' => $op('Mitglieder', 'Mitglied anlegen', $body($ref('MemberInput')) + ['responses' => $ok($data($ref('Member')), 'Created') + $errors]),
        ],
        '/members/export' => ['get' => $op('Mitglieder', 'Gezeigte Liste herunterladen (CSV, JSON, Excel)', [
            'parameters' => [...$memberFilterParams, ['name' => 'format', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['csv', 'json', 'xlsx']]]],
            'responses' => ['200' => ['description' => 'Datei']] + $errors])],
        '/members/next-number' => ['get' => $op('Mitglieder', 'Nächste freie Mitgliedsnummer', ['responses' => $ok($data(['type' => 'object', 'properties' => ['member_number' => ['type' => 'string']]])) + $errors])],
        '/members/{member}' => [
            'get' => $op('Mitglieder', 'Mitglied mit allen Angaben (wird protokolliert, wenn Bankdaten enthalten sind)', ['parameters' => [$member], 'responses' => $ok($data($ref('Member'))) + $errors]),
            'patch' => $op('Mitglieder', 'Mitglied ändern (nur gesendete Felder)', ['parameters' => [$member]] + $body($ref('MemberInput')) + ['responses' => $ok($data($ref('Member'))) + $errors]),
            'delete' => $op('Mitglieder', 'Mitglied mit allen Daten löschen; die Nummer bleibt gesperrt (nur Administrator)', ['parameters' => [$member], 'responses' => $noContent + $errors]),
        ],
        '/members/{member}/archive' => ['post' => $op('Mitglieder', 'Mitglied archivieren (Austritt, Standard 31.12.)', ['parameters' => [$member]]
            + $body(['type' => 'object', 'properties' => ['leave_date' => ['type' => 'string', 'format' => 'date']]], false) + ['responses' => $ok($data($ref('Member'))) + $errors])],
        '/members/{member}/restore' => ['post' => $op('Mitglieder', 'Austritt aufheben', ['parameters' => [$member], 'responses' => $ok($data($ref('Member'))) + $errors])],
        '/members/{member}/anonymise' => ['post' => $op('Mitglieder', 'Persönliche Angaben entfernen, Buchhaltungsdaten behalten (nur Administrator)', ['parameters' => [$member], 'responses' => $ok($data($ref('Member'))) + $errors])],
        '/members/{member}/data-export' => ['get' => $op('Mitglieder', 'Alle gespeicherten Daten eines Mitglieds als JSON (DSGVO-Auskunft)', ['parameters' => [$member], 'responses' => ['200' => ['description' => 'JSON-Datei']] + $errors])],
        '/members/{member}/history' => ['get' => $op('Protokoll', 'Änderungsprotokoll eines Mitglieds', ['parameters' => [$member], 'responses' => ['200' => ['description' => 'Einträge']] + $errors])],
        '/members/{member}/fees' => [
            'get' => $op('Beiträge', 'Alle Beiträge und Zahlungen eines Mitglieds mit offenem Gesamtbetrag', ['parameters' => [$member], 'responses' => $ok(['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => $ref('Fee')]]]) + $errors]),
            'post' => $op('Beiträge', 'Offenen Beitrag von Hand anlegen, auch in abgerechneten Jahren', ['parameters' => [$member]]
                + $body(['type' => 'object', 'required' => ['year', 'amount_cents', 'reason'], 'properties' => ['year' => ['type' => 'integer'], 'amount_cents' => ['type' => 'integer'], 'reason' => ['type' => 'string']]])
                + ['responses' => $ok($data($ref('Fee')), 'Created') + $errors]),
        ],
        '/members/{member}/fees/preview/{feeYear}' => ['get' => $op('Beiträge', 'Beitragsberechnung mit Aufschlüsselung anzeigen, ohne zu speichern', ['parameters' => [$member, $year], 'responses' => ['200' => ['description' => 'Berechnung']] + $errors])],
        '/members/{member}/mandates' => [
            'get' => $op('SEPA-Mandate', 'Mandate eines Mitglieds', ['parameters' => [$member], 'responses' => ['200' => ['description' => 'Liste']] + $errors]),
            'post' => $op('SEPA-Mandate', 'Mandat anlegen; ersetzt ein aktives Mandat', ['parameters' => [$member]] + $body($ref('MandateInput')) + ['responses' => ['201' => ['description' => 'Angelegt']] + $errors]),
        ],
        '/mandates/{mandate}' => [
            'patch' => $op('SEPA-Mandate', 'Mandat ändern oder widerrufen (revoked_on)', ['parameters' => [$pathParam('mandate', 'ID des Mandats')]] + $body($ref('MandateInput')) + ['responses' => ['200' => ['description' => 'Geändert']] + $errors]),
            'delete' => $op('SEPA-Mandate', 'Mandat löschen', ['parameters' => [$pathParam('mandate', 'ID des Mandats')], 'responses' => $noContent + $errors]),
        ],

        '/family-groups' => [
            'get' => $op('Familien', 'Familien mit ihren Mitgliedern', ['responses' => ['200' => ['description' => 'Liste']] + $errors]),
            'post' => $op('Familien', 'Familie anlegen', $body(['type' => 'object', 'required' => ['name'], 'properties' => ['name' => ['type' => 'string']]]) + ['responses' => ['201' => ['description' => 'Angelegt']] + $errors]),
        ],
        '/family-groups/{familyGroup}' => [
            'patch' => $op('Familien', 'Familie umbenennen', ['parameters' => [$pathParam('familyGroup', 'ID der Familie')]] + $body(['type' => 'object', 'properties' => ['name' => ['type' => 'string']]]) + ['responses' => ['200' => ['description' => 'Geändert']] + $errors]),
            'delete' => $op('Familien', 'Familie auflösen', ['parameters' => [$pathParam('familyGroup', 'ID der Familie')], 'responses' => $noContent + $errors]),
        ],

        '/fee-years' => [
            'get' => $op('Beiträge', 'Beitragsjahre mit Regeln und Summen', ['responses' => ['200' => ['description' => 'Liste']] + $errors]),
            'post' => $op('Beiträge', 'Beitragsjahr anlegen: Regeln des Vorjahres kopieren, sonst Startregeln', $body(['type' => 'object', 'required' => ['year'], 'properties' => ['year' => ['type' => 'integer'], 'copy_from' => ['type' => 'integer']]]) + ['responses' => $ok($data($ref('FeeYear')), 'Created') + $errors]),
        ],
        '/fee-years/{feeYear}' => [
            'get' => $op('Beiträge', 'Beitragsjahr mit Regeln', ['parameters' => [$year], 'responses' => $ok($data($ref('FeeYear'))) + $errors]),
            'patch' => $op('Beiträge', 'Regeln ändern (nur in Vorbereitung)', ['parameters' => [$year]] + $body($ref('FeeRulesInput')) + ['responses' => $ok($data($ref('FeeYear'))) + $errors]),
            'delete' => $op('Beiträge', 'Beitragsjahr ohne Beiträge löschen', ['parameters' => [$year], 'responses' => $noContent + $errors]),
        ],
        '/fee-years/{feeYear}/calculate' => ['post' => $op('Beiträge', 'Beiträge aller Mitglieder berechnen; manuelle bleiben', ['parameters' => [$year], 'responses' => ['200' => ['description' => 'Berechnet']] + $errors])],
        '/fee-years/{feeYear}/bill' => ['post' => $op('Beiträge', 'Jahr abrechnen; danach sind die Beiträge eingefroren', ['parameters' => [$year], 'responses' => ['200' => ['description' => 'Abgerechnet']] + $errors])],
        '/fee-years/{feeYear}/close' => ['post' => $op('Beiträge', 'Abgerechnetes Jahr abschließen', ['parameters' => [$year], 'responses' => ['200' => ['description' => 'Abgeschlossen']] + $errors])],
        '/fee-years/{feeYear}/fees' => ['get' => $op('Beiträge', 'Beiträge des Jahres', ['parameters' => [$year,
            ['name' => 'status', 'in' => 'query', 'schema' => ['type' => 'string', 'enum' => ['open', 'partial', 'paid', 'unpaid']]],
            ['name' => 'manual', 'in' => 'query', 'schema' => ['type' => 'boolean']],
            ['name' => 'q', 'in' => 'query', 'schema' => ['type' => 'string']]],
            'responses' => $ok(['type' => 'object', 'properties' => ['data' => ['type' => 'array', 'items' => $ref('Fee')]]]) + $errors])],
        '/fee-years/{feeYear}/fee-list.csv' => ['get' => $op('Export und Import', 'Beitragsliste als CSV (Name, IBAN, Mandatsreferenz, Betrag); nur abgerechnete Jahre', ['parameters' => [$year], 'responses' => ['200' => ['description' => 'CSV-Datei', 'content' => ['text/csv' => []]]] + $errors])],

        '/fees/{fee}' => [
            'get' => $op('Beiträge', 'Beitrag mit Aufschlüsselung und Zahlungen', ['parameters' => [$fee], 'responses' => $ok($data($ref('Fee'))) + $errors]),
            'delete' => $op('Beiträge', 'Beitrag ohne Zahlungen löschen', ['parameters' => [$fee], 'responses' => $noContent + $errors]),
        ],
        '/fees/{fee}/override' => [
            'post' => $op('Beiträge', 'Beitrag mit Begründung überschreiben (wird als manuell markiert)', ['parameters' => [$fee]]
                + $body(['type' => 'object', 'required' => ['amount_cents', 'reason'], 'properties' => ['amount_cents' => ['type' => 'integer'], 'reason' => ['type' => 'string']]])
                + ['responses' => $ok($data($ref('Fee'))) + $errors]),
            'delete' => $op('Beiträge', 'Überschreibung aufheben', ['parameters' => [$fee], 'responses' => $ok($data($ref('Fee'))) + $errors]),
        ],
        '/fees/{fee}/payments' => ['post' => $op('Zahlungen', 'Zahlung erfassen', ['parameters' => [$fee]]
            + $body(['type' => 'object', 'required' => ['paid_on', 'amount_cents', 'method'], 'properties' => [
                'paid_on' => ['type' => 'string', 'format' => 'date'], 'amount_cents' => ['type' => 'integer'],
                'method' => ['type' => 'string', 'enum' => ['sepa', 'transfer', 'cash', 'other']], 'note' => ['type' => ['string', 'null']]]])
            + ['responses' => $ok($data($ref('Fee')), 'Created') + $errors])],
        '/payments/{payment}' => ['delete' => $op('Zahlungen', 'Zahlung löschen (Korrektur)', ['parameters' => [$pathParam('payment', 'ID der Zahlung')], 'responses' => $ok($data($ref('Fee'))) + $errors])],

        '/users' => [
            'get' => $op('Konten', 'Konten (nur Administrator)', ['responses' => ['200' => ['description' => 'Liste']] + $errors]),
            'post' => $op('Konten', 'Konto anlegen', $body(['type' => 'object', 'required' => ['name', 'email', 'role', 'password'], 'properties' => [
                'name' => ['type' => 'string'], 'email' => ['type' => 'string', 'format' => 'email'],
                'role' => ['type' => 'string', 'enum' => ['admin', 'treasurer', 'board']], 'password' => ['type' => 'string', 'minLength' => 12]]]) + ['responses' => ['201' => ['description' => 'Angelegt']] + $errors]),
        ],
        '/users/{user}' => ['patch' => $op('Konten', 'Konto ändern, deaktivieren (active=false) oder Passwort setzen', ['parameters' => [$pathParam('user', 'ID des Kontos')]]
            + $body(['type' => 'object', 'properties' => ['name' => ['type' => 'string'], 'email' => ['type' => 'string'], 'role' => ['type' => 'string'], 'active' => ['type' => 'boolean'], 'password' => ['type' => 'string']]])
            + ['responses' => ['200' => ['description' => 'Geändert']] + $errors])],
        '/users/{user}/reset-two-factor' => ['post' => $op('Konten', 'Zwei-Faktor-Anmeldung zurücksetzen', ['parameters' => [$pathParam('user', 'ID des Kontos')], 'responses' => ['200' => ['description' => 'Zurückgesetzt']] + $errors])],

        '/audit-logs' => ['get' => $op('Protokoll', 'Protokoll: wer hat wann was getan (nur Administrator)', ['parameters' => [
            ['name' => 'action', 'in' => 'query', 'schema' => ['type' => 'string']], ['name' => 'user_id', 'in' => 'query', 'schema' => ['type' => 'integer']],
            ['name' => 'from', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']], ['name' => 'to', 'in' => 'query', 'schema' => ['type' => 'string', 'format' => 'date']]],
            'responses' => ['200' => ['description' => 'Einträge']] + $errors])],

        '/exports' => ['get' => $op('Export und Import', 'Tabellen für Export und Import', ['responses' => ['200' => ['description' => 'Liste']] + $errors])],
        '/exports/{table}' => ['get' => $op('Export und Import', 'Tabelle als JSON herunterladen (all: alle Tabellen in einer Datei)', [
            'parameters' => [$pathParam('table', 'family_groups, members, sepa_mandates, fee_years, fee_categories, member_fees, payments, users, audit_logs oder all', 'string')],
            'responses' => ['200' => ['description' => 'JSON-Datei', 'content' => ['application/json' => ['schema' => $ref('ExportFile')]]]] + $errors])],
        '/imports/json' => ['post' => $op('Export und Import', 'JSON-Import prüfen (Vorschau, speichert nichts; nur Administrator)', $file + ['responses' => $ok($data($ref('ImportReport'))) + $errors])],
        '/imports/members-csv' => ['post' => $op('Export und Import', 'Mitgliederliste als CSV prüfen (Vorschau, speichert nichts; nur Administrator)', $file + ['responses' => $ok($data($ref('ImportReport'))) + $errors])],
        '/imports/members-csv/template' => ['get' => $op('Export und Import', 'Vorlage für den CSV-Import', ['responses' => ['200' => ['description' => 'CSV-Datei']] + $errors])],
        '/imports/{import}/confirm' => ['post' => $op('Export und Import', 'Geprüften Import speichern', ['parameters' => [$pathParam('import', 'import_id aus der Vorschau', 'string')]]
            + $body(['type' => 'object', 'required' => ['on_conflict'], 'properties' => ['on_conflict' => ['type' => 'string', 'enum' => ['update', 'skip'], 'description' => 'Vorhandene Zeilen aktualisieren oder überspringen']]])
            + ['responses' => $ok($data($ref('ImportReport'))) + $errors])],
    ],
    'components' => [
        'securitySchemes' => [
            'session' => ['type' => 'apiKey', 'in' => 'cookie', 'name' => 'laravel_session', 'description' => 'Sitzung der Oberfläche; schreibende Anfragen brauchen zusätzlich den Header X-XSRF-TOKEN.'],
            'token' => ['type' => 'http', 'scheme' => 'bearer', 'description' => 'Persönliches API-Token aus dem Profil.'],
        ],
        'responses' => [
            'Unauthenticated' => ['description' => 'Nicht angemeldet'],
            'Forbidden' => ['description' => 'Keine Berechtigung für diese Rolle'],
            'ValidationError' => ['description' => 'Ungültige Eingabe, eine Meldung pro Feld'] + $json(['type' => 'object', 'properties' => [
                'message' => ['type' => 'string'], 'errors' => ['type' => 'object', 'additionalProperties' => ['type' => 'array', 'items' => ['type' => 'string']]]]]),
        ],
        'schemas' => [
            'MemberInput' => ['type' => 'object', 'description' => 'Nur die Mitgliedsnummer ist Pflicht (REQ-016).', 'required' => ['member_number'], 'properties' => [
                'member_number' => ['type' => 'string', 'maxLength' => 50],
                'first_name' => $nullableString(100), 'last_name' => $nullableString(100), 'birth_name' => $nullableString(100),
                'street' => $nullableString(200), 'zip' => $nullableString(20), 'city' => $nullableString(100),
                'country' => ['type' => ['string', 'null'], 'description' => 'ISO-Ländercode, zum Beispiel DE'],
                'birth_date' => $nullableString(null, 'date'), 'place_of_birth' => $nullableString(100),
                'nationalities' => ['type' => 'array', 'items' => ['type' => 'string', 'description' => 'ISO-Ländercode']],
                'gender' => ['type' => ['string', 'null'], 'enum' => ['female', 'male', 'diverse', null]],
                'mother_name' => $nullableString(200), 'father_name' => $nullableString(200),
                'phone' => $nullableString(40), 'mobile' => $nullableString(40),
                'email' => $nullableString(254, 'email'), 'email_mother' => $nullableString(254, 'email'), 'email_father' => $nullableString(254, 'email'),
                'iban' => $nullableString(), 'bic' => $nullableString(11), 'bank_name' => $nullableString(200), 'account_holder' => $nullableString(200),
                'entry_date' => $nullableString(null, 'date'),
                'leave_date' => $nullableString(null, 'date') + ['description' => 'Letzter Tag eines Monats, nicht vor dem Eintritt'],
                'fide_id' => ['type' => ['string', 'null'], 'pattern' => '^\\d{1,10}$'], 'fide_nation' => ['type' => ['string', 'null'], 'description' => 'FIDE-Code, zum Beispiel GER'],
                'comments' => ['type' => ['string', 'null']],
                'membership_type' => ['type' => 'string', 'enum' => ['active', 'passive', 'supporting']],
                'reduced_reason' => ['type' => ['string', 'null'], 'enum' => ['pupil', 'student', 'trainee', 'service', 'second_member', null]],
                'reduced_valid_until' => $nullableString(null, 'date'),
                'bonn_pass' => ['type' => 'boolean'], 'bonn_pass_valid_until' => $nullableString(null, 'date'),
                'family_group_id' => ['type' => ['integer', 'null']],
            ]],
            'Member' => ['allOf' => [$ref('MemberInput'), ['type' => 'object', 'properties' => [
                'id' => ['type' => 'integer'], 'age' => ['type' => ['integer', 'null']],
                'status' => ['type' => 'string', 'enum' => ['active', 'archived']],
                'payment_method' => ['type' => 'string', 'enum' => ['sepa', 'transfer']],
                'mandate_reference' => ['type' => ['string', 'null']], 'mandate_signed_on' => ['type' => ['string', 'null']],
                'family_group' => ['type' => ['string', 'null']], 'open_cents' => ['type' => 'integer'],
                'hints' => ['type' => 'array', 'items' => ['type' => 'string']],
            ]]]],
            'MandateInput' => ['type' => 'object', 'required' => ['reference', 'signed_on'], 'properties' => [
                'reference' => ['type' => 'string', 'maxLength' => 35], 'signed_on' => ['type' => 'string', 'format' => 'date'],
                'revoked_on' => ['type' => ['string', 'null'], 'format' => 'date']]],
            'FeeRulesInput' => ['type' => 'object', 'properties' => [
                'child_max_age' => ['type' => 'integer'], 'youth_max_age' => ['type' => 'integer'], 'bonn_pass_months' => ['type' => 'integer'],
                'family_two_months' => ['type' => 'integer'], 'family_three_months' => ['type' => 'integer'],
                'categories' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['key'], 'properties' => [
                    'key' => ['type' => 'string', 'enum' => ['adult', 'reduced', 'youth', 'child', 'passive', 'supporting']],
                    'name' => ['type' => 'string'], 'yearly_cents' => ['type' => 'integer']]]]]],
            'FeeYear' => ['type' => 'object', 'properties' => [
                'year' => ['type' => 'integer'], 'status' => ['type' => 'string', 'enum' => ['draft', 'billed', 'closed']],
                'categories' => ['type' => 'array', 'items' => ['type' => 'object']], 'totals' => ['type' => 'object']]],
            'Fee' => ['type' => 'object', 'properties' => [
                'id' => ['type' => 'integer'], 'year' => ['type' => 'integer'], 'category' => ['type' => ['string', 'null']],
                'calculated_cents' => ['type' => ['integer', 'null']], 'amount_cents' => ['type' => 'integer'],
                'paid_cents' => ['type' => 'integer'], 'open_cents' => ['type' => 'integer'],
                'status' => ['type' => 'string', 'enum' => ['open', 'partial', 'paid']], 'is_manual' => ['type' => 'boolean'],
                'manual_reason' => ['type' => ['string', 'null']],
                'breakdown' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['text' => ['type' => 'string'], 'amount_cents' => ['type' => ['integer', 'null']]]]],
                'payments' => ['type' => 'array', 'items' => ['type' => 'object']]]],
            'Me' => ['type' => 'object', 'properties' => ['id' => ['type' => 'integer'], 'name' => ['type' => 'string'], 'email' => ['type' => 'string'],
                'role' => ['type' => 'string'], 'abilities' => ['type' => 'array', 'items' => ['type' => 'string']]]],
            'SignedIn' => ['type' => 'object', 'properties' => ['status' => ['type' => 'string'], 'data' => $ref('Me')]],
            'ExportFile' => ['type' => 'object', 'required' => ['format_version', 'table', 'exported_at'], 'properties' => [
                'format' => ['type' => 'string'], 'format_version' => ['type' => 'integer', 'const' => 1], 'table' => ['type' => 'string'],
                'exported_at' => ['type' => 'string', 'format' => 'date-time'],
                'rows' => ['type' => 'array', 'items' => ['type' => 'object']],
                'tables' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => ['table' => ['type' => 'string'], 'rows' => ['type' => 'array']]]]]],
            'ImportReport' => ['type' => 'object', 'properties' => [
                'import_id' => ['type' => 'string'],
                'tables' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                    'table' => ['type' => 'string'], 'added' => ['type' => 'integer'], 'changed' => ['type' => 'integer'],
                    'skipped' => ['type' => 'integer'], 'rejected' => ['type' => 'integer'],
                    'conflicts' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'errors' => ['type' => 'array', 'items' => ['type' => 'object']]]]]]],
        ],
    ],
];
