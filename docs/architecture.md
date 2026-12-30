# Architecture and decisions

This is a fresh implementation built only from the requirements. It does not
reuse the earlier code.

## Layers

| Layer | Where | What it does |
| --- | --- | --- |
| API v1 | `routes/api.php`, `app/Http/Controllers/Api/V1` | Every function (REQ-017). Same roles for session and token. |
| API description | `resources/openapi/v1.php`, served at `/api/v1/openapi.json` | OpenAPI 3.1. `tests/Feature/OpenApiTest.php` fails if a route and the description drift apart. |
| Rules | `app/Services` | Member checks (`MemberRules`), search and filters (`MemberQuery`), fees (`FeeCalculator`, `FeeService`), mandates, import and export (`Exchange`). |
| Interface | `resources/views/pages`, `resources/js/pages` | Blade pages without data; Alpine.js components load and change data only through the API. |

## Roles (REQ-013)

Kept in one place, `app/Support/Permissions.php`.

| Ability | Administrator | Treasurer | Board member |
| --- | --- | --- | --- |
| View and edit members, bank details, families | yes | yes | yes |
| SEPA mandates, fee rules, calculate and bill fees, payments | yes | yes | view only |
| Downloads and exports (member list, fee list, JSON) | yes | yes | yes |
| Imports (CSV, JSON), delete or anonymise members, GDPR data export | yes | no | no |
| Accounts and roles, audit log | yes | no | no |

This split follows the user stories (treasurer for money, administrator for
accounts, imports and deletion) and the decisions of 29 Dec 2026 (every role
sees and edits full bank details, every role may export). Confirmed by Meikel
on 29 Dec 2026.

## Fees (REQ-008, REQ-009, REQ-020, REQ-021)

- Each fee year has its own rules: yearly fee per category, discount months
  (Bonn-Ausweis 3, family of two 1, family of three or more 2) and age limits
  (child up to 12, youth up to 17 on 1 January). A new year copies the latest
  earlier year (or a year the treasurer picks); the first year starts with the
  club's published fees.
- The rules of each year are kept on a page of their own, `/fee-rules/{year}`
  (menu "Beitragsregeln"), with a year switcher and the previous year's fees
  shown beside each category. The yearly fees page `/fees/{year}` only shows a
  summary of the rules and links there.
- Fee = yearly fee × (charged months − discount months) / 12, rounded to whole
  cents once at the end, so twelve months meet 72.00, 50.00, 33.60 € exactly.
- Charged months start on the first of the month after the date of entry and
  run up to and including the month of the date of leave.
- Family size counts the members of the family group who belong to the club at
  some time in that fee year, so a family that drops to one member pays the full
  fee from the next fee year.
- Year status: in preparation (calculate, override, change rules), billed (fees
  and rules frozen; payments and hand-made open fees still allowed), closed.

## Assumptions

Points 1 and 2 and the role table were confirmed by Meikel on 29 Dec 2026;
the others are still open.

1. **Joining on the first of a month:** the fee starts that same month (joining
   on 1 April charges April to December). Joining on any other day starts the
   next month, as REQ-020 says.
2. **Archived:** a member counts as archived once the date of leave has passed.
   A member with a future date of leave (notice given for 31 December) stays in
   the active list until then and is marked "Austritt zum …".
3. **Discounts for part-year members:** discount months are taken off the
   charged months, never below 0 €.
4. **Missing birth date:** the member is charged as an adult (or reduced, with a
   reason) and the treasurer sees a hint.
5. **Retention period:** 10 years after the date of leave (`CLUB_RETENTION_YEARS`).
6. **Bank directory:** `database/data/banks.csv` holds only a few banks around
   Bonn. Load the full Bundesbank list with `php artisan banks:import <file>`
   (file "Bankleitzahlen" from bundesbank.de, text or CSV).
7. **Imported accounts** are created disabled with a random password; the
   administrator sets a password and enables them.
8. **The audit log** can be exported but never imported.

## Logging (REQ-006, REQ-012, REQ-018, REQ-021)

`audit_logs` records sign-ins, every view of bank details (member page, table
with bank columns, downloads, fee list, JSON export), every change, every
export and import, hand-made fees, overrides and payments.
