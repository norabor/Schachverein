# REQ-006: Protect bank details

*As a* treasurer, *I want* bank details hidden from anyone without permission, *so that* the club meets GDPR and members can trust it with their data.

**Acceptance criteria:**

- Given a board member without bank access, the IBAN is shown masked, for example DE89 **** **** 3000.
- Given the treasurer or administrator, the full IBAN is shown.
- Given any view or change of bank details, the user, time and action are logged.
- Given the database, IBANs are stored encrypted.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 21 Dec 2026
