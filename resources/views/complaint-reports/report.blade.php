@extends('layouts.app')

@section('title', 'Report Pelaporan')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Report Pelaporan</x-slot>
        <x-slot name="subtitle">Seluruh pelaporan keluhan dari semua pengguna.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('complaint-reports.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-person-lines-fill"></i> Pelaporan Saya
            </a>
            @if(auth()->user()->hasPermission('manage_complaint_reports'))
                <a href="{{ route('complaint-reports.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-plus-lg"></i> Buat Pelaporan
                </a>
            @endif
        </x-slot>

        <form method="GET" class="px-4 py-3 border-b border-gray-100 grid grid-cols-1 md:grid-cols-4 gap-2 items-end">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Cari</label>
                <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Keluhan / kategori / unit / pelapor..."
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
                <select name="unit_id" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua</option>
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected((string)($filters['unit_id'] ?? '') === (string)$unit->id)>{{ $unit->nama_unit }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Bulan</label>
                <input type="month" name="month" value="{{ $filters['month'] ?? '' }}" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
            </div>
            <div class="flex items-end gap-2">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route('report-complaints.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Waktu', 'Unit', 'Kategori', 'Keluhan', 'Pelapor', 'Aksi']" :pagination="$reports" class="border-0 rounded-none shadow-none" empty="Belum ada pelaporan.">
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
                    <td class="px-4 py-2.5 text-xs">{{ $report->creator->name ?? $report->creator->username ?? '—' }}</td>
                    <td class="px-4 py-2.5">
                        <div class="flex items-center gap-2">
                            <a href="{{ route('report-complaints.show', $report) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @if(auth()->user()->hasPermission('manage_complaint_reports'))
                                <a href="{{ route('complaint-reports.edit', $report) }}" class="text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                                <form action="{{ route('complaint-reports.destroy', $report) }}" method="POST" onsubmit="return confirm('Hapus pelaporan ini?')">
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
