# Slice 4: Sleep web page (the thin entry point)

Goal: Tom can actually use Sleep from a browser, all the way from a button press to a row in PostgreSQL. This is the first true vertical slice. Read `docs/conventions.md` and `docs/contexts/sleep.md` first.

**Depends on slice 2 (PostgreSQL persistence).** With only the in-memory repository, every request would start with an empty store. Build slice 2 first. Slice 3 (events) is not required, but it should not break anything either.

## Where the UI lives

The web layer is the outside edge of the app. It sits **on top of** the contexts and talks to them only through their commands and queries. The Sleep context must never know a web page exists, and nothing under `src/Sleep/` may import from `src/UI/` (an architecture test checks it).

- Controllers: `src/UI/Web/Sleep/` (namespace `App\UI\Web\Sleep`).
- Twig page templates: `templates/sleep/`.
- Twig components: classes in `src/UI/Web/Twig/Component/`, templates in `templates/components/`.
- Stimulus controllers: `assets/controllers/`.
- Controllers are thin: read the request, build a command, call the handler, redirect or render. **No business rule in a controller or template.** Rules stay in the aggregate and the handlers.

## Tech decisions (made)

- **Twig plus Twig Components.** Used for small reusable pieces: a sleep row (`SleepCard`) and the wake-up prompt (`WakeUpPrompt`).
- **Stimulus**, only for tiny browser behaviour. One controller, a "set to now" button that fills a `datetime-local` input with the current time.
- **Turbo (Drive and one Turbo Frame).** Wrap the main sleep panel in a frame so submitting a form refreshes just that part.
- **No Live Components in this slice.** Nothing here needs to re-render on its own while Tom types. Add them later only if something clearly does.
- Plain HTML forms, no Symfony Form component. Every POST carries a **CSRF token** (`symfony/security-csrf`) and the controller checks it.
- Pattern for every POST: validate, call the handler, then **redirect** (Post/Redirect/Get). Show success or error messages as flash messages.
- **No login in this slice, so the app must only listen on localhost.** Change the port mapping in `compose.yaml` to `127.0.0.1:8000:8000`. Mention this in the README. Authentication is a later decision.
- **Time zone is a setting**, not hard-coded: a parameter `app.timezone`, default `Asia/Seoul`. Times typed into forms are read in that zone and shown in that zone. The domain still just gets a `DateTimeImmutable`. Tom should change the parameter if he is not in Korea.
- **No command bus.** Controllers call the handlers directly.

## Reading data for the page (a small read side)

The page needs to show data, which the write-side repository does not give. Add, in the Sleep application layer:

- `SleepView`: a plain read-only data class: id, bedtime, wake-up (nullable), status as a string, duration in minutes (nullable). It is a copy of the data, not the aggregate.
- `SleepOverview` (query service): `current(): ?SleepView` (the open sleep, if any) and `recent(int $limit): list<SleepView>` (newest first).
- To support it, the `SleepRepository` interface gets the small methods it needs (for example one to fetch the open sleep and one to fetch the latest N sleeps). Add them to the in-memory repository, the PostgreSQL repository and the shared repository contract test from slice 2, test first.
- Formatting (for example "7 h 30 min", times in the app time zone) happens in the UI layer (a Twig filter or the component), never in the domain.

## Routes

| Method and path | What it does |
| --- | --- |
| GET `/sleep` | The page. Shows the current open sleep (with the prompt) or the start form, plus recent sleeps. |
| POST `/sleep/start` | StartSleep with the typed bedtime (default is now). |
| POST `/sleep/{id}/complete` | CompleteSleep with the typed wake-up. |
| POST `/sleep/{id}/abandon` | AbandonSleep ("I don't remember"). |

Rules for the page:

1. **No open sleep:** show the start form (bedtime, "set to now" button, Start button).
2. **An open sleep exists:** do not show the start form. Show the **wake-up prompt** instead, saying that the last sleep (with its bedtime) is still open, with two choices: enter the wake-up time and complete it, or **"I don't remember"**, which abandons it. After either, the start form appears again. This is the prompt the design promised in rule 5 of `docs/contexts/sleep.md`.
3. **Recent sleeps** list: each shows bedtime, wake-up and duration (completed), or "abandoned" with no duration. An abandoned sleep also shows an **"I remember now"** form that completes it with a wake-up time.
4. A refused command (for example the `AnotherSleepIsOpen` from a double submit, a wake-up not after bedtime, an unknown id) turns into a friendly flash message. It never shows a stack trace and never changes anything. Unknown sleep id in the URL gives a 404. A bad or missing CSRF token gives a 403.
5. Anything unparsable in a time field gives a flash error, not a crash.

## Steps, in this order (strict TDD where it makes sense, pause after each step)

1. Install what is needed through Composer in Docker: Twig, `symfony/twig-bundle`, `symfony/asset-mapper`, `symfony/stimulus-bundle`, `symfony/ux-turbo`, `symfony/ux-twig-component`, `symfony/security-csrf`. Check what Flex adds. Change the compose port mapping to localhost only.
2. Read side, test first: `SleepOverview` and `SleepView` with the in-memory repository (`current` is null with no open sleep, shows the open sleep, `recent` is newest first and respects the limit, duration only for completed). Then extend the repositories and the shared contract test.
3. Add the architecture test: nothing under `src/Sleep/` or `src/Insights/` imports `App\UI`.
4. Functional tests with `WebTestCase` against the test database (`hindsight_test`), emptied between tests. Build the page and the controller one test at a time:
   1. GET `/sleep` with nothing saved shows the start form and no prompt.
   2. POST start creates an open sleep, redirects, and the page now shows the wake-up prompt and no start form.
   3. POST complete with a later wake-up completes it, and the recent list shows the duration.
   4. POST complete with a wake-up not after the bedtime shows an error message, and the sleep stays open.
   5. POST abandon ("I don't remember") abandons it, the start form is back, and the recent list shows it as abandoned without a duration.
   6. POST complete on an abandoned sleep ("I remember now") completes it.
   7. POST start while one is open shows an error message and creates nothing.
   8. Bad CSRF token gives 403 and changes nothing. Unknown sleep id gives 404.
5. Add the Twig components (`SleepCard`, `WakeUpPrompt`), the Turbo Frame around the sleep panel, and the small Stimulus controller. The functional tests above must keep passing. Do not add new behaviour here that has no test, except the "set to now" button, which is checked by hand.
6. Update the README with how to open the page (`http://localhost:8000/sleep`) and how to change `app.timezone`.
7. Final hand check by Tom in the browser: start a sleep, try to start another (blocked), complete it, start another and abandon it with "I don't remember", then use "I remember now". Look at the rows in `psql`.

## Out of scope

- Login and users. The app stays local only.
- Live Components, any JavaScript beyond the one Stimulus controller.
- Editing or deleting sleeps (still an open question in `docs/contexts/sleep.md`).
- Pages for other contexts, and the Insights nudge.
- Styling beyond clean, simple, readable HTML and CSS. No CSS framework.
- Mobile app or API.

## Open questions (raise them, do not decide)

- Should a bedtime in the future be accepted by the form? (Same open question as in the Sleep context.)
- Should the page show the Insights abandoned count once the nudge exists? Later.
