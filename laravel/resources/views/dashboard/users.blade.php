@extends('layouts.dashboard')

@section('title', 'Manajemen Akun User')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-[#E8DFD3]">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-[#8F3E22]">Tabel `users`</span>
            <h2 class="font-serif-display text-3xl font-bold text-[#24211E] mt-1">Akun User & Tamu</h2>
            <p class="text-sm text-[#7C6C58] mt-0.5">Kelola akun tamu yang masuk, sisa kuota foto, dan role pengguna.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="/dashboard/export/users"
               class="px-4 py-2 rounded-xl bg-white border border-[#DCD1C2] text-xs font-semibold text-[#24211E] hover:bg-[#F5EAD8] transition-colors">
                ↓ Export CSV
            </a>
            <button onclick="document.getElementById('addUserModal').classList.remove('hidden')"
                    class="px-4 py-2 rounded-xl bg-[#8F3E22] hover:bg-[#78341C] text-white text-xs font-semibold shadow cursor-pointer">
                + Tambah Akun User
            </button>
        </div>
    </div>

    <!-- Filters -->
    <form method="GET" action="/dashboard/users" class="bg-white rounded-2xl p-4 border border-[#E8DFD3] flex flex-wrap items-center gap-3">
        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, username, atau email..."
               class="flex-1 min-w-[200px] px-3.5 py-2 text-xs rounded-xl border border-[#DCD1C2] outline-none focus:ring-2 focus:ring-[#8F3E22]">

        <select name="role" class="px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white outline-none">
            <option value="all" {{ $role === 'all' ? 'selected' : '' }}>Semua Role</option>
            <option value="guest" {{ $role === 'guest' ? 'selected' : '' }}>Guest (Tamu)</option>
            <option value="host" {{ $role === 'host' ? 'selected' : '' }}>Host</option>
            <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Admin</option>
        </select>

        <select name="event_id" class="px-3 py-2 text-xs rounded-xl border border-[#DCD1C2] bg-white outline-none">
            <option value="all" {{ $eventId === 'all' ? 'selected' : '' }}>Semua Acara</option>
            @foreach($events as $ev)
                <option value="{{ $ev->id }}" {{ $eventId === $ev->id ? 'selected' : '' }}>{{ $ev->hosts }}</option>
            @endforeach
        </select>

        <button type="submit" class="px-4 py-2 rounded-xl bg-[#24211E] text-white text-xs font-semibold cursor-pointer">
            Filter
        </button>
        @if($search || $role !== 'all' || $eventId !== 'all')
            <a href="/dashboard/users" class="px-3 py-2 text-xs text-[#8F3E22] hover:underline">Reset</a>
        @endif
    </form>

    <!-- Users Table -->
    <div class="bg-white rounded-3xl border border-[#E8DFD3] shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-[#FAF7F2] border-b border-[#E8DFD3] text-[#7C6C58] uppercase">
                    <tr>
                        <th class="py-3.5 px-4">ID</th>
                        <th class="py-3.5 px-4">Nama & Username</th>
                        <th class="py-3.5 px-4">Role</th>
                        <th class="py-3.5 px-4">Acara</th>
                        <th class="py-3.5 px-4">Foto Diupload</th>
                        <th class="py-3.5 px-4">Sisa Kuota</th>
                        <th class="py-3.5 px-4">Terakhir Aktif</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0E8DC]">
                    @forelse($users as $user)
                        <tr class="hover:bg-[#FAF7F2]/70">
                            <td class="py-3.5 px-4 font-mono-code text-[#8C7A65]">#{{ $user->id }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-[#24211E] text-sm">{{ $user->name }}</div>
                                <div class="text-[11px] text-[#8C7A65] font-mono-code">{{ $user->username }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $user->role === 'admin' ? 'bg-amber-100 text-amber-800' : ($user->role === 'host' ? 'bg-purple-100 text-purple-800' : 'bg-[#EAE0D3] text-[#5C4D3B]') }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#5C4D3B]">{{ $user->event?->hosts ?? '-' }}</td>
                            <td class="py-3.5 px-4 font-bold text-[#24211E]">{{ $user->photos_count }} foto</td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold {{ $user->photos_remaining <= 1 ? 'text-rose-600' : 'text-emerald-700' }}">
                                    {{ $user->photos_remaining }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-[#7C6C58]">
                                {{ $user->last_active_at?->format('d M Y H:i') ?? $user->created_at?->format('d M Y H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-2 whitespace-nowrap">
                                <button
                                    onclick="openEditUser({{ $user->id }}, '{{ addslashes($user->name) }}', '{{ $user->role }}', {{ $user->photos_remaining }})"
                                    class="px-2.5 py-1 rounded-lg bg-[#FAF7F2] border border-[#DCD1C2] text-[#24211E] hover:bg-[#F5EAD8] cursor-pointer font-medium">
                                    Edit
                                </button>
                                <form method="POST" action="/dashboard/users/{{ $user->id }}" class="inline"
                                      onsubmit="return confirm('Hapus akun user {{ addslashes($user->name) }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-red-50 border border-red-200 text-red-700 hover:bg-red-100 cursor-pointer font-medium">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-[#8C7A65]">Tidak ada data user yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-4 border-t border-[#E8DFD3]">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>

<!-- Modal Add User -->
<div id="addUserModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 border border-[#E8DFD3] shadow-2xl">
        <h3 class="font-serif-display text-xl font-bold text-[#24211E] mb-4">Tambah Akun User Baru</h3>
        <form method="POST" action="/dashboard/users" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Nama Lengkap</label>
                <input type="text" name="name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2] outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Role</label>
                    <select name="role" class="w-full px-3 py-2 text-sm rounded-xl border border-[#DCD1C2] bg-white outline-none">
                        <option value="guest">Guest (Tamu)</option>
                        <option value="host">Host</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Kuota Foto</label>
                    <input type="number" name="photos_remaining" value="10" min="0" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2] outline-none">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Acara</label>
                <select name="event_id" class="w-full px-3 py-2 text-sm rounded-xl border border-[#DCD1C2] bg-white outline-none">
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}">{{ $ev->hosts }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('addUserModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-[#7C6C58] hover:bg-[#FAF7F2] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#8F3E22] text-white text-xs font-semibold cursor-pointer">
                    Simpan User
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit User -->
<div id="editUserModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-3xl max-w-md w-full p-6 border border-[#E8DFD3] shadow-2xl">
        <h3 class="font-serif-display text-xl font-bold text-[#24211E] mb-4">Edit Akun User</h3>
        <form id="editUserForm" method="POST" action="" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Nama</label>
                <input id="editUserName" type="text" name="name" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2] outline-none">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Role</label>
                    <select id="editUserRole" name="role" class="w-full px-3 py-2 text-sm rounded-xl border border-[#DCD1C2] bg-white outline-none">
                        <option value="guest">Guest</option>
                        <option value="host">Host</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#6B5E4F] uppercase mb-1">Sisa Kuota</label>
                    <input id="editUserQuota" type="number" name="photos_remaining" min="0" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-[#DCD1C2] outline-none">
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl text-xs font-semibold text-[#7C6C58] hover:bg-[#FAF7F2] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-[#8F3E22] text-white text-xs font-semibold cursor-pointer">
                    Perbarui
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditUser(id, name, role, quota) {
    document.getElementById('editUserForm').action = '/dashboard/users/' + id;
    document.getElementById('editUserName').value = name;
    document.getElementById('editUserRole').value = role;
    document.getElementById('editUserQuota').value = quota;
    document.getElementById('editUserModal').classList.remove('hidden');
}
</script>
@endsection
