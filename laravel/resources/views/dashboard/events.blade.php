@extends('layouts.dashboard')

@section('title', 'Data Acara')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E8DFD3]">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#8F3E22]">Tabel `events`</span>
            <h2 class="font-serif-display text-3xl font-bold text-[#24211E] mt-1">Manajemen Acara</h2>
            <p class="text-sm text-[#7C6C58] mt-0.5">Kelola acara pernikahan/selebrasi, kuota tamu default, dan gaya bingkai.</p>
        </div>
        <button onclick="document.getElementById('addEventModal').classList.remove('hidden')"
                class="px-4 py-2 rounded-xl bg-[#8F3E22] hover:bg-[#78341C] text-white text-xs font-semibold shadow cursor-pointer">
            + Tambah Acara Baru
        </button>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @foreach($events as $event)
            <div class="bg-white rounded-3xl p-6 border border-[#E8DFD3] shadow-2xs space-y-4">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <span class="text-[11px] font-mono-code text-[#8C7A65]">{{ $event->id }}</span>
                        <h3 class="font-serif-display text-xl font-bold text-[#24211E] mt-0.5">
                            {{ $event->title }} {{ $event->hosts }}
                        </h3>
                        <p class="text-xs text-[#7C6C58]">{{ $event->date }} • {{ $event->venue }}</p>
                    </div>
                    <div class="flex gap-2 text-xs">
                        <span class="px-2.5 py-1 rounded-full bg-[#FAF7F2] border border-[#E8DFD3] font-semibold">
                            👤 {{ $event->users_count }}
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-[#FAF7F2] border border-[#E8DFD3] font-semibold">
                            📸 {{ $event->photos_count }}
                        </span>
                    </div>
                </div>

                <form method="POST" action="/dashboard/events/{{ $event->id }}" class="space-y-3 pt-2 border-t border-[#F0E8DC]">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Judul</label>
                            <input type="text" name="title" value="{{ $event->title }}" required class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Pasangan / Hosts</label>
                            <input type="text" name="hosts" value="{{ $event->hosts }}" required class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Tanggal</label>
                            <input type="text" name="date" value="{{ $event->date }}" required class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Hashtag</label>
                            <input type="text" name="hashtag" value="{{ $event->hashtag }}" class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                        </div>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Lokasi / Venue</label>
                        <input type="text" name="venue" value="{{ $event->venue }}" class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Kuota / Tamu (0 = Unlimited)</label>
                            <input type="number" name="max_photos_per_guest" value="{{ $event->max_photos_per_guest }}" min="0" required class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2]">
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-[#7C6C58] mb-1">Bingkai Default</label>
                            <select name="default_frame_style" class="w-full px-3 py-1.5 text-xs rounded-xl border border-[#DCD1C2] bg-white">
                                @foreach(['polaroid' => 'Classic Polaroid', 'film35mm' => '35mm Film', 'gold_luxury' => 'Gold Luxury', 'editorial' => 'Editorial', 'kraft' => 'Kraft'] as $val => $label)
                                    <option value="{{ $val }}" {{ $event->default_frame_style === $val ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#8F3E22] hover:bg-[#78341C] text-white text-xs font-semibold cursor-pointer">
                            Simpan Perubahan
                        </button>
                </form>
                        @if($events->count() > 1)
                            <form method="POST" action="/dashboard/events/{{ $event->id }}" onsubmit="return confirm('Hapus acara ini beserta semua fotonya?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-2 rounded-xl bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100 cursor-pointer">
                                    Hapus Acara
                                </button>
                            </form>
                        @endif
                    </div>
            </div>
        @endforeach
    </div>
</div>

<!-- Add Event Modal -->
<div id="addEventModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 border border-[#E8DFD3] shadow-2xl">
        <h3 class="font-serif-display text-xl font-bold text-[#24211E] mb-4">Buat Acara Baru</h3>
        <form method="POST" action="/dashboard/events" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Judul Acara</label>
                <input type="text" name="title" value="The Wedding of" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2]">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Nama Pasangan / Hosts</label>
                <input type="text" name="hosts" placeholder="Contoh: Maya & Roy" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2]">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Tanggal</label>
                    <input type="text" name="date" placeholder="12 Desember 2026" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2]">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Kuota Tamu</label>
                    <input type="number" name="max_photos_per_guest" value="10" min="0" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2]">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Lokasi / Venue</label>
                <input type="text" name="venue" placeholder="Jakarta" class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2]">
            </div>
            <input type="hidden" name="default_frame_style" value="polaroid">
            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="document.getElementById('addEventModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-[#7C6C58] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#8F3E22] text-white text-xs font-semibold cursor-pointer">
                    Buat Acara
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
