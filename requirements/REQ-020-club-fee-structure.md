# REQ-020: Club fee structure

*As a* treasurer, *I want* the club's current fee structure set up as the starting fee rules, *so that* the yearly fees are calculated exactly as the members' meeting decided.

Source: the club's membership page (vdsf-bonn.de/mitgliedschaft), fees as decided by the members' meeting of 20 Jan 2012. These values are the first set of rules for REQ-008 (Configure fee rules) and REQ-009 (Calculate yearly fee). They stay editable as settings.

## Fee categories

| Category | Who belongs to it | Yearly fee | Monthly fee |
| --- | --- | --- | --- |
| Adult | Adults (seniors) not in another category | 72.00 € | 6.00 € |
| Reduced | Pupils from 18, students, trainees from 18, military or civilian service, second members (main membership in another club) | 50.00 € | 4.16 € (50.00 / 12, rounded down on the page) |
| Youth | Pupils aged 13 to 17 on 1 January | 42.00 € | 3.50 € |
| Child | Up to 12 years | 33.60 € | 2.80 € |
| Passive | Passive members | 48.00 € | 4.00 € |
| Supporting | Supporting members, with no participation at all | 37.00 € | about 3.08 € |

## Discounts

- **Bonn-Ausweis:** a holder of the Bonn-Ausweis (Bonn's social pass) pays three monthly fees less per year.
- **Family:** as soon as two members of a family belong to the club, every family member pays one monthly fee less, the first one included. With three or more family members, every family member pays two monthly fees less.
- **Combined:** the Bonn-Ausweis and family discounts can both apply to the same member.

## New member data needed

These add to the attributes in REQ-016:

| Attribute | Format | Used for |
| --- | --- | --- |
| Membership type | Picked from a list: active, passive, supporting; default active | Passive and Supporting categories |
| Reduced-fee reason | Optional, picked from a list: pupil, student, trainee, service, second member; with a "valid until" date | Reduced category |
| Bonn-Ausweis | Yes or no, with a "valid until" date | Bonn-Ausweis discount |
| Family | Link to other members of the same family (a family group) | Family discount |

## Acceptance criteria

- Given a new installation, the six categories, the yearly fees and both discounts above are set up as the fee rules, and can be changed later as settings (REQ-008).
- Given an active member aged up to 12 on the reference date, the Child fee of 33.60 € applies.
- Given an active member aged 13 to 17 on the reference date, the Youth fee of 42.00 € applies.
- Given an active member aged 18 or older with a valid reduced-fee reason, the Reduced fee of 50.00 € applies.
- Given an active member aged 18 or older without a reduced-fee reason, the Adult fee of 72.00 € applies.
- Given a passive or supporting member, the Passive (48.00 €) or Supporting (37.00 €) fee applies whatever their age.
- Given a member with a valid Bonn-Ausweis, three monthly fees of their category are taken off, for example an adult pays 72.00 € − 3 × 6.00 € = 54.00 €.
- Given a reduced-fee reason or Bonn-Ausweis whose "valid until" date has passed on the reference date, it is not applied and the treasurer is shown a hint to ask for new proof.
- Given a family group with two current members, both pay one monthly fee less.
- Given a family group with three or more current members, each of them pays two monthly fees less.
- Given a family group that drops to one current member, that member pays the full fee again from the next fee year.
- Given a family discount, the breakdown shows it (REQ-009).
- Given an adult with a valid Bonn-Ausweis in a family of two, both discounts apply: 72.00 € − 3 × 6.00 € − 1 × 6.00 € = 48.00 €.
- Given the reference date, a member's age and category are decided on 1 January of the fee year.
- Given a member who joins during the year, the fee starts on the first of the month after the date of entry: one monthly fee for each remaining month, for example joining on 15 Mar means 9 monthly fees (Apr to Dec).
- Given a member who leaves, the date of leave is 31 December of the year by default.
- Given a board decision, the date of leave can be set to another month end, and the fee is charged up to and including that month, for example leaving on 30 Jun means 6 monthly fees (Jan to Jun).
- Given a date of leave that is not the last day of a month, it is not saved.
- Given a new member, no admission fee is charged.
- Given a fee, it is calculated from the monthly fee × 12 and rounded to whole cents, so the yearly amounts above are met exactly.

## Decisions

Confirmed by Meikel on 29 Dec 2026:

- The fees above are current.
- Family discount: as soon as a second family member joins, both pay one monthly fee less; from three family members on, every member pays two monthly fees less (corrected on 29 Dec 2026).
- Bonn-Ausweis and family discounts can be combined.
- The reference date for age is 1 January of the fee year.
- No admission fee.
- When only one family member is left, they pay the full fee again from the next fee year.
- A pupil who is 18 on 1 January pays the Reduced fee; Youth covers ages 13 to 17.
- Leaving: the date of leave is normally 31 December; the board can set another month end, and the fee is charged up to that month.
- Joining: the fee is charged from the first of the next month.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 29 Dec 2026 (club membership page and answers)
