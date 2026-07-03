# vending-machine

Vending machine service built with DDD + hexagonal architecture, designed to be
maintained and extended by a team over time.
Laravel is the delivery mechanism only. The Nuxt frontend is a deliberately thin
client over the API.

## Hard rules (never violate)

- Monorepo layout: Laravel lives entirely in `backend/`, Nuxt in `frontend/`.
  The repo root contains only docker-compose.yml, Makefile, CLAUDE.md, README.md,
  docs/ and .github/. Never create framework files at the root.
- ENGLISH ONLY, everywhere: code, identifiers, comments, docblocks, tests, docs,
  README, commit message suggestions, UI copy, error messages. Not a single word
  in Spanish anywhere in the repository, even if I speak Spanish in this session.
- Money is ALWAYS integer cents. Floats for money are forbidden everywhere,
  including tests and frontend.
- `backend/src/Domain` has ZERO framework dependencies. No Laravel imports, no facades,
  no helpers.
- Dependency direction: Domain <- Application <- Infrastructure. Never the reverse.
- No business logic in command handlers or controllers. Invariants live in the
  aggregate.
- Frontend: no Pinia, no stores, no service layers, no factories. Two composables
  (useVendingMachine, useWallet) + presentational components with props/emits only.
- The wallet is client-side state only. It does not exist in the backend.
- Do NOT run `git commit` or `git push`. I commit manually after reviewing each phase.

## Workflow

- We work in phases (see .claude/PROMPT.md). Finish a phase, show test + phpstan
  results, summarize the key decisions and their trade-offs, then STOP and wait.
- Prefer the simplest implementation that satisfies the architecture rules.
  When in doubt between clever and boring, choose boring.

## Commands (everything runs in Docker; no local PHP/Node)

- make up          # docker compose up -d --build
- make test        # backend test suite
- make stan        # PHPStan level max on backend/src/
- make cs          # code style
- make front       # frontend dev

## Stack

PHP 8.3, Laravel 11+, Pest/PHPUnit, PHPStan, Pint. Nuxt 3, TypeScript (simple),
no UI libraries.