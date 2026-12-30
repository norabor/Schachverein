import { get, post, patch, del } from '../api';
import { toCents, centsToInput } from '../format';

/**
 * Fee rules of one year on a page of their own (REQ-008): yearly fee per
 * category, discount months and age limits. Each year keeps its own rules,
 * so a change here never touches another year.
 */
export default (year) => ({
    ...window.formErrors(),
    year,
    years: [],
    y: null,
    rules: null,
    newYear: '',
    copyFrom: '',
    busy: false,
    saved: false,

    async init() {
        await this.$store.app.whenReady();
        await this.loadYears();
        if (!this.year) {
            // Without a year in the address, open the current year, or else the latest one.
            const now = new Date().getFullYear();
            const pick = this.years.find((y) => y.year === now) ?? this.years[0];
            if (pick) {
                window.location.replace('/fee-rules/' + pick.year);
            }
            return;
        }
        await this.load();
    },
    get frozen() {
        return this.y && this.y.status !== 'draft';
    },
    get canRules() {
        return this.$store.app.can('fee-rules.write') && !this.frozen;
    },
    get canDelete() {
        return this.canRules && this.y && !this.y.totals.fees;
    },
    get previous() {
        return this.years.find((y) => y.year < this.year) ?? null;
    },
    async loadYears() {
        this.years = (await get('/fee-years')).data;
        const latest = this.years.length ? Math.max(...this.years.map((y) => y.year)) : new Date().getFullYear();
        this.newYear = latest + 1;
        this.copyFrom = this.years.length ? String(latest) : '';
    },
    async load() {
        this.y = (await get('/fee-years/' + this.year)).data;
        this.rules = {
            child_max_age: this.y.child_max_age, youth_max_age: this.y.youth_max_age, bonn_pass_months: this.y.bonn_pass_months,
            family_two_months: this.y.family_two_months, family_three_months: this.y.family_three_months,
            categories: this.y.categories.map((c) => ({ key: c.key, name: c.name, yearly: centsToInput(c.yearly_cents) })),
        };
    },
    /** The same category in the year before, to show what changed. */
    previousCents(key) {
        return this.previous?.categories.find((c) => c.key === key)?.yearly_cents ?? null;
    },
    changed(c) {
        const before = this.previousCents(c.key);
        return before !== null && before !== toCents(c.yearly);
    },
    async save() {
        this.busy = true;
        this.errors = {};
        try {
            const payload = { ...this.rules, categories: this.rules.categories.map((c) => ({ key: c.key, name: c.name, yearly_cents: toCents(c.yearly) })) };
            await patch('/fee-years/' + this.year, payload);
            this.$store.toasts.show(this.y.totals.fees ? 'Regeln gespeichert. Bitte die Beiträge neu berechnen.' : 'Regeln gespeichert.');
            this.saved = true;
            await this.load();
        } catch (e) {
            this.takeErrors(e);
        } finally {
            this.busy = false;
        }
    },
    async create() {
        this.errors = {};
        try {
            const body = { year: Number(this.newYear) };
            if (this.copyFrom) body.copy_from = Number(this.copyFrom);
            const created = (await post('/fee-years', body)).data;
            window.location.href = '/fee-rules/' + created.year;
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async remove() {
        if (!confirm(`Beitragsjahr ${this.year} mit seinen Regeln löschen?`)) return;
        try {
            await del('/fee-years/' + this.year);
            this.$store.toasts.show(`Beitragsjahr ${this.year} gelöscht.`);
            window.location.href = '/fee-rules';
        } catch (e) {
            this.$store.toasts.error(e);
        }
    },
    statusBadge(status) {
        return { draft: 'text-bg-secondary', billed: 'text-bg-primary', closed: 'text-bg-success' }[status];
    },
});
