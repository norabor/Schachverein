<x-layout title="API-Dokumentation">
<div x-data="apiDocs">
    <h1 class="h3 mb-2">API-Dokumentation</h1>
    <p>Jede Funktion der Website gibt es auch über die API, Version 1, unter <code>/api/v1</code>. Die maschinenlesbare Beschreibung im OpenAPI-Format: <a href="/api/v1/openapi.json">/api/v1/openapi.json</a>.</p>
    <p class="small text-body-secondary" x-text="spec?.info?.description"></p>
    <template x-for="g in groups" :key="g.tag">
        <section class="mb-4">
            <h2 class="h5" x-text="g.tag"></h2>
            <div class="list-group">
                <template x-for="o in g.ops" :key="o.method + o.path">
                    <div class="list-group-item">
                        <span class="badge me-2" :class="badge(o.method)" x-text="o.method" style="min-width:4.2rem"></span><code class="text-break" x-text="o.path"></code>
                        <div class="small" x-text="o.op.summary"></div>
                    </div>
                </template>
            </div>
        </section>
    </template>
</div>
</x-layout>
