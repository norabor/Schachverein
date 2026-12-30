import * as bootstrap from 'bootstrap';
import Alpine from 'alpinejs';
import { api, get, post, ApiError } from './api';
import * as fmt from './format';
import login from './pages/login';
import dashboard from './pages/dashboard';
import memberList from './pages/member-list';
import memberForm from './pages/member-form';
import memberShow from './pages/member-show';
import families from './pages/families';
import feeYears from './pages/fee-years';
import feeYear from './pages/fee-year';
import feeRules from './pages/fee-rules';
import accounts from './pages/accounts';
import auditLog from './pages/audit-log';
import dataExchange from './pages/data-exchange';
import profile from './pages/profile';
import apiDocs from './pages/api-docs';

window.bootstrap = bootstrap;
window.fmt = fmt;

let resolveReady;
const readyPromise = new Promise((resolve) => { resolveReady = resolve; });

Alpine.store('app', {
    me: null,
    options: null,
    ready: false,
    can(ability) {
        return !!this.me?.abilities?.includes(ability);
    },
    label(list, value) {
        return this.options?.[list]?.find((o) => o.value === value)?.label ?? value ?? '';
    },
    country(code) {
        return this.label('countries', code);
    },
    async load() {
        const [me, options] = await Promise.all([get('/auth/me'), get('/options')]);
        this.me = me.data;
        this.options = options.data;
        this.ready = true;
        resolveReady();
    },
    whenReady() {
        return readyPromise;
    },
    async logout() {
        await post('/auth/logout');
        window.location.href = '/login';
    },
});

Alpine.store('toasts', {
    items: [],
    show(text, type = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, text, type });
        setTimeout(() => this.items = this.items.filter((t) => t.id !== id), 5000);
    },
    error(error) {
        this.show(error instanceof ApiError || error instanceof Error ? error.message : String(error), 'danger');
    },
});

/** Shared helpers for forms: field errors from the API (REQ-017) shown at the field. */
window.formErrors = () => ({
    errors: {},
    error(field) {
        return this.errors[field]?.[0] ?? '';
    },
    invalid(field) {
        return !!this.errors[field];
    },
    takeErrors(error) {
        this.errors = error?.errors || {};
        if (!Object.keys(this.errors).length) Alpine.store('toasts').error(error);
        this.$nextTick(() => document.querySelector('.is-invalid')?.focus());
    },
});

Alpine.data('login', login);
Alpine.data('dashboard', dashboard);
Alpine.data('memberList', memberList);
Alpine.data('memberForm', memberForm);
Alpine.data('memberShow', memberShow);
Alpine.data('families', families);
Alpine.data('feeYears', feeYears);
Alpine.data('feeYear', feeYear);
Alpine.data('feeRules', feeRules);
Alpine.data('accounts', accounts);
Alpine.data('auditLog', auditLog);
Alpine.data('dataExchange', dataExchange);
Alpine.data('profile', profile);
Alpine.data('apiDocs', apiDocs);

window.Alpine = Alpine;
window.api = api;

document.addEventListener('alpine:init', () => {});
if (document.body.dataset.auth === 'required') {
    Alpine.store('app').load().catch((e) => Alpine.store('toasts').error(e));
}
Alpine.start();

/** Opens or closes a Bootstrap modal by id. */
window.modal = (id, action = 'show') => bootstrap.Modal.getOrCreateInstance(document.getElementById(id))[action]();
window.offcanvas = (id, action = 'show') => bootstrap.Offcanvas.getOrCreateInstance(document.getElementById(id))[action]();
