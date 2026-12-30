<x-layouts.app title="Import members">
    <h1>Import members</h1>

    @if ($result = session('import_result'))
        <section class="card">
            <h2>Result</h2>
            <p><span class="badge ok">{{ $result['imported'] }} imported</span>
                @if ($result['skipped'])
                    <span class="badge warn">{{ count($result['skipped']) }} skipped</span>
                @endif
            </p>
            @if ($result['ignored_columns'])
                <p class="muted">These columns were not recognised and ignored: {{ implode(', ', $result['ignored_columns']) }}</p>
            @endif
            @if ($result['skipped'])
                <p>These rows were not imported. Correct them in the file and import only these rows again, or add the members by hand.</p>
                <div class="table-wrap">
                    <table class="list">
                        <thead><tr><th>Line</th><th>Member number</th><th>Problem</th></tr></thead>
                        <tbody>
                            @foreach ($result['skipped'] as $row)
                                <tr>
                                    <td>{{ $row['line'] }}</td>
                                    <td>{{ $row['member_number'] }}</td>
                                    <td>{{ implode(' ', $row['errors']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif

    <section class="card">
        <h2>Upload a CSV file</h2>
        <p>The first row holds the column names. Only <code>member_number</code> is required; leave out the columns you don't have.
            Rows with invalid data are listed and skipped, all other rows are imported.
            Member numbers that already exist are skipped, so you can import a corrected file again.</p>
        <p><a href="{{ route('import.template') }}">Download a template with all columns</a></p>

        <form method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data" class="inline-form">
            @csrf
            <x-field name="file" label="CSV file" type="file" accept=".csv,text/csv" required />
            <button type="submit" class="primary">Import</button>
        </form>

        <details>
            <summary>Column names and formats</summary>
            <p>Separate columns with semicolons or commas; Excel's "CSV (semicolon separated)" works. German column names such as
                <code>Mitgliedsnummer</code>, <code>Vorname</code>, <code>Nachname</code>, <code>PLZ</code> or <code>Geburtsdatum</code> are understood too.</p>
            <ul>
                <li>Dates as <code>31.12.2010</code> or <code>2010-12-31</code>.</li>
                <li>Gender as <code>female</code>, <code>male</code>, <code>diverse</code> (or <code>w</code>, <code>m</code>, <code>d</code>).</li>
                <li>Country and nationality as code (<code>DE</code>) or name (<code>Germany</code>, <code>Deutschland</code>); several nationalities separated by <code>/</code>, e.g. <code>DE/UA</code>. An empty country means Germany.</li>
                <li>FIDE nation as federation code, e.g. <code>GER</code>.</li>
                <li>A member with a date of leave is imported as archived.</li>
            </ul>
            <p class="muted">Columns: {{ implode(', ', $columns) }}</p>
        </details>
    </section>
</x-layouts.app>
