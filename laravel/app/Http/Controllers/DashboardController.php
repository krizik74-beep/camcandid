<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Photo;
use App\Models\PhotoLike;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total_users' => User::count(),
            'total_guests' => User::where('role', 'guest')->count(),
            'total_photos' => Photo::count(),
            'total_likes' => (int) Photo::sum('likes'),
            'total_events' => Event::count(),
            'total_storage_bytes' => (int) Photo::sum('file_size'),
            'total_like_records' => PhotoLike::count(),
        ];

        $recentUsers = User::with('event')
            ->withCount('photos')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $recentPhotos = Photo::with(['user', 'event'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $events = Event::withCount(['photos', 'users'])->get();

        $dbInfo = [
            'connection' => config('database.default'),
            'database' => config('database.connections.mysql.database'),
            'host' => config('database.connections.mysql.host'),
            'version' => rescue(fn () => DB::selectOne('SELECT VERSION() as v')->v ?? 'MySQL', 'MySQL'),
        ];

        return view('dashboard.index', compact('stats', 'recentUsers', 'recentPhotos', 'events', 'dbInfo'));
    }

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', 'all');
        $eventId = (string) $request->query('event_id', 'all');

        $query = User::with('event')->withCount('photos')->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role !== 'all' && $role !== '') {
            $query->where('role', $role);
        }

        if ($eventId !== 'all' && $eventId !== '') {
            $query->where('event_id', $eventId);
        }

        $users = $query->paginate(15)->withQueryString();
        $events = Event::orderBy('hosts')->get();

        return view('dashboard.users', compact('users', 'events', 'search', 'role', 'eventId'));
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'in:guest,host,admin'],
            'event_id' => ['nullable', 'string', 'exists:events,id'],
            'photos_remaining' => ['required', 'integer', 'min:0', 'max:9999'],
            'email' => ['nullable', 'email', 'unique:users,email'],
        ]);

        User::create([
            'name' => trim($validated['name']),
            'username' => (Str::slug($validated['name']) ?: 'user') . '-' . Str::lower(Str::random(4)),
            'email' => $validated['email'] ?? null,
            'role' => $validated['role'],
            'event_id' => $validated['event_id'] ?? Event::first()?->id,
            'photos_remaining' => $validated['photos_remaining'],
            'session_token' => Str::random(40),
            'last_active_at' => now(),
        ]);

        return back()->with('success', 'Akun user baru berhasil ditambahkan ke database.');
    }

    public function updateUser(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'role' => ['required', 'in:guest,host,admin'],
            'photos_remaining' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        $user->update($validated);

        return back()->with('success', "Data user \"{$user->name}\" berhasil diperbarui.");
    }

    public function destroyUser(int $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $name = $user->name;
        $user->delete();

        return back()->with('success', "Akun user \"{$name}\" berhasil dihapus.");
    }

    public function photos(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $eventId = (string) $request->query('event_id', 'all');
        $filter = (string) $request->query('filter', 'all');
        $viewMode = (string) $request->query('view', 'grid');

        $query = Photo::with(['user', 'event'])->orderByDesc('created_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('guest_name', 'like', "%{$search}%")
                    ->orWhere('caption', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%");
            });
        }

        if ($eventId !== 'all' && $eventId !== '') {
            $query->where('event_id', $eventId);
        }

        if ($filter !== 'all' && $filter !== '') {
            $query->where('filter', $filter);
        }

        $photos = $query->paginate(16)->withQueryString();
        $events = Event::orderBy('hosts')->get();

        return view('dashboard.photos', compact('photos', 'events', 'search', 'eventId', 'filter', 'viewMode'));
    }

    public function destroyPhoto(string $id): RedirectResponse
    {
        $photo = Photo::findOrFail($id);

        if ($photo->photo_path && Storage::disk('public')->exists($photo->photo_path)) {
            Storage::disk('public')->delete($photo->photo_path);
        }

        $photo->delete();

        return back()->with('success', 'Foto berhasil dihapus dari database dan penyimpanan.');
    }

    public function events(): View
    {
        $events = Event::withCount(['photos', 'users'])->orderByDesc('created_at')->get();

        return view('dashboard.events', compact('events'));
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'hosts' => ['required', 'string', 'max:150'],
            'date' => ['required', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:255'],
            'hashtag' => ['nullable', 'string', 'max:100'],
            'max_photos_per_guest' => ['required', 'integer', 'min:0', 'max:500'],
            'default_frame_style' => ['required', 'string', 'max:32'],
        ]);

        Event::create([
            'id' => (string) Str::uuid(),
            'title' => $validated['title'],
            'hosts' => $validated['hosts'],
            'date' => $validated['date'],
            'venue' => $validated['venue'] ?? '',
            'hashtag' => $validated['hashtag'] ?? '#' . Str::studly($validated['hosts']),
            'description' => 'Abadikan momen tak terlupakan bersama kami!',
            'max_photos_per_guest' => $validated['max_photos_per_guest'],
            'allow_gallery_upload' => true,
            'default_frame_style' => $validated['default_frame_style'],
            'frame_caption' => $validated['hosts'] . ' • ' . $validated['date'],
            'cover_image' => '/dimas_devi_clean.jpg',
        ]);

        return back()->with('success', 'Acara baru berhasil ditambahkan.');
    }

    public function updateEvent(Request $request, string $id): RedirectResponse
    {
        $event = Event::findOrFail($id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'hosts' => ['required', 'string', 'max:150'],
            'date' => ['required', 'string', 'max:100'],
            'venue' => ['nullable', 'string', 'max:255'],
            'hashtag' => ['nullable', 'string', 'max:100'],
            'max_photos_per_guest' => ['required', 'integer', 'min:0', 'max:500'],
            'default_frame_style' => ['required', 'string', 'max:32'],
        ]);

        $event->update($validated);

        return back()->with('success', "Pengaturan acara \"{$event->hosts}\" berhasil disimpan.");
    }

    public function destroyEvent(string $id): RedirectResponse
    {
        if (Event::count() <= 1) {
            return back()->with('error', 'Minimal harus ada 1 acara aktif di database.');
        }

        $event = Event::findOrFail($id);
        $event->delete();

        return back()->with('success', 'Acara berhasil dihapus.');
    }

    public function exportUsers(): StreamedResponse
    {
        $users = User::with('event')->withCount('photos')->orderBy('id')->get();

        return response()->streamDownload(function () use ($users) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Nama', 'Username', 'Role', 'Acara', 'Jumlah Foto', 'Sisa Kuota', 'Terakhir Aktif', 'Dibuat']);
            foreach ($users as $u) {
                fputcsv($handle, [
                    $u->id,
                    $u->name,
                    $u->username,
                    $u->role,
                    $u->event?->hosts ?? '-',
                    $u->photos_count,
                    $u->photos_remaining,
                    $u->last_active_at?->toDateTimeString() ?? '-',
                    $u->created_at?->toDateTimeString() ?? '-',
                ]);
            }
            fclose($handle);
        }, 'candidcam-users-' . now()->format('Ymd-His') . '.csv');
    }

    public function exportPhotos(): StreamedResponse
    {
        $photos = Photo::with(['event', 'user'])->orderByDesc('created_at')->get();

        return response()->streamDownload(function () use ($photos) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Acara', 'Pengunggah', 'User ID', 'Caption', 'Filter', 'Bingkai', 'Likes', 'Ukuran (Bytes)', 'URL', 'Waktu']);
            foreach ($photos as $p) {
                fputcsv($handle, [
                    $p->id,
                    $p->event?->hosts ?? '-',
                    $p->guest_name,
                    $p->user_id ?? '-',
                    $p->caption,
                    $p->filter,
                    $p->frame_style,
                    $p->likes,
                    $p->file_size ?? 0,
                    $p->photo_url,
                    $p->created_at?->toDateTimeString() ?? '-',
                ]);
            }
            fclose($handle);
        }, 'candidcam-photos-' . now()->format('Ymd-His') . '.csv');
    }
}
