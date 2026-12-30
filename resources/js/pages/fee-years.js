import { get, post } from '../api';

export default () => ({
    ...window.formErrors(),
    years: [],
    newYear: new Date().getFullYear() + 1,
    async init() {
        await this.load();
    },
    async load() {
        this.years = (await get('/fee-years')).data;
        if (this.years.length) this.newYear = Math.max(...this.years.map((y) => y.year)) + 1;
    },
    async create() {
        try {
            const year = (await post('/fee-years', { year: Number(this.newYear) })).data;
            window.location.href = '/fee-rules/' + year.year;
        } catch (e) {
            this.takeErrors(e);
        }
    },
    statusBadge(status) {
        return { draft: 'text-bg-secondary', billed: 'text-bg-primary', closed: 'text-bg-success' }[status];
    },
});
