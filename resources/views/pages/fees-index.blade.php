<x-layout title="Beiträge" active="fees">
<div x-data="feeYears">
    <h1 class="h3 mb-3">Beiträge</h1>
    <form class="row g-2 align-items-end mb-3" @submit.prevent="create" x-show="$store.app.can('fee-rules.write')" novalidate>
        <div class="col-6 col-sm-auto">
            <label for="new-year" class="form-label">Neues Beitragsjahr</label>
            <input id="new-year" type="number" inputmode="numeric" class="form-control" x-model="newYear" :class="{'is-invalid': invalid('year')}">
            <div class="invalid-feedback" x-text="error('year')"></div>
        </div>
        <div class="col-6 col-sm-auto d-grid"><button class="btn btn-success">Anlegen</button></div>
        <div class="col-12 form-text mt-1">Die Regeln des letzten Jahres werden übernommen und können dann auf der Seite <a href="/fee-rules">Beitragsregeln</a> für das neue Jahr geändert werden. Ältere Jahre bleiben unverändert.</div>
    </form>
    <div class="list-group">
        <template x-for="y in years" :key="y.year">
            <a class="list-group-item list-group-item-action d-flex flex-wrap justify-content-between align-items-center gap-2 py-3" :href="'/fees/' + y.year">
                <div><strong class="fs-5" x-text="y.year"></strong> <span class="badge ms-1" :class="statusBadge(y.status)" x-text="$store.app.label('fee_year_statuses', y.status)"></span></div>
                <div class="small text-end">
                    <div><span x-text="y.totals.fees"></span> Beiträge, <span x-text="fmt.money(y.totals.amount_cents)"></span></div>
                    <div :class="y.totals.open_cents > 0 ? 'text-danger' : 'text-success'">offen <span x-text="fmt.money(y.totals.open_cents)"></span></div>
                </div>
            </a>
        </template>
        <div class="list-group-item text-body-secondary" x-show="!years.length">Noch keine Beitragsjahre.</div>
    </div>
</div>
</x-layout>
