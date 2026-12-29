import { get, post, download, api } from '../api';

/** JSON export and import of all tables (REQ-018) and member CSV import (REQ-015). */
export default () => ({
    ...window.formErrors(),
    tables: [],
    exportTable: 'all',
    importType: 'json',
    importTable: 'all',
    file: null,
    preview: null,
    result: null,
    onConflict: 'skip',
    busy: false,
    async init() {
        this.tables = (await get('/exports')).data;
    },
    async doExport() {
        try {
            await download('/exports/' + this.exportTable);
        } catch (e) {
            this.$store.toasts.error(e);
        }
    },
    template() {
        return download('/imports/members-csv/template').catch((e) => this.$store.toasts.error(e));
    },
    async check() {
        if (!this.file) {
            this.errors = { file: ['Bitte eine Datei wählen.'] };
            return;
        }
        this.busy = true;
        this.preview = this.result = null;
        this.errors = {};
        const body = new FormData();
        body.append('file', this.file);
        if (this.importType === 'json') body.append('table', this.importTable);
        try {
            this.preview = (await api('POST', this.importType === 'json' ? '/imports/json' : '/imports/members-csv', body)).data;
        } catch (e) {
            this.takeErrors(e);
        } finally {
            this.busy = false;
        }
    },
    get conflicts() {
        return this.preview?.tables.reduce((n, t) => n + t.changed, 0) ?? 0;
    },
    async confirm() {
        this.busy = true;
        try {
            this.result = (await post(`/imports/${this.preview.import_id}/confirm`, { on_conflict: this.onConflict })).data;
            this.preview = null;
            this.$store.toasts.show('Import abgeschlossen.');
        } catch (e) {
            this.takeErrors(e);
        } finally {
            this.busy = false;
        }
    },
    cancel() {
        this.preview = null;
    },
});
