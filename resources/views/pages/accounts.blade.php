<x-layout title="Konten" active="accounts">
<div x-data="accounts">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0 me-auto">Konten und Rollen</h1>
        <button class="btn btn-success" type="button" @click="errors = {}; modal('userModal')"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Konto anlegen</button>
    </div>
    <p class="text-body-secondary small">Administrator: alles, auch Konten, Importe, Löschen und Protokoll. Kassenwart: Mitglieder, Bankdaten, Mandate, Beitragsregeln, Beiträge und Zahlungen. Vorstand: Mitglieder und Bankdaten bearbeiten, Beiträge ansehen, Exporte.</p>
    <div class="vstack gap-2">
        <template x-for="u in users" :key="u.id">
            <div class="card"><div class="card-body d-flex flex-wrap gap-2 align-items-center">
                <div class="me-auto">
                    <strong x-text="u.name"></strong> <span class="badge" :class="u.active ? 'text-bg-success' : 'text-bg-secondary'" x-text="u.active ? 'aktiv' : 'deaktiviert'"></span>
                    <span class="badge text-bg-light border" x-text="u.two_factor_enabled ? '2FA eingerichtet' : '2FA bei nächster Anmeldung'"></span>
                    <div class="small text-body-secondary text-break"><span x-text="u.email"></span> · letzte Anmeldung <span x-text="fmt.dateTime(u.last_login_at) || 'nie'"></span></div>
                </div>
                <label class="visually-hidden" :for="'role-' + u.id">Rolle</label>
                <select class="form-select w-auto" :id="'role-' + u.id" :value="u.role" @change="update(u, { role: $event.target.value }, 'Rolle geändert.')" :disabled="u.id === $store.app.me?.id">
                    <template x-for="r in $store.app.options?.roles ?? []" :key="r.value"><option :value="r.value" x-text="r.label" :selected="r.value === u.role"></option></template>
                </select>
                <div class="dropdown">
                    <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Aktionen</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button class="dropdown-item" type="button" @click="openPassword(u)">Passwort setzen</button></li>
                        <li><button class="dropdown-item" type="button" @click="resetTwoFactor(u)">Zwei-Faktor zurücksetzen</button></li>
                        <li x-show="u.id !== $store.app.me?.id"><button class="dropdown-item" :class="u.active ? 'text-danger' : ''" type="button" @click="toggleActive(u)" x-text="u.active ? 'Deaktivieren' : 'Aktivieren'"></button></li>
                    </ul>
                </div>
            </div></div>
        </template>
    </div>

    <x-modal id="userModal" title="Konto anlegen" submit="create()">
        <div class="row g-3">
            <x-field name="name" label="Name" model="form.name" col="col-12" />
            <x-field name="email" label="E-Mail-Adresse" type="email" model="form.email" col="col-12" inputmode="email" />
            <x-select name="role" label="Rolle" options="$store.app.options?.roles ?? []" model="form.role" col="col-12" :empty="false" />
            <x-field name="password" label="Erstes Passwort" type="password" model="form.password" col="col-12" autocomplete="new-password" help="Mindestens 12 Zeichen mit Groß- und Kleinbuchstaben, Ziffer und Sonderzeichen" />
        </div>
    </x-modal>
    <x-modal id="passwordModal" title="Passwort setzen" submit="setPassword()">
        <p x-text="passwordFor?.name"></p>
        <x-field name="password" label="Neues Passwort" type="password" model="newPassword" col="col-12" autocomplete="new-password" help="Mindestens 12 Zeichen mit Groß- und Kleinbuchstaben, Ziffer und Sonderzeichen" />
    </x-modal>
</div>
</x-layout>
