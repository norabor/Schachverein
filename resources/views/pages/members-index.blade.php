<x-layout title="Mitglieder" active="members">
<div x-data="memberList">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0 me-auto">Mitglieder</h1>
        <a class="btn btn-success" href="/members/new" x-show="$store.app.can('members.write')"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Neu</a>
    </div>

    <div class="row g-2 align-items-center mb-2">
        <div class="col-12 col-md">
            <label for="search" class="visually-hidden">Suche</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                <input id="search" type="search" class="form-control" placeholder="Name, Nummer, E-Mail, Telefon, Ort, FIDE-ID, Bemerkung …"
                    x-model="q" @input="reloadDebounced()" autocomplete="off">
            </div>
        </div>
        <div class="col-12 col-md-auto">
            <div class="btn-group w-100" role="group" aria-label="Status">
                <input type="radio" class="btn-check" id="st-active" value="active" x-model="status" @change="reload()">
                <label class="btn btn-outline-secondary" for="st-active">Aktiv</label>
                <input type="radio" class="btn-check" id="st-archived" value="archived" x-model="status" @change="reload()">
                <label class="btn btn-outline-secondary" for="st-archived">Archiv</label>
                <input type="radio" class="btn-check" id="st-all" value="all" x-model="status" @change="reload()">
                <label class="btn btn-outline-secondary" for="st-all">Alle</label>
            </div>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary" type="button" @click="offcanvas('filterPanel')">
                <i class="bi bi-funnel me-1" aria-hidden="true"></i>Filter <span class="badge text-bg-primary" x-show="activeFilters.length" x-text="activeFilters.length"></span>
            </button>
        </div>
        <div class="col-auto">
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                    <i class="bi bi-layout-three-columns me-1" aria-hidden="true"></i>Spalten
                </button>
                <div class="dropdown-menu dropdown-menu-end p-2" style="width: min(22rem, 92vw); max-height: 70vh; overflow:auto">
                    <div class="small text-body-secondary px-2 mb-1">Sichtbar, in dieser Reihenfolge</div>
                    <template x-for="key in columns" :key="key">
                        <div class="d-flex align-items-center gap-1 px-2">
                            <input class="form-check-input mt-0" type="checkbox" checked :id="'col-' + key" @change="toggleColumn(key)">
                            <label class="form-check-label flex-grow-1 py-2" :for="'col-' + key" x-text="column(key)?.label"></label>
                            <button class="btn btn-sm btn-link" type="button" @click="moveColumn(key, -1)" :aria-label="'Nach oben: ' + column(key)?.label"><i class="bi bi-arrow-up"></i></button>
                            <button class="btn btn-sm btn-link" type="button" @click="moveColumn(key, 1)" :aria-label="'Nach unten: ' + column(key)?.label"><i class="bi bi-arrow-down"></i></button>
                        </div>
                    </template>
                    <hr class="my-2">
                    <div class="small text-body-secondary px-2 mb-1">Weitere Spalten</div>
                    <template x-for="c in hiddenColumns" :key="c.key">
                        <div class="form-check px-2 d-flex gap-2 align-items-center">
                            <input class="form-check-input ms-0 mt-0" type="checkbox" :id="'col-' + c.key" @change="toggleColumn(c.key)">
                            <label class="form-check-label py-2" :for="'col-' + c.key" x-text="c.label"></label>
                        </div>
                    </template>
                    <hr class="my-2">
                    <button class="btn btn-sm btn-outline-secondary w-100" type="button" @click="resetColumns()">Standardspalten</button>
                </div>
            </div>
        </div>
        <div class="col-auto">
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-download me-1" aria-hidden="true"></i><span class="d-none d-sm-inline">Herunterladen</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><button class="dropdown-item" type="button" @click="exportAs('csv')">CSV (Excel, UTF-8)</button></li>
                    <li><button class="dropdown-item" type="button" @click="exportAs('xlsx')">Excel (.xlsx)</button></li>
                    <li><button class="dropdown-item" type="button" @click="exportAs('json')">JSON</button></li>
                </ul>
            </div>
        </div>
    </div>

    <div x-show="activeFilters.length"><div class="d-flex flex-wrap gap-2 mb-2" aria-label="Aktive Filter">
        <template x-for="item in activeFilters" :key="item.id">
            <span class="badge rounded-pill text-bg-light border d-inline-flex align-items-center gap-1 fs-6 fw-normal">
                <span x-text="item.text"></span>
                <button type="button" class="btn-close btn-sm" style="min-height:auto" :aria-label="'Filter entfernen: ' + item.text" @click="removeFilter(item)"></button>
            </span>
        </template>
        <button type="button" class="btn btn-sm btn-link" @click="clearAll()">Alle entfernen</button>
    </div></div>

    <p class="text-body-secondary small mb-2" aria-live="polite">
        <span x-text="meta.total"></span> <span x-text="meta.total === 1 ? 'Mitglied' : 'Mitglieder'"></span>
        <span x-show="loading" class="spinner-border spinner-border-sm ms-2" role="status"><span class="visually-hidden">Lädt …</span></span>
    </p>

    {{-- Phones: one card per member (REQ-023) --}}
    <div class="d-md-none vstack gap-2">
        <template x-for="row in rows" :key="row.id">
            <a class="card member-card text-decoration-none text-body" :href="'/members/' + row.id">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between">
                        <strong x-text="[row.last_name, row.first_name].filter(Boolean).join(', ') || '(ohne Namen)'"></strong>
                        <span class="text-body-secondary small" x-text="row.member_number"></span>
                    </div>
                    <dl class="row mb-0 small">
                        <template x-for="key in columns.filter(k => !['last_name','first_name','member_number'].includes(k))" :key="key">
                            <div class="col-6" x-show="cell(row, key) !== ''">
                                <dt class="label fw-normal" x-text="column(key)?.label"></dt>
                                <dd class="mb-1 text-break" x-text="cell(row, key)"></dd>
                            </div>
                        </template>
                    </dl>
                </div>
            </a>
        </template>
    </div>

    {{-- Tablets and computers: table that scrolls on its own --}}
    <div class="d-none d-md-block card">
        <div class="table-responsive">
            <table class="table table-hover table-members mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <template x-for="key in columns" :key="key">
                            <th scope="col" :aria-sort="ariaSort(key)">
                                <button type="button" class="btn btn-link" @click="sortBy(key)">
                                    <span x-text="column(key)?.label"></span> <i class="bi" :class="sortIcon(key)" aria-hidden="true"></i>
                                </button>
                            </th>
                        </template>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in rows" :key="row.id">
                        <tr @click="location.href = '/members/' + row.id" style="cursor:pointer">
                            <template x-for="(key, i) in columns" :key="key">
                                <td :class="{'text-nowrap': key !== 'comments'}">
                                    <template x-if="i === 0"><a :href="'/members/' + row.id" x-text="cell(row, key) || '–'" @click.stop></a></template>
                                    <template x-if="i !== 0"><span x-text="cell(row, key)" :class="{'pre-line': key === 'comments'}"></span></template>
                                </td>
                            </template>
                        </tr>
                    </template>
                    <tr x-show="!rows.length && !loading"><td :colspan="columns.length" class="text-center text-body-secondary py-4">Keine Mitglieder gefunden.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <p x-show="!rows.length && !loading" class="d-md-none text-center text-body-secondary py-4">Keine Mitglieder gefunden.</p>

    <nav class="d-flex flex-wrap align-items-center gap-2 mt-3" aria-label="Seiten">
        <ul class="pagination mb-0">
            <li class="page-item" :class="{disabled: meta.current_page <= 1}"><button class="page-link" @click="goto(meta.current_page - 1)" aria-label="Vorige Seite">&laquo;</button></li>
            <li class="page-item active"><span class="page-link" x-text="meta.current_page + ' / ' + meta.last_page"></span></li>
            <li class="page-item" :class="{disabled: meta.current_page >= meta.last_page}"><button class="page-link" @click="goto(meta.current_page + 1)" aria-label="Nächste Seite">&raquo;</button></li>
        </ul>
        <label class="ms-auto d-flex align-items-center gap-2 small">Pro Seite
            <select class="form-select form-select-sm w-auto" x-model.number="per_page" @change="reload()">
                <option>10</option><option>25</option><option>50</option><option>100</option><option>500</option>
            </select>
        </label>
    </nav>

    {{-- Filter panel: slides in on every screen size --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="filterPanel" aria-labelledby="filterPanelLabel">
        <div class="offcanvas-header">
            <h2 class="offcanvas-title h5" id="filterPanelLabel">Filter</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Schließen"></button>
        </div>
        <div class="offcanvas-body">
            <h3 class="h6">Schnellfilter</h3>
            <div class="vstack gap-1 mb-3">
                <div class="form-check"><input class="form-check-input" type="checkbox" id="p-u18" x-model="presets.under18" @change="reload()"><label class="form-check-label" for="p-u18">Unter 18</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" id="p-noemail" x-model="presets.without_email" @change="reload()"><label class="form-check-label" for="p-noemail">Ohne E-Mail</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" id="p-nomandate" x-model="presets.without_mandate" @change="reload()"><label class="form-check-label" for="p-nomandate">Ohne SEPA-Mandat</label></div>
                <div class="row g-2 mt-1">
                    <div class="col-6"><label class="form-label small" for="p-joined">Eingetreten im Jahr</label><input id="p-joined" type="number" inputmode="numeric" class="form-control" x-model="joined_in" @change="reload()"></div>
                    <div class="col-6"><label class="form-label small" for="p-left">Ausgetreten im Jahr</label><input id="p-left" type="number" inputmode="numeric" class="form-control" x-model="left_in" @change="reload()"></div>
                    <div class="col-12"><label class="form-label small" for="p-open">Offene Beiträge</label>
                        <select id="p-open" class="form-select" x-model="open_fees" @change="reload()">
                            <option value="">egal</option><option value="all">in irgendeinem Jahr</option>
                            <template x-for="y in [0,1,2,3,4].map(i => new Date().getFullYear() - i)" :key="y"><option :value="String(y)" x-text="'im Jahr ' + y"></option></template>
                        </select>
                    </div>
                </div>
            </div>

            <h3 class="h6">Nach Spalte</h3>
            <template x-for="(ops, col) in f" :key="col">
                <div class="border rounded p-2 mb-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <strong x-text="column(col)?.label"></strong>
                        <button type="button" class="btn btn-sm btn-link text-danger" @click="const x = {...f}; delete x[col]; f = x; reload()" :aria-label="'Filter entfernen: ' + column(col)?.label">Entfernen</button>
                    </div>
                    <div class="form-check mb-1" x-show="column(col)?.type !== 'bool'">
                        <input class="form-check-input" type="checkbox" :id="'empty-' + col" x-model="f[col].empty" @change="reload()">
                        <label class="form-check-label" :for="'empty-' + col">ist leer</label>
                    </div>
                    <template x-if="column(col)?.type === 'text' && !f[col].empty">
                        <input type="text" class="form-control" placeholder="enthält …" :aria-label="column(col)?.label + ' enthält'" x-model="f[col].contains" @input="reloadDebounced()">
                    </template>
                    <template x-if="(column(col)?.type === 'date' || column(col)?.type === 'number') && !f[col].empty">
                        <div class="row g-2">
                            <div class="col-6"><input :type="column(col).type === 'date' ? 'date' : 'number'" class="form-control" :aria-label="column(col)?.label + ' von'" x-model="f[col].from" @change="reload()"><div class="form-text">von</div></div>
                            <div class="col-6"><input :type="column(col).type === 'date' ? 'date' : 'number'" class="form-control" :aria-label="column(col)?.label + ' bis'" x-model="f[col].to" @change="reload()"><div class="form-text">bis</div></div>
                        </div>
                    </template>
                    <template x-if="column(col)?.type === 'list' && !f[col].empty">
                        <div style="max-height: 14rem; overflow:auto">
                            <template x-for="o in column(col).options" :key="o.value">
                                <div class="form-check"><input class="form-check-input" type="checkbox" :id="'in-' + col + o.value" :checked="hasIn(col, o.value)" @change="toggleIn(col, o.value)"><label class="form-check-label" :for="'in-' + col + o.value" x-text="o.label"></label></div>
                            </template>
                        </div>
                    </template>
                    <template x-if="column(col)?.type === 'bool'">
                        <select class="form-select" x-model="f[col].in" @change="reload()" :aria-label="column(col)?.label">
                            <option value="">egal</option><option value="1">ja</option><option value="0">nein</option>
                        </select>
                    </template>
                </div>
            </template>
            <div class="input-group">
                <select class="form-select" x-model="newFilter" aria-label="Spalte für neuen Filter">
                    <option value="">Spalte wählen …</option>
                    <template x-for="c in allColumns.filter(c => !(c.key in f))" :key="c.key"><option :value="c.key" x-text="c.label"></option></template>
                </select>
                <button class="btn btn-outline-primary" type="button" @click="addFilter()">Hinzufügen</button>
            </div>
            <hr>
            <div class="d-grid gap-2">
                <button type="button" class="btn btn-primary" data-bs-dismiss="offcanvas">Ergebnisse zeigen (<span x-text="meta.total"></span>)</button>
                <button type="button" class="btn btn-outline-secondary" @click="clearAll()">Alle Filter entfernen</button>
            </div>
        </div>
    </div>
</div>
</x-layout>
