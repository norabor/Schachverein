import { get, download } from '../api';
import { debounce, money, date, iban } from '../format';

const PRESETS = ['under18', 'without_email', 'without_mandate'];

/** Member table with search, filters, column choice and downloads (REQ-003, REQ-019). */
export default () => ({
    rows: [],
    meta: { total: 0, current_page: 1, last_page: 1 },
    loading: false,
    q: '',
    status: 'active',
    presets: { under18: false, without_email: false, without_mandate: false },
    joined_in: '',
    left_in: '',
    open_fees: '',
    f: {},
    sort: 'last_name',
    page: 1,
    per_page: 25,
    columns: [],
    newFilter: '',

    async init() {
        await this.$store.app.whenReady();
        this.readUrl();
        this.reloadDebounced = debounce(() => { this.page = 1; this.load(); }, 250);
        await this.load();
    },

    get allColumns() {
        return this.$store.app.options?.member_columns ?? [];
    },
    column(key) {
        return this.allColumns.find((c) => c.key === key);
    },
    get hiddenColumns() {
        return this.allColumns.filter((c) => !this.columns.includes(c.key));
    },

    readUrl() {
        const p = new URLSearchParams(location.search);
        this.q = p.get('q') ?? '';
        this.status = p.get('status') ?? 'active';
        PRESETS.forEach((k) => this.presets[k] = p.get(k) === '1');
        this.joined_in = p.get('joined_in') ?? '';
        this.left_in = p.get('left_in') ?? '';
        this.open_fees = p.get('open_fees') ?? '';
        this.sort = p.get('sort') ?? 'last_name';
        this.page = Number(p.get('page') ?? 1);
        this.per_page = Number(p.get('per_page') ?? 25);
        const cols = p.get('columns');
        this.columns = cols ? cols.split(',').filter((c) => this.column(c)) : [...(this.$store.app.options?.default_columns ?? [])];
        const f = {};
        for (const [key, value] of p.entries()) {
            const m = key.match(/^f\[([a-z_]+)\]\[([a-z]+)\]$/);
            if (m) (f[m[1]] ??= {})[m[2]] = value;
        }
        this.f = f;
    },

    params(withPaging = true) {
        const p = new URLSearchParams();
        if (this.q) p.set('q', this.q);
        if (this.status !== 'active') p.set('status', this.status);
        PRESETS.forEach((k) => this.presets[k] && p.set(k, '1'));
        if (this.joined_in) p.set('joined_in', this.joined_in);
        if (this.left_in) p.set('left_in', this.left_in);
        if (this.open_fees) p.set('open_fees', this.open_fees);
        for (const [col, ops] of Object.entries(this.f)) {
            for (const [op, value] of Object.entries(ops)) {
                if (value !== '' && value !== null && value !== undefined && value !== false) p.set(`f[${col}][${op}]`, value === true ? '1' : value);
            }
        }
        if (this.sort !== 'last_name') p.set('sort', this.sort);
        p.set('columns', this.columns.join(','));
        if (withPaging) {
            if (this.page > 1) p.set('page', this.page);
            if (this.per_page !== 25) p.set('per_page', this.per_page);
        }
        return p;
    },

    async load() {
        this.loading = true;
        const params = this.params();
        // Filters stay in the address so a list can be bookmarked or shared (REQ-019).
        history.replaceState(null, '', '/members?' + params.toString());
        try {
            const res = await get('/members?' + params.toString());
            this.rows = res.data;
            this.meta = res.meta;
        } catch (e) {
            this.$store.toasts.error(e);
        } finally {
            this.loading = false;
        }
    },
    reload() {
        this.page = 1;
        this.load();
    },

    get activeFilters() {
        const list = [];
        if (this.status !== 'active') list.push({ id: 'status', text: this.status === 'archived' ? 'Archiviert' : 'Aktiv und archiviert', clear: () => this.status = 'active' });
        if (this.presets.under18) list.push({ id: 'under18', text: 'Unter 18', clear: () => this.presets.under18 = false });
        if (this.presets.without_email) list.push({ id: 'without_email', text: 'Ohne E-Mail', clear: () => this.presets.without_email = false });
        if (this.presets.without_mandate) list.push({ id: 'without_mandate', text: 'Ohne SEPA-Mandat', clear: () => this.presets.without_mandate = false });
        if (this.joined_in) list.push({ id: 'joined', text: `Eingetreten ${this.joined_in}`, clear: () => this.joined_in = '' });
        if (this.left_in) list.push({ id: 'left', text: `Ausgetreten ${this.left_in}`, clear: () => this.left_in = '' });
        if (this.open_fees) list.push({ id: 'open', text: this.open_fees === 'all' ? 'Offene Beiträge' : `Offene Beiträge ${this.open_fees}`, clear: () => this.open_fees = '' });
        for (const [col, ops] of Object.entries(this.f)) {
            const text = this.describeFilter(col, ops);
            if (text) list.push({ id: 'f-' + col, text, clear: () => { const f = { ...this.f }; delete f[col]; this.f = f; } });
        }
        return list;
    },
    describeFilter(col, ops) {
        const c = this.column(col);
        if (!c) return '';
        if (ops.empty) return `${c.label} ist leer`;
        if (ops.contains) return `${c.label} enthält „${ops.contains}“`;
        if (ops.in) {
            const labels = String(ops.in).split(',').map((v) => c.options?.find((o) => o.value === v)?.label ?? v);
            return `${c.label}: ${labels.join(', ')}`;
        }
        if (ops.from || ops.to) {
            const show = (v) => c.type === 'date' ? date(v) : v;
            return `${c.label} ${ops.from ? 'ab ' + show(ops.from) : ''} ${ops.to ? 'bis ' + show(ops.to) : ''}`.trim();
        }
        return '';
    },
    removeFilter(item) {
        item.clear();
        this.reload();
    },
    clearAll() {
        this.status = 'active';
        PRESETS.forEach((k) => this.presets[k] = false);
        this.joined_in = this.left_in = this.open_fees = '';
        this.f = {};
        this.q = '';
        this.reload();
    },
    addFilter() {
        if (!this.newFilter) return;
        this.f = { ...this.f, [this.newFilter]: this.f[this.newFilter] ?? {} };
        this.newFilter = '';
    },
    toggleIn(col, value) {
        const current = String(this.f[col]?.in ?? '').split(',').filter(Boolean);
        const next = current.includes(value) ? current.filter((v) => v !== value) : [...current, value];
        this.f = { ...this.f, [col]: { ...this.f[col], in: next.join(',') } };
        this.reload();
    },
    hasIn(col, value) {
        return String(this.f[col]?.in ?? '').split(',').includes(value);
    },

    sortBy(key) {
        this.sort = this.sort === key ? '-' + key : key;
        this.load();
    },
    sortIcon(key) {
        if (this.sort === key) return 'bi-sort-up';
        if (this.sort === '-' + key) return 'bi-sort-down';
        return 'bi-arrow-down-up opacity-25';
    },
    ariaSort(key) {
        if (this.sort === key) return 'ascending';
        if (this.sort === '-' + key) return 'descending';
        return 'none';
    },

    toggleColumn(key) {
        this.columns = this.columns.includes(key) ? this.columns.filter((c) => c !== key) : [...this.columns, key];
        this.load();
    },
    moveColumn(key, delta) {
        const i = this.columns.indexOf(key);
        const j = i + delta;
        if (j < 0 || j >= this.columns.length) return;
        const cols = [...this.columns];
        [cols[i], cols[j]] = [cols[j], cols[i]];
        this.columns = cols;
        this.load();
    },
    resetColumns() {
        this.columns = [...this.$store.app.options.default_columns];
        this.load();
    },

    goto(page) {
        if (page < 1 || page > this.meta.last_page) return;
        this.page = page;
        this.load();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    async exportAs(format) {
        const p = this.params(false);
        p.set('format', format);
        try {
            await download('/members/export?' + p.toString());
        } catch (e) {
            this.$store.toasts.error(e);
        }
    },

    cell(row, key) {
        const v = row[key];
        if (v === null || v === undefined || v === '') return '';
        const c = this.column(key);
        switch (key) {
            case 'nationalities': return v.map((code) => this.$store.app.country(code)).join(', ');
            case 'iban': return iban(v);
            case 'open_cents': return money(v);
            case 'bonn_pass': return v ? 'ja' : 'nein';
        }
        if (c?.type === 'date') return date(v);
        if (c?.options) return c.options.find((o) => o.value === String(v))?.label ?? v;
        return v;
    },
});
