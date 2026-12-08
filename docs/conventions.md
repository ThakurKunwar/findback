# Conventions

## Where code goes
- `app/Domain/<Name>/{Models,Actions,Queries,Data,Enums,Events,Listeners,Policies,Exceptions}`
- `app/Http`, `app/Livewire`: delivery only. They validate, authorize, call an
  Action or Query, and shape the response.

## Action template
```php
<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

final readonly class CloseReport
{
    public function __construct(private Dispatcher $events) {}

    public function __invoke(Report $report, User $actor): Report
    {
        return DB::transaction(function () use ($report, $actor): Report {
            $report->status->assertCanTransitionTo(ReportStatus::Closed);
            $report->update(['status' => ReportStatus::Closed]);

            ReportClosed::dispatch($report, $actor); // ShouldDispatchAfterCommit

            return $report;
        });
    }
}
```
Rules: one public method, no `Request`, no `auth()` (pass the actor), no
`response()`; throws a `DomainRuleViolation` for expected "no".

## Other rules
- Every model reachable from a URL uses `HasPublicId`.
- User text columns use the `PlainText` cast; output is still escaped.
- Fixed states are backed enums; lifecycle rules live on the enum.
- Files: private disk, signed URLs, EXIF stripped, cleanup via `DB::afterCommit`.
- Queued jobs are idempotent and set `$tries` and `$backoff`.
- Events that trigger side effects implement `ShouldDispatchAfterCommit`.
- Raise PHPStan level and add architecture rules as conventions settle.
