@extends('layouts.app')

@section('title', 'Unit Organisasi')

@section('content')
<div class="w-full">
    <x-card padding="false">
        <x-slot name="title">Unit Organisasi</x-slot>
        <x-slot name="subtitle">Sumber data: db_user.units (read-only).</x-slot>

        @if($error)
            <div class="mx-4 mt-4 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                <i class="bi bi-exclamation-triangle"></i> Gagal membaca db_user: {{ $error }}
            </div>
        @endif

        <div class="px-4 py-3 border-b border-gray-100">
            <form method="GET" class="flex flex-wrap gap-2 items-end">
                <div class="flex-1 min-w-[220px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Cari unit</label>
                    <input type="text" name="search" value="{{ $search }}" placeholder="Kode / nama unit..."
                           class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/30">
                </div>
                <input type="hidden" name="per_page" value="{{ $perPage }}">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Cari</button>
                <a href="{{ route('units.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </form>
        </div>

        <x-table
            :columns="['Kode Unit', 'Nama Unit', 'Deskripsi', 'Status', 'Jumlah Pengguna', 'Aksi']"
            :pagination="$units"
            :per-page="$perPage"
            empty="Tidak ada unit."
        >
            @foreach($units as $unit)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 font-mono text-xs whitespace-nowrap">{{ $unit->kode_unit ?? '—' }}</td>
                    <td class="px-4 py-2.5 font-semibold text-gray-800">
                        <a href="{{ route('units.show', $unit->id) }}" class="hover:text-sp-primary">{{ $unit->nama_unit ?? '—' }}</a>
                    </td>
                    <td class="px-4 py-2.5 text-xs text-gray-600 max-w-md">{{ $unit->deskripsi_unit ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ strtolower((string)($unit->status_unit ?? '')) === 'aktif' ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-100 text-gray-700' }}">
                            {{ $unit->status_unit ?? '—' }}
                        </span>
                    </td>
                    <td class="px-4 py-2.5 text-right">{{ $unit->user_count ?? 0 }}</td>
                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                        <a href="{{ route('units.show', $unit->id) }}" class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded hover:bg-sp-primary/5">Detail</a>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
