import { get, post } from '../api';

export default () => ({
    ...window.formErrors(),
    step: 'password',
    email: '',
    password: '',
    code: '',
    setup: null,
    busy: false,
    async submitPassword() {
        this.busy = true;
        try {
            const res = await post('/auth/login', { email: this.email, password: this.password });
            this.errors = {};
            if (res.status === 'two_factor_setup_required') {
                this.setup = await get('/auth/two-factor/setup');
                this.step = 'setup';
            } else {
                this.step = 'code';
            }
            this.$nextTick(() => this.$refs.code?.focus());
        } catch (e) {
            this.takeErrors(e);
        } finally {
            this.busy = false;
        }
    },
    async submitCode() {
        this.busy = true;
        try {
            await post(this.step === 'setup' ? '/auth/two-factor/setup' : '/auth/two-factor', { code: this.code });
            const next = new URLSearchParams(location.search).get('next');
            window.location.href = next && next.startsWith('/') && !next.startsWith('//') ? next : '/';
        } catch (e) {
            this.takeErrors(e);
            if (e.status === 401) this.step = 'password';
        } finally {
            this.busy = false;
        }
    },
});
