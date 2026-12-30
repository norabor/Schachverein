<x-layout title="Familien" active="families">
<div x-data="families">
    <h1 class="h3 mb-2">Familien</h1>
    <p class="text-body-secondary">Familienmitglieder zahlen weniger: ab zwei aktuellen Mitgliedern einer Familie jedes einen Monatsbeitrag weniger, ab drei jedes zwei. Mitglieder ordnen Sie im Mitgliedsformular einer Familie zu.</p>
    <form class="row g-2 mb-3" @submit.prevent="create" x-show="$store.app.can('families.write')" novalidate>
        <div class="col-12 col-sm">
            <label for="fam-name" class="visually-hidden">Name der neuen Familie</label>
            <input id="fam-name" class="form-control" placeholder="Name, zum Beispiel Familie Schneider" x-model="name" :class="{'is-invalid': invalid('name')}">
            <div class="invalid-feedback" x-text="error('name')"></div>
        </div>
        <div class="col-12 col-sm-auto d-grid"><button class="btn btn-success"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Familie anlegen</button></div>
    </form>
    <div class="row g-3">
        <template x-for="g in groups" :key="g.id">
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card h-100"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <template x-if="editing !== g.id"><h2 class="h5" x-text="g.name"></h2></template>
                        <template x-if="editing === g.id">
                            <form class="input-group mb-2" @submit.prevent="rename(g)"><input class="form-control" x-model="g.name" aria-label="Name der Familie"><button class="btn btn-success">OK</button></form>
                        </template>
                        <span class="badge text-bg-secondary" x-text="current(g) + ' aktuell'"></span>
                    </div>
                    <ul class="list-unstyled mb-2">
                        <template x-for="m in g.members" :key="m.id"><li><a :href="'/members/' + m.id" x-text="m.member_number + ' ' + m.name"></a> <span class="badge text-bg-light border" x-show="m.archived">archiviert</span></li></template>
                        <li class="text-body-secondary" x-show="!g.members.length">Noch keine Mitglieder</li>
                    </ul>
                    <div x-show="$store.app.can('families.write')"><div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" @click="editing = g.id">Umbenennen</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" @click="remove(g)">Auflösen</button>
                    </div></div>
                </div></div>
            </div>
        </template>
    </div>
</div>
</x-layout>
