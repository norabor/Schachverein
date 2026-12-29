# REQ-022: Address autocomplete from OpenStreetMap

*As a* board member, *I want* street, house number, zip code and city suggested from OpenStreetMap while I type a member's address, *so that* addresses are entered faster and without typing errors.

This applies to the address attributes of REQ-016 (street, zip code, city, country). Like every function, it is available through the API (REQ-017).

**Acceptance criteria:**

- Given the street field, after a few typed characters a list of matching addresses from OpenStreetMap data is suggested, preferring addresses in the selected country and near Bonn.
- Given a picked suggestion, street, house number, zip code, city and country are filled in.
- Given a filled-in address, every field can still be changed by hand.
- Given an address OpenStreetMap does not know, or the address service is unreachable, the address can still be entered and saved by hand.
- Given the address lookup, only the typed address text is sent to the address service, never a member's name or other personal data, and the service is named in the privacy notice.
- Given the address lookup, the OpenStreetMap attribution ("© OpenStreetMap contributors") is shown.

**Technical note:** The public Nominatim server of the OpenStreetMap Foundation forbids autocomplete use in its usage policy. Autocomplete therefore needs an OpenStreetMap-based service that allows it, for example Photon, either a hosted service or one run by the club.

**Open questions**

- Should the club use a hosted service (simpler, possibly with costs or limits) or run its own (no third party, more effort)?

**Priority:** Should have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
