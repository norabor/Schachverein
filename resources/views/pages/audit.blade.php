<x-layout title="Protokoll" active="audit">
<div x-data="auditLog">
    <h1 class="h3 mb-3">Protokoll</h1>
    <form class="row g-2 mb-3" @submit.prevent="page = 1; load()">
        <div class="col-12 col-sm-4"><label class="form-label small" for="a-action">Aktion beginnt mit</label><input id="a-action" class="form-control" placeholder="z. B. bank, export, member" x-model="filter.action"></div>
        <div class="col-6 col-sm-3"><label class="form-label small" for="a-from">Von</label><input id="a-from" type="date" class="form-control" x-model="filter.from"></div>
        <div class="col-6 col-sm-3"><label class="form-label small" for="a-to">Bis</label><input id="a-to" type="date" class="form-control" x-model="filter.to"></div>
        <div class="col-12 col-sm-2 d-grid align-items-end"><button class="btn btn-primary mt-sm-4">Filtern</button></div>
    </form>
    <div class="card"><div class="table-responsive">
        <table class="table table-sm mb-0 small">
            <thead class="table-light"><tr><th scope="col">Zeit</th><th scope="col">Benutzer</th><th scope="col">Aktion</th><th scope="col">Objekt</th><th scope="col">Details</th></tr></thead>
            <tbody>
                <template x-for="r in rows" :key="r.id"><tr>
                    <td class="text-nowrap" x-text="fmt.dateTime(r.created_at)"></td><td x-text="r.user ?? '–'"></td><td><code x-text="r.action"></code></td>
                    <td><template x-if="r.subject_type === 'member'"><a :href="'/members/' + r.subject_id" x-text="'Mitglied ' + r.subject_id"></a></template><span x-show="r.subject_type !== 'member'" x-text="r.subject_type ? r.subject_type + ' ' + r.subject_id : ''"></span></td>
                    <td class="text-break" style="min-width: 14rem"><code class="small" x-text="details(r)"></code></td>
                </tr></template>
            </tbody>
        </table>
    </div></div>
    <nav class="mt-3" aria-label="Seiten"><ul class="pagination">
        <li class="page-item" :class="{disabled: meta.current_page <= 1}"><button class="page-link" @click="goto(meta.current_page - 1)" aria-label="Vorige Seite">&laquo;</button></li>
        <li class="page-item active"><span class="page-link" x-text="meta.current_page + ' / ' + meta.last_page"></span></li>
        <li class="page-item" :class="{disabled: meta.current_page >= meta.last_page}"><button class="page-link" @click="goto(meta.current_page + 1)" aria-label="Nächste Seite">&raquo;</button></li>
    </ul></nav>
</div>
</x-layout>
