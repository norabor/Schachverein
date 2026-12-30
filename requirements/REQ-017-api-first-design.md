# REQ-017: API-first design

*As a* administrator, *I want* every function of the website to be available through a documented API, and the user interface to use only that API, *so that* other tools can work with the club data and the interface never has functions the API lacks.

**Acceptance criteria:**

- Given any function of the website (members, bank details, SEPA mandates, fee rules, fees, exports, imports, accounts and roles), it can be carried out through the API.
- Given the user interface, it reads and changes data only through the same public API, with no separate back door to the database.
- Given the API, it is described in a machine-readable specification (for example OpenAPI) that is published together with the website and kept in step with it.
- Given an API call, the same sign-in, roles and permissions apply as in the interface (REQ-013), so only signed-in users reach any data, including bank details (REQ-006, REQ-016).
- Given an API call that changes bank details, it is logged like the same action in the interface. Reading them is not logged (changed by Meikel, 30 Dec 2026).
- Given invalid input, the API rejects it with a clear error message per field, using the same validation rules as the interface (REQ-016).
- Given a new version of the API that changes existing behaviour, the API is versioned so existing users keep working.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
