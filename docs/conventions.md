# Conventions

Hindsight is a personal self-analysis tool, built mainly to practise Domain-Driven Design. Design decisions are made in conversation with the owner (Tom) and handed over as one file per bounded context in `docs/contexts/`. Read the context file you are asked to build, and this file.

## Layout

- One folder per bounded context under `src/`, namespace `App\<Context>\...`, for example `src/Sleep/`.
- Each context has three layers:
  - `Domain/`: aggregates, value objects, domain events, repository interfaces. **Plain PHP. No Symfony, no Doctrine, no framework attributes.**
  - `Application/`: commands, command handlers, anything that coordinates across aggregates or calls repositories.
  - `Infrastructure/`: repository implementations, Symfony wiring, persistence.
- Tests mirror the source: `tests/Sleep/Domain/...`, `tests/Sleep/Application/...`.
- Test methods are snake_case, starting with `test_` (for example `test_completing_an_already_completed_sleep_is_refused`). Above each test, a one-line comment names its number in the context file and the rule it checks, for example `// Test 3. Rule 2: wake-up must be after bedtime.`
- Contexts talk to each other through events only, never by reaching into another context's classes. A context that announces facts exposes small plain-data **public events** in `src/<Context>/PublicEvents/`. Another context may import those and nothing else from it. An architecture test checks this.

## UI layer

- The web layer lives in `src/UI/` (controllers), `templates/` (Twig, with Twig components) and `assets/` (Stimulus). It sits on top of the contexts and talks to them only through their commands and queries. Contexts never import `App\UI`. Controllers hold no business rules.

## Working style

- Strict TDD. One failing test, then just enough code to pass, then tidy. Then the next test. Do not write the whole test list up front.
- Run the tests and show the failure before writing the code.
- **Pause after every test.** Do one test only: write it, run it, confirm it fails for the right reason, write the minimum code to pass, run again, then **stop**. Show what changed and the test output, and wait for Tom's go-ahead before starting the next test. Never carry on to the next test on your own, and never build the whole context in one go. Tom may later say to run several tests at a time; until he does, it is one.
- Make no commits unless Tom asks.
- Rules that one aggregate can check alone live inside the aggregate. Rules that need to look across aggregates live in the application layer.
- Domain code never reads the clock. Times are passed in.
- Keep it small. Do not build things the context file lists as out of scope.
- If a test or rule feels wrong or the model does not fit, stop and say so rather than working around it. The model is a hypothesis and gets revised.

## Running things (Docker, nothing is installed on the host)

- Tests: `docker compose run --rm --no-deps app vendor/bin/phpunit`
- Composer: `docker compose run --rm --no-deps app composer <args>`
- Console: `docker compose run --rm app php bin/console <args>`

Stack: PHP 8.5, Symfony 8.2, PostgreSQL 18, PHPUnit 13.
