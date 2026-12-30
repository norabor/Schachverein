<x-layout title="Export und Import" active="data">
<div x-data="dataExchange">
    <h1 class="h3 mb-3">Export und Import</h1>
    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <section class="card"><div class="card-body">
                <h2 class="h5">Export als JSON</h2>
                <p class="small text-body-secondary">Für Sicherung, Umzug oder Bearbeitung. Enthält die vollständigen Bankdaten. Passwörter und Zwei-Faktor-Schlüssel werden nie exportiert. Jeder Export wird protokolliert.</p>
                <label for="exp-table" class="form-label">Tabelle</label>
                <select id="exp-table" class="form-select mb-3" x-model="exportTable">
                    <option value="all">Alle Tabellen in einer Datei</option>
                    <template x-for="t in tables" :key="t.table"><option :value="t.table" x-text="t.label"></option></template>
                </select>
                <button class="btn btn-primary w-100" type="button" @click="doExport()"><i class="bi bi-download me-1" aria-hidden="true"></i>Herunterladen</button>
                <p class="small text-body-secondary mt-3 mb-0">Die Mitgliederliste als CSV oder Excel laden Sie in der <a href="/members">Mitgliedertabelle</a> herunter, mit den gewählten Filtern und Spalten. Die Beitragsliste für die Bank gibt es beim jeweiligen <a href="/fees">Beitragsjahr</a>.</p>
            </div></section>
        </div>
        <div class="col-12 col-lg-7">
            <section class="card"><div class="card-body">
                <h2 class="h5">Import</h2>
                <template x-if="!$store.app.can('imports.run')"><p class="text-body-secondary mb-0">Importe kann nur der Administrator ausführen.</p></template>
                <div x-show="$store.app.can('imports.run')">
                    <div class="btn-group w-100 mb-3" role="group" aria-label="Art des Imports">
                        <input type="radio" class="btn-check" id="imp-json" value="json" x-model="importType" @change="preview = result = null">
                        <label class="btn btn-outline-secondary" for="imp-json">JSON-Datei (alle Tabellen)</label>
                        <input type="radio" class="btn-check" id="imp-csv" value="csv" x-model="importType" @change="preview = result = null">
                        <label class="btn btn-outline-secondary" for="imp-csv">Mitgliederliste (CSV)</label>
                    </div>
                    <div class="mb-3" x-show="importType === 'json'">
                        <label for="imp-table" class="form-label">Erwartete Tabelle</label>
                        <select id="imp-table" class="form-select" x-model="importTable">
                            <option value="all">wie in der Datei</option>
                            <template x-for="t in tables.filter(t => t.importable)" :key="t.table"><option :value="t.table" x-text="t.label"></option></template>
                        </select>
                    </div>
                    <p class="small text-body-secondary" x-show="importType === 'csv'">Erste Zeile: Feldnamen wie in der <button type="button" class="btn btn-link btn-sm p-0 align-baseline" style="min-height:auto" @click="template()">Vorlage</button> oder deutsche Spaltennamen (zum Beispiel Mitgliedsnummer, Vorname). Trennzeichen Semikolon oder Komma, Datum als 31.12.2026 oder 2026-12-31.</p>
                    <div class="mb-3">
                        <label for="imp-file" class="form-label">Datei</label>
                        <input id="imp-file" type="file" class="form-control" :accept="importType === 'json' ? '.json,application/json' : '.csv,text/csv'" @change="file = $event.target.files[0]; preview = result = null" :class="{'is-invalid': invalid('file')}">
                        <div class="invalid-feedback" x-text="error('file')"></div>
                    </div>
                    <button class="btn btn-primary" type="button" @click="check()" :disabled="busy"><span x-show="busy" class="spinner-border spinner-border-sm me-1"></span>Prüfen (Vorschau)</button>

                    <template x-if="preview">
                        <div class="mt-3">
                            <h3 class="h6">Vorschau – noch nichts gespeichert</h3>
                            <div class="table-responsive"><table class="table table-sm">
                                <thead><tr><th scope="col">Tabelle</th><th scope="col" class="text-end">Neu</th><th scope="col" class="text-end">Schon vorhanden</th><th scope="col" class="text-end">Abgelehnt</th></tr></thead>
                                <tbody><template x-for="t in preview.tables" :key="t.table"><tr><td x-text="t.label"></td><td class="text-end" x-text="t.added"></td><td class="text-end" x-text="t.changed"></td><td class="text-end" :class="t.rejected ? 'text-danger' : ''" x-text="t.rejected"></td></tr></template></tbody>
                            </table></div>
                            <template x-for="t in preview.tables.filter(t => t.errors.length)" :key="'e' + t.table">
                                <details class="mb-2" open><summary class="text-danger" x-text="t.label + ': ' + t.errors.length + ' Zeilen werden übersprungen'"></summary>
                                    <ul class="small"><template x-for="e in t.errors" :key="e.row"><li><span x-text="'Zeile ' + e.row + (e.key ? ' (' + e.key + ')' : '') + ': '"></span><span x-text="e.messages.join(' ')"></span></li></template></ul>
                                </details>
                            </template>
                            <fieldset class="mb-3" x-show="conflicts">
                                <legend class="h6">Vorhandene Zeilen (<span x-text="conflicts"></span>)</legend>
                                <div class="form-check"><input class="form-check-input" type="radio" id="oc-skip" value="skip" x-model="onConflict"><label class="form-check-label" for="oc-skip">überspringen, vorhandene Daten bleiben</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" id="oc-update" value="update" x-model="onConflict"><label class="form-check-label" for="oc-update">mit den Werten aus der Datei aktualisieren</label></div>
                            </fieldset>
                            <div class="d-flex gap-2">
                                <button class="btn btn-success" type="button" @click="confirm()" :disabled="busy">Import ausführen</button>
                                <button class="btn btn-outline-secondary" type="button" @click="cancel()">Abbrechen</button>
                            </div>
                        </div>
                    </template>
                    <template x-if="result">
                        <div class="alert alert-success mt-3">
                            <h3 class="h6">Import abgeschlossen</h3>
                            <ul class="mb-0"><template x-for="t in result.tables" :key="t.table"><li x-text="t.label + ': ' + t.added + ' neu, ' + t.changed + ' aktualisiert, ' + t.skipped + ' übersprungen, ' + t.rejected + ' abgelehnt'"></li></template></ul>
                        </div>
                    </template>
                </div>
            </div></section>
        </div>
    </div>
</div>
</x-layout>
