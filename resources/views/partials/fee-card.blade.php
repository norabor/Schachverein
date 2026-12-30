{{-- One fee with breakdown and payments; expects `fee` in scope. --}}
<div class="d-flex flex-wrap justify-content-between gap-2">
    <div>
        <strong x-text="fee.year"></strong>
        <span class="text-body-secondary" x-text="fee.category_name ?? ''"></span>
        <span class="badge" :class="statusBadge(fee.status)" x-text="({open:'offen',partial:'teilweise bezahlt',paid:'bezahlt'})[fee.status]"></span>
        <span class="badge text-bg-dark" x-show="fee.is_manual" title="Manuell festgelegt">manuell</span>
        <span class="badge text-bg-light border" x-show="fee.year_status !== 'draft'" x-text="fee.year_status === 'billed' ? 'abgerechnet' : 'abgeschlossen'"></span>
    </div>
    <div class="text-end">
        <div><span class="fw-semibold" x-text="fmt.money(fee.amount_cents)"></span></div>
        <div class="small" :class="fee.open_cents > 0 ? 'text-danger' : 'text-success'">offen <span x-text="fmt.money(fee.open_cents)"></span></div>
    </div>
</div>
<div class="small text-body-secondary" x-show="fee.manual_reason">Begründung: <span x-text="fee.manual_reason"></span></div>
<template x-for="h in fee.hints" :key="h"><div class="small text-warning-emphasis"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i><span x-text="h"></span></div></template>
<details class="mt-1">
    <summary class="small">Berechnung und Zahlungen</summary>
    <ul class="list-unstyled small breakdown my-2">
        <template x-for="line in fee.breakdown" :key="line.text"><li><span x-text="line.text"></span><span class="text-nowrap" x-text="line.amount_cents !== null ? fmt.money(line.amount_cents) : ''"></span></li></template>
    </ul>
    <table class="table table-sm small mb-1" x-show="fee.payments?.length">
        <thead><tr><th scope="col">Datum</th><th scope="col">Art</th><th scope="col" class="text-end">Betrag</th><th scope="col"><span class="visually-hidden">Aktionen</span></th></tr></thead>
        <tbody><template x-for="p in fee.payments" :key="p.id"><tr>
            <td x-text="fmt.date(p.paid_on)"></td><td><span x-text="$store.app.label('payment_methods', p.method)"></span> <span class="text-body-secondary" x-text="p.note ?? ''"></span></td>
            <td class="text-end" x-text="fmt.money(p.amount_cents)"></td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-link text-danger" x-show="$store.app.can('payments.write')" @click="deletePayment(p)" aria-label="Zahlung löschen"><i class="bi bi-trash"></i></button></td>
        </tr></template></tbody>
    </table>
</details>
<div class="d-flex flex-wrap gap-2 mt-1">
    <button type="button" class="btn btn-sm btn-outline-success" x-show="$store.app.can('payments.write') && fee.open_cents > 0" @click="openPayment(fee)"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Zahlung</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" x-show="$store.app.can('fees.write') && fee.year_status === 'draft'" @click="openOverride(fee)">Überschreiben</button>
    <button type="button" class="btn btn-sm btn-outline-secondary" x-show="$store.app.can('fees.write') && fee.year_status === 'draft' && fee.is_manual && fee.calculated_cents !== null" @click="resetOverride(fee)">Berechneten Betrag nehmen</button>
</div>
