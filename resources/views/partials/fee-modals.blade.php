<x-modal id="paymentModal" title="Zahlung erfassen" submit="savePayment()">
    <p class="small text-body-secondary" x-show="paymentForm.fee">Beitrag <span x-text="paymentForm.fee?.year"></span>: <span x-text="fmt.money(paymentForm.fee?.amount_cents)"></span>, offen <span x-text="fmt.money(paymentForm.fee?.open_cents)"></span></p>
    <div class="row g-3">
        <x-field name="paid_on" label="Datum" type="date" model="paymentForm.paid_on" col="col-6" />
        <x-field name="amount_cents" label="Betrag (€)" model="paymentForm.amount" col="col-6" inputmode="decimal" />
        <x-select name="method" label="Zahlungsart" options="$store.app.options?.payment_methods ?? []" model="paymentForm.method" col="col-12" :empty="false" />
        <x-field name="note" label="Notiz (freiwillig)" model="paymentForm.note" col="col-12" />
    </div>
</x-modal>
<x-modal id="overrideModal" title="Beitrag überschreiben" submit="saveOverride()">
    <p class="small">Berechnet: <strong x-text="fmt.money(overrideForm.fee?.calculated_cents)"></strong>. Der neue Betrag wird in allen Listen und Exporten als manuell markiert.</p>
    <div class="row g-3">
        <x-field name="amount_cents" label="Neuer Betrag (€)" model="overrideForm.amount" col="col-12" inputmode="decimal" />
        <x-field name="reason" label="Begründung (Pflicht)" type="textarea" model="overrideForm.reason" col="col-12" />
    </div>
</x-modal>
