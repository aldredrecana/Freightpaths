<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Shows the proof-of-delivery pictures to staff (and to the trip's own driver). */
class DeliveryProofController extends Controller
{
    public function show(Request $request, Schedule $schedule, string $kind)
    {
        $user = $request->user();
        abort_unless($user->hasRole('admin') || $user->hasRole('dispatcher') || $schedule->driver->user_id === $user->id, 403);
        abort_unless(in_array($kind, ['photo', 'signature'], true), 404);

        $proof = $schedule->proof()->firstOrFail();
        $path = $proof->{$kind.'_path'};

        // New proofs are files on the private "proofs" disk; older ones are base64 in the table.
        $bytes = $path
            ? Storage::disk('proofs')->get($path)
            : base64_decode((string) $proof->{$kind});

        abort_if(empty($bytes), 404);

        return response($bytes, 200, [
            'Content-Type' => $kind === 'photo' ? 'image/jpeg' : 'image/png',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}