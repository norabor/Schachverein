# REQ-019: Member table with filters, search and downloads

*As a* board member, *I want* the member table to offer many filters, a search and downloads as CSV, JSON and Excel, *so that* I can find any group of members and work with the list outside the website.

This extends REQ-003 (Search and list members). Like every function, it is available through the API (REQ-017).

**Acceptance criteria:**

**Search**

- Given a search text, members are listed whose name, birth name, member number, email, phone, city, FIDE ID or comments contains it, ignoring upper and lower case.
- Given a search text, results update while typing.

**Filters**

- Given the table, it can be filtered by every attribute of REQ-016 that the user may see: text fields by "contains" or "is empty", dates and numbers by range, list fields (country, nationality, gender, FIDE nation) by one or more values.
- Given the table, ready-made filters are offered for active or archived members, members under 18, members who joined or left in a given year, members without email, and members without a SEPA mandate.
- Given several filters, they combine so that only members matching all of them are shown, and each can be removed on its own or all at once.
- Given active filters, they stay in the page address so a filtered list can be bookmarked or shared with another officer.

**Table**

- Given the table, it can be sorted by any visible column, ascending or descending.
- Given the table, the user can choose which columns are shown.
- Given the table, it shows the number of matching members and is split into pages with a choosable page size.

**Downloads**

- Given the table, the shown list can be downloaded as CSV, JSON or Excel (.xlsx).
- Given a download, it holds exactly the members that match the current search and filters, with the visible columns in the shown order and sorting.
- Given a CSV download, it uses UTF-8 so umlauts open correctly in Excel.
- Given a download that contains bank details, they are shown in full, as in the table (REQ-006). Downloads are not logged (changed by Meikel, 30 Dec 2026).

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
