@extends('layouts.dashboard')

@section('title', 'Ringkasan Database')

@section('content')
<div class="space-y-8">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E8DFD3]">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#8F3E22]">Laravel Database Dashboard</span>
            <h2 class="font-serif-display text-3xl font-bold text-[#24211E] mt-1">Ringkasan Data Candid Cam</h2>
            <p class="text-sm text-[#7C6C58] mt-0.5">Monitoring real-time akun user, foto tersimpan, dan status koneksi MySQL.</p>
        </div>
        <div class="flex items-center gap-2 text-xs font-mono-code bg-white border border-[#E8DFD3] px-3.5 py-2 rounded-xl shadow-2xs">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>{{ strtoupper($dbInfo['connection']) }}: {{ $dbInfo['database'] }} ({{ $dbInfo['version'] }})</span>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-[#E8DFD3] shadow-2xs">
            <div class="text-xs font-semibold text-[#7C6C58] uppercase tracking-wider">Total Akun User</div>
            <div class="text-3xl font-bold font-serif-display text-[#24211E] mt-2">{{ $stats['total_users'] }}</div>
            <div class="text-xs text-[#8F3E22] mt-1">{{ $stats['total_guests'] }} akun tamu aktif</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#E8DFD3] shadow-2xs">
            <div class="text-xs font-semibold text-[#7C6C58] uppercase tracking-wider">Foto Tersimpan</div>
            <div class="text-3xl font-bold font-serif-display text-[#24211E] mt-2">{{ $stats['total_photos'] }}</div>
            <div class="text-xs text-[#7C6C58] mt-1">
                {{ number_format($stats['total_storage_bytes'] / 1024, 1) }} KB di storage lokal
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#E8DFD3] shadow-2xs">
            <div class="text-xs font-semibold text-[#7C6C58] uppercase tracking-wider">Total Suka (Likes)</div>
            <div class="text-3xl font-bold font-serif-display text-rose-600 mt-2">{{ $stats['total_likes'] }}</div>
            <div class="text-xs text-[#7C6C58] mt-1">{{ $stats['total_like_records'] }} interaksi tercatat</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-[#E8DFD3] shadow-2xs">
            <div class="text-xs font-semibold text-[#7C6C58] uppercase tracking-wider">Acara Aktif</div>
            <div class="text-3xl font-bold font-serif-display text-[#24211E] mt-2">{{ $stats['total_events'] }}</div>
            <div class="text-xs text-[#7C6C58] mt-1">Tabel `events` MySQL</div>
        </div>
    </div>

    <!-- Tables Overview + Recent Users -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Recent Users Table -->
        <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-[#E8DFD3] shadow-2xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="font-serif-display text-lg font-bold text-[#24211E]">Akun User Terbaru</h3>
                    <p class="text-xs text-[#7C6C58]">User yang baru masuk dan mendaftar lewat halaman input nama.</p>
                </div>
                <a href="/dashboard/users" class="text-xs font-semibold text-[#8F3E22] hover:underline">Lihat Semua →</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#E8DFD3] text-[#7C6C58] uppercase">
                            <th class="py-2.5 pr-3">Nama</th>
                            <th class="py-2.5 px-3">Role</th>
                            <th class="py-2.5 px-3">Foto</th>
                            <th class="py-2.5 px-3">Sisa Kuota</th>
                            <th class="py-2.5 pl-3">Terakhir Aktif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#F0E8DC]">
                        @forelse($recentUsers as $user)
                            <tr class="hover:bg-[#FAF7F2]">
                                <td class="py-3 pr-3">
                                    <div class="font-semibold text-[#24211E]">{{ $user->name }}</div>
                                    <div class="text-[11px] text-[#8C7A65] font-mono-code">{{ $user->username }}</div>
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $user->role === 'admin' ? 'bg-amber-100 text-amber-800' : 'bg-[#EAE0D3] text-[#5C4D3B]' }}">
                                        {{ $user->role }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 font-semibold">{{ $user->photos_count }}</td>
                                <td class="py-3 px-3">{{ $user->photos_remaining }}</td>
                                <td class="py-3 pl-3 text-[#7C6C58]">
                                    {{ $user->last_active_at?->diffForHumans() ?? $user->created_at?->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-[#8C7A65]">Belum ada user.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Database Schema Summary -->
        <div class="bg-white rounded-3xl p-6 border border-[#E8DFD3] shadow-2xs space-y-4">
            <h3 class="font-serif-display text-lg font-bold text-[#24211E]">Struktur Tabel MySQL</h3>
            <p class="text-xs text-[#7C6C58]">Ringkasan tabel di database <code class="font-mono-code bg-[#FAF7F2] px-1.5 py-0.5 rounded">{{ $dbInfo['database'] }}</code>:</p>

            <div class="space-y-2.5 text-xs">
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD3] flex items-center justify-between">
                    <div>
                        <div class="font-mono-code font-bold text-[#24211E]">users</div>
                        <div class="text-[11px] text-[#7C6C58]">Akun tamu & admin + kuota foto</div>
                    </div>
                    <span class="font-bold text-[#8F3E22]">{{ $stats['total_users'] }} rows</span>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD3] flex items-center justify-between">
                    <div>
                        <div class="font-mono-code font-bold text-[#24211E]">photos</div>
                        <div class="text-[11px] text-[#7C6C58]">Metadata foto, caption, filter & path</div>
                    </div>
                    <span class="font-bold text-[#8F3E22]">{{ $stats['total_photos'] }} rows</span>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD3] flex items-center justify-between">
                    <div>
                        <div class="font-mono-code font-bold text-[#24211E]">events</div>
                        <div class="text-[11px] text-[#7C6C58]">Konfigurasi acara & bingkai</div>
                    </div>
                    <span class="font-bold text-[#8F3E22]">{{ $stats['total_events'] }} rows</span>
                </div>
                <div class="p-3 rounded-xl bg-[#FAF7F2] border border-[#E8DFD3] flex items-center justify-between">
                    <div>
                        <div class="font-mono-code font-bold text-[#24211E]">photo_likes</div>
                        <div class="text-[11px] text-[#7C6C58]">Relasi like foto per akun user</div>
                    </div>
                    <span class="font-bold text-[#8F3E22]">{{ $stats['total_like_records'] }} rows</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Photos Preview -->
    <div class="bg-white rounded-3xl p-6 border border-[#E8DFD3] shadow-2xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="font-serif-display text-lg font-bold text-[#24211E]">Foto Terbaru di Database</h3>
                <p class="text-xs text-[#7C6C58]">Foto terbaru yang diambil atau diunggah tamu.</p>
            </div>
            <a href="/dashboard/photos" class="text-xs font-semibold text-[#8F3E22] hover:underline">Kelola Semua Foto →</a>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            @forelse($recentPhotos as $photo)
                <a href="/dashboard/photos" class="group block rounded-xl overflow-hidden border border-[#E8DFD3] bg-[#FAF7F2]">
                    <div class="aspect-[3/4] overflow-hidden bg-black/5">
                        <img src="{{ $photo->photo_url }}" alt="{{ $photo->guest_name }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                    </div>
                    <div class="p-2">
                        <div class="text-[11px] font-semibold truncate text-[#24211E]">{{ $photo->guest_name }}</div>
                        <div class="text-[10px] text-[#7C6C58]">❤️ {{ $photo->likes }} • {{ $photo->filter }}</div>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-8 text-center text-sm text-[#8C7A65]">Belum ada foto tersimpan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
