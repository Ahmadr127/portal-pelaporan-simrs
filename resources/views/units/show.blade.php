@extends('layouts.app')

@section('title', 'Detail Unit')

@section('content')
<div class="w-full space-y-4">
    <div>
        <a href="{{ route('units.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
        <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Unit</h1>
        <p class="text-sm text-gray-500">Sumber: db_user.units (read-only)</p>
    </div>

    <x-card>
        <x-slot name="title">Informasi Unit</x-slot>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="md:col-span-2">
                <div class="text-xs text-gray-500">Nama Unit</div>
                <div class="font-semibold">{{ $unit->nama_unit ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Kode Unit</div>
                <div class="font-mono">{{ $unit->kode_unit ?? '—' }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Status</div>
                <div>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ strtolower((string)($unit->status_unit ?? '')) === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                        {{ $unit->status_unit ?? '—' }}
                    </span>
                </div>
            </div>
            <div>
                <div class="text-xs text-gray-500">Jumlah Pengguna</div>
                <div class="font-semibold">{{ $unit->user_count ?? 0 }}</div>
            </div>
            <div>
                <div class="text-xs text-gray-500">ID db_user</div>
                <div class="font-mono">{{ $unit->id }}</div>
            </div>
            <div class="md:col-span-2">
                <div class="text-xs text-gray-500">Deskripsi</div>
                <div>{{ $unit->deskripsi_unit ?? '—' }}</div>
            </div>
        </div>
    </x-card>

    <x-card padding="false">
        <x-slot name="title">Anggota Unit</x-slot>
        <x-slot name="subtitle">{{ $unit->user_count ?? 0 }} pengguna terdaftar di unit ini.</x-slot>

        @if($error)
            <div class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Gagal membaca anggota dari db_user: {{ $error }}
            </div>
        @endif

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" action="{{ route('units.show', $unit->id) }}" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari anggota</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Nama / NIP / username / email..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('units.show', ['unit' => $unit->id, 'per_page' => $perPage]) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['Nama', 'NIP', 'Username', 'Email', 'Aksi']"
            :pagination="$members"
            :per-page="$perPage"
            empty="Tidak ada anggota pada unit ini."
        >
            @foreach($members as $member)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-semibold text-gray-800">{{ $member->nama_lengkap ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $member->nip ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs font-mono">{{ $member->username ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $member->email ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <a href="{{ route('directory-users.show', $member->id) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
