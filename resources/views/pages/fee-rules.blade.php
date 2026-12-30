<x-layout :title="$year ? 'Beitragsregeln '.$year : 'Beitragsregeln'" active="fee-rules">
<div x-data="feeRules({{ $year ? (int) $year : 'null' }})">
    <nav aria-label="Brotkrumen"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/fee-rules">Beitragsregeln</a></li>
        @if($year)<li class="breadcrumb-item active" aria-current="page">{{ (int) $year }}</li>@endif
    </ol></nav>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0 me-auto">Beitragsregeln @if($year){{ (int) $year }}@endif
            <template x-if="y"><span class="badge fs-6 align-middle" :class="statusBadge(y.status)" x-text="$store.app.label('fee_year_statuses', y.status)"></span></template>
        </h1>
        <div x-show="years.length">
            <label class="visually-hidden" for="rules-year">Jahr wählen</label>
            <select id="rules-year" class="form-select" @change="window.location.href = '/fee-rules/' + $event.target.value">
                <option value="" disabled :selected="!year">Jahr wählen</option>
                <template x-for="o in years" :key="o.year">
                    <option :value="o.year" :selected="o.year === year" x-text="o.year + ' – ' + $store.app.label('fee_year_statuses', o.status)"></option>
                </template>
            </select>
        </div>
        @if($year)
        <a class="btn btn-outline-primary" href="/fees/{{ (int) $year }}"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Beiträge {{ (int) $year }}</a>
        @endif
    </div>

    <div class="row g-3">
        @if($year)
        <div class="col-12 col-lg-7">
            <template x-if="rules">
            <section class="card"><div class="card-body">
                <p class="small text-body-secondary">Diese Regeln gelten nur für {{ (int) $year }}. Andere Jahre bleiben unverändert.</p>
                <div class="alert alert-secondary py-2 small" x-show="frozen">Das Jahr ist abgerechnet; seine Regeln sind eingefroren.</div>
                <div class="alert alert-danger py-2 small" x-show="error('status')" x-text="error('status')"></div>
                <div class="alert alert-warning py-2 small" x-show="saved && y.totals.fees && !frozen">
                    <p class="mb-2">Es gibt schon berechnete Beiträge. Damit die neuen Regeln gelten, die Beiträge neu berechnen.</p>
                    <a class="btn btn-sm btn-warning" href="/fees/{{ (int) $year }}">Zu den Beiträgen</a>
                </div>
                <form @submit.prevent="save()" novalidate>
                    <fieldset :disabled="!canRules">
                        <legend class="h6">Jahresbeiträge</legend>
                        <template x-for="(c, i) in rules.categories" :key="c.key">
                            <div class="row g-2 align-items-start mb-2">
                                <label class="col-12 col-sm-5 col-form-label" :for="'cat-' + c.key" x-text="c.name"></label>
                                <div class="col-12 col-sm-7">
                                    <div class="input-group"><input :id="'cat-' + c.key" class="form-control text-end" inputmode="decimal" x-model="c.yearly" :class="{'is-invalid': invalid('categories.' + i + '.yearly_cents')}"><span class="input-group-text">€</span></div>
                                    <div class="invalid-feedback d-block" x-text="error('categories.' + i + '.yearly_cents')"></div>
                                    <div class="small text-body-secondary text-end">
                                        <span x-text="'Monat: ' + fmt.money(Math.round(fmt.toCents(c.yearly) / 12))"></span>
                                        <template x-if="previous && previousCents(c.key) !== null">
                                            <span :class="{'fw-semibold text-warning-emphasis': changed(c)}" x-text="' · ' + previous.year + ': ' + fmt.money(previousCents(c.key))"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <legend class="h6 mt-3">Ermäßigungen (Monatsbeiträge weniger)</legend>
                        <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-bonn">Bonn-Ausweis</label><div class="col-4"><input id="r-bonn" type="number" min="0" max="12" class="form-control" x-model.number="rules.bonn_pass_months" :class="{'is-invalid': invalid('bonn_pass_months')}"></div>
                            <div class="invalid-feedback d-block" x-text="error('bonn_pass_months')"></div></div>
                        <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-f2">Familie mit 2 Mitgliedern</label><div class="col-4"><input id="r-f2" type="number" min="0" max="12" class="form-control" x-model.number="rules.family_two_months" :class="{'is-invalid': invalid('family_two_months')}"></div>
                            <div class="invalid-feedback d-block" x-text="error('family_two_months')"></div></div>
                        <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-f3">Familie ab 3 Mitgliedern</label><div class="col-4"><input id="r-f3" type="number" min="0" max="12" class="form-control" x-model.number="rules.family_three_months" :class="{'is-invalid': invalid('family_three_months')}"></div>
                            <div class="invalid-feedback d-block" x-text="error('family_three_months')"></div></div>
                        <legend class="h6 mt-3">Altersgrenzen am 1. Januar {{ (int) $year }}</legend>
                        <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-child">Kinder bis einschließlich</label><div class="col-4"><input id="r-child" type="number" min="0" class="form-control" x-model.number="rules.child_max_age" :class="{'is-invalid': invalid('child_max_age')}"></div>
                            <div class="invalid-feedback d-block" x-text="error('child_max_age')"></div></div>
                        <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-youth">Jugendliche bis einschließlich</label><div class="col-4"><input id="r-youth" type="number" min="0" class="form-control" x-model.number="rules.youth_max_age" :class="{'is-invalid': invalid('youth_max_age')}"></div>
                            <div class="invalid-feedback d-block" x-text="error('youth_max_age')"></div></div>
                        <button class="btn btn-success w-100 mt-2" x-show="canRules" :disabled="busy">Regeln speichern</button>
                    </fieldset>
                </form>
                <div class="mt-3 pt-3 border-top" x-show="canDelete">
                    <button type="button" class="btn btn-outline-danger btn-sm" @click="remove()"><i class="bi bi-trash me-1" aria-hidden="true"></i>Beitragsjahr {{ (int) $year }} löschen</button>
                    <div class="form-text">Möglich, solange für das Jahr noch keine Beiträge angelegt sind.</div>
                </div>
            </div></section>
            </template>
        </div>
        @endif

        <div class="col-12 {{ $year ? 'col-lg-5' : 'col-lg-7' }}">
            <section class="card mb-3" x-show="$store.app.can('fee-rules.write')"><div class="card-body">
                <h2 class="h5">Neues Beitragsjahr</h2>
                <form class="row g-2 align-items-end" @submit.prevent="create()" novalidate>
                    <div class="col-6">
                        <label for="new-year" class="form-label">Jahr</label>
                        <input id="new-year" type="number" inputmode="numeric" class="form-control" x-model="newYear" :class="{'is-invalid': invalid('year')}">
                    </div>
                    <div class="col-6">
                        <label for="copy-from" class="form-label">Regeln übernehmen aus</label>
                        <select id="copy-from" class="form-select" x-model="copyFrom">
                            <option value="" x-show="!years.length">Startwerte des Vereins</option>
                            <template x-for="o in years" :key="o.year"><option :value="String(o.year)" x-text="o.year"></option></template>
                        </select>
                    </div>
                    <div class="col-12 invalid-feedback d-block" x-text="error('year')"></div>
                    <div class="col-12 d-grid"><button class="btn btn-success">Anlegen</button></div>
                    <div class="col-12 form-text">Die übernommenen Regeln können danach für das neue Jahr geändert werden.</div>
                </form>
            </div></section>
            <p class="text-body-secondary" x-show="!years.length">Noch keine Beitragsjahre.</p>
        </div>
    </div>
</div>
</x-layout>
