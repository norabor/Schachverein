@props(['title' => null, 'active' => null])
<x-base :title="$title">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-club" x-data aria-label="Hauptnavigation">
        <div class="container-xl">
            <a class="navbar-brand fw-semibold" href="/"><i class="bi bi-trophy me-1" aria-hidden="true"></i>{{ config('club.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Menü öffnen">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link @if($active==='members') active @endif" href="/members" @if($active==='members') aria-current="page" @endif><i class="bi bi-people me-1" aria-hidden="true"></i>Mitglieder</a></li>
                    <li class="nav-item"><a class="nav-link @if($active==='families') active @endif" href="/families"><i class="bi bi-house-heart me-1" aria-hidden="true"></i>Familien</a></li>
                    <li class="nav-item"><a class="nav-link @if($active==='fees') active @endif" href="/fees"><i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Beiträge</a></li>
                    <li class="nav-item"><a class="nav-link @if($active==='fee-rules') active @endif" href="/fee-rules" @if($active==='fee-rules') aria-current="page" @endif><i class="bi bi-sliders me-1" aria-hidden="true"></i>Beitragsregeln</a></li>
                    <li class="nav-item"><a class="nav-link @if($active==='data') active @endif" href="/data"><i class="bi bi-arrow-down-up me-1" aria-hidden="true"></i>Export/Import</a></li>
                    <template x-if="$store.app.can('accounts.manage')">
                        <li class="nav-item"><a class="nav-link @if($active==='accounts') active @endif" href="/accounts"><i class="bi bi-person-gear me-1" aria-hidden="true"></i>Konten</a></li>
                    </template>
                    <template x-if="$store.app.can('audit.view')">
                        <li class="nav-item"><a class="nav-link @if($active==='audit') active @endif" href="/audit"><i class="bi bi-journal-text me-1" aria-hidden="true"></i>Protokoll</a></li>
                    </template>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1" aria-hidden="true"></i><span x-text="$store.app.me?.name ?? '…'"></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-body-secondary" x-text="$store.app.me?.role_label"></span></li>
                            <li><a class="dropdown-item" href="/profile">Passwort und API-Tokens</a></li>
                            <li><a class="dropdown-item" href="/api-docs">API-Dokumentation</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><button class="dropdown-item" type="button" @click="$store.app.logout()">Abmelden</button></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <main id="main" class="container-xl py-3 py-lg-4" tabindex="-1">
        {{ $slot }}
    </main>
</x-base>
