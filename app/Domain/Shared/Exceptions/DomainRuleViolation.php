<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * A business rule said no (not a bug, not a crash).
 *
 * The message is written for the person using the product, so it must never
 * contain internals (class names, SQL, ids). Put technical detail in
 * context() instead, which only reaches the logs.
 *
 * Register once in bootstrap/app.php so these are not reported as errors:
 *   $exceptions->dontReport(DomainRuleViolation::class);
 */
abstract class DomainRuleViolation extends RuntimeException
{
    public function status(): int
    {
        return 422;
    }

    /**
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return [];
    }

    public function render(Request $request): Response
    {
        if ($request->expectsJson()) {
            return new JsonResponse(['message' => $this->getMessage()], $this->status());
        }

        return back()->withInput()->withErrors(['domain' => $this->getMessage()]);
    }
}
