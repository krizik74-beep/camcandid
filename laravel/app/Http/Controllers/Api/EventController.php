<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::orderBy('created_at', 'desc')->get();

        return response()->json([
            'events' => $events->map(fn (Event $event) => $event->toFrontendArray()),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $event = Event::find($id) ?? Event::first();
        if (!$event) {
            return response()->json(['message' => 'Acara tidak ditemukan.'], 404);
        }

        return response()->json([
            'event' => $event->toFrontendArray(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:64'],
            'title' => ['nullable', 'string', 'max:150'],
            'hosts' => ['required', 'string', 'max:150'],
            'date' => ['nullable', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'hashtag' => ['nullable', 'string', 'max:100'],
            'maxPhotosPerGuest' => ['nullable', 'integer', 'min:0', 'max:500'],
            'allowGalleryUpload' => ['nullable', 'boolean'],
            'defaultFrameStyle' => ['nullable', 'string', 'max:32'],
            'frameCaption' => ['nullable', 'string', 'max:255'],
            'coverImage' => ['nullable', 'string', 'max:255'],
        ]);

        $event = Event::create([
            'id' => $validated['id'] ?? (string) Str::uuid(),
            'title' => $validated['title'] ?? 'The Wedding Celebration',
            'hosts' => $validated['hosts'],
            'date' => $validated['date'] ?? now()->format('d F Y'),
            'venue' => $validated['venue'] ?? '',
            'description' => $validated['description'] ?? 'Abadikan momen tak terlupakan bersama kami!',
            'hashtag' => $validated['hashtag'] ?? '#' . Str::studly($validated['hosts']),
            'max_photos_per_guest' => $validated['maxPhotosPerGuest'] ?? 10,
            'allow_gallery_upload' => $validated['allowGalleryUpload'] ?? true,
            'default_frame_style' => $validated['defaultFrameStyle'] ?? 'polaroid',
            'frame_caption' => $validated['frameCaption'] ?? ($validated['hosts'] . ' • ' . ($validated['date'] ?? '')),
            'cover_image' => $validated['coverImage'] ?? '/dimas_devi_clean.jpg',
        ]);

        return response()->json([
            'event' => $event->toFrontendArray(),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $event = Event::findOrFail($id);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'hosts' => ['required', 'string', 'max:150'],
            'date' => ['required', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'hashtag' => ['nullable', 'string', 'max:100'],
            'maxPhotosPerGuest' => ['required', 'integer', 'min:0', 'max:500'],
            'allowGalleryUpload' => ['required', 'boolean'],
            'defaultFrameStyle' => ['required', 'string', 'max:32'],
            'frameCaption' => ['nullable', 'string', 'max:255'],
        ]);

        $event->update([
            'title' => $validated['title'] ?? $event->title,
            'hosts' => $validated['hosts'],
            'date' => $validated['date'],
            'venue' => $validated['venue'] ?? '',
            'description' => $validated['description'] ?? $event->description,
            'hashtag' => $validated['hashtag'] ?? '',
            'max_photos_per_guest' => $validated['maxPhotosPerGuest'],
            'allow_gallery_upload' => $validated['allowGalleryUpload'],
            'default_frame_style' => $validated['defaultFrameStyle'],
            'frame_caption' => $validated['frameCaption'] ?? $event->frame_caption,
        ]);

        return response()->json([
            'event' => $event->fresh()->toFrontendArray(),
        ]);
    }
}
