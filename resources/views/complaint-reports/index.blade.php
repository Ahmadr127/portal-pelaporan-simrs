@extends('layouts.app')

@section('title', 'Pelaporan Keluhan')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Pelaporan Keluhan</x-slot>
        <x-slot name="subtitle">Daftar pelaporan keluhan yang Anda buat.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('complaint-reports.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                <i class="bi bi-plus-lg"></i> Buat Pelaporan
            </a>
        </x-slot>

        @php
            $unitOptions = collect([['value' => '', 'label' => 'Semua Unit', 'search' => 'Semua Unit']])
                ->concat(collect($units)->map(fn ($unit) => [
                    'value' => (string) $unit->id,
                    'label' => $unit->nama_unit.($unit->kode_unit ? ' ('.$unit->kode_unit.')' : ''),
                    'search' => $unit->nama_unit,
                ]));
        @endphp

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2 items-end">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Keluhan / kategori / unit..."
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Kategori</label>
                <select name="category_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string)($filters['category_id'] ?? '') === (string)$cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Unit</label>
                <x-searchable-select
                    name="unit_id"
                    :options="$unitOptions"
                    :selected="$filters['unit_id'] ?? ''"
                    placeholder="Semua Unit"
                    class="mb-0"
                />
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div class="sm:col-span-2 lg:col-span-6 flex items-center justify-end gap-2 pt-1">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('complaint-reports.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Waktu', 'Unit', 'Kategori', 'Keluhan', 'Status Approval', 'Pelapor', 'Aksi']" :pagination="$reports" class="border-0 rounded-none shadow-none" empty="Belum ada pelaporan.">
            @foreach($reports as $report)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ $report->created_at?->format('d/m/Y H:i') }}</td>
                    <td class="px-4 py-2.5 text-sm">{{ $report->unit_name ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        @php $itemCount = $report->items->count(); @endphp
                        @if($itemCount > 0)
                            <div class="flex flex-wrap gap-1">
                                @foreach($report->items->take(2) as $it)
                                    <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">{{ $it->kategori_keluhan ?: ($it->category->name ?? '-') }}</span>
                                @endforeach
                                @if($itemCount > 2)<span class="text-[11px] text-gray-400">+{{ $itemCount - 2 }}</span>@endif
                            </div>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-semibold">{{ $report->kategori_keluhan ?: ($report->category->name ?? '—') }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-sm text-gray-700">
                        @php $first = $report->items->first(); @endphp
                        <div class="max-w-md truncate" title="{{ $first->keluhan ?? $report->keluhan }}">{{ $first->keluhan ?? $report->keluhan }}</div>
                        @if($itemCount > 1)<div class="text-[11px] text-gray-400 mt-0.5">{{ $itemCount }} keluhan</div>@endif
                    </td>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        @php $ap = $report->approval; @endphp
                        @if($ap)
                            @php
                                $apColor = match ($ap->status) {
                                    'draft' => 'bg-gray-100 text-gray-700',
                                    'submitted' => 'bg-sky-100 text-sky-800',
                                    'review' => 'bg-blue-100 text-blue-800',
                                    'revision' => 'bg-amber-100 text-amber-800',
                                    'approved' => 'bg-emerald-100 text-emerald-800',
                                    'implementation' => 'bg-indigo-100 text-indigo-800',
                                    'go_live' => 'bg-sp-primary/15 text-sp-primary',
                                    'rejected' => 'bg-red-100 text-red-800',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp
                            @if(auth()->user()->canAccessApprovals())
                                <a href="{{ route('approvals.show', $ap) }}" class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $apColor }}">{{ $ap->statusLabel() }}</a>
                            @else
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $apColor }}">{{ $ap->statusLabel() }}</span>
                            @endif
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs">{{ $report->creator->name ?? $report->creator->username ?? '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('complaint-reports.show', $report) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            <a href="{{ route('complaint-reports.edit', $report) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                            <form action="{{ route('complaint-reports.destroy', $report) }}" method="POST" onsubmit="return confirm('Hapus pelaporan ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-red-600 hover:underline text-xs font-semibold">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
