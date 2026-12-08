# Architecture

Modular monolith. One Laravel app, business code grouped by domain.

```
app/
  Domain/
    Identity/    User, roles, registration, authentication, profile
    Catalog/     Categories, locations (city -> area)
    Reports/     Reports, photos, private verification questions, flags, search query
    Claims/      Claims, answers, handover, claim chat, similarity hints
    Matching/    MatchScorer contract, rule-based scorer, suggestions, jobs
    Shared/      Audit log, PlainText cast, HasPublicId, image sanitizer, exceptions
  Http/          Controllers and Form Requests (thin: validate, authorize, call an Action)
  Livewire/      Interactive screens: browse, report form, claim chat
  Providers/     FoundationServiceProvider (safety defaults), DomainServiceProvider (wiring)
```

## Request flow
`Route -> Form Request (validate) -> Policy (authorize) -> Action (transaction + rules + audit + event) -> Event after commit -> Listener/Job -> Notification`

## Rules that keep it clean
- One Action class per use case; it owns the transaction.
- Business refusals are `DomainRuleViolation` (user-safe message, technical context in logs).
- Lifecycles (`ReportStatus`, `ClaimStatus`) live on the enums; no component invents a transition.
- Only the Matching domain knows how scoring works; everything else uses `MatchScorer`.
- Architecture tests (`tests/Architecture`) enforce the dependency direction.

## Security model
- Public IDs are ULIDs; auto-increment ids never appear in URLs.
- Authorization is policy-based and re-checked in every Livewire action.
- Photos: private disk, re-encoded (EXIF/GPS stripped), served via signed, expiring URLs that also pass the report policy.
- Found-item secrets and claimant answers are encrypted at rest and `$hidden` on the models.
- A claim is visible only to the claimant and the finder. Chat opens only after approval.
- Handover code is encrypted, shown only to the claimant, attempt-limited.
- Rate limits: login, register, claim, flag, handover, chat.
- Audit log for every state-changing action.

## Distinctive ideas in this codebase
- Verification by private questions instead of "describe it and hope".
- Similarity hints that help the finder compare answers without deciding for them.
- Explainable matches ("Same area, found 1 day after, both mention: wallet, brass").
- In-person handover confirmed by a one-time code.
- Photo sanitization by re-encoding.
