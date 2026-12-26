# Database design

Tables and what they hold. The source for every member field is
[REQ-016](../requirements/REQ-016-member-attributes.md).

## Officers

**users** (REQ-013)

| Column | Notes |
| --- | --- |
| name, email, password | Laravel defaults; password stored as a hash |
| role | `administrator`, `treasurer` or `board_member` (`App\Enums\Role`) |
| two_factor_secret, two_factor_recovery_codes | encrypted; filled when two-factor sign-in is set up |
| two_factor_confirmed_at | set once two-factor sign-in is confirmed |
| disabled_at | set when an officer steps down; the account can no longer sign in |
| last_login_at | |

The three roles are fixed and their permissions live in code, so there is no
separate roles table. Only the administrator and treasurer see full bank
details.

## Members

**members** (REQ-001 to REQ-004, REQ-016)

| # | Attribute | Column | Type |
| --- | --- | --- | --- |
| 19 | Member number | member_number | string(50), required, unique |
| 1 | First name | first_name | string(100) |
| 2 | Last name | last_name | string(100) |
| 20 | Birth name | birth_name | string(100) |
| 3 | Street | street | string |
| 4 | Zip code | zip_code | string(20) |
| 5 | City | city | string |
| 6 | Country | country | ISO code, default `DE` |
| 7 | Birth date | birth_date | date |
| 21 | Place of birth | place_of_birth | string |
| 23 | Gender | gender | `female`, `male`, `diverse` |
| 8 | Name of mother | mother_name | string |
| 9 | Name of father | father_name | string |
| 10 | Main phone | phone | string(40) |
| 11 | Mobile phone | mobile_phone | string(40) |
| 12 | Main email | email | string |
| 13 | Email mother | mother_email | string |
| 14 | Email father | father_email | string |
| 24 | FIDE ID | fide_id | integer, unique |
| 25 | FIDE nation | fide_nation | 3 letters, e.g. `GER` |
| 17 | Date of entry | entry_date | date |
| 18 | Date of leave | leave_date | date; set means archived |

Also `anonymised_at` (REQ-014), `created_by`, `updated_by` and timestamps.
Indexes on names, birth date, entry date and leave date serve the search and
sort in REQ-003.

Member rows are never deleted. Former members are anonymised instead, which
keeps their member number taken so it is never reused.

**retired_member_numbers** (attribute 19): when a member's number is
changed, the old number is kept here so it is never given to anyone else.
The add form suggests one more than the highest numeric number in either
table.

**member_nationalities** (attribute 22, REQ-004): one row per member and
country code, so a member can have several.

## Bank details

**member_bank_accounts** (attributes 15, 16, 26, 27, REQ-005, REQ-006,
REQ-007): one row per member with `iban`, `bic`, `bank_name`,
`account_holder` and `payment_method` (`direct_debit` or `bank_transfer`).

The four bank values are encrypted with the application key (`APP_KEY`)
before they reach the database. Keep a safe copy of the live `APP_KEY`:
without it the bank details cannot be read again. Board members see the IBAN
masked, for example `DE89 **** **** 3000`.

Bank details sit in their own table so they are only loaded where a page
needs them and the user may see them.

**sepa_mandates** (REQ-007): mandate `reference` (unique, up to 35
characters), `signed_on` and `revoked_on`. A member can have several over
time; the one without `revoked_on` is current.

**banks**: public bank directory (country, bank code, BIC, name) used to
suggest BIC and bank name from an IBAN. Filled with `php artisan
banks:import` from the Bundesbank's bank code file; holds no member data.

## Fees

Amounts are in euro cents. The club has not confirmed its fee categories,
family discount or pro rata rule yet, so the design keeps these flexible.

**fee_years** (REQ-008, REQ-011): one row per year with the `reference_date`
that decides a member's category, a JSON `settings` column for rules such as
the family discount, and `billed_at`, which freezes the year.

**fee_categories** (REQ-008): rate per category and year, with an optional
age range. Copying a year means copying its categories.

**member_fees** (REQ-009 to REQ-011): one fee per member and year with the
`calculated_cents`, a JSON `breakdown` of how it was reached, and an optional
`override_cents` with `override_reason`, `overridden_by` and
`overridden_at`. An overridden fee counts as manual.

## Audit log

**audit_logs** (REQ-006): `user_id`, `action` (for example
`bank_details.viewed`), the record it concerns, the names of changed fields,
IP address and time. Values themselves, such as an IBAN, are never logged.
