<?php

declare(strict_types=1);

use App\Domain\Claims\Support\AnswerSimilarity;

it('scores identical answers 100 regardless of case and punctuation', function (): void {
    expect(AnswerSimilarity::score('Blue lining!', 'blue  lining'))->toBe(100);
});

it('scores close spellings highly', function (): void {
    expect(AnswerSimilarity::score('Samsung Galaxy', 'samsung galaxi'))->toBeGreaterThan(85);
});

it('scores a longer phrasing that contains the answer reasonably', function (): void {
    expect(AnswerSimilarity::score('red', 'a red cover'))->toBeGreaterThan(30);
});

it('scores unrelated answers low', function (): void {
    expect(AnswerSimilarity::score('red leather', 'purple plastic'))->toBeLessThanOrEqual(40);
});

it('scores an empty answer 0', function (): void {
    expect(AnswerSimilarity::score('anything', '   '))->toBe(0);
});
