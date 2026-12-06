# Sleep context

Status: design settled, nothing built yet. Build it test by test, in the order given below.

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
