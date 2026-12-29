# REQ-021: Yearly fees and payments

*As a* treasurer, *I want* each member's fees recorded and billed separately for every year, with the payments stored, *so that* I always know which fees are paid and which are still open, including from earlier years.

This extends REQ-009 (Calculate yearly fee) and REQ-011 (Keep fee history). Like every function, it is available through the API (REQ-017).

**Acceptance criteria:**

**Fee per year**

- Given a member, there is one fee record for each fee year, holding the year, the amount, how it was reached (REQ-009) and the status open, partly paid or paid.
- Given a fee year, its fees are calculated, billed and closed separately from every other year.

**Payments**

- Given a fee record, one or more payments can be recorded, each with date, amount and method (for example SEPA direct debit, bank transfer, cash) and an optional note.
- Given the payments of a fee record, the open amount is the fee minus all payments, and the status changes to paid once nothing is open.
- Given a member, all fees and payments of every year are stored and shown, with the total still open.

**Open fees from earlier years**

- Given a past year, a user can create an open, unpaid fee for a member by hand and save it, even if that year is already billed (REQ-011), for example to record arrears from before the system was used.
- Given a fee created by hand, the amount and a written reason are required, and it is marked as manual like an override (REQ-010).
- Given a fee created by hand, the user and time are logged.
- Given the member table (REQ-019), it can be filtered by members with open fees, for one year or for all years.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
