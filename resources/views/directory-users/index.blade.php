@extends('layouts.app')

@section('title', 'Pengguna (db_user)')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Pengguna</x-slot>
        <x-slot name="subtitle">Master pengguna dari <code>db_user</code> (sumber kebenaran). CRUD langsung ke db_user.</x-slot>
        <x-slot name="actions">
            @if(auth()->user()->hasPermission('manage_users'))
                <a href="{{ route('directory-users.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-person-plus"></i> Tambah Pengguna
                </a>
            @endif
        </x-slot>

        @if($error)
            <div class="mx-4 mt-3 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Tidak dapat membaca <code>db_user</code>: {{ $error }}
                <div class="mt-1">Periksa <code>DB_USER_*</code> pada <code>.env</code>.</div>
            </div>
        @endif

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-2 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Pencarian</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Nama, NIP, username, email, unit..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Unit</label>
                    <select name="unit_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                        <option value="">Semua</option>
                        @foreach($units as $unit)
                            <option value="{{ $unit->id }}" {{ (string) ($unitId ?? request('unit_id')) === (string) $unit->id ? 'selected' : '' }}>{{ $unit->nama_unit }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i></button>
                <a href="{{ route('directory-users.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Nama Lengkap', 'NIP', 'Username', 'Email', 'Unit Kerja', 'Status Unit', 'Aksi']" :pagination="$users" class="border-0 rounded-none shadow-none" empty="Tidak ada pengguna.">
            @foreach($users as $user)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5">
                        <a href="{{ route('directory-users.show', $user->id) }}" class="font-semibold text-sp-navy hover:underline">{{ $user->nama_lengkap }}</a>
                    </td>
                    <td class="px-4 py-2.5 text-xs font-mono">{{ $user->nip ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->username }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->email }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        <div class="font-semibold text-gray-700">{{ $user->nama_unit ?: '—' }}</div>
                        <div class="text-[11px] text-gray-400">{{ $user->kode_unit }}</div>
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $user->status_unit ?: '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('directory-users.show', $user->id) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @if(auth()->user()->hasPermission('manage_users'))
                                <a href="{{ route('directory-users.edit', $user->id) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                                <form action="{{ route('directory-users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus pengguna ini dari db_user?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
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
