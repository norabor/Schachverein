import { get, post, put, del } from '../api';

export default () => ({
    ...window.formErrors(),
    pw: { current_password: '', password: '', password_confirmation: '' },
    tokens: [],
    tokenName: '',
    newToken: null,
    async init() {
        await this.loadTokens();
    },
    async changePassword() {
        try {
            await put('/auth/password', this.pw);
            this.pw = { current_password: '', password: '', password_confirmation: '' };
            this.errors = {};
            this.$store.toasts.show('Passwort geändert.');
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async loadTokens() {
        this.tokens = (await get('/auth/tokens')).data;
    },
    async createToken() {
        try {
            this.newToken = (await post('/auth/tokens', { name: this.tokenName })).data.token;
            this.tokenName = '';
            await this.loadTokens();
        } catch (e) {
            this.takeErrors(e);
        }
    },
    async deleteToken(token) {
        if (!confirm(`Token „${token.name}“ löschen? Programme, die es nutzen, verlieren den Zugang.`)) return;
        await del('/auth/tokens/' + token.id);
        await this.loadTokens();
    },
});
