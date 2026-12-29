@props(['id', 'title', 'submit' => null, 'button' => 'Speichern'])
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form class="modal-content" @if($submit) @submit.prevent="{{ $submit }}" @endif novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}Label">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Schließen"></button>
            </div>
            <div class="modal-body">{{ $slot }}</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Abbrechen</button>
                @if($submit)<button class="btn btn-success">{{ $button }}</button>@endif
            </div>
        </form>
    </div>
</div>
