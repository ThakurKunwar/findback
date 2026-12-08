# ADR 0002: Actions and query objects instead of a generic BaseRepository

Status: Proposed (open to revision after review of the existing scaffold)

## Context
The Tech101 scaffold uses `BaseRepository` + `BaseController` to remove CRUD
boilerplate for admin panels. That fits content-management work where every
resource is the same shape.

FindBack is workflow-heavy (report -> match -> claim -> verify -> handover).
Generic `create/update/delete` does not describe those operations, and the
base class has costs:
- It is stateful (`with()`, `cached()`, `$this->resource`), which is unsafe if
  an instance is shared (Octane, long-lived singleton, Livewire).
- Cache keys ignore query parameters, callbacks and relationships, so two
  different reads can share one cache entry.
- Hand-written `beginTransaction/commit` catches `Exception`, not
  `Throwable`, so a `TypeError` can leave a transaction open.
- `max(order) + 1` is racy.

## Decision
- Writes: one **Action** class per use case (`SubmitFoundReport`,
  `SubmitClaim`). It owns the transaction (`DB::transaction`), authorization
  hand-off and events (dispatched after commit).
- Reads: **Query classes** (`ReportSearchQuery`) or Eloquent scopes. No
  wrapper around Eloquent.
- Interfaces only where two implementations are realistic (matching engine).
- Caching is a deliberate, named decision per read, with explicit keys and
  tag/versioned invalidation. It is not a flag on a base class.
- Admin CRUD for plain reference data (categories, locations) may still use a
  slim, stateless admin base. Decide in Phase 9.

## Ideas worth carrying over from the scaffold
- Permissions derived from route names plus a sync command (`PermissionRegistry`).
- Defense in depth: the permission check repeated in the Form Request and in
  Livewire actions.
- A cast that sanitizes on every write path (see `Casts/PlainText`).
- `DB::afterCommit` / `afterRollBack` for file cleanup.
- Job design: one job for related notifications, retries with backoff,
  `deleteWhenMissingModels`, and swallowing a failure that must not re-queue
  the other half.
