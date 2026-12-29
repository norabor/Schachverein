import { get } from '../api';

export default () => ({
    stats: null,
    retention: [],
    async init() {
        this.stats = (await get('/dashboard')).data;
        await this.$store.app.whenReady();
        if (this.$store.app.can('members.delete')) {
            this.retention = (await get('/retention/due')).data;
        }
    },
});
