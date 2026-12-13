<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class MunicipalSettingHistory
{
    public function archive(string $key, string $value, int $actorId): void
    {
        DB::table('municipal_setting_archives')->insert([
            'key' => $key, 'value' => $value, 'archived_by' => $actorId, 'archived_at' => now(),
        ]);
    }
}
