import { get, post, patch, del, download } from '../api';
import { toCents, centsToInput, endOfYear } from '../format';

/** Member page: details, fees and payments, mandates, history (REQ-002, REQ-007, REQ-011, REQ-014, REQ-021). */
export default (memberId) => ({
    ...window.formErrors(),
    id: memberId,
    m: null,
    fees: [],
    openTotal: 0,
    mandates: [],
    history: [],
    years: [],
    leaveDate: endOfYear(),
    mandateForm: { reference: '', signed_on: '' },
    manualForm: { year: '', amount: '', reason: '' },
    paymentForm: { fee: null, paid_on: '', amount: '', method: 'transfer', note: '' },
    overrideForm: { fee: null, amount: '', reason: '' },
    expanded: {},

    async init() {
        await this.$store.app.whenReady();
        if (new URLSearchParams(location.search).get('saved')) {
            this.$store.toasts.show('Gespeichert.');
            history.replaceState(null, '', location.pathname);
        }
        await this.reload();
    },
    async reload() {
        const [member, fees, mandates] = await Promise.all([
            get('/members/' + this.id), get(`/members/${this.id}/fees`), get(`/members/${this.id}/mandates`),
        ]);
        this.m = member.data;
        this.fees = fees.data;
        this.openTotal = fees.meta.open_cents;
        this.mandates = mandates.data;
        if (this.$store.app.can('fees.write')) this.years = (await get('/fee-years')).data;
    },
    async loadHistory() {
        this.history = (await get(`/members/${this.id}/history`)).data;
    },

    async act(fn, message) {
        this.errors = {};
        try {
            await fn();
            if (message) this.$store.toasts.show(message);
            await this.reload();
            return true;
        } catch (e) {
            this.takeErrors(e);
            return false;
        }
    },

    async archive() {
        if (await this.act(() => post(`/members/${this.id}/archive`, { leave_date: this.leaveDate }), 'Austritt gespeichert.')) window.modal('archiveModal', 'hide');
    },
    restore() {
        return this.act(() => post(`/members/${this.id}/restore`), 'Austritt aufgehoben.');
    },
    async addMandate() {
        if (await this.act(() => post(`/members/${this.id}/mandates`, this.mandateForm), 'SEPA-Mandat gespeichert.')) {
            this.mandateForm = { reference: '', signed_on: '' };
            window.modal('mandateModal', 'hide');
        }
    },
    revokeMandate(mandate) {
        if (!confirm(`Mandat ${mandate.reference} zum heutigen Tag widerrufen?`)) return;
        return this.act(() => patch(`/mandates/${mandate.id}`, { revoked_on: new Date().toISOString().slice(0, 10) }), 'Mandat widerrufen. Das Mitglied zahlt jetzt per Überweisung.');
    },

    async addManualFee() {
        const amount = toCents(this.manualForm.amount);
        if (await this.act(() => post(`/members/${this.id}/fees`, { year: Number(this.manualForm.year), amount_cents: amount, reason: this.manualForm.reason }), 'Offener Beitrag angelegt.')) {
            this.manualForm = { year: '', amount: '', reason: '' };
            window.modal('manualFeeModal', 'hide');
        }
    },
    openPayment(fee) {
        this.errors = {};
        this.paymentForm = { fee, paid_on: new Date().toISOString().slice(0, 10), amount: centsToInput(fee.open_cents), method: this.m.payment_method === 'sepa' ? 'sepa' : 'transfer', note: '' };
        window.modal('paymentModal');
    },
    async savePayment() {
        const f = this.paymentForm;
        if (await this.act(() => post(`/fees/${f.fee.id}/payments`, { paid_on: f.paid_on, amount_cents: toCents(f.amount), method: f.method, note: f.note || null }), 'Zahlung erfasst.')) {
            window.modal('paymentModal', 'hide');
        }
    },
    deletePayment(payment) {
        if (!confirm('Diese Zahlung löschen?')) return;
        return this.act(() => del(`/payments/${payment.id}`), 'Zahlung gelöscht.');
    },
    openOverride(fee) {
        this.errors = {};
        this.overrideForm = { fee, amount: centsToInput(fee.amount_cents), reason: fee.manual_reason ?? '' };
        window.modal('overrideModal');
    },
    async saveOverride() {
        const f = this.overrideForm;
        if (await this.act(() => post(`/fees/${f.fee.id}/override`, { amount_cents: toCents(f.amount), reason: f.reason }), 'Beitrag überschrieben.')) {
            window.modal('overrideModal', 'hide');
        }
    },
    resetOverride(fee) {
        return this.act(() => del(`/fees/${fee.id}/override`), 'Berechneter Beitrag gilt wieder.');
    },

    exportData() {
        return download(`/members/${this.id}/data-export`).catch((e) => this.$store.toasts.error(e));
    },
    async anonymise() {
        if (!confirm('Persönliche Angaben unwiderruflich entfernen? Mitgliedsnummer, Mitgliedszeiten, Beiträge und Zahlungen bleiben für die Buchhaltung erhalten.')) return;
        await this.act(() => post(`/members/${this.id}/anonymise`), 'Mitglied anonymisiert.');
    },
    async destroy() {
        if (!confirm('Mitglied mit allen Beiträgen und Zahlungen unwiderruflich löschen? Die Mitgliedsnummer wird nicht wieder vergeben.')) return;
        try {
            await del('/members/' + this.id);
            window.location.href = '/members';
        } catch (e) {
            this.$store.toasts.error(e);
        }
    },
});
