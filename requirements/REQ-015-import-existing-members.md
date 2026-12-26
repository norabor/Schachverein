# REQ-015: Import existing members

*As a* administrator, *I want* to import the current member list from a file, *so that* we don't retype every member by hand.

**Acceptance criteria:**

- Given a CSV file with the member fields, members are created from its rows.
- Given a row with invalid data, it is reported and skipped, and the other rows are imported.

**Priority:** Should have · **Status:** Open · **Source:** Meikel, 21 Dec 2026
