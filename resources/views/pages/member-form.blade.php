<x-layout :title="$id ? 'Mitglied bearbeiten' : 'Mitglied anlegen'" active="members">
<div x-data="memberForm({{ $id ? (int) $id : 'null' }})">
    <nav aria-label="Brotkrumen"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/members">Mitglieder</a></li>
        @if($id)<li class="breadcrumb-item"><a href="/members/{{ (int) $id }}">Mitglied</a></li>@endif
        <li class="breadcrumb-item active" aria-current="page">{{ $id ? 'Bearbeiten' : 'Neu' }}</li></ol></nav>
    <h1 class="h3 mb-3">{{ $id ? 'Mitglied bearbeiten' : 'Mitglied anlegen' }}</h1>
    <p class="text-body-secondary small">Nur die Mitgliedsnummer ist Pflicht. Alle anderen Angaben sind freiwillig, werden aber geprüft, wenn sie ausgefüllt sind.</p>

    <div x-show="loading" class="text-center py-5"><span class="spinner-border" role="status"><span class="visually-hidden">Lädt …</span></span></div>

    <form x-show="!loading" x-cloak @submit.prevent="save" novalidate>
        <div class="alert alert-danger" x-show="Object.keys(errors).length" role="alert">Bitte die markierten Felder prüfen.</div>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Person</h2>
            <div class="row g-3">
                <x-field name="member_number" label="Mitgliedsnummer" col="col-12 col-sm-6 col-lg-3" required help="Vorschlag: nächste freie Nummer. Nummern werden nie wiederverwendet." />
                <x-field name="first_name" label="Vorname" col="col-12 col-sm-6 col-lg-3" autocomplete="off" change="nameChanged()" />
                <x-field name="last_name" label="Nachname" col="col-12 col-sm-6 col-lg-3" autocomplete="off" change="nameChanged()" />
                <x-field name="birth_name" label="Geburtsname" col="col-12 col-sm-6 col-lg-3" help="Nur wenn anders als der Nachname" />
                <x-field name="birth_date" label="Geburtsdatum" type="date" col="col-12 col-sm-6 col-lg-3" max="today" />
                <x-field name="place_of_birth" label="Geburtsort" col="col-12 col-sm-6 col-lg-3" />
                <x-select name="gender" label="Geschlecht" options="$store.app.options?.genders ?? []" col="col-12 col-sm-6 col-lg-3" />
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="f-nationality" class="form-label">Staatsangehörigkeit</label>
                    <div class="input-group">
                        <select id="f-nationality" class="form-select" x-model="newNationality" @change="addNationality()" :class="{'is-invalid': invalid('nationalities') || invalid('nationalities.0') || invalid('nationalities.1')}">
                            <option value="">Land hinzufügen …</option>
                            <template x-for="o in $store.app.options?.countries ?? []" :key="o.value"><option :value="o.value" x-text="o.label"></option></template>
                        </select>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mt-2">
                        <template x-for="code in m.nationalities" :key="code">
                            <span class="badge text-bg-secondary d-inline-flex align-items-center gap-1 fs-6 fw-normal">
                                <span x-text="$store.app.country(code)"></span>
                                <button type="button" class="btn-close btn-close-white" style="min-height:auto" :aria-label="'Entfernen: ' + $store.app.country(code)" @click="removeNationality(code)"></button>
                            </span>
                        </template>
                    </div>
                    <div class="invalid-feedback d-block" x-text="error('nationalities') || error('nationalities.0') || error('nationalities.1')"></div>
                </div>
            </div>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Adresse und Kontakt</h2>
            <div class="row g-3">
                <x-field name="street" label="Straße und Hausnummer" col="col-12 col-lg-6" autocomplete="street-address" />
                <x-field name="zip" label="Postleitzahl" col="col-5 col-sm-4 col-lg-2" inputmode="numeric" autocomplete="postal-code" />
                <x-field name="city" label="Ort" col="col-7 col-sm-8 col-lg-4" autocomplete="address-level2" />
                <x-select name="country" label="Land" options="$store.app.options?.countries ?? []" col="col-12 col-sm-6 col-lg-4" empty="– keine Angabe –" />
                <x-field name="phone" label="Telefon" type="tel" col="col-12 col-sm-6 col-lg-4" autocomplete="tel" help="Auch international, z. B. +49 228 123456" />
                <x-field name="mobile" label="Mobiltelefon" type="tel" col="col-12 col-sm-6 col-lg-4" autocomplete="tel" />
                <x-field name="email" label="E-Mail" type="email" col="col-12 col-lg-4" inputmode="email" autocomplete="email" />
            </div>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Eltern <span class="badge text-bg-info fw-normal" x-show="isMinor">minderjährig</span></h2>
            <div class="alert alert-info py-2" x-show="parentMissing" role="status">Das Mitglied ist unter 18. Bitte möglichst einen Elternteil mit Name oder E-Mail eintragen. Speichern geht auch ohne.</div>
            <div class="row g-3">
                <x-field name="mother_name" label="Name der Mutter" />
                <x-field name="email_mother" label="E-Mail Mutter" type="email" inputmode="email" />
                <x-field name="father_name" label="Name des Vaters" />
                <x-field name="email_father" label="E-Mail Vater" type="email" inputmode="email" />
            </div>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Bankverbindung</h2>
            <div class="row g-3">
                <div class="col-12 col-lg-6">
                    <label for="f-iban" class="form-label">IBAN</label>
                    <input id="f-iban" type="text" class="form-control font-monospace" x-model="m.iban" @change="lookupIban()" autocomplete="off" autocapitalize="characters"
                        :class="{'is-invalid': invalid('iban')}" aria-describedby="e-iban h-iban">
                    <div id="e-iban" class="invalid-feedback" x-text="error('iban')"></div>
                    <div id="h-iban" class="form-text" x-text="bankHint"></div>
                </div>
                <x-field name="bic" label="BIC" col="col-12 col-sm-6 col-lg-3" help="8 oder 11 Zeichen; wird aus der IBAN vorgeschlagen" />
                <x-field name="bank_name" label="Bank" col="col-12 col-sm-6 col-lg-3" />
                <div class="col-12 col-lg-6">
                    <label for="f-account_holder" class="form-label">Kontoinhaber</label>
                    <input id="f-account_holder" type="text" class="form-control" x-model="m.account_holder" @input="holderTouched = true"
                        :class="{'is-invalid': invalid('account_holder')}" aria-describedby="e-account_holder">
                    <div id="e-account_holder" class="invalid-feedback" x-text="error('account_holder')"></div>
                    <div class="form-text">Standard: Name des Mitglieds; bei Kindern zum Beispiel ein Elternteil</div>
                </div>
            </div>
            <template x-if="!id && $store.app.can('mandates.write')">
                <div class="row g-3 mt-1">
                    <div class="col-12"><h3 class="h6 mb-0">SEPA-Lastschriftmandat</h3><div class="form-text">Leer lassen, wenn das Mitglied per Überweisung zahlt.</div></div>
                    <div class="col-12 col-sm-6"><label for="f-mref" class="form-label">Mandatsreferenz</label><input id="f-mref" class="form-control" x-model="mandate.reference"></div>
                    <div class="col-12 col-sm-6"><label for="f-msigned" class="form-label">Unterschrieben am</label><input id="f-msigned" type="date" class="form-control" x-model="mandate.signed_on" :max="today"></div>
                </div>
            </template>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Mitgliedschaft und Beitrag</h2>
            <div class="row g-3">
                <x-field name="entry_date" label="Eintrittsdatum" type="date" col="col-12 col-sm-6 col-lg-3" />
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="f-leave_date" class="form-label">Austrittsdatum</label>
                    <div class="input-group">
                        <input id="f-leave_date" type="date" class="form-control" x-model="m.leave_date" :class="{'is-invalid': invalid('leave_date')}" aria-describedby="e-leave_date">
                        <button type="button" class="btn btn-outline-secondary" @click="setLeaveEndOfYear()" title="31.12. dieses Jahres">31.12.</button>
                    </div>
                    <div id="e-leave_date" class="invalid-feedback d-block" x-text="error('leave_date')"></div>
                    <div class="form-text">Immer ein Monatsende, normalerweise der 31. Dezember</div>
                </div>
                <x-select name="membership_type" label="Mitgliedsart" options="$store.app.options?.membership_types ?? []" col="col-12 col-sm-6 col-lg-3" :empty="false" />
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="f-family" class="form-label">Familie</label>
                    <select id="f-family" class="form-select" x-model="m.family_group_id" :class="{'is-invalid': invalid('family_group_id')}">
                        <option value="">– keine –</option>
                        <template x-for="g in families" :key="g.id"><option :value="String(g.id)" x-text="g.name" :selected="String(g.id) === String(m.family_group_id)"></option></template>
                    </select>
                    <div class="invalid-feedback" x-text="error('family_group_id')"></div>
                    <div class="form-text"><a href="/families">Familien verwalten</a></div>
                </div>
                <x-select name="reduced_reason" label="Ermäßigungsgrund (ab 18)" options="$store.app.options?.reduced_reasons ?? []" col="col-12 col-sm-6 col-lg-3" empty="– keiner –" />
                <x-field name="reduced_valid_until" label="Ermäßigung gültig bis" type="date" col="col-12 col-sm-6 col-lg-3" />
                <div class="col-12 col-sm-6 col-lg-3 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="f-bonn_pass" x-model="m.bonn_pass">
                        <label class="form-check-label" for="f-bonn_pass">Bonn-Ausweis</label>
                    </div>
                </div>
                <x-field name="bonn_pass_valid_until" label="Bonn-Ausweis gültig bis" type="date" col="col-12 col-sm-6 col-lg-3" />
            </div>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Schach</h2>
            <div class="row g-3">
                <x-field name="fide_id" label="FIDE-ID" col="col-12 col-sm-6" inputmode="numeric" help="Bis zu 10 Ziffern" />
                <x-select name="fide_nation" label="FIDE-Föderation" options="$store.app.options?.fide_federations ?? []" col="col-12 col-sm-6" />
            </div>
        </div></section>

        <section class="card mb-3"><div class="card-body">
            <h2 class="h5 card-title">Bemerkungen</h2>
            <x-field name="comments" label="Bemerkungen" type="textarea" col="col-12" help="Beliebig lang, Zeilenumbrüche bleiben erhalten" />
        </div></section>

        <div class="d-grid d-sm-flex gap-2 justify-content-sm-end sticky-bottom bg-body-tertiary py-2">
            <a class="btn btn-outline-secondary" :href="id ? '/members/' + id : '/members'">Abbrechen</a>
            <button class="btn btn-success" :disabled="saving"><span x-show="saving" class="spinner-border spinner-border-sm me-1"></span>Speichern</button>
        </div>
    </form>
</div>
</x-layout>
