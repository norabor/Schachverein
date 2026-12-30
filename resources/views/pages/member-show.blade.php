<x-layout title="Mitglied" active="members">
<div x-data="memberShow({{ (int) $id }})">
    <nav aria-label="Brotkrumen"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="/members">Mitglieder</a></li><li class="breadcrumb-item active" aria-current="page" x-text="m?.member_number"></li></ol></nav>
    <template x-if="m">
    <div>
        <div class="d-flex flex-wrap align-items-start gap-2 mb-3">
            <div class="me-auto">
                <h1 class="h3 mb-0" x-text="[m.first_name, m.last_name].filter(Boolean).join(' ') || '(ohne Namen)'"></h1>
                <div class="text-body-secondary">Nr. <span x-text="m.member_number"></span>
                    <span class="badge ms-1" :class="m.status === 'archived' ? 'text-bg-secondary' : 'text-bg-success'" x-text="m.status === 'archived' ? 'archiviert' : 'aktiv'"></span>
                    <span class="badge text-bg-warning" x-show="m.leave_date && m.status === 'active'">Austritt zum <span x-text="fmt.date(m.leave_date)"></span></span>
                    <span class="badge text-bg-dark" x-show="m.anonymised_at">anonymisiert</span>
                </div>
            </div>
            <a class="btn btn-primary" :href="'/members/' + id + '/edit'" x-show="$store.app.can('members.write') && !m.anonymised_at"><i class="bi bi-pencil me-1" aria-hidden="true"></i>Bearbeiten</a>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Weitere Aktionen</button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li x-show="$store.app.can('members.write') && !m.leave_date"><button class="dropdown-item" type="button" @click="modal('archiveModal')">Austritt eintragen / archivieren</button></li>
                    <li x-show="$store.app.can('members.write') && m.leave_date && !m.anonymised_at"><button class="dropdown-item" type="button" @click="restore()">Austritt aufheben</button></li>
                    <li x-show="$store.app.can('fees.write')"><button class="dropdown-item" type="button" @click="modal('manualFeeModal')">Offenen Beitrag von Hand anlegen</button></li>
                    <li x-show="$store.app.can('members.data-export')"><button class="dropdown-item" type="button" @click="exportData()">Alle Daten exportieren (DSGVO)</button></li>
                    <li x-show="$store.app.can('members.delete')"><hr class="dropdown-divider"></li>
                    <li x-show="$store.app.can('members.delete') && !m.anonymised_at"><button class="dropdown-item text-danger" type="button" @click="anonymise()">Anonymisieren</button></li>
                    <li x-show="$store.app.can('members.delete')"><button class="dropdown-item text-danger" type="button" @click="destroy()">Endgültig löschen</button></li>
                </ul>
            </div>
        </div>

        <template x-for="h in m.hints" :key="h"><div class="alert alert-info py-2" x-text="h"></div></template>

        <div class="row g-3">
            <div class="col-12 col-lg-6 vstack gap-3">
                <section class="card"><div class="card-body">
                    <h2 class="h5">Person und Kontakt</h2>
                    <dl class="row mb-0">
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Geburtsdatum</dt><dd class="col-7 col-sm-8"><span x-text="fmt.date(m.birth_date) || '–'"></span> <span class="text-body-secondary" x-show="m.age !== null" x-text="'(' + m.age + ' Jahre)'"></span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Geburtsort</dt><dd class="col-7 col-sm-8" x-text="m.place_of_birth || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary" x-show="m.birth_name">Geburtsname</dt><dd class="col-7 col-sm-8" x-show="m.birth_name" x-text="m.birth_name"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Geschlecht</dt><dd class="col-7 col-sm-8" x-text="$store.app.label('genders', m.gender) || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Staatsangeh.</dt><dd class="col-7 col-sm-8" x-text="m.nationalities.map(c => $store.app.country(c)).join(', ') || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Adresse</dt><dd class="col-7 col-sm-8"><span x-text="m.street"></span><br x-show="m.street"><span x-text="[m.zip, m.city].filter(Boolean).join(' ')"></span><br x-show="m.country && m.country !== 'DE'"><span x-show="m.country && m.country !== 'DE'" x-text="$store.app.country(m.country)"></span><span x-show="!m.street && !m.city">–</span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Telefon</dt><dd class="col-7 col-sm-8"><a :href="'tel:' + m.phone" x-text="m.phone" x-show="m.phone"></a><span x-show="!m.phone">–</span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Mobil</dt><dd class="col-7 col-sm-8"><a :href="'tel:' + m.mobile" x-text="m.mobile" x-show="m.mobile"></a><span x-show="!m.mobile">–</span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">E-Mail</dt><dd class="col-7 col-sm-8 text-break"><a :href="'mailto:' + m.email" x-text="m.email" x-show="m.email"></a><span x-show="!m.email">–</span></dd>
                        <template x-if="m.mother_name || m.email_mother"><dt class="col-5 col-sm-4 fw-normal text-body-secondary">Mutter</dt></template>
                        <template x-if="m.mother_name || m.email_mother"><dd class="col-7 col-sm-8 text-break"><span x-text="m.mother_name"></span> <a :href="'mailto:' + m.email_mother" x-text="m.email_mother"></a></dd></template>
                        <template x-if="m.father_name || m.email_father"><dt class="col-5 col-sm-4 fw-normal text-body-secondary">Vater</dt></template>
                        <template x-if="m.father_name || m.email_father"><dd class="col-7 col-sm-8 text-break"><span x-text="m.father_name"></span> <a :href="'mailto:' + m.email_father" x-text="m.email_father"></a></dd></template>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">FIDE</dt><dd class="col-7 col-sm-8"><span x-text="m.fide_id || '–'"></span> <span class="text-body-secondary" x-text="m.fide_nation ?? ''"></span></dd>
                    </dl>
                </div></section>

                <section class="card" x-show="m.comments"><div class="card-body">
                    <h2 class="h5">Bemerkungen</h2>
                    <p class="pre-line mb-0" x-text="m.comments"></p>
                </div></section>

                <section class="card"><div class="card-body">
                    <h2 class="h5">Mitgliedschaft</h2>
                    <dl class="row mb-0">
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Eintritt</dt><dd class="col-7 col-sm-8" x-text="fmt.date(m.entry_date) || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Austritt</dt><dd class="col-7 col-sm-8" x-text="fmt.date(m.leave_date) || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Mitgliedsart</dt><dd class="col-7 col-sm-8" x-text="$store.app.label('membership_types', m.membership_type)"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Ermäßigung</dt><dd class="col-7 col-sm-8"><span x-text="$store.app.label('reduced_reasons', m.reduced_reason) || '–'"></span> <span class="text-body-secondary" x-show="m.reduced_valid_until" x-text="'bis ' + fmt.date(m.reduced_valid_until)"></span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Bonn-Ausweis</dt><dd class="col-7 col-sm-8"><span x-text="m.bonn_pass ? 'ja' : 'nein'"></span> <span class="text-body-secondary" x-show="m.bonn_pass && m.bonn_pass_valid_until" x-text="'bis ' + fmt.date(m.bonn_pass_valid_until)"></span></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Familie</dt><dd class="col-7 col-sm-8" x-text="m.family_group || '–'"></dd>
                    </dl>
                </div></section>
            </div>

            <div class="col-12 col-lg-6 vstack gap-3">
                <section class="card"><div class="card-body">
                    <h2 class="h5">Bankverbindung und Zahlungsweise</h2>
                    <dl class="row mb-2">
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">IBAN</dt><dd class="col-7 col-sm-8 font-monospace text-break" x-text="fmt.iban(m.iban) || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">BIC</dt><dd class="col-7 col-sm-8 font-monospace" x-text="m.bic || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Bank</dt><dd class="col-7 col-sm-8" x-text="m.bank_name || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Kontoinhaber</dt><dd class="col-7 col-sm-8" x-text="m.account_holder || '–'"></dd>
                        <dt class="col-5 col-sm-4 fw-normal text-body-secondary">Zahlungsweise</dt><dd class="col-7 col-sm-8" x-text="m.payment_method === 'sepa' ? 'SEPA-Lastschrift' : 'Überweisung'"></dd>
                    </dl>
                    <h3 class="h6">SEPA-Mandate</h3>
                    <ul class="list-group mb-2">
                        <template x-for="md in mandates" :key="md.id">
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div><span class="font-monospace" x-text="md.reference"></span> <span class="small text-body-secondary">unterschrieben <span x-text="fmt.date(md.signed_on)"></span></span>
                                    <span class="badge" :class="md.active ? 'text-bg-success' : 'text-bg-secondary'" x-text="md.active ? 'aktiv' : 'widerrufen ' + fmt.date(md.revoked_on)"></span></div>
                                <button type="button" class="btn btn-sm btn-outline-danger" x-show="md.active && $store.app.can('mandates.write')" @click="revokeMandate(md)">Widerrufen</button>
                            </li>
                        </template>
                        <li class="list-group-item text-body-secondary" x-show="!mandates.length">Kein Mandat: das Mitglied zahlt per Überweisung.</li>
                    </ul>
                    <button type="button" class="btn btn-sm btn-outline-primary" x-show="$store.app.can('mandates.write') && !m.anonymised_at" @click="errors = {}; modal('mandateModal')"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Mandat erfassen</button>
                </div></section>

                <section class="card"><div class="card-body">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <h2 class="h5">Beiträge und Zahlungen</h2>
                        <div :class="openTotal > 0 ? 'text-danger' : 'text-success'">offen gesamt <strong x-text="fmt.money(openTotal)"></strong></div>
                    </div>
                    <div class="vstack gap-2">
                        <template x-for="fee in fees" :key="fee.id">
                            <div class="border rounded p-2" x-data="{ statusBadge(s) { return {open:'text-bg-warning',partial:'text-bg-info',paid:'text-bg-success'}[s]; } }">
                                @include('partials.fee-card')
                            </div>
                        </template>
                        <p class="text-body-secondary mb-0" x-show="!fees.length">Noch keine Beiträge.</p>
                    </div>
                </div></section>

                <section class="card"><div class="card-body">
                    <h2 class="h5">Änderungsprotokoll</h2>
                    <button type="button" class="btn btn-sm btn-outline-secondary" x-show="!history.length" @click="loadHistory()">Anzeigen</button>
                    <ul class="list-unstyled small mb-0">
                        <template x-for="h in history" :key="h.id"><li class="border-bottom py-1"><span x-text="fmt.dateTime(h.created_at)"></span> · <span x-text="h.user ?? 'System'"></span> · <code x-text="h.action"></code> <span class="text-body-secondary" x-text="h.details?.fields ? h.details.fields.join(', ') : ''"></span></li></template>
                    </ul>
                </div></section>
            </div>
        </div>
    </div>
    </template>

    <x-modal id="archiveModal" title="Austritt eintragen" submit="archive()">
        <p>Das Austrittsdatum ist immer ein Monatsende, normalerweise der 31. Dezember. Der Beitrag läuft bis einschließlich zu diesem Monat.</p>
        <x-field name="leave_date" label="Austrittsdatum" type="date" model="leaveDate" col="col-12" />
    </x-modal>
    <x-modal id="mandateModal" title="SEPA-Mandat erfassen" submit="addMandate()">
        <p class="small text-body-secondary">Ein neues Mandat ersetzt ein noch aktives.</p>
        <div class="row g-3">
            <x-field name="reference" label="Mandatsreferenz" model="mandateForm.reference" col="col-12" />
            <x-field name="signed_on" label="Unterschrieben am" type="date" model="mandateForm.signed_on" col="col-12" />
        </div>
    </x-modal>
    <x-modal id="manualFeeModal" title="Offenen Beitrag von Hand anlegen" submit="addManualFee()">
        <p class="small text-body-secondary">Zum Beispiel für Rückstände aus der Zeit vor diesem System. Geht auch in abgerechneten Jahren. Der Beitrag wird als manuell markiert.</p>
        <div class="row g-3">
            <div class="col-12">
                <label for="mf-year" class="form-label">Jahr</label>
                <select id="mf-year" class="form-select" x-model="manualForm.year" :class="{'is-invalid': invalid('year')}">
                    <option value="">Jahr wählen …</option>
                    <template x-for="y in years" :key="y.year"><option :value="y.year" x-text="y.year"></option></template>
                </select>
                <div class="invalid-feedback" x-text="error('year')"></div>
                <div class="form-text">Fehlt das Jahr, legen Sie es unter <a href="/fees">Beiträge</a> an.</div>
            </div>
            <x-field name="amount_cents" label="Betrag (€)" model="manualForm.amount" col="col-12" inputmode="decimal" />
            <x-field name="reason" label="Begründung (Pflicht)" type="textarea" model="manualForm.reason" col="col-12" />
        </div>
    </x-modal>
    @include('partials.fee-modals')
</div>
</x-layout>
