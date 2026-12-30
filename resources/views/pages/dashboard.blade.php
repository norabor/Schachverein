<x-layout title="Übersicht">
<div x-data="dashboard">
    <h1 class="h3 mb-3">Übersicht</h1>

    <template x-if="retention.length">
        <div class="alert alert-warning" role="alert">
            <h2 class="h6"><i class="bi bi-shield-exclamation me-1" aria-hidden="true"></i>Aufbewahrungsfrist abgelaufen</h2>
            <p class="mb-2">Bei diesen ehemaligen Mitgliedern ist die Aufbewahrungsfrist vorbei. Bitte löschen oder anonymisieren Sie die Daten.</p>
            <ul class="mb-0">
                <template x-for="m in retention" :key="m.id">
                    <li><a :href="'/members/' + m.id" x-text="m.member_number + ' ' + m.name"></a> (Austritt <span x-text="fmt.date(m.leave_date)"></span>)</li>
                </template>
            </ul>
        </div>
    </template>

    <div class="row g-3" x-show="stats">
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" href="/members"><div class="card-body"><div class="text-body-secondary small">Aktive Mitglieder</div><div class="fs-3 fw-semibold" x-text="stats?.active_members"></div></div></a></div>
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" href="/members?under18=1"><div class="card-body"><div class="text-body-secondary small">Unter 18</div><div class="fs-3 fw-semibold" x-text="stats?.under_18"></div></div></a></div>
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" :href="'/members?status=all&joined_in=' + new Date().getFullYear()"><div class="card-body"><div class="text-body-secondary small">Eingetreten dieses Jahr</div><div class="fs-3 fw-semibold" x-text="stats?.joined_this_year"></div></div></a></div>
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" :href="'/members?status=all&left_in=' + new Date().getFullYear()"><div class="card-body"><div class="text-body-secondary small">Austritt dieses Jahr</div><div class="fs-3 fw-semibold" x-text="stats?.leaving_this_year"></div></div></a></div>
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" href="/members?without_mandate=1"><div class="card-body"><div class="text-body-secondary small">Ohne SEPA-Mandat</div><div class="fs-3 fw-semibold" x-text="stats?.without_mandate"></div></div></a></div>
        <div class="col-6 col-md-4 col-xl-2"><a class="card text-decoration-none h-100" href="/members?status=all&open_fees=all&columns=member_number,last_name,first_name,open_cents"><div class="card-body"><div class="text-body-secondary small">Offene Beiträge</div><div class="fs-3 fw-semibold" x-text="fmt.money(stats?.open_cents)"></div></div></a></div>
    </div>

    <div class="d-grid d-sm-flex gap-2 mt-4">
        <a class="btn btn-success" href="/members/new" x-show="$store.app.can('members.write')"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Mitglied anlegen</a>
        <a class="btn btn-outline-secondary" href="/members"><i class="bi bi-search me-1" aria-hidden="true"></i>Mitglied suchen</a>
        <a class="btn btn-outline-secondary" href="/fees"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Beiträge</a>
    </div>
</div>
</x-layout>
