@extends('layouts.dashboard')

@section('title', 'Database Galeri Foto')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E8DFD3]">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#8F3E22]">Tabel `photos`</span>
            <h2 class="font-serif-display text-3xl font-bold text-[#24211E] mt-1">Database Galeri Foto</h2>
            <p class="text-sm text-[#7C6C58] mt-0.5">Semua foto yang diambil tamu tersimpan sebagai file & tercatat di database MySQL.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="/dashboard/export/photos"
               class="px-4 py-2 rounded-xl bg-white border border-[#DCD1C2] text-xs font-semibold text-[#24211E] hover:bg-[#F5EAD8]">
                ↓ Export CSV
            </a>
            <a href="/dashboard/photos?view={{ $viewMode === 'grid' ? 'table' : 'grid' }}&q={{ urlencode($search) }}&event_id={{ $eventId }}&filter={{ $filter }}"
               class="px-4 py-2 rounded-xl bg-[#24211E] text-white text-xs font-semibold">
                {{ $viewMode === 'grid' ? '☰ Mode Tabel' : '⊞ Mode Grid' }}
            </a>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="/dashboard/photos" class="bg-white rounded-2xl p-4 border border-[#E8DFD3] flex flex-wrap items-center gap-3">
        <input type="hidden" name="view" value="{{ $viewMode }}">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama pengunggah, caption, atau ID foto..."
               class="flex-1 min-w-[200px] px-3.5 py-2 text-xs rounded-xl border border-[#DCD1C2] outline-none focus:ring-2 focus:ring-[#8F3E22]">

        <select name="event_id" class="px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white outline-none">
            <option value="all" {{ $eventId === 'all' ? 'selected' : '' }}>Semua Acara</option>
            @foreach($events as $ev)
                <option value="{{ $ev->id }}" {{ $eventId === $ev->id ? 'selected' : '' }}>{{ $ev->hosts }}</option>
            @endforeach
        </select>

        <select name="filter" class="px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white outline-none">
            <option value="all" {{ $filter === 'all' ? 'selected' : '' }}>Semua Filter</option>
            <option value="kodak90s" {{ $filter === 'kodak90s' ? 'selected' : '' }}>Kodak 90s</option>
            <option value="fuji_clean" {{ $filter === 'fuji_clean' ? 'selected' : '' }}>Fuji Clean</option>
            <option value="bw_noir" {{ $filter === 'bw_noir' ? 'selected' : '' }}>Ilford B&amp;W</option>
            <option value="golden_hour" {{ $filter === 'golden_hour' ? 'selected' : '' }}>Golden Hour</option>
            <option value="vintage_warm" {{ $filter === 'vintage_warm' ? 'selected' : '' }}>Warm 70s</option>
            <option value="normal" {{ $filter === 'normal' ? 'selected' : '' }}>Natural</option>
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl bg-[#24211E] text-white text-xs font-semibold cursor-pointer">
            Cari
        </button>
    </form>

    @if($viewMode === 'table')
        <!-- Table View -->
        <div class="bg-white rounded-3xl border border-[#E8DFD3] shadow-2xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#FAF7F2] border-b border-[#E8DFD3] text-[#7C6C58] uppercase">
                        <tr>
                            <th class="py-3 px-4">Preview</th>
                            <th class="py-3 px-4">ID & Pengunggah</th>
                            <th class="py-3 px-4">Caption</th>
                            <th class="py-3 px-4">Filter / Bingkai</th>
                            <th class="py-3 px-4">Likes</th>
                            <th class="py-3 px-4">Storage</th>
                            <th class="py-3 px-4">Waktu</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0E8DC]">
                        @forelse($photos as $photo)
                            <tr class="hover:bg-[#FAF7F2]">
                                <td class="py-3 px-4">
                                    <img src="{{ $photo->photo_url }}" alt="Thumb" class="w-12 h-16 object-cover rounded-lg border border-[#E8DFD3]">
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold text-[#24211E]">{{ $photo->guest_name }}</div>
                                    <div class="text-[10px] text-[#8C7A65] font-mono-code">{{ $photo->id }}</div>
                                </td>
                                <td class="py-3 px-4 max-w-[200px] truncate">{{ $photo->caption ?: '-' }}</td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-[#FAF7F2] border border-[#E8DFD3]">{{ $photo->filter }}</span>
                                    <span class="text-[#8C7A65] ml-1">{{ $photo->frame_style }}</span>
                                </td>
                                <td class="py-3 px-4 font-semibold text-rose-600">❤️ {{ $photo->likes }}</td>
                                <td class="py-3 px-4 font-mono-code text-[11px] text-[#7C6C58]">
                                    {{ $photo->file_size ? number_format($photo->file_size / 1024, 1) . ' KB' : 'External URL' }}
                                </td>
                                <td class="py-3 px-4 text-[#7C6C58]">{{ $photo->created_at?->format('d M H:i') }}</td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                    <a href="{{ $photo->photo_url }}" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] border border-[#DCD1C2] text-[#24211E] hover:bg-[#F5EAD8]">
                                        Lihat
                                    </a>
                                    <form method="POST" action="/dashboard/photos/{{ $photo->id }}" class="inline"
                                          onsubmit="return confirm('Hapus foto ini permanen dari database & storage?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-10 text-center text-[#8C7A65]">Belum ada foto yang tersimpan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <!-- Grid View -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-5">
            @forelse($photos as $photo)
                <div class="bg-white rounded-2xl border border-[#E8DFD3] shadow-2xs overflow-hidden flex flex-col justify-between">
                    <div>
                        <a href="{{ $photo->photo_url }}" target="_blank" class="block aspect-[3/4] bg-black/5 overflow-hidden">
                            <img src="{{ $photo->photo_url }}" alt="{{ $photo->caption }}" class="w-full h-full object-cover hover:scale-105 transition-transform">
                        </a>
                        <div class="p-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-[#24211E] truncate">{{ $photo->guest_name }}</span>
                                <span class="text-xs font-bold text-rose-600">❤️ {{ $photo->likes }}</span>
                            </div>
                            <p class="text-xs text-[#615241] line-clamp-2">{{ $photo->caption ?: 'Tanpa caption' }}</p>
                            <div class="flex flex-wrap gap-1 pt-1 text-[10px] font-mono-code">
                                <span class="px-2 py-0.5 rounded bg-[#FAF7F2] border border-[#E8DFD3]">{{ $photo->filter }}</span>
                                <span class="px-2 py-0.5 rounded bg-[#FAF7F2] border border-[#E8DFD3]">{{ $photo->frame_style }}</span>
                                @if($photo->file_size)
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700">{{ number_format($photo->file_size / 1024, 0) }} KB</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="px-3.5 py-2.5 bg-[#FAF7F2] border-t border-[#E8DFD3] flex items-center justify-between text-xs">
                        <span class="text-[11px] text-[#8C7A65]">{{ $photo->created_at?->diffForHumans() }}</span>
                        <div class="flex items-center gap-2">
                            <a href="{{ $photo->photo_url }}" download class="text-[#24211E] font-semibold hover:underline">Unduh</a>
                            <form method="POST" action="/dashboard/photos/{{ $photo->id }}" class="inline"
                                  onsubmit="return confirm('Hapus foto ini dari database?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 font-semibold hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full bg-white rounded-3xl p-12 text-center border border-[#E8DFD3] text-[#8C7A65]">
                    Belum ada foto tersimpan di database.
                </div>
            @endforelse
        </div>
    @endif

    @if($photos->hasPages())
        <div class="pt-2">
            {{ $photos->links() }}
        </div>
    @endif
</div>
@endsection
