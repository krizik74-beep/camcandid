<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard Database') — Candid Cam Laravel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #FAF7F2; color: #24211E; }
        .font-serif-display { font-family: 'Playfair Display', serif; }
        .font-mono-code { font-family: 'Space Mono', monospace; }
    </style>
</head>
<body class="min-h-screen flex flex-col lg:flex-row">
    <!-- Sidebar -->
    <aside class="w-full lg:w-64 bg-[#24211E] text-[#F5EFE6] flex-shrink-0 flex flex-col justify-between">
        <div>
            <div class="px-6 py-6 border-b border-white/10">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#8F3E22] flex items-center justify-center text-white font-bold shadow">
                        📸
                    </div>
                    <div>
                        <h1 class="font-serif-display text-lg font-bold leading-tight">Candid Cam</h1>
                        <p class="text-[11px] text-[#C8B9A6]">Laravel Database Panel</p>
                    </div>
                </div>
            </div>

            <nav class="p-4 space-y-1.5 text-sm">
                <a href="/dashboard"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-colors {{ request()->is('dashboard') || request()->is('/') ? 'bg-[#8F3E22] text-white font-semibold' : 'text-[#D8C7B2] hover:bg-white/10' }}">
                    <span>📊</span>
                    <span>Ringkasan Database</span>
                </a>
                <a href="/dashboard/users"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-colors {{ request()->is('dashboard/users*') ? 'bg-[#8F3E22] text-white font-semibold' : 'text-[#D8C7B2] hover:bg-white/10' }}">
                    <span>👤</span>
                    <span>Akun User</span>
                </a>
                <a href="/dashboard/photos"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-colors {{ request()->is('dashboard/photos*') ? 'bg-[#8F3E22] text-white font-semibold' : 'text-[#D8C7B2] hover:bg-white/10' }}">
                    <span>🖼️</span>
                    <span>Galeri & Foto</span>
                </a>
                <a href="/dashboard/events"
                   class="flex items-center gap-3 px-4 py-2.5 rounded-xl transition-colors {{ request()->is('dashboard/events*') ? 'bg-[#8F3E22] text-white font-semibold' : 'text-[#D8C7B2] hover:bg-white/10' }}">
                    <span>💍</span>
                    <span>Data Acara</span>
                </a>
            </nav>

            <div class="px-4 pt-2">
                <div class="rounded-xl bg-white/5 border border-white/10 p-3.5 space-y-2">
                    <div class="text-[10px] uppercase tracking-wider text-[#C8B9A6] font-bold">Ekspor CSV</div>
                    <div class="flex flex-col gap-1.5 text-xs">
                        <a href="/dashboard/export/users" class="text-[#F5EAD8] hover:underline flex items-center justify-between">
                            <span>Export Tabel Users</span>
                            <span>↓</span>
                        </a>
                        <a href="/dashboard/export/photos" class="text-[#F5EAD8] hover:underline flex items-center justify-between">
                            <span>Export Tabel Photos</span>
                            <span>↓</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 border-t border-white/10 space-y-2">
            <a href="http://localhost:5173"
               class="w-full py-2.5 px-3 rounded-xl bg-[#F5EAD8] text-[#24211E] hover:bg-white text-xs font-semibold flex items-center justify-center gap-2 transition-colors">
                <span>🌐</span>
                <span>Buka Website Tamu</span>
            </a>
            <p class="text-[10px] text-center text-[#9B8B78]">
                Laravel {{ app()->version() }} • MySQL Database
            </p>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-4 sm:p-8 max-w-7xl mx-auto w-full">
        @if(session('success'))
            <div class="mb-6 px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                <span>✅ {{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
                ⚠️ {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
