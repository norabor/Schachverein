# REQ-023: Mobile-first design with Bootstrap

*As a* board member, *I want* the website to work well on my phone first, and just as well on a tablet or computer, *so that* I can look up and edit member data wherever I am, for example at the chess evening.

**Acceptance criteria:**

- Given the user interface, it is built with the Bootstrap framework (CSS and JavaScript components, current version 5.3), used through the build tool and served from the club's own server, not from an external CDN.
- Given the layout, it is designed mobile first: it is planned for small screens and widened for tablets and computers with Bootstrap's grid and breakpoints.
- Given a phone 360 px wide, every page and function can be used without zooming or scrolling sideways.
- Given the member table (REQ-019) on a phone, it stays readable, for example by scrolling the table on its own or showing each member as a card, and the filters fold into a panel that can be opened.
- Given forms (REQ-016), fields are stacked on a phone, use matching keyboards (for example for email, phone and dates), and buttons and links are large enough to tap.
- Given navigation, it folds into a menu button on small screens.
- Given the interface, it meets the WCAG 2.1 AA level for contrast and keyboard use.
- Given the interface, it uses only the API (REQ-017); Bootstrap changes only how it looks and behaves.

**Technical note:** The project's starter template currently comes with Tailwind CSS. It is replaced by Bootstrap, so the interface uses only one style framework.

**Priority:** Must have · **Status:** Open · **Source:** Meikel, 29 Dec 2026
