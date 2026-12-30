import { get, post, patch, del } from '../api';

export default () => ({
    ...window.formErrors(),
    groups: [],
    name: '',
    editing: null,
    async init() {
        await this.load();
    },
    async load() {
        this.groups = (await get('/family-groups')).data;
    },
    async create() {
        try {
            await post('/family-groups', { name: this.name });
            this.name = '';
            this.errors = {};
            await this.load();
            this.$store.toasts.show('Familie angelegt. Mitglieder ordnen Sie im Mitgliedsformular zu.');
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async rename(group) {
        try {
            await patch('/family-groups/' + group.id, { name: group.name });
            this.editing = null;
            this.$store.toasts.show('Gespeichert.');
        } catch (e) {
            this.$store.toasts.error(e);
        }
    },
    async remove(group) {
        if (!confirm(`Familie „${group.name}“ auflösen? Die Mitglieder bleiben erhalten.`)) return;
        await del('/family-groups/' + group.id);
        await this.load();
    },
    current(group) {
        return group.members.filter((m) => !m.archived).length;
    },
});
