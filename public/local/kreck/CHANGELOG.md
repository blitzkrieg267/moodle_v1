# KRECK MicroLearn (local_kreck) Changelog

## 2026112211 / v0.4.1 — AI Assistant: role-aware chat for students and admins

- New capability `local/kreck:usechat` (system context; default: Authenticated user and Manager). It only decides who may
  reach the assistant; what each person can see is decided in code per chat role (`classes/chat/access.php`):
  student (own data), admin/institution (school-wide, capability-checked); teachers and parents are recognised and told
  the assistant is not available for their role yet.
- Uses Moodle's built-in AI subsystem (`core_ai` `generate_text`): one planning call picks lookups from a role-filtered
  allow-list, PHP runs them with the asker's own permissions, a second call writes the answer from that data only.
  Model output is strictly validated (unknown/disallowed tools, unknown arguments and over-limit calls are dropped, with a
  keyword fallback). The model never supplies a user id and never sees data it was not handed.
- Checks core does not enforce server-side: AI provider available, AI usage policy accepted, hourly per-user limit.
- Conversation history is kept in the login session only. An audit event (`chat_answered`) records who, role and which
  lookups ran, never the question or answer.
- New external functions `local_kreck_chat_send` / `local_kreck_chat_clear` (session only, no web service token).
- New settings (off by default): enable, students may ask about fees, messages per hour, turns remembered, data budget,
  extra guidance. First tool: `my_courses`; more lookups follow in the next milestones.
- Note: Moodle's AI usage log stores the full prompt (including the data looked up) and the reply in plain text.
- First PHPUnit tests in the plugin (`tests/chat/`), using a scripted fake AI provider.
- Milestone 2 lookups (students and admins): `find_courses` (catalogue, hidden courses excluded), `course_outline`
  (only activities the user can see; restricted ones by name only; assignment/quiz dates), `my_grades` and admin-only
  `student_grades` (through Moodle's own user grade report, so grade capabilities, group rules and "show grades" are
  enforced by core; hidden grades and hidden activities are dropped; feedback converted to plain text), `due_soon`
  (calendar action events: submitted work drops out) and `upcoming_events` (the user's own calendar sources).
  Course and student names typed by the user or model are resolved in PHP through visibility-filtered APIs; ambiguous
  names return a list instead of a guess. All text passed to the model is stripped of markup and entity-encoded
  look-alikes of the prompt's section tags.
- Milestone 3, KRECK data from the SMS sync: `my_school_record` (own class, attendance, streak, struggle topics),
  `my_fees` (only offered when "students may ask about fees" is on, and re-checked when run), and admin-only
  `student_summary` (same rule as the KRECK summary page: site admin or `local/kreck:viewinstitution`),
  `school_overview` (aggregates only: rates, counts, fee totals; optional single class) and `students_needing_attention`
  (capped, worst-first list for low attendance or overdue/failed fees). Only named fields leave the plugin: guardian
  contact, debit-order mandate reference and attendance notes/sources are never passed to the model.
- Milestone 4, the chat window: a floating **KRECK Assistant** button and drawer on normal pages (not login, print,
  embedded, popup or maintenance pages; not for guests, unserved roles, when chat is off or no AI provider offers text
  generation). Plain-text rendering only (no HTML from the model), Enter to send, Shift+Enter for a new line, Esc closes
  and returns focus, polite live region for new answers, mobile bottom sheet, reduced-motion safe. Uses Moodle's own AI
  usage policy dialog before first use. The conversation survives page changes in the same browser tab and is cleared
  by **New chat** or when the login session ends. First AMD module in the plugin (`amd/build/chat.min.js` built with the
  Moodle Babel/terser settings).
- Fix found while testing in a browser: `due_soon` needs Moodle's calendar library loaded explicitly; without it the
  tool answered "unavailable" on pages that had not loaded it.
- Milestone 5, documentation and privacy: `docs/AI_ASSISTANT.md` (set-up, what each role can ask, how the guardrails
  work, logging, limits, troubleshooting, how to add a lookup or a role). The privacy metadata now declares the AI
  provider as an external location (question, recent turns, looked-up data) and links Moodle's AI subsystem, which
  logs prompts and replies in plain text. Privacy metadata tests added.
- Settings page now opens with an **"Is the AI Assistant ready?"** checklist (switched on, AI provider with Generate
  text, plugin attached to the page footer, permission granted to ordinary users, how you are treated) with a plain
  fix for every red item, because the chat button deliberately stays hidden until all are met.

## 2026112208 / v0.3.1 — Data & Backups: scheduled off-site copies, direct download, optional encryption

- New admin page **Site administration > Plugins > Local plugins > KRECK Data & Backups** (capability
  `local/kreck:managebackups`, not granted to any role by default; site administrators have it implicitly).
- Schedule (manual, every N minutes/hours/days, daily, weekly, monthly, cron) a snapshot of the database
  (`mariadb-dump`/`mysqldump`/`pg_dump`, with a pure-PHP fallback) and moodledata files, send it to a local/NAS/SAN
  mount, an S3-compatible bucket (AWS, Backblaze B2, Wasabi, DigitalOcean, Cloudflare R2, MinIO, ...), SFTP, FTP/FTPS or
  WebDAV, and apply retention (newest N / days / weekly / monthly). Download any kept snapshot or a one-off database dump
  directly. A token-protected pull endpoint lets a NAS or backup tool fetch the latest snapshot.
- Encryption is optional and on by default once a recovery key exists. The key is generated once in the administrator's
  browser (WebCrypto RSA-OAEP); the site stores only the public half. A downloadable Restore Kit decrypts offline.
- Scheduled task `Run due KRECK backups` (every 5 minutes) and ad-hoc task for "Run now" when no CLI is available;
  `local/kreck/cli/backup.php` for manual runs. Destination secrets are stored with Moodle's `\core\encryption`.
- Four new tables (`local_kreck_bkjob`, `_bkdest`, `_bkrun`, `_bkset`); privacy metadata declares the external location.
- Fix: a fresh install of the plugin no longer fails creating the KRECK Parent role (capabilities are registered first).
- The shared library lives in `local/kreck/kreckbackup/` (byte-identical to the one in the KRECK Bridge SMS module).

## 2026112207 — SMS events mirrored 1:1 into the LMS calendar; searchable fields; BWP default

- New web service `local_kreck_sync_events` (needs `local/kreck:manage`): the SMS pushes a batch of
  events and the LMS creates, updates or removes the equivalent calendar events, idempotently
  (stable `uuid = kreck:<source_id>[@c:<course>|@u:<username>]`, `component = local_kreck`, so the
  calendar UI cannot edit or delete them). Audience maps onto Moodle's own model: site events (whole
  school), course events (a class or every class of a year group) and personal events (a named list of
  people, used for teacher-only lessons, parent copies, activities, duty and cover). Supports a dry run,
  adopts events the older timetable export created (same class and time) instead of duplicating them,
  anchors all-day events in the site timezone, skips (and reports) audiences that do not exist yet.
- Seed form, onboarding form and the "Default currency" setting now use searchable `autocomplete`
  fields (users, classes, topics, currencies, import batches). BWP is the default and first in every
  currency list; a blank currency from the SMS is stored as BWP; an unknown currency is rejected.
- Branded KRECK sign-in page is on by default after an upgrade (2026112206).
- Schema: none. Upgrade step only refreshes the web-service descriptions.

## 2026111810 / v0.3.0 — Reverse SMS→LMS link import + SMS/LMS de-brand

- Add "Import SMS links into KRECK LMS" (import_links.php): upload the SMS
  deep-links file exported from the SMS side and store the relative SMS URLs in
  local_kreck_link (direction 'togibbon'). Mirrors the existing LMS→SMS link
  export; idempotent on (entitytype, entitykey, direction) — a re-run updates in
  place and never duplicates, with per-row created/updated/skipped results.
- New engine::import_links() does the idempotent upsert (reuses the same
  matching/dedup logic as onboarding store_links); registered as the
  local_kreck_importlinks admin page with its own capability gate.
- De-brand user-facing text: say "SMS" / "LMS" instead of "Gibbon" / "Moodle"
  across language strings, labels, help and prose. Structural names
  (local_kreck, local_kreck_link, web-service/capability names, config keys,
  moodle_url and other core APIs, GPL headers) are unchanged.
- No schema change; local_kreck_link already exists.

## 2026111800 / v0.2.9 — Welcome-wall diagonal pan fix + trackpad support

- Fix the public welcome course-wall "glass scroll": the pointer/swipe release
  now requires one axis to clearly dominate (1.35x ratio dead-zone), so
  ambiguous ~45-degree diagonal gestures are ignored instead of firing an
  arbitrary single-axis pan.
- Lock out a new pan while one is in flight (early bail on state.animating), so
  a flick can no longer double-fire or stick mid-animation.
- Add a debounced trackpad/wheel path for horizontal two-finger swipes
  (left/right pan) that never traps vertical page scrolling, with the same
  dead-zone and a short cooldown. prefers-reduced-motion continues to be
  respected (no pan when reduced motion is on).

## 2026111503 / v0.2.8 — Bidirectional connection diagnostics

- Show the active LMS database name and table prefix, the local SMS
  webhook destination, and whether the secret setting row is missing, empty,
  or set (secret value remains redacted).
- Retain step-by-step heartbeat diagnostics including request ID, HTTPS
  settings, HTTP/cURL details, timings, response status, and safe message.
- Redact the shared secret and HMAC signature from response and exception text.

## 2026111502 / v0.2.7 — Exact webhook failure explanations

- Map SMS's known 503, 401, 404, and invalid-payload responses to the exact
  missing setting, signature, timestamp, route, or contract issue.
- Removed generic URL/secret advice from the specific 503 authentication
  configuration failure.

## 2026111501 / v0.2.6 — Fix connection-check initialization

- Run the connection configuration and heartbeat checker in the same page
  initialization phase. Previously, the checker could run first, see no config,
  and exit while the page remained at its initial status.

## 2026111500 / v0.2.5 — Heartbeat diagnostics and timeout feedback

- Added visible elapsed-time and waiting status while LMS sends its
  LMS-to-SMS heartbeat, with a browser-side 25-second deadline.
- Report HTTP status, cURL error code/message, and a bounded SMS response
  excerpt on failure; non-JSON LMS errors and internal exceptions now show
  actionable diagnostics instead of leaving a generic checking state.
- Changed the initial display so it does not remain "checking" if JavaScript
  fails to run.

## 2026111403 / v0.2.4 — Bidirectional connection health

- Added a restricted external heartbeat function so SMS can verify its
  authenticated connection to LMS.
- Added a LMS administrator connection-health page that sends a signed,
  read-only heartbeat to SMS and shows the latest result.
- Exposed the last successful SMS heartbeat time in LMS; both pages
  refresh their checks while open.

## 2026111402 / v0.2.3 — Safe merge into existing courses

- Added an explicit manifest policy to merge into LMS courses with exact
  shortname matches instead of blocking the entire sync.
- Merge preserves existing course settings and matching activities, adds
  missing named activities and timetable events, and adds only missing direct
  enrolments. It never deletes existing content.
- Existing activities with matching section, type, and name are left untouched,
  including assignment grades and due dates.
- Merge-created activities, events, and enrolments are tracked for batch
  rollback; strict conflict blocking remains the default.

## 2026111401 / v0.2.2 — School-wide administrator calendar

- Managers and users with institution-wide KRECK access now see calendar events
  from all visible LMS courses on the KRECK landing dashboard and its
  dedicated full calendar page.
- Teacher and learner calendars keep their enrolled-course scope; other users'
  private calendar events are not exposed.

## 2026111400 / v0.2.1 — KRECK page diagnostics

- Added request-scoped error references and structured server-log context to
  all `local_kreck` web pages.
- Uncaught LMS exceptions retain LMS's handler and include the reference
  in developer details; handled onboarding failures display the reference.

## 2026111320 / v0.2.0 — SMS timetable and assignment schedules

- Added source-timezone-aware SMS school-year start/end dates and native
  LMS course calendar events for imported SMS timetable occurrences.
- Added optional SMS assignment plans that provision native LMS
  Assignments with validated opening, due, cutoff and maximum-grade values.
- Kept the weekly course blueprint unchanged when no assignment plans exist.

## 2026111309 / v0.1.9 — SMS sync and change-event inbox

- Added the versioned SMS manifest web service with stable IDs, preflight
  checks, serialized imports, conflict results, and idempotent retry receipts.
- Added LMS course, user, activity, enrolment and grade change notifications
  to a durable, signed webhook outbox with retry backoff.
- Suppressed outbound notifications while importing a SMS-owned snapshot to
  prevent sync loops; existing LMS data is not overwritten on conflict.

## 2026111307 / v0.1.7 — Learner timetable and enrolled courses

- Logged-in learners now see LMS's built-in monthly calendar and upcoming
  event list in the hero, alongside their enrolled courses below.
- Kept the animated public landing page and public course catalog for logged-out
  visitors; learner statistics now reflect only the learner's courses.

## 2026111306 / v0.1.6 — Full-width landing page and contrast

- Made the welcome page's content area use the available viewport width with
  responsive gutters, while leaving other LMS pages unchanged.
- Added high-contrast dropdown colors for light and dark LMS surfaces to
  prevent the Kreck navbar's white link styling from making menu text unreadable.

## 2026111305 / v0.1.5 — Animated course wall

- Replaced the static course grid with a responsive animated glass wall while
  retaining course search, real summaries, course statistics, and site counters.
- Rendered at most six course cards at once and added one-course directional
  navigation with wraparound, timed panning, mouse/touch gestures, and keyboard
  controls.

## 2026111304 / v0.1.4 — Glass course wall

- Replaced the featured cards, quick links, separate counters, pathway, and
  subject explorer with one responsive, searchable glass course wall.
- Shows every published course in a visible category with its real LMS
  summary and live activities, lessons, and discussions counts.
- Moved the site counters into the glass wall and made course, category, and
  activity totals correspond to the displayed cards.
- Added subtle card entrance motion with a reduced-motion preference.

## 2026111303 / v0.1.3 — Course card UX and accessibility

- Made the course description toggle a working, keyboard-accessible control
  separate from the course navigation link.
- Replaced arbitrary course-number badges with course-code initials and removed
  a style collision between course and landing-page statistic tiles.
- Course card counts now omit deleted activities and content in hidden sections;
  empty course descriptions no longer show an irrelevant read-more control.
- Clarified that the cards list published courses rather than promising that
  every course is open for enrolment.

## 2026111301 / v0.1.1 — Landing page UX refresh

- New "Featured courses" section on the public landing page, showing each
  course as a frosted-glass card with its category and a number badge.
- Live course stats on every card: number of activities, lessons and
  discussions, queried in real time from LMS core tables.
- Course description with a "Read more / Read less" toggle so long summaries
  stay compact but expandable.
- "View course" link on each card to the actual LMS course page.
- KRECK theme colours throughout: teal #1e8a74, steel #2f6da3, amber #f2a43c,
  slate #0f2233, with dark-mode overrides.
- Admin controls: show/hide the section and set the number of featured cards
  (default 6, enabled by default).
- Upgrade awareness: this version is recorded during upgrade so admins can see
  what changed (see the settings page).

## 2026111108 / v0.1.0 — Initial release

- KRECK MicroLearn data backbone: student record, attendance, fees, streaks,
  topic-struggle analytics.
- Public landing page with hero, stats, pathway, subject explorer and cookie
  banner.
- Web services for SMS <-> LMS data sync.
- Onboarding, seeding and import/export tools.
