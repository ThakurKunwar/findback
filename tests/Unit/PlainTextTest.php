<?php

declare(strict_types=1);

use App\Domain\Shared\Casts\PlainText;

it('strips markup and control characters', function (): void {
    expect(PlainText::clean("<b>Hi</b> <script>alert(1)</script>there\x07"))->toBe('Hi alert(1)there');
});

it('collapses whitespace and trims', function (): void {
    expect(PlainText::clean("  a \t\t b \r\n\r\n\r\n\r\n c  "))->toBe("a b\n\nc");
});

it('stores nothing for empty input', function (): void {
    expect(PlainText::clean('   <p></p> '))->toBeNull()
        ->and(PlainText::clean(null))->toBeNull();
});
