import { get, post, patch } from '../api';
import { endOfYear } from '../format';

const EMPTY = {
    member_number: '', first_name: '', last_name: '', birth_name: '', street: '', zip: '', city: '', country: 'DE',
    birth_date: '', place_of_birth: '', nationalities: [], gender: '', mother_name: '', father_name: '', phone: '',
    mobile: '', email: '', email_mother: '', email_father: '', iban: '', bic: '', bank_name: '', account_holder: '',
    entry_date: '', leave_date: '', fide_id: '', fide_nation: '', comments: '', membership_type: 'active',
    reduced_reason: '', reduced_valid_until: '', bonn_pass: false, bonn_pass_valid_until: '', family_group_id: '',
};

/** Add and edit form for all member attributes (REQ-001, REQ-002, REQ-016). */
export default (memberId = null) => ({
    ...window.formErrors(),
    id: memberId,
    m: { ...EMPTY },
    mandate: { reference: '', signed_on: '' },
    families: [],
    newNationality: '',
    holderTouched: false,
    bankHint: '',
    loading: true,
    saving: false,

    async init() {
        await this.$store.app.whenReady();
        this.families = (await get('/family-groups')).data;
        if (this.id) {
            const data = (await get('/members/' + this.id)).data;
            for (const key of Object.keys(EMPTY)) this.m[key] = data[key] ?? EMPTY[key];
            this.m.family_group_id = data.family_group_id ?? '';
            this.holderTouched = true;
        } else {
            this.m.country = this.$store.app.options.default_country;
            this.m.member_number = (await get('/members/next-number')).data.member_number;
        }
        this.loading = false;
    },

    get age() {
        if (!this.m.birth_date) return null;
        const b = new Date(this.m.birth_date);
        const t = new Date();
        let age = t.getFullYear() - b.getFullYear();
        if (t < new Date(t.getFullYear(), b.getMonth(), b.getDate())) age--;
        return age;
    },
    get isMinor() {
        return this.age !== null && this.age < 18;
    },
    get parentMissing() {
        return this.isMinor && !this.m.mother_name && !this.m.father_name && !this.m.email_mother && !this.m.email_father;
    },
    get today() {
        return new Date().toISOString().slice(0, 10);
    },

    nameChanged() {
        // The account holder defaults to the member's name (REQ-016).
        if (!this.holderTouched) this.m.account_holder = [this.m.first_name, this.m.last_name].filter(Boolean).join(' ');
    },
    addNationality() {
        if (this.newNationality && !this.m.nationalities.includes(this.newNationality)) {
            this.m.nationalities = [...this.m.nationalities, this.newNationality];
        }
        this.newNationality = '';
    },
    removeNationality(code) {
        this.m.nationalities = this.m.nationalities.filter((c) => c !== code);
    },
    setLeaveEndOfYear() {
        this.m.leave_date = endOfYear();
    },

    /** Checks the IBAN and suggests BIC and bank name (REQ-005). */
    async lookupIban() {
        delete this.errors.iban;
        this.errors = { ...this.errors };
        this.bankHint = '';
        if (!this.m.iban.trim()) return;
        try {
            const res = (await get('/banks/lookup?iban=' + encodeURIComponent(this.m.iban))).data;
            this.m.iban = res.iban_formatted;
            if (res.found) {
                if (!this.m.bic) this.m.bic = res.bic ?? '';
                if (!this.m.bank_name) this.m.bank_name = res.bank_name ?? '';
                this.bankHint = `Bank erkannt: ${res.bank_name}${res.bic ? ' (' + res.bic + ')' : ''}. Bitte prüfen.`;
            } else {
                this.bankHint = 'IBAN ist gültig. Die Bank ist nicht im Verzeichnis; BIC und Bank bitte selbst eintragen.';
            }
            if (!this.m.account_holder) this.nameChanged();
        } catch (e) {
            this.errors = { ...this.errors, iban: e.errors?.iban ?? [e.message] };
        }
    },

    payload() {
        const data = { ...this.m };
        data.family_group_id = data.family_group_id === '' ? null : Number(data.family_group_id);
        return data;
    },

    async save() {
        this.saving = true;
        this.errors = {};
        try {
            let member;
            if (this.id) {
                member = (await patch('/members/' + this.id, this.payload())).data;
            } else {
                member = (await post('/members', this.payload())).data;
                if (this.mandate.reference || this.mandate.signed_on) {
                    try {
                        await post(`/members/${member.id}/mandates`, this.mandate);
                    } catch (e) {
                        this.$store.toasts.show('Mitglied gespeichert, aber das SEPA-Mandat nicht: ' + (Object.values(e.errors)[0]?.[0] ?? e.message), 'warning');
                        window.location.href = '/members/' + member.id;
                        return;
                    }
                }
            }
            window.location.href = '/members/' + member.id + '?saved=1';
        } catch (e) {
            this.takeErrors(e);
        } finally {
            this.saving = false;
        }
    },
});
