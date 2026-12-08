<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Data\RegisterData;
use App\Domain\Identity\Models\User;
use App\Domain\Shared\Audit\Audit;
use Illuminate\Support\Facades\DB;

final readonly class RegisterUser
{
    public function __construct(private Audit $audit) {}

    public function __invoke(RegisterData $data): User
    {
        $user = DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data->name,
                'email' => $data->email,
                'password' => $data->password,
                'phone' => $data->phone,
            ]);
            $user->save();

            $this->audit->record('user.registered', $user, $user);

            return $user;
        });

        // Outside the transaction: a mail failure must not undo the account.
        $user->sendEmailVerificationNotification();

        return $user;
    }
}
