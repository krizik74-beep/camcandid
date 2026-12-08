<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Photo;
use App\Models\PhotoLike;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhotoController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $eventId = $request->query('eventId');
        $token = $request->header('X-Guest-Token') ?: $request->query('token');
        $viewer = $token ? User::where('session_token', $token)->first() : null;

        $query = Photo::with('photoLikes')->orderBy('created_at', 'desc');
        if ($eventId) {
            $query->where('event_id', $eventId);
        }

        $photos = $query->get();

        return response()->json([
            'photos' => $photos->map(fn (Photo $photo) => $photo->toFrontendArray($viewer?->id)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:64'],
            'eventId' => ['required', 'string', 'max:64'],
            'guestName' => ['required', 'string', 'max:80'],
            'photoUrl' => ['required', 'string'], // base64 data URL or URL
            'caption' => ['nullable', 'string', 'max:500'],
            'filter' => ['nullable', 'string', 'max:32'],
            'frameStyle' => ['nullable', 'string', 'max:32'],
        ]);

        $event = Event::findOrFail($validated['eventId']);
        $user = $this->resolveGuestUser($request, $event, $validated['guestName']);

        if ($event->max_photos_per_guest > 0 && $user->photos_remaining <= 0) {
            return response()->json([
                'message' => 'Kuota foto kamu untuk acara ini sudah habis!',
            ], 422);
        }

        $photoId = $validated['id'] ?? ('candid-' . now()->timestamp . '-' . Str::lower(Str::random(6)));
        $photoPath = null;
        $photoUrl = $validated['photoUrl'];
        $fileSize = null;

        // Decode and store base64 image file on public disk
        if (str_starts_with($photoUrl, 'data:image/')) {
            if (preg_match('/^data:image\/(\w+);base64,(.+)$/s', $photoUrl, $matches)) {
                $ext = strtolower($matches[1]) === 'jpeg' ? 'jpg' : strtolower($matches[1]);
                if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) {
                    $ext = 'jpg';
                }
                $binary = base64_decode($matches[2], true);
                if ($binary !== false) {
                    $photoPath = "photos/{$event->id}/{$photoId}.{$ext}";
                    Storage::disk('public')->put($photoPath, $binary);
                    $fileSize = strlen($binary);
                    $photoUrl = '/storage/' . $photoPath;
                }
            }
        }

        $photo = Photo::create([
            'id' => $photoId,
            'event_id' => $event->id,
            'user_id' => $user->id,
            'guest_name' => trim($validated['guestName']),
            'photo_path' => $photoPath,
            'photo_url' => $photoUrl,
            'file_size' => $fileSize,
            'caption' => $validated['caption'] ?? '',
            'filter' => $validated['filter'] ?? 'kodak90s',
            'frame_style' => $validated['frameStyle'] ?? $event->default_frame_style,
            'likes' => 1,
        ]);

        PhotoLike::create([
            'photo_id' => $photo->id,
            'user_id' => $user->id,
        ]);

        if ($event->max_photos_per_guest > 0) {
            $user->decrement('photos_remaining');
        }
        $user->update(['last_active_at' => now()]);

        $photo->load('photoLikes');

        return response()->json([
            'photo' => $photo->toFrontendArray($user->id),
            'photosRemaining' => $user->fresh()->photos_remaining,
            'user' => $user->fresh()->toFrontendArray(),
        ], 201);
    }

    /**
     * Upload foto hasil kamera sebagai multipart (field "photo") + consent.
     * File disimpan di disk private (storage/app/private), bukan folder public.
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'consent' => ['required', 'accepted'],
            'eventId' => ['required', 'string', 'max:64', 'exists:events,id'],
            'guestName' => ['required', 'string', 'max:80'],
            'caption' => ['nullable', 'string', 'max:500'],
            'filter' => ['nullable', 'string', 'max:32'],
            'frameStyle' => ['nullable', 'string', 'max:32'],
            'sessionToken' => ['nullable', 'string', 'max:80'],
        ]);

        $event = Event::findOrFail($validated['eventId']);
        $user = $this->resolveGuestUser($request, $event, $validated['guestName']);

        if ($event->max_photos_per_guest > 0 && $user->photos_remaining <= 0) {
            return response()->json([
                'message' => 'Kuota foto kamu untuk acara ini sudah habis!',
            ], 422);
        }

        /** @var \Illuminate\Http\UploadedFile $file */
        $file = $request->file('photo');
        $photoId = 'candid-' . now()->timestamp . '-' . Str::lower(Str::random(6));
        $photoPath = $file->store("photos/{$event->id}", 'local');

        if (!$photoPath) {
            return response()->json(['message' => 'Gagal menyimpan file foto.'], 500);
        }

        $photo = Photo::create([
            'id' => $photoId,
            'event_id' => $event->id,
            'user_id' => $user->id,
            'guest_name' => trim($validated['guestName']),
            'photo_path' => $photoPath,
            'photo_url' => "/api/photos/{$photoId}/file",
            'file_size' => $file->getSize(),
            'mime' => $file->getMimeType(),
            'consent_at' => now(),
            'ip_address' => $request->ip(),
            'caption' => $validated['caption'] ?? '',
            'filter' => $validated['filter'] ?? 'kodak90s',
            'frame_style' => $validated['frameStyle'] ?? $event->default_frame_style,
            'likes' => 1,
        ]);

        PhotoLike::create([
            'photo_id' => $photo->id,
            'user_id' => $user->id,
        ]);

        if ($event->max_photos_per_guest > 0) {
            $user->decrement('photos_remaining');
        }
        $user->update(['last_active_at' => now()]);

        $photo->load('photoLikes');

        return response()->json([
            'photo' => $photo->toFrontendArray($user->id),
            'photosRemaining' => $user->fresh()->photos_remaining,
            'user' => $user->fresh()->toFrontendArray(),
        ], 201);
    }

    /**
     * Sajikan file foto dari disk private lewat controller.
     */
    public function showFile(string $id): BinaryFileResponse|JsonResponse
    {
        $photo = Photo::findOrFail($id);

        if (!$photo->photo_path) {
            return response()->json(['message' => 'File foto tidak ditemukan.'], 404);
        }

        $disk = Storage::disk('local');
        if (!$disk->exists($photo->photo_path)) {
            return response()->json(['message' => 'File foto tidak ditemukan.'], 404);
        }

        return response()->file($disk->path($photo->photo_path), [
            'Content-Type' => $photo->mime ?: ($disk->mimeType($photo->photo_path) ?: 'image/jpeg'),
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    private function resolveGuestUser(Request $request, Event $event, string $guestName): User
    {
        $token = $request->header('X-Guest-Token') ?: $request->input('sessionToken');
        $user = $token ? User::where('session_token', $token)->first() : null;

        if ($user) {
            return $user;
        }

        $name = trim($guestName);
        $user = User::where('event_id', $event->id)
            ->where('role', 'guest')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->first();

        if ($user) {
            return $user;
        }

        return User::create([
            'name' => $name,
            'username' => (Str::slug($name) ?: 'tamu') . '-' . Str::lower(Str::random(4)),
            'role' => 'guest',
            'event_id' => $event->id,
            'photos_remaining' => $event->max_photos_per_guest,
            'session_token' => Str::random(40),
            'last_active_at' => now(),
        ]);
    }

    public function toggleLike(Request $request, string $id): JsonResponse
    {
        $photo = Photo::findOrFail($id);
        $token = $request->header('X-Guest-Token') ?: $request->input('sessionToken');
        $user = $token ? User::where('session_token', $token)->first() : null;

        if (!$user) {
            // Anonymous toggle fallback
            $photo->increment('likes');

            return response()->json([
                'likes' => $photo->fresh()->likes,
                'likedByMe' => true,
            ]);
        }

        $existing = PhotoLike::where('photo_id', $photo->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            if ($photo->likes > 0) {
                $photo->decrement('likes');
            }
            $likedByMe = false;
        } else {
            PhotoLike::create([
                'photo_id' => $photo->id,
                'user_id' => $user->id,
            ]);
            $photo->increment('likes');
            $likedByMe = true;
        }

        return response()->json([
            'likes' => $photo->fresh()->likes,
            'likedByMe' => $likedByMe,
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $photo = Photo::findOrFail($id);

        if ($photo->photo_path && Storage::disk('public')->exists($photo->photo_path)) {
            Storage::disk('public')->delete($photo->photo_path);
        }

        $photo->delete();

        return response()->json(['deleted' => true]);
    }
}
