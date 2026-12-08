<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GuestAuthController extends Controller
{
    public function enter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:1', 'max:80'],
            'eventId' => ['nullable', 'string', 'max:64'],
            'sessionToken' => ['nullable', 'string', 'max:80'],
        ]);

        $name = trim($validated['name']);
        $event = !empty($validated['eventId'])
            ? Event::find($validated['eventId'])
            : Event::first();

        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        $user = null;

        if (!empty($validated['sessionToken'])) {
            $user = User::where('session_token', $validated['sessionToken'])->first();
        }

        if ($user) {
            $user->update([
                'name' => $name,
                'event_id' => $event->id,
                'last_active_at' => now(),
            ]);
        } else {
            // Check if a guest with the exact same name in this event already exists
            $existing = User::where('event_id', $event->id)
                ->where('role', 'guest')
                ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->first();

            if ($existing) {
                $existing->update([
                    'session_token' => $existing->session_token ?: Str::random(40),
                    'last_active_at' => now(),
                ]);
                $user = $existing;
            } else {
                $baseSlug = Str::slug($name) ?: 'tamu';
                $username = $baseSlug . '-' . Str::lower(Str::random(4));

                $user = User::create([
                    'name' => $name,
                    'username' => $username,
                    'role' => 'guest',
                    'event_id' => $event->id,
                    'photos_remaining' => $event->max_photos_per_guest > 0 ? $event->max_photos_per_guest : 0,
                    'session_token' => Str::random(40),
                    'last_active_at' => now(),
                ]);
            }
        }

        return response()->json([
            'user' => $user->toFrontendArray(),
            'participantCount' => $event->users()->where('role', 'guest')->count(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $token = $request->header('X-Guest-Token') ?: $request->query('token');
        if (!$token) {
            return response()->json(['user' => null]);
        }

        $user = User::where('session_token', $token)->first();
        if (!$user) {
            return response()->json(['user' => null]);
        }

        $user->update(['last_active_at' => now()]);

        return response()->json([
            'user' => $user->toFrontendArray(),
        ]);
    }
}
