<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PushDevices
{
    public function active(): Builder
    {
        return DB::table('device_tokens')->where('is_deleted', false);
    }

    public function revoke(Builder $query): void
    {
        $query->update(['is_deleted' => true, 'token' => null, 'token_hash' => null, 'updated_at' => now()]);
    }
}
