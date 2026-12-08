# ADR 0001: Modular monolith, code grouped by domain

Status: Proposed

## Context
FindBack has 12 planned phases and 15+ entities. Flat folders (`app/Actions`,
`app/Services`, `app/Repositories`) become hard to navigate by Phase 6, and
unrelated features end up editing the same folders.

## Decision
One deployable Laravel app. Business code lives in `app/Domain/<Name>/`
(Reports, Claims, Matching, Messaging, Identity, Organizations, Shared).
Delivery code (controllers, Form Requests, Livewire, middleware) stays in the
standard Laravel locations and calls into the domain.

Dependency direction is one way: delivery -> domain, never the reverse.
`tests/Architecture` enforces it.

Domain folders are created when their phase starts, not before.

## Consequences
- Models outside `app/Models` need `#[UseFactory]` and slightly more typing
  with `make:` commands.
- Extracting a domain into its own package or service later is realistic.
- No microservices, no tenancy package, no event sourcing. None of them are
  justified yet.
