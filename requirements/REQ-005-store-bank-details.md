# REQ-005: Store bank details

*As a* treasurer, *I want* to store each member's IBAN and bank name, *so that* fees can be collected from the right account.

**Acceptance criteria:**

- Given an IBAN with a wrong checksum or format, it is rejected with a clear message.
- Given a valid IBAN, the bank name is suggested automatically where possible and can be edited.
- Given a child member, an account holder different from the member can be entered.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 21 Dec 2026
