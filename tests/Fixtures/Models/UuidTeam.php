<?php

declare(strict_types=1);

namespace FilaForms\Core\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UuidTeam extends Model
{
    use HasUuids;

    protected $table = 'uuid_teams';

    protected $guarded = [];
}
