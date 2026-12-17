<?php

declare(strict_types=1);

namespace FilaForms\Core\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class UuidUser extends Authenticatable
{
    use HasFactory;
    use HasUuids;

    protected $table = 'uuid_users';

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];
}
