import { get } from '../api';

/** Shows the OpenAPI description (REQ-017) without any external script. */
export default () => ({
    spec: null,
    async init() {
        this.spec = await get('/openapi.json');
    },
    get groups() {
        if (!this.spec) return [];
        const groups = {};
        for (const [path, methods] of Object.entries(this.spec.paths)) {
            for (const [method, op] of Object.entries(methods)) {
                const tag = op.tags?.[0] ?? 'Allgemein';
                (groups[tag] ??= []).push({ path, method: method.toUpperCase(), op });
            }
        }
        return Object.entries(groups).map(([tag, ops]) => ({ tag, ops }));
    },
    badge(method) {
        return { GET: 'text-bg-primary', POST: 'text-bg-success', PATCH: 'text-bg-warning', PUT: 'text-bg-warning', DELETE: 'text-bg-danger' }[method];
    },
});
