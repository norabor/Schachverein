import { get } from '../api';

export default () => ({
    rows: [],
    meta: { current_page: 1, last_page: 1, total: 0 },
    filter: { action: '', from: '', to: '' },
    page: 1,
    async init() {
        await this.load();
    },
    async load() {
        const p = new URLSearchParams({ page: this.page });
        Object.entries(this.filter).forEach(([k, v]) => v && p.set(k, v));
        const res = await get('/audit-logs?' + p.toString());
        this.rows = res.data;
        this.meta = res.meta;
    },
    goto(page) {
        if (page < 1 || page > this.meta.last_page) return;
        this.page = page;
        this.load();
    },
    details(row) {
        return row.details ? JSON.stringify(row.details) : '';
    },
});
