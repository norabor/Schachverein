import { get, post, patch, del, download } from '../api';
import { toCents, centsToInput, debounce } from '../format';

/** One fee year: rules (REQ-008), calculation (REQ-009), override (REQ-010), billing (REQ-011), payments (REQ-021). */
export default (year) => ({
    ...window.formErrors(),
    year,
    y: null,
    rules: null,
    fees: [],
    filter: { status: '', manual: false, q: '' },
    expanded: {},
    busy: false,
    paymentForm: { fee: null, paid_on: '', amount: '', method: 'sepa', note: '' },
    overrideForm: { fee: null, amount: '', reason: '' },

    async init() {
        await this.$store.app.whenReady();
        this.reloadFeesDebounced = debounce(() => this.loadFees(), 250);
        await this.load();
    },
    get frozen() {
        return this.y && this.y.status !== 'draft';
    },
    get canRules() {
        return this.$store.app.can('fee-rules.write') && !this.frozen;
    },
    async load() {
        this.y = (await get('/fee-years/' + this.year)).data;
        this.rules = {
            child_max_age: this.y.child_max_age, youth_max_age: this.y.youth_max_age, bonn_pass_months: this.y.bonn_pass_months,
            family_two_months: this.y.family_two_months, family_three_months: this.y.family_three_months,
            categories: this.y.categories.map((c) => ({ key: c.key, name: c.name, yearly: centsToInput(c.yearly_cents) })),
        };
        await this.loadFees();
    },
    async loadFees() {
        const p = new URLSearchParams();
        if (this.filter.status) p.set('status', this.filter.status);
        if (this.filter.manual) p.set('manual', '1');
        if (this.filter.q) p.set('q', this.filter.q);
        this.fees = (await get(`/fee-years/${this.year}/fees?` + p.toString())).data;
    },
    async run(fn, message) {
        this.busy = true;
        this.errors = {};
        try {
            const res = await fn();
            if (message) this.$store.toasts.show(typeof message === 'function' ? message(res) : message);
            await this.load();
            return true;
        } catch (e) {
            this.takeErrors(e);
            return false;
        } finally {
            this.busy = false;
        }
    },
    saveRules() {
        const payload = { ...this.rules, categories: this.rules.categories.map((c) => ({ key: c.key, name: c.name, yearly_cents: toCents(c.yearly) })) };
        return this.run(() => patch('/fee-years/' + this.year, payload), 'Regeln gespeichert. Bitte die Beiträge neu berechnen.');
    },
    calculate() {
        return this.run(() => post(`/fee-years/${this.year}/calculate`),
            (r) => `Berechnet: ${r.meta.created} neu, ${r.meta.updated} geändert, ${r.meta.removed} entfernt, ${r.meta.unchanged_manual} manuell beibehalten.`);
    },
    bill() {
        if (!confirm(`Jahr ${this.year} abrechnen? Danach können die Beiträge nicht mehr geändert werden. Zahlungen und von Hand angelegte offene Beiträge bleiben möglich.`)) return;
        return this.run(() => post(`/fee-years/${this.year}/bill`), 'Jahr abgerechnet.');
    },
    close() {
        if (!confirm(`Jahr ${this.year} abschließen?`)) return;
        return this.run(() => post(`/fee-years/${this.year}/close`), 'Jahr abgeschlossen.');
    },
    feeList() {
        return download(`/fee-years/${this.year}/fee-list.csv`).catch((e) => this.$store.toasts.error(e));
    },
    openPayment(fee) {
        this.errors = {};
        this.paymentForm = { fee, paid_on: new Date().toISOString().slice(0, 10), amount: centsToInput(fee.open_cents), method: 'sepa', note: '' };
        window.modal('paymentModal');
    },
    async savePayment() {
        const f = this.paymentForm;
        if (await this.run(() => post(`/fees/${f.fee.id}/payments`, { paid_on: f.paid_on, amount_cents: toCents(f.amount), method: f.method, note: f.note || null }), 'Zahlung erfasst.')) {
            window.modal('paymentModal', 'hide');
        }
    },
    deletePayment(payment) {
        if (!confirm('Diese Zahlung löschen?')) return;
        return this.run(() => del(`/payments/${payment.id}`), 'Zahlung gelöscht.');
    },
    openOverride(fee) {
        this.errors = {};
        this.overrideForm = { fee, amount: centsToInput(fee.amount_cents), reason: fee.manual_reason ?? '' };
        window.modal('overrideModal');
    },
    async saveOverride() {
        const f = this.overrideForm;
        if (await this.run(() => post(`/fees/${f.fee.id}/override`, { amount_cents: toCents(f.amount), reason: f.reason }), 'Beitrag überschrieben.')) {
            window.modal('overrideModal', 'hide');
        }
    },
    resetOverride(fee) {
        return this.run(() => del(`/fees/${fee.id}/override`), 'Berechneter Beitrag gilt wieder.');
    },
    statusBadge(status) {
        return { open: 'text-bg-warning', partial: 'text-bg-info', paid: 'text-bg-success' }[status];
    },
});
