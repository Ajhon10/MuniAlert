<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\PushDevices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        return $r->user()->notifications()->whereIn('type', $this->types($r))->latest()->limit(50)->get();
    }

    public function read(Request $r)
    {
        $r->user()->unreadNotifications()->whereIn('type', $this->types($r))->update(['read_at' => now()]);

        return ['ok' => true];
    }

    public function readOne(Request $r, string $notification)
    {
        $notice = $r->user()->notifications()->whereIn('type', $this->types($r))->findOrFail($notification);
        if (! $notice->read_at) {
            $notice->forceFill(['read_at' => now()])->save();
        }

        return ['ok' => true];
    }

    private function types(Request $r): array
    {
        return match ($r->user()->role) {
            'admin' => ['report_submitted', 'field_check_recorded'],
            'barangay_official' => ['report_submitted'],
            'responder' => ['response_assigned'],
            default => ['report_updated'],
        };
    }

    public function device(Request $r)
    {
        $data = $r->validate(['token' => 'required|string|min:20|max:4096', 'platform' => 'required|in:web,android,ios']);
        DB::table('device_tokens')->upsert([
            ['token_hash' => hash('sha256', $data['token']), 'user_id' => $r->user()->id, ...$data, 'created_at' => now(), 'updated_at' => now()],
        ], ['token_hash'], ['user_id', 'token', 'platform', 'updated_at']);

        return ['registered' => true];
    }

    public function removeDevice(Request $r, PushDevices $devices)
    {
        $data = $r->validate(['token' => 'required|string|max:4096']);
        $devices->revoke($devices->active()->where('user_id', $r->user()->id)->where('token_hash', hash('sha256', $data['token'])));

        return ['ok' => true];
    }
}
