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
        return $r->user()->notifications()->where('type', $this->type($r))->latest()->limit(50)->get();
    }

    public function read(Request $r)
    {
        $r->user()->unreadNotifications()->where('type', $this->type($r))->update(['read_at' => now()]);

        return ['ok' => true];
    }

    public function readOne(Request $r, string $notification)
    {
        $notice = $r->user()->notifications()->where('type', $this->type($r))->findOrFail($notification);
        if (! $notice->read_at) {
            $notice->forceFill(['read_at' => now()])->save();
        }

        return ['ok' => true];
    }

    private function type(Request $r): string
    {
        return $r->user()->role === 'admin' ? 'report_submitted' : 'report_updated';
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
