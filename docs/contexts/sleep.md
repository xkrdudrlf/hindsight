# Sleep context

Status: slice 1 (domain, handlers, in-memory repository, tests 1 to 12) is built. Slice 2 (PostgreSQL persistence) is written up below, and slice 3 (publishing events to other contexts) after it. Slices 2 and 3 do not depend on each other and can be built in either order. Slice 4 (the web page, `docs/ui/sleep-web.md`) comes after slice 2. Build test by test.

## Purpose

Record when Tom goes to bed and when he wakes up, so later contexts (Insights, mainly) can learn from it.

## Language

- **Sleep**: one stretch of sleep, from bedtime to wake-up.
- **Bedtime**: when Tom went to bed. Logged when he goes to bed.
- **Wake-up**: when Tom woke up. Logged afterwards.
- **Open**: bedtime is logged, wake-up is not yet.
- **Completed**: both times are known.
- **Abandoned**: the wake-up time was forgotten and Tom chose to give up on it ("I don't remember"). It is kept, but never counted in averages.
- **Duration**: wake-up minus bedtime. Only exists for a completed sleep.

## Aggregate: Sleep

Stored fields:

| Field | Notes |
| --- | --- |
| id | identity |
| bedtime | date and time |
| wakeUp | optional, only set when completed |
| status | enum with exactly three cases: Open, Completed, Abandoned |

Duration is **not stored**. `Sleep` has a method that works it out from bedtime and wake-up and returns nothing (null) unless the sleep is completed.

A new sleep starts as Open. State changes:

- Open to Completed
- Open to Abandoned
- Abandoned to Completed (Tom later remembers the wake-up time)

Completed is final. Completing an already completed sleep is refused. Abandoning anything that is not open is refused.

## Commands

A command is a request that can be accepted or refused. If accepted, one event records what happened. If refused, nothing happens and no event is raised.

| Command | Input | Accepted when | Event |
| --- | --- | --- | --- |
| StartSleep | bedtime | no sleep is currently open | SleepStarted |
| CompleteSleep | sleep id, wake-up time | sleep is open or abandoned, and wake-up is after bedtime | SleepCompleted |
| AbandonSleep | sleep id | sleep is open | SleepAbandoned |

Completing an abandoned sleep uses the same CompleteSleep command and raises the same SleepCompleted event.

## Rules

1. Only one open sleep at a time. An abandoned sleep does not block starting a new one.
2. Wake-up must be after bedtime. Equal or earlier is refused.
3. Only a completed sleep has a duration.
4. Abandoned sleeps are kept, never deleted, and never counted in averages (that last part is the Insights context's job, later).
5. Nothing is abandoned automatically. A sleep stays open until Tom resolves it. When he tries to start a new sleep while one is open, the app prompts him to either give the wake-up time (CompleteSleep) or say "I don't remember" (AbandonSleep). Only then can he start the new one. There is no timer and no time limit, and the domain never reads the clock.

Where the rules live:

- Rules 2 and 3, and the allowed state changes, live inside the `Sleep` aggregate.
- Rule 1 needs to look at other sleeps, so it lives in the StartSleep **command handler**, which asks the repository whether an open sleep exists. No separate domain service. (Known caveat: two simultaneous requests could both pass the check. Ignore for now; a unique constraint in the database can back it up later.)
- The prompt in rule 5 is user interface and comes later.

## Events

- SleepStarted: sleep id, bedtime
- SleepCompleted: sleep id, bedtime, wake-up time
- SleepAbandoned: sleep id, bedtime

The Insights context will later listen for SleepAbandoned (it nudges Tom when the last three sleeps are all abandoned, or when more than three of the last seven days contain an abandoned sleep, and stops once a completed sleep is logged). Insights is **not** part of this build.

## Tests to write, in this order (strict TDD, one at a time)

Domain tests, on the `Sleep` aggregate, no framework, no database:

1. Starting a sleep with a bedtime gives status Open, that bedtime, and no wake-up.
2. Completing an open sleep with a later wake-up gives status Completed, the wake-up time, and the correct duration.
3. Completing with a wake-up before the bedtime is refused (and equal to the bedtime is refused too).
4. Abandoning an open sleep gives status Abandoned and no duration.
5. Completing an abandoned sleep with a valid wake-up works and gives a duration.
6. Completing an already completed sleep is refused.
7. Abandoning a sleep that is completed or already abandoned is refused.
8. Each accepted change records the matching event (SleepStarted, SleepCompleted, SleepAbandoned); a refused one records nothing.

Application tests, on the command handlers, using an in-memory repository:

9. StartSleep with no open sleep works.
10. StartSleep while a sleep is open is refused.
11. StartSleep after the previous sleep was abandoned or completed works.
12. CompleteSleep and AbandonSleep for a sleep id that does not exist are refused.
13. CompleteSleep for an open sleep completes it and saves it.
14. AbandonSleep for an open sleep abandons it and saves it.

## Out of scope for this build

- Database persistence and Doctrine mapping. Use an in-memory repository first. Real persistence comes as a later slice.
- The Symfony Messenger command bus wiring, controllers, web pages.
- The wake-up flow that coordinates Sleep with Physical condition (a different context).
- The Insights nudge itself.
- Editing or deleting saved sleeps.

## Open questions (do not decide these yourself, raise them)

- Can a bedtime be in the future?
- Can a saved sleep's bedtime be edited, or a sleep deleted?
- What counts as a "day" for a sleep that crosses midnight, when Insights counts days?
- Should SleepCompleted say it was recovered from abandoned, so Insights can tell? For now it does not.

---

## Slice 2: PostgreSQL persistence

Goal: Sleep survives a restart. A real repository implements the existing `SleepRepository` interface, from the domain to the database table. Same strict, pause-after-each-step rules as before (see `docs/conventions.md`). No new business rules here, only storage.

### Decisions (already made, do not redesign; raise it if one turns out to be wrong)

- **Doctrine ORM with a separate persistence entity.** The domain `Sleep` is **not** a Doctrine entity and carries no mapping of any kind. A separate class, `SleepRecord`, lives in `src/Sleep/Infrastructure/Persistence/` and mirrors the table row (plain properties, Doctrine mapping attributes allowed here because it is infrastructure). `PostgresSleepRepository` implements the domain's `SleepRepository` and **translates** in both directions: `Sleep` to `SleepRecord` when saving, `SleepRecord` to `Sleep` when loading. The domain never sees `SleepRecord` and Doctrine never sees `Sleep`. This is deliberate: it is the pattern Tom will need for the bigger, more complex project, so keep the mapper explicit and clean even though it is more code than strictly needed here.
- **Schema changes through Doctrine Migrations**, generated from the mapping and then reviewed, never edited in the database by hand. Doctrine's mapping alone cannot describe the partial unique index below, so add that to the migration by hand.
- **Table `sleep`:**

  | Column | Type | Notes |
  | --- | --- | --- |
  | id | uuid, primary key | |
  | bedtime | timestamptz, not null | stored as UTC |
  | wake_up | timestamptz, null | set only when completed |
  | status | varchar, not null | `open`, `completed` or `abandoned`, with a check constraint |

  No duration column (it is calculated). No events table.
- **At most one open sleep, enforced by the database too:** a partial unique index on `status` where `status = 'open'`. This backs up rule 1 against two simultaneous requests. The `StartSleep` handler still checks first and refuses with `AnotherSleepIsOpen`. If the index is ever hit, translate it to the same refusal.
- **Ids are UUID v7**, created in `nextIdentity()` of the new repository (use `symfony/uid`). `SleepId` stays a plain string value object.
- **Rebuilding a sleep from a record needs a way into the aggregate** (its constructor is private). Add a static `Sleep::reconstitute(id, bedtime, status, wakeUp)` that sets the state and records **no** events. Test it first, in the domain tests. Keep it plain PHP. The reverse direction needs no new method, the existing getters give the mapper what it needs.
- **Saving updates an existing row.** `save` loads the existing `SleepRecord` for that id if there is one and updates it, otherwise it creates a new one. It must not create a duplicate row for the same id.
- **Events are not stored.** A reconstituted sleep has no recorded events. Publishing events is the next slice.
- **The in-memory repository stays**, because the handler tests use it.

### Steps, in this order

1. Add `doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle` and `symfony/uid` through Composer in Docker (Symfony Flex will add some config; check what it adds and keep the domain untouched). Use `DATABASE_URL`, which `compose.yaml` already provides for the app container.
2. Test, then add, `Sleep::reconstitute` (domain test: it restores any of the three states and records no events).
3. Create the `SleepRecord` class and its mapping, then generate the migration for the `sleep` table. Add the check constraint and the partial unique index to the migration by hand. Run it against the dev database. Tell Doctrine to map only `src/Sleep/Infrastructure/Persistence/` so it never looks at the domain classes.
4. Add a **second database for tests** (`hindsight_test`). Create it automatically (for example a SQL init script mounted into the db service, or a console step) and document how in the README. Integration tests must never touch the dev data. Wrap each test in a transaction and roll it back, or empty the table between tests.
5. Write a **shared repository contract test**: one abstract test class covering the `SleepRepository` behaviour, run against both `InMemorySleepRepository` and the new `PostgresSleepRepository`. Cases:
   - `nextIdentity()` gives different ids each time.
   - A saved sleep comes back with the same id, bedtime, wake-up and status.
   - `byId` for an unknown id gives null.
   - Saving the same sleep again after a change updates it (completed, abandoned).
   - `hasOpenSleep()` is true only while a sleep is open, false when none exist or all are completed or abandoned.
   - Two open sleeps cannot both be saved (the database refuses; the in-memory version does not need to).
6. Implement `PostgresSleepRepository` in `src/Sleep/Infrastructure/` until the contract tests pass, with the translation between `Sleep` and `SleepRecord` in a small mapper class of its own. Do it one test at a time. Also add a focused test for the mapper: every status and a null and non-null wake-up survive the round trip.
7. Wire it in as the `SleepRepository` in Symfony's service config (`config/services.yaml`), and register the three handlers as services. The in-memory repository stays for tests only.
8. Check the whole thing once from the console: start, complete and abandon a sleep through a small console command or a test that uses the real container, and look at the rows with `docker compose exec db psql -U hindsight`. (Keep this tiny. A real controller or UI is not part of this slice.)

### Out of scope for slice 2

- Publishing events and the command bus (Symfony Messenger). That is slice 3.
- Controllers, pages, the wake-up prompt.
- Insights and any reading of sleep data by other contexts.
- Editing and deleting sleeps.

### Time zones (small, but decide nothing silently)

`timestamptz` stores an exact moment. Tom lives in Korea (UTC+9). For now just store and return what the domain gives, as UTC. How times are shown and entered is an interface question for later. If something about time zones looks wrong, stop and ask.

---

## Slice 3: publishing Sleep's events to other contexts

Goal: when Sleep accepts a change, other contexts can hear about it without knowing anything about Sleep's insides. The first listener is a thin Insights context, described in `docs/contexts/insights.md`. Read that file too. Build both sides in the order given there and below.

### Decisions (already made)

- **Publish only after a successful save.** A handler saves the sleep first, then publishes. If the save fails, nothing is published. If the command is refused, nothing is saved and nothing is published.
- **Take the events out of the aggregate.** Add `Sleep::pullRecordedEvents()`, which returns the recorded events and clears them, so they can never be published twice. Test it first. (`recordedEvents()` can stay for the existing tests, or be replaced, whichever keeps the tests honest.)
- **Sleep's internal domain events are not what other contexts see.** Other contexts only ever see a small, separate set of **public events** in `src/Sleep/PublicEvents/` (the "published language" of Sleep). They are plain data: a sleep id as string, times as ISO 8601 strings (`DateTimeInterface::ATOM`). No domain classes, enums or value objects. The three public events are `SleepStartedEvent`, `SleepCompletedEvent` and `SleepAbandonedEvent`, with the same fields as the domain events. This lets Sleep change its internals without breaking anyone.
- **A mapper in Sleep's application layer** turns each domain event into its public event just before publishing.
- **A port in Sleep's application layer**, `SleepEventPublisher` (interface, one method that takes a public event or a list of them). The handlers depend on this interface only. The real implementation lives in `src/Sleep/Infrastructure/` and sends them onto Symfony's message bus. Tests use a simple fake publisher that remembers what it received.
- **Symfony Messenger, one bus named `event.bus`**, used for events only. Commands are still called on their handlers directly for now (no command bus yet). Configure `event.bus` to allow messages with no handler. Listeners run **synchronously**, in the same request, no transport and no queue. Simple to test and to reason about.
- **If a listener throws, let it surface.** It will fail the call even though the sleep was already saved. That is deliberate while learning, because bugs show up loudly. Moving listeners to the background is a later decision, not part of this slice.
- **The boundary rule, enforced by a test:** code in `src/Insights/` may only import from `App\Sleep\PublicEvents`, never from Sleep's `Domain`, `Application` or `Infrastructure`. Write a small architecture test that scans the Insights source files and fails on any such import. Sleep must not import anything from Insights either.

### Steps, in this order (strict TDD, pause after each test)

1. Domain test, then code: `pullRecordedEvents()` returns the recorded events and empties them. Calling it twice gives nothing the second time.
2. Public events: create the three plain-data event classes. Test the mapper: each domain event becomes the matching public event with the right fields and ISO 8601 times.
3. Handler tests with a fake `SleepEventPublisher` and the in-memory repository:
   - StartSleep, CompleteSleep and AbandonSleep each publish exactly one matching public event after saving.
   - Completing an abandoned sleep publishes `SleepCompletedEvent`.
   - A refused command (another sleep open, wake-up not after bedtime, unknown id, wrong state) publishes nothing.
   - If saving throws, nothing is published. Use a repository stub that throws on save.
   - The sleep is saved **before** the events are published (check the order, for example with a fake that records both calls).
4. Install `symfony/messenger`. Configure `event.bus`. Implement the real publisher in Infrastructure and register it as the `SleepEventPublisher` service. Test it with the real bus and a throwaway handler: a published event reaches a handler on `event.bus`.
5. Build the thin Insights side (`docs/contexts/insights.md`), then the architecture test from the boundary rule above.
6. End-to-end test with the Symfony container (a `KernelTestCase`): abandon a sleep through the real `AbandonSleepHandler`, then check that Insights now counts one abandoned sleep. Starting and completing sleeps must leave the count at zero.

### Out of scope for slice 3

- The nudge rule, summaries, persistence for Insights (see `docs/contexts/insights.md`).
- A command bus, controllers, async transports, retries.
- Making Insights react when an abandoned sleep is later completed. That is an open question in the Insights file.
