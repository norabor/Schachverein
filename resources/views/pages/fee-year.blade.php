<x-layout :title="'Beiträge '.$year" active="fees">
<div x-data="feeYear({{ (int) $year }})">
    <nav aria-label="Brotkrumen"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/fees">Beiträge</a></li><li class="breadcrumb-item active" aria-current="page">{{ (int) $year }}</li></ol></nav>
    <template x-if="y">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <h1 class="h3 mb-0 me-auto">Beiträge {{ (int) $year }} <span class="badge fs-6 align-middle" :class="{draft:'text-bg-secondary',billed:'text-bg-primary',closed:'text-bg-success'}[y.status]" x-text="$store.app.label('fee_year_statuses', y.status)"></span></h1>
            <button class="btn btn-primary" x-show="$store.app.can('fees.write') && !frozen" :disabled="busy" @click="calculate()"><i class="bi bi-calculator me-1" aria-hidden="true"></i>Beiträge berechnen</button>
            <button class="btn btn-outline-primary" x-show="$store.app.can('fees.write') && !frozen" :disabled="busy || !y.totals.fees" @click="bill()">Abrechnen</button>
            <button class="btn btn-outline-success" x-show="$store.app.can('fees.write') && y.status === 'billed'" :disabled="busy" @click="close()">Abschließen</button>
            <button class="btn btn-outline-secondary" x-show="frozen" @click="feeList()"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Beitragsliste (CSV)</button>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-body-secondary">Beiträge</div><div class="fs-5" x-text="y.totals.fees"></div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-body-secondary">Summe</div><div class="fs-5" x-text="fmt.money(y.totals.amount_cents)"></div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-body-secondary">Bezahlt</div><div class="fs-5" x-text="fmt.money(y.totals.paid_cents)"></div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body py-2"><div class="small text-body-secondary">Offen</div><div class="fs-5" x-text="fmt.money(y.totals.open_cents)"></div></div></div></div>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-4">
                <section class="card sticky-lg-top-offset"><div class="card-body">
                    <h2 class="h5">Regeln {{ (int) $year }}</h2>
                    <p class="small text-body-secondary" x-show="frozen">Das Jahr ist abgerechnet; die Regeln sind eingefroren.</p>
                    <form @submit.prevent="saveRules()" novalidate>
                        <fieldset :disabled="!canRules">
                            <legend class="h6">Jahresbeiträge</legend>
                            <template x-for="(c, i) in rules.categories" :key="c.key">
                                <div class="row g-2 align-items-center mb-2">
                                    <label class="col-6 col-form-label" :for="'cat-' + c.key" x-text="c.name"></label>
                                    <div class="col-6"><div class="input-group"><input :id="'cat-' + c.key" class="form-control text-end" inputmode="decimal" x-model="c.yearly" :class="{'is-invalid': invalid('categories.' + i + '.yearly_cents')}"><span class="input-group-text">€</span></div>
                                    <div class="small text-body-secondary text-end" x-text="'Monat: ' + fmt.money(Math.round(fmt.toCents(c.yearly) / 12))"></div></div>
                                </div>
                            </template>
                            <legend class="h6 mt-3">Ermäßigungen (Monatsbeiträge weniger)</legend>
                            <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-bonn">Bonn-Ausweis</label><div class="col-4"><input id="r-bonn" type="number" min="0" class="form-control" x-model.number="rules.bonn_pass_months"></div></div>
                            <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-f2">Familie mit 2 Mitgliedern</label><div class="col-4"><input id="r-f2" type="number" min="0" class="form-control" x-model.number="rules.family_two_months"></div></div>
                            <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-f3">Familie ab 3 Mitgliedern</label><div class="col-4"><input id="r-f3" type="number" min="0" class="form-control" x-model.number="rules.family_three_months"></div></div>
                            <legend class="h6 mt-3">Altersgrenzen am 1. Januar</legend>
                            <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-child">Kinder bis einschließlich</label><div class="col-4"><input id="r-child" type="number" min="0" class="form-control" x-model.number="rules.child_max_age"></div></div>
                            <div class="row g-2 mb-2"><label class="col-8 col-form-label" for="r-youth">Jugendliche bis einschließlich</label><div class="col-4"><input id="r-youth" type="number" min="0" class="form-control" x-model.number="rules.youth_max_age" :class="{'is-invalid': invalid('youth_max_age')}"></div>
                                <div class="invalid-feedback d-block" x-text="error('youth_max_age')"></div></div>
                            <button class="btn btn-success w-100 mt-2" x-show="canRules" :disabled="busy">Regeln speichern</button>
                        </fieldset>
                    </form>
                </div></section>
            </div>
            <div class="col-12 col-lg-8">
                <div class="row g-2 mb-2">
                    <div class="col-12 col-sm"><label class="visually-hidden" for="fee-q">Suche</label><input id="fee-q" type="search" class="form-control" placeholder="Name oder Nummer" x-model="filter.q" @input="reloadFeesDebounced()"></div>
                    <div class="col-7 col-sm-auto"><label class="visually-hidden" for="fee-status">Status</label>
                        <select id="fee-status" class="form-select" x-model="filter.status" @change="loadFees()">
                            <option value="">Alle</option><option value="unpaid">Noch offen</option><option value="open">Offen</option><option value="partial">Teilweise bezahlt</option><option value="paid">Bezahlt</option>
                        </select></div>
                    <div class="col-5 col-sm-auto d-flex align-items-center"><div class="form-check"><input class="form-check-input" type="checkbox" id="fee-manual" x-model="filter.manual" @change="loadFees()"><label class="form-check-label" for="fee-manual">nur manuelle</label></div></div>
                </div>
                <div class="vstack gap-2">
                    <template x-for="fee in fees" :key="fee.id">
                        <div class="card"><div class="card-body py-2">
                            <div class="mb-1"><a :href="'/members/' + fee.member.id" class="fw-semibold" x-text="fee.member.name || '(ohne Namen)'"></a> <span class="small text-body-secondary" x-text="fee.member.member_number"></span></div>
                            @include('partials.fee-card')
                        </div></div>
                    </template>
                    <p class="text-body-secondary" x-show="!fees.length">Keine Beiträge. <span x-show="!frozen">Mit „Beiträge berechnen“ werden sie für alle Mitglieder angelegt.</span></p>
                </div>
            </div>
        </div>
    </div>
    </template>
    @include('partials.fee-modals')
</div>
</x-layout>
