# KRECK AI Assistant

A chat assistant inside Moodle that answers questions from the site's own data, and only shows each person what they
are allowed to see. It is built on Moodle's **built-in AI subsystem** (`core_ai`, `generate_text` action), so it works
with whichever provider the site has configured there (OpenAI, Anthropic, Azure, Gemini, Ollama, Bedrock, DeepSeek...).

Version 0.4.0. Served roles: **students** (their own data) and **administrators / institution staff** (school-wide).
Teachers and parents are recognised and told the assistant is not available for their role yet (see "Adding a role").

## 1. What people can ask

| Lookup | Student | Admin | What it returns |
|---|---|---|---|
| `my_courses` | yes | yes | Courses the user is enrolled in |
| `find_courses` | yes | yes | Course catalogue search (name, summary, teachers); hidden courses excluded |
| `course_outline` | yes | yes | Sections and activities the user can see; restricted ones by name only; assignment/quiz dates |
| `my_grades` | yes | yes | The user's own grades and feedback; hidden grades/activities dropped |
| `due_soon` | yes | yes | The user's own pending work due soon, plus recently overdue |
| `upcoming_events` | yes | yes | The user's own calendar (site, course, personal events) |
| `my_school_record` | yes | - | Own class, attendance rate, streak, struggle topics (from the SMS sync) |
| `my_fees` | only if "students may ask about fees" is on | - | Own fee balance and status |
| `student_grades` | - | yes | Grades and feedback of one named student |
| `student_summary` | - | yes | One student's class, attendance, fees, streak, struggle topics |
| `school_overview` | - | yes | Aggregates only: attendance rate, fee-status counts and totals, optionally one class |
| `students_needing_attention` | - | yes | Capped list: low attendance, overdue or failed fees |

Example questions: "What is due this week?", "How am I doing in Mathematics?", "Which courses can I join?",
"What is on at school next week?" (student); "Show me Bob Bakker's grades", "Who has overdue fees in 8B?",
"What is attendance like across the school?" (admin).

## 2. Set-up (administrator)

1. **Configure an AI provider.** *Site administration > General > AI > AI providers*: add a provider instance, press
   *Enable* beside it, and make sure the **Generate text** action is on. (Core, not KRECK, stores the API key and decides
   which models are used.) The tree also contains an **OpenCode** provider (`ai/provider/opencode`, a separate plugin):
   choose *OpenCode*, paste an OpenCode API key and that is all; see its `README.md`.
2. **Set the provider's system instruction** for Generate text. Moodle's default asks for plain text with no
   markdown. KRECK's prompts already ask for short, plain, friendly answers; the chat window shows simple lists and
   `**bold**` but never HTML. Leave the default or keep your own instruction short.
3. **AI usage policy.** *Site administration > General > AI > AI settings*: users must accept the policy once before
   using any AI feature. The chat window shows Moodle's own policy dialog; the server refuses messages from users who
   have not accepted (core does not enforce this itself).
4. **Turn the assistant on.** *Site administration > Plugins > Local plugins > KRECK*, section **AI Assistant**:
   - *Enable the AI Assistant* (default **off**).
   - *Students may ask about fees* (default off; fee balances are then administrators-only).
   - *Messages per user per hour* (default 30; each message makes up to two provider calls; 0 = no KRECK limit).
   - *Conversation turns remembered* (default 6, max 20).
   - *Data budget per answer* (default 12000 characters sent as looked-up data).
   - *Extra guidance* (optional short text, e.g. the school name).
5. **Capability.** `local/kreck:usechat` is granted to *Authenticated user* and *Manager* by default. Prohibit it
   for a role to remove the assistant for them. The capability only decides who may reach the assistant; what each
   person can see is decided in code (section 3).

The launcher button appears on normal pages only when: the setting is on, the user is logged in (not a guest),
holds the capability, has a served role, and a provider offers text generation. Login, print, embedded, popup and
maintenance pages never get it.

## 3. How the guardrails work

The model is never trusted with access decisions.

1. **Role.** On every message PHP works out the asker's role (`classes/chat/access.php`): *student*, *admin* (site
   administrator or `local/kreck:viewinstitution`), *unserved* (teacher or parent), or *none*. The role is never taken
   from the browser or the model.
2. **Plan.** A first, small AI call sees the question, recent turns and only the lookups **allowed for that role**,
   and returns JSON. PHP then drops unknown or role-disallowed lookups, unknown arguments, duplicates and anything
   beyond three lookups. If the output is unusable, a keyword router takes over.
3. **Retrieve.** PHP runs the lookups with the **asker's own Moodle permissions** (it never impersonates anyone).
   Students' lookups are bound to their own user id; the model cannot supply a user id. Admin lookups that name a
   student resolve the name in PHP and ask for confirmation by listing candidates when it is ambiguous.
   Moodle's own APIs enforce course visibility, restricted activities, hidden grades, group rules and "show grades";
   KRECK additionally drops hidden grades and activities and passes only whitelisted fields.
4. **Answer.** A second AI call writes the reply from the retrieved data only. Prompt sections are separated by tags
   and everything user- or course-supplied is stripped of markup and tag look-alikes, so text planted in course
   content cannot add instructions or widen access.
5. **Never sent to the model:** guardian contact details, debit-order mandate references, attendance notes and
   sources, other students' data (for students), email addresses and phone numbers.

If a student asks about someone else's grades, the lookup is not offered, so the answer is simply "I don't have that
information".

## 4. Privacy and logging

- **No chat tables.** The conversation memory lives in the PHP login session and is discarded at logout; the browser
  keeps the visible transcript in that tab's `sessionStorage` only until the tab closes or **New chat** is pressed.
- **Moodle's AI log keeps everything.** Core stores each request, **including the full prompt (question, history and
  the looked-up data such as grades or fees) and the reply, in plain text**, in `ai_action_generate_text` and shows
  it in the AI usage report. KRECK does not change that (a deliberate choice). Tell users, and restrict who may view
  AI reports and the `ai_*` tables accordingly. Deleting that log is a Moodle core matter.
- **Provider.** Every message and its looked-up data go to the configured provider; the provider's terms and
  retention apply. This is declared in the plugin's privacy metadata (external location + `core_ai` link).
- **Audit event.** `\local_kreck\event\chat_answered` records who asked, their role, which lookups ran and whether it
  succeeded. It never records the question or the answer.

## 5. Limits and cost

- Two provider calls per message (plan + answer), or one for greetings/thanks. No streaming, so a reply appears when
  complete (typically a few seconds with hosted models).
- Message length limit 1000 characters; replies are capped at 4000 characters.
- KRECK's hourly per-user limit sits on top of any provider-instance rate limits configured in core.
- The assistant does not read files, forum posts, submissions' content or quiz questions, and cannot change data.

## 6. Troubleshooting

| Symptom | Check |
|---|---|
| No launcher button | **First open *Site administration > Plugins > Local plugins > KRECK*: the "Is the AI Assistant ready?" box lists what is missing, with the fix.** Typically: setting off; no provider with *Generate text* enabled; role not served (teacher/parent); capability prohibited; guest; page layout excluded; purge caches after install/upgrade |
| "No AI provider is set up" | Add/enable a provider instance and the Generate text action |
| Policy dialog every time | Policy acceptance is stored per user by core; check the AI policy register |
| "could not answer right now" | Provider error or timeout: see *AI usage report* and the web server log; check API key and model |
| "reached the hourly limit" | Raise *Messages per user per hour* or lower use |
| Wrong/empty answers about fees or attendance | Those come from the KRECK SMS sync; check the sync has run |
| Style missing | Purge caches (themes cache `styles.css`) |

## 7. Development

- Code: `classes/chat/` (`access`, `orchestrator`, `planner`, `promptbuilder`, `ai_gateway`, `toolregistry`, `ui`,
  `tools/*`), `classes/external/chat_send.php`, `amd/src/chat.js`, `templates/chat_drawer.mustache`.
- Tests: `tests/chat/` and `tests/privacy/` use a scripted fake `core_ai\manager` (`tests/classes/fake_ai_manager.php`)
  so no provider is needed: `vendor/bin/phpunit --testsuite local_kreck_testsuite`.
- JavaScript: edit `amd/src/chat.js`, then rebuild `amd/build/chat.min.js` with Moodle's usual `grunt amd`.
- Trying it without a paid key: install Ollama or point the Ollama provider at any server that speaks
  `POST /api/generate`; for a local-only fake, Moodle's `curlsecurityblockedhosts` must allow the host (dev only).

### Adding a lookup

Implement `\local_kreck\chat\tool` (name, description, roles, args, keywords, `run()`), add it to
`toolregistry::classes()`. `run()` must authorise using Moodle APIs as `$USER`, return small plain arrays, and never
accept a user id from the model. Add an isolation test (user A cannot see user B's data).

### Adding a role (teacher, parent)

1. Add a role constant and resolution rule in `access.php` (teacher: teaching assignments in courses, separate-group
   rules via `moodle/site:accessallgroups`; parent: `local_kreck_parentlink` children, `viewchild` in the child's user
   context).
2. Add the role to `roles()` of the existing lookups it should use, and write new lookups where needed.
3. Mark it served in `access::is_served()`, extend the welcome text, add isolation tests.
No orchestrator change is needed.

## 8. Known limitations (v0.4.0)

- Verified with a scripted fake provider and PHPUnit; quality, latency and cost with a real model are not yet
  measured. Smaller/local models may need the planner prompt tuned.
- English only. No voice, no file upload, no streaming.
- Teacher and parent roles are not served yet.
