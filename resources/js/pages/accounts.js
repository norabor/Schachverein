import { get, post, patch } from '../api';

/** Officer accounts and roles (REQ-013). */
export default () => ({
    ...window.formErrors(),
    users: [],
    form: { name: '', email: '', role: 'board', password: '' },
    passwordFor: null,
    newPassword: '',
    async init() {
        await this.load();
    },
    async load() {
        this.users = (await get('/users')).data;
    },
    async create() {
        try {
            await post('/users', this.form);
            this.form = { name: '', email: '', role: 'board', password: '' };
            this.errors = {};
            window.modal('userModal', 'hide');
            this.$store.toasts.show('Konto angelegt. Die Zwei-Faktor-Anmeldung wird bei der ersten Anmeldung eingerichtet.');
            await this.load();
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async update(user, data, message) {
        try {
            await patch('/users/' + user.id, data);
            this.$store.toasts.show(message);
            await this.load();
        } catch (e) {
            this.$store.toasts.error(e);
            await this.load();
        }
    },
    toggleActive(user) {
        return this.update(user, { active: !user.active }, user.active ? 'Konto deaktiviert.' : 'Konto aktiviert.');
    },
    openPassword(user) {
        this.passwordFor = user;
        this.newPassword = '';
        this.errors = {};
        window.modal('passwordModal');
    },
    async setPassword() {
        try {
            await patch('/users/' + this.passwordFor.id, { password: this.newPassword });
            window.modal('passwordModal', 'hide');
            this.$store.toasts.show('Passwort gesetzt.');
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async resetTwoFactor(user) {
        if (!confirm(`Zwei-Faktor-Anmeldung für ${user.name} zurücksetzen? Sie wird bei der nächsten Anmeldung neu eingerichtet.`)) return;
        await post(`/users/${user.id}/reset-two-factor`);
        this.$store.toasts.show('Zurückgesetzt.');
        await this.load();
    },
});
