# REQ-009: Calculate yearly fee

*As a* treasurer, *I want* each member's yearly fee calculated automatically, *so that* I don't have to work it out by hand.

**Acceptance criteria:**

- Given a member and the year's rules, the fee is calculated from their category on the reference date.
- Given two members in one family, both pay one monthly fee less; given three or more, each pays two monthly fees less (REQ-020).
- Given a member with a valid Bonn-Ausweis, three monthly fees are taken off (REQ-020).
- Given a member joining mid-year, one monthly fee is charged for each month from the first of the next month to December (REQ-020).
- Given a member leaving, the fee is charged up to the month of the date of leave, which is 31 December unless the board set another month end (REQ-020).
- Given any calculated fee, a line-by-line breakdown shows how it was reached.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 21 Dec 2026
