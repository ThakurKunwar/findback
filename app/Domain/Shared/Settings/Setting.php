<?php

declare(strict_types=1);

namespace App\Domain\Shared\Settings;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];
}
