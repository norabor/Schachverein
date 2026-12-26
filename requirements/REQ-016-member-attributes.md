# REQ-016: Member attributes

*As a* board member, *I want* every member record to hold one agreed set of attributes, *so that* the register, fee collection and federation reports all work from the same data.

This requirement combines the attribute-related parts of REQ-001 (Add a member), REQ-002 (Edit and archive a member), REQ-004 (Record nationality), REQ-005 (Store bank details) and REQ-006 (Protect bank details). Where they differ, this file is the reference for which fields a member has.

## Attributes

| # | Attribute | Required | Format and validation | Visible to |
| --- | --- | --- | --- | --- |
| 1 | First name | Yes | Text, up to 100 characters | All roles |
| 2 | Last name | Yes | Text, up to 100 characters | All roles |
| 3 | Street | Yes | Street and house number, text | All roles |
| 4 | Zip code | Yes | Text, checked against the country's format where known (for example 5 digits for Germany) | All roles |
| 5 | City | Yes | Text | All roles |
| 6 | Country | Yes | Picked from a country list, default Germany | All roles |
| 7 | Birth date | Yes | Date, not in the future | All roles |
| 8 | Name of mother | Required if the member is under 18 on the day of entry, otherwise optional | Text | All roles |
| 9 | Name of father | Required if the member is under 18 on the day of entry, otherwise optional | Text | All roles |
| 10 | Main phone | Optional | Phone number, international format accepted (for example +49 30 123456) | All roles |
| 11 | Mobile phone | Optional | Phone number, international format accepted | All roles |
| 12 | Main email | Yes | Valid email address | All roles |
| 13 | Email mother | Required if the member is under 18 and no email father is entered, otherwise optional | Valid email address | All roles |
| 14 | Email father | Required if the member is under 18 and no email mother is entered, otherwise optional | Valid email address | All roles |
| 15 | Bank account number (IBAN) | Required if the member pays by direct debit | IBAN, checked for format and checksum | Masked for board members, full for treasurer and administrator |
| 16 | BIC | Required if the IBAN is not German, otherwise optional | 8 or 11 characters, suggested automatically from the IBAN where possible and editable | Treasurer and administrator |
| 17 | Date of entry | Yes | Date | All roles |
| 18 | Date of leave | Optional; set when the member is archived | Date, not before the date of entry | All roles |
| 19 | Member number | Yes | Unique, assigned automatically when the member is added, never reused, read-only afterwards | All roles |
| 20 | Birth name | Optional | Text, up to 100 characters; only needed if different from the last name | All roles |
| 21 | Place of birth | Yes | Text (city or town of birth) | All roles |
| 22 | Nationality | Yes | One or more, each picked from a country list | All roles |
| 23 | Gender | Yes | Picked from a list: female, male, diverse | All roles |
| 24 | FIDE ID | Optional | Number of up to 10 digits, unique across members | All roles |
| 25 | FIDE nation | Required if a FIDE ID is entered | Three-letter FIDE federation code picked from a list (for example GER) | All roles |
| 26 | Bank name | Optional | Text, suggested automatically from the IBAN where possible and editable | Treasurer and administrator |
| 27 | Bank account holder | Required if the member pays by direct debit | Text; defaults to the member's name and can be changed, for example to a parent for a child member | Treasurer and administrator |

## Acceptance criteria

**Adding and editing (from REQ-001, REQ-002)**

- Given the add form, when all required attributes are filled in with valid values, the member is saved.
- Given a required attribute is empty or invalid, the member is not saved and the field is highlighted with a clear message.
- Given a birth date in the future, the member is not saved.
- Given an existing member, when any attribute is changed and saved, the new value is shown.
- Given a new member, a member number is assigned automatically and cannot be edited.

**Nationality and FIDE (from REQ-004)**

- Given the nationality field, values are picked from a country list.
- Given a member with two nationalities, both are saved and shown.
- Given a FIDE ID already used by another member, the member is not saved.
- Given a FIDE ID without a FIDE nation, the member is not saved.

**Minors**

- Given a member under 18, the member is not saved until at least one parent name and at least one of email mother or email father are entered.

**Bank details (from REQ-005, REQ-006)**

- Given an IBAN with a wrong checksum or format, it is rejected with a clear message.
- Given a valid IBAN, the BIC and bank name are suggested automatically where possible and can be edited.
- Given a new member, the bank account holder is filled in with the member's name and can be changed.
- Given a member paying by direct debit without a bank account holder, the member is not saved.
- Given a BIC that is not 8 or 11 characters, it is rejected.
- Given a board member without bank access, the IBAN is shown masked, for example DE89 **** **** 3000, and the BIC, bank name and account holder are hidden.
- Given the treasurer or administrator, the full IBAN, BIC, bank name and account holder are shown.
- Given any view or change of bank details, the user, time and action are logged.
- Given the database, IBANs are stored encrypted.

**Entry and leave (from REQ-002)**

- Given a date of leave earlier than the date of entry, the member is not saved.
- Given a member with a date of leave, they are archived and no longer appear in the active list, but can still be found with the archive filter.

## Assumptions and open questions

- "Big bank" in the attribute list was read as **BIC** (bank identifier code). Please correct this if a different field was meant, such as the bank name.
- The gender options (female, male, diverse) follow German usage and are a proposal.
- The format of the member number (for example plain sequence or year prefix) is still to be decided.
- The age limit of 18 for parent details is an assumption. The club may want a different limit.
- Which attributes are required is a proposal and needs confirming by the board.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 26 Dec 2026
