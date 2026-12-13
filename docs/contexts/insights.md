# Insights context

Status: only the thinnest first slice is designed here (slice 3 of the Sleep work). The nudge rules and summaries come later, each as its own slice.

## Purpose

Insights **reads and reacts, it never writes into other contexts**. Eventually it will nudge Tom (for example when sleeps keep getting abandoned) and build weekly, monthly and yearly summaries. Right now it only proves the boundary works: Sleep announces a fact, Insights hears it, and neither knows the other's insides.

## What is built in this slice

Only this, nothing more:

1. A **listener** that reacts to Sleep's public `SleepAbandonedEvent`.
2. A small **use case** that notes that a sleep was abandoned.
3. A **record of abandoned sleeps** with a count. Held in memory, no database.

## Language

- **Abandoned sleep (as Insights sees it)**: a sleep that Sleep announced as abandoned. Insights knows only its sleep id (as a string) and its bedtime. It knows nothing else about Sleep.

## Layout

- `src/Insights/Domain/`: the record of abandoned sleeps and its repository interface (for example `AbandonedSleeps` with `note(...)` and `count()`).
- `src/Insights/Application/`: the use case that notes an abandoned sleep. Plain PHP, no Symfony.
- `src/Insights/Infrastructure/`: an in-memory implementation of the repository.
- `src/Insights/Infrastructure/Messaging/`: the listener, a Messenger handler on `event.bus` (`#[AsMessageHandler(bus: 'event.bus')]`) that receives `App\Sleep\PublicEvents\SleepAbandonedEvent` and calls the use case. It lives in Infrastructure, not Application, because the Messenger attribute ties it to a specific tool. The listener translates the public event into Insights' own terms. Insights' domain never uses the Sleep event class.
- Tests mirror this under `tests/Insights/`.

## Rules

1. Noting an abandoned sleep increases the count by one.
2. **Noting the same sleep id twice counts it once.** Events can be delivered twice, so noting is idempotent, keyed by sleep id.
3. Insights does not react to `SleepStartedEvent` or `SleepCompletedEvent` yet. They are published, and Insights ignores them.
4. **Boundary:** Insights may import only from `App\Sleep\PublicEvents`. Never from Sleep's Domain, Application or Infrastructure. An architecture test enforces this (see slice 3 in `docs/contexts/sleep.md`).

## Tests, in this order (strict TDD, one at a time, pause after each)

1. Noting an abandoned sleep gives a count of one.
2. Noting two different abandoned sleeps gives two.
3. Noting the same sleep id twice gives one.
4. The listener, given a `SleepAbandonedEvent`, makes the use case note that sleep (check the count afterwards through the in-memory repository).
5. The architecture test from rule 4.
6. End-to-end test from slice 3, step 6 in `docs/contexts/sleep.md`.

## Out of scope

- The nudge rule (three abandoned in a row, or more than three of the last seven days).
- Summaries and running-period peeks.
- Persistence for Insights.
- Reading anything from other contexts' databases.

## Open questions (raise them, do not decide)

- **An abandoned sleep that is later completed.** Sleep allows turning an abandoned sleep into a completed one and then publishes `SleepCompletedEvent`. For the nudge to be honest, Insights will have to hear that and stop counting that sleep as abandoned. Not part of this slice, but the next Insights slice has to handle it. Rule 2 (keyed by sleep id) was chosen so that this is easy to add.
- Does Insights need to know a sleep's completion status to apply "the last three sleeps are all abandoned"? Probably it must also hear about completed sleeps, in order. Decide when designing the nudge slice.
- What counts as a "day" for "more than three of the last seven days"?
