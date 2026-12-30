# REQ-018: JSON export and import of all tables

*As a* administrator, *I want* to export and import every table of the database as JSON, *so that* I can back up, move and bulk-edit the club data without a database tool.

This extends REQ-012 (Export fee list) and REQ-015 (Import existing members) to all tables. Like every function, it is available through the API (REQ-017).

**Acceptance criteria:**

**Export**

- Given any table with tabular data (for example members, SEPA mandates, fee rules, fees and fee history, accounts and roles), it can be downloaded as a JSON file.
- Given the export, all tables can also be downloaded together in one JSON file.
- Given the JSON file, it holds the table name, a format version and the export date, and one entry per row with all fields.
- Given an export, it includes the full bank details, since every user role may see them (REQ-006).
- Given the accounts table, passwords and two-factor secrets are never exported (confirmed by Meikel, 29 Dec 2026).
- Given an export, it is not logged (changed by Meikel, 30 Dec 2026).

**Import**

- Given a JSON file in the export format, its rows can be imported into the matching table.
- Given an import, a preview first shows how many rows will be added, changed and rejected, and nothing is saved until the user confirms.
- Given a row whose key (for example the member number) already exists, the user chooses whether it updates the existing row or is skipped.
- Given a row with invalid data, it is reported with the reason and skipped, and the other rows are imported, using the same validation as the interface (REQ-016).
- Given a file with a format version or table name that does not match, the import is refused with a clear message.
- Given an import, only the administrator can run it (confirmed by Meikel, 29 Dec 2026), and the user, time and result are logged.

**Priority:** Should have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
