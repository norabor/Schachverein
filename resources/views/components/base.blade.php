@props(["title" => null, "auth" => "required"])
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#14532d">
    <title>{{ $title ?? 'Mitgliederverwaltung' }} – {{ config('club.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-auth="{{ $auth ?? 'required' }}">
    <a href="#main" class="visually-hidden-focusable btn btn-light position-absolute m-2">Zum Inhalt springen</a>
    {{ $slot }}

    <div class="toast-container position-fixed bottom-0 end-0 p-3" x-data aria-live="polite" aria-atomic="true">
        <template x-for="t in $store.toasts.items" :key="t.id">
            <div class="toast show align-items-center border-0" :class="'text-bg-' + t.type" role="status">
                <div class="d-flex">
                    <div class="toast-body" x-text="t.text"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" aria-label="Schließen"
                        @click="$store.toasts.items = $store.toasts.items.filter(i => i.id !== t.id)"></button>
                </div>
            </div>
        </template>
    </div>
</body>
</html>
