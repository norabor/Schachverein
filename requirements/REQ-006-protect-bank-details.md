# REQ-006: Protect bank details

*As a* treasurer, *I want* bank details hidden from anyone without permission, *so that* the club meets GDPR and members can trust it with their data.

**Acceptance criteria:**

- Given a signed-in user with the role administrator, board member or treasurer, the full bank details are shown and can be edited (changed by Meikel, 29 Dec 2026: no masking for any of these roles).
- Given someone who is not signed in, no bank details are shown.
- Given any change of bank details, the user, time and action are logged. Viewing them is not logged (changed by Meikel, 30 Dec 2026).
- Given the database, IBANs are stored encrypted.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 21 Dec 2026, updated 29 Dec 2026
