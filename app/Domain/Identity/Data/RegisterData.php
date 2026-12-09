<?php

declare(strict_types=1);

namespace App\Domain\Identity\Data;

use Illuminate\Support\Str;

final readonly class RegisterData
{
    public function __construct(
        public string $name,
        public string $email,
        public string $password,
        public ?string $phone = null,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public static function fromValidated(array $validated): self
    {
        $phone = $validated['phone'] ?? null;

        return new self(
            name: (string) $validated['name'],
            email: Str::lower(trim((string) $validated['email'])),
            password: (string) $validated['password'],
            phone: is_string($phone) && $phone !== '' ? $phone : null,
        );
    }
}
