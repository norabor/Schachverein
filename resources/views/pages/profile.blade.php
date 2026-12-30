<x-layout title="Profil">
<div x-data="profile">
    <h1 class="h3 mb-3">Passwort und API-Tokens</h1>
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <section class="card"><div class="card-body">
                <h2 class="h5">Passwort ändern</h2>
                <form @submit.prevent="changePassword()" class="row g-3" novalidate>
                    <x-field name="current_password" label="Aktuelles Passwort" type="password" model="pw.current_password" col="col-12" autocomplete="current-password" />
                    <x-field name="password" label="Neues Passwort" type="password" model="pw.password" col="col-12" autocomplete="new-password" help="Mindestens 12 Zeichen mit Groß- und Kleinbuchstaben, Ziffer und Sonderzeichen" />
                    <x-field name="password_confirmation" label="Neues Passwort wiederholen" type="password" model="pw.password_confirmation" col="col-12" autocomplete="new-password" />
                    <div class="col-12"><button class="btn btn-success">Passwort ändern</button></div>
                </form>
            </div></section>
        </div>
        <div class="col-12 col-lg-6">
            <section class="card"><div class="card-body">
                <h2 class="h5">API-Tokens</h2>
                <p class="small text-body-secondary">Für andere Programme, die über die <a href="/api-docs">API</a> mit den Vereinsdaten arbeiten. Ein Token hat dieselben Rechte wie Ihr Konto. Behandeln Sie es wie ein Passwort.</p>
                <form class="input-group mb-2" @submit.prevent="createToken()" novalidate>
                    <input class="form-control" placeholder="Name, z. B. Buchhaltung" x-model="tokenName" aria-label="Name des neuen Tokens" :class="{'is-invalid': invalid('name')}">
                    <button class="btn btn-primary">Erstellen</button>
                </form>
                <div class="alert alert-warning text-break" x-show="newToken">Nur jetzt sichtbar, bitte kopieren: <code x-text="newToken"></code></div>
                <ul class="list-group">
                    <template x-for="t in tokens" :key="t.id"><li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                        <div><strong x-text="t.name"></strong><div class="small text-body-secondary">erstellt <span x-text="fmt.dateTime(t.created_at)"></span>, zuletzt benutzt <span x-text="fmt.dateTime(t.last_used_at) || 'nie'"></span></div></div>
                        <button type="button" class="btn btn-sm btn-outline-danger" @click="deleteToken(t)">Löschen</button>
                    </li></template>
                    <li class="list-group-item text-body-secondary" x-show="!tokens.length">Keine Tokens.</li>
                </ul>
            </div></section>
        </div>
    </div>
</div>
</x-layout>
