# REQ-016: Member attributes

*As a* board member, *I want* every member record to hold one agreed set of attributes, *so that* the register, fee collection and federation reports all work from the same data.

This requirement combines the attribute-related parts of REQ-001 (Add a member), REQ-002 (Edit and archive a member), REQ-004 (Record nationality), REQ-005 (Store bank details) and REQ-006 (Protect bank details). Where they differ, this file is the reference for which fields a member has.

## Attributes

Only the member number is required. Every other attribute is optional, but any value that is entered must pass the format check.

| # | Attribute | Required | Format and validation | Visible to |
| --- | --- | --- | --- | --- |
| 1 | First name | Optional | Text, up to 100 characters | All roles |
| 2 | Last name | Optional | Text, up to 100 characters | All roles |
| 3 | Street | Optional | Street and house number, text | All roles |
| 4 | Zip code | Optional | Text, checked against the country's format where known (for example 5 digits for Germany) | All roles |
| 5 | City | Optional | Text | All roles |
| 6 | Country | Optional | Picked from a country list, default Germany | All roles |
| 7 | Birth date | Optional | Date, not in the future | All roles |
| 8 | Name of mother | Optional | Text | All roles |
| 9 | Name of father | Optional | Text | All roles |
| 10 | Main phone | Optional | Phone number, international format accepted (for example +49 30 123456) | All roles |
| 11 | Mobile phone | Optional | Phone number, international format accepted | All roles |
| 12 | Main email | Optional | Valid email address | All roles |
| 13 | Email mother | Optional | Valid email address | All roles |
| 14 | Email father | Optional | Valid email address | All roles |
| 15 | Bank account number (IBAN) | Optional | IBAN, checked for format and checksum | All roles |
| 16 | BIC | Optional | 8 or 11 characters, suggested automatically from the IBAN where possible and editable | All roles |
| 17 | Date of entry | Optional | Date | All roles |
| 18 | Date of leave | Optional; set when the member is archived | Date, not before the date of entry; always the last day of a month, by default 31 December (REQ-020) | All roles |
| 19 | Member number | Yes | Text string, unique across all members (current and former), never reused; a next free number is suggested automatically when a member is added and can be changed | All roles |
| 20 | Birth name | Optional | Text, up to 100 characters; only needed if different from the last name | All roles |
| 21 | Place of birth | Optional | Text (city or town of birth) | All roles |
| 22 | Nationality | Optional | One or more, each picked from a country list | All roles |
| 23 | Gender | Optional | Picked from a list: female, male, diverse | All roles |
| 24 | FIDE ID | Optional | Number of up to 10 digits, unique across members | All roles |
| 25 | FIDE nation | Optional | Three-letter FIDE federation code picked from a list (for example GER) | All roles |
| 26 | Bank name | Optional | Text, suggested automatically from the IBAN where possible and editable | All roles |
| 27 | Bank account holder | Optional | Text; defaults to the member's name and can be changed, for example to a parent for a child member | All roles |
| 28 | Comments | Optional | Free text of any length, line breaks kept | All roles |

## Acceptance criteria

**Adding and editing (from REQ-001, REQ-002)**

- Given the add form, when a member number is entered and every other value entered is valid, the member is saved, even if all other attributes are empty.
- Given an empty member number, the member is not saved and the field is highlighted with a clear message.
- Given a member number already used by a current or former member, the member is not saved.
- Given an invalid value in any attribute, the member is not saved and the field is highlighted with a clear message.
- Given a birth date in the future, the member is not saved.
- Given an existing member, when any attribute is changed and saved, the new value is shown.

**Comments**

- Given the comments field, text of any length with line breaks can be entered and saved, with no length limit.
- Given a member with comments, the full text is shown on the member's page and can be found by the member table search (REQ-019).

**Nationality and FIDE (from REQ-004)**

- Given the nationality field, values are picked from a country list.
- Given a member with two nationalities, both are saved and shown.
- Given a FIDE ID already used by another member, the member is not saved.

**Minors**

- Given a member under 18, the form shows a hint when no parent name or parent email is entered, but the member can still be saved.

**Bank details (from REQ-005, REQ-006)**

- Given an IBAN with a wrong checksum or format, it is rejected with a clear message.
- Given a valid IBAN, the BIC and bank name are suggested automatically where possible and can be edited.
- Given a new member, the bank account holder is filled in with the member's name and can be changed.
- Given a BIC that is not 8 or 11 characters, it is rejected.
- Given any signed-in user (administrator, board member or treasurer), the full IBAN, BIC, bank name and account holder are shown and can be edited.
- Given any change of bank details, the user, time and action are logged. Viewing them is not logged (changed by Meikel, 30 Dec 2026).
- Given the database, IBANs are stored encrypted.

**Entry and leave (from REQ-002)**

- Given a date of leave earlier than the date of entry, the member is not saved.
- Given a member with a date of leave, they are archived and no longer appear in the active list, but can still be found with the archive filter.

## Decisions

Confirmed by Meikel on 26 Dec 2026:

- "Big bank" in the original attribute list means **BIC** (bank identifier code).
- The member number is a free text string.
- Parent details apply to members under 18.
- Gender options are female, male and diverse.
- All attributes except the member number are optional.
- ~~Full bank details are visible to the treasurer and administrator only; other board members see a masked IBAN.~~ Replaced on 29 Dec 2026, see below.
- Storing children's data and bank details is signed off under GDPR.

Changed by Meikel on 29 Dec 2026:

- Every user role (administrator, board member, treasurer) may see and edit the full bank details. There is no masking.
- Each member has a free-text comments field of any length.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 26 Dec 2026, updated 29 Dec 2026
