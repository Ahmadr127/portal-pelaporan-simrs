@extends('layouts.app')

@section('title', 'Manajemen Role')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Manajemen Role</x-slot>
        <x-slot name="subtitle">Kelola role dan hak akses pengguna.</x-slot>
        <x-slot name="actions">
            <form method="GET" action="{{ route('roles.index') }}" class="relative">
                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari role..."
                       class="pl-8 pr-3 py-1.5 text-sm border border-gray-300 rounded-full bg-gray-50 focus:bg-white focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary outline-none transition-colors w-44">
            </form>
            <a href="{{ route('roles.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors whitespace-nowrap">
                <i class="bi bi-plus-lg"></i> Tambah Role
            </a>
        </x-slot>

        <x-table :columns="['Role', 'Nama', 'Deskripsi', 'Status', 'Permission', 'Pengguna', 'Aksi']"
                 :pagination="$roles" class="border-0 rounded-none shadow-none" empty="Belum ada role.">
            @foreach($roles as $role)
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-gray-800">{{ $role->display_name }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <span class="inline-flex px-2 py-0.5 text-xs font-mono rounded bg-gray-100 text-gray-700">{{ $role->name }}</span>
                    </td>
                    <td class="px-4 py-3 text-sm text-gray-600">
                        <span class="block max-w-xs truncate" title="{{ $role->description }}">{{ $role->description ?: '—' }}</span>
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        @if($role->is_active)
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Aktif</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-gray-200 text-gray-700">Nonaktif</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm">{{ $role->permissions->count() }}</td>
                    <td class="px-4 py-3 whitespace-nowrap text-sm">{{ $role->users_count }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('roles.edit', $role) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>

                            @if($role->users_count > 0)
                                <span class="text-gray-400 text-xs" title="Tidak dapat dihapus karena masih digunakan pengguna">
                                    <i class="bi bi-lock"></i>
                                </span>
                            @else
                                <form action="{{ route('roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Hapus role ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
