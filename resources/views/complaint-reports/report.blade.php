@extends('layouts.app')

@section('title', 'Report Pelaporan')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">Report Pelaporan</x-slot>
        <x-slot name="subtitle">Seluruh pelaporan keluhan dari semua pengguna, lengkap dengan status persetujuan, timeline, dan progres tindak lanjut.</x-slot>
        <x-slot name="actions">
            @php
                $exportParams = array_filter($filters, fn ($value) => $value !== null && $value !== '');
            @endphp
            <a href="{{ route('report-complaints.export.pdf', $exportParams) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-red-600 border border-red-200 rounded-md bg-white hover:bg-red-50 transition-colors">
                <i class="bi bi-file-earmark-pdf"></i> PDF
            </a>
            <a href="{{ route('report-complaints.export.excel', $exportParams) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-emerald-700 border border-emerald-200 rounded-md bg-white hover:bg-emerald-50 transition-colors">
                <i class="bi bi-file-earmark-excel"></i> Excel
            </a>
            <a href="{{ route('complaint-reports.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                <i class="bi bi-person-lines-fill"></i> Pelaporan Saya
            </a>
            @if(auth()->user()->hasPermission('manage_complaint_reports'))
                <a href="{{ route('complaint-reports.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-plus-lg"></i> Buat Pelaporan
                </a>
            @endif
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
                <a href="{{ route('report-complaints.index') }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Waktu', 'Unit', 'Kategori', 'Keluhan', 'Pelapor', 'Status Approval', 'Tahap & Progres', 'Target Go Live', 'Aksi']" :pagination="$reports" class="border-0 rounded-none shadow-none" empty="Belum ada pelaporan.">
            @foreach($reports as $report)
                @php
                    $ap = $report->approval;
                    $canManageApproval = $ap
                        && $ap->isEditable()
                        && (
                            auth()->user()->hasPermission('approve_approvals')
                            || (auth()->user()->hasPermission('manage_approvals') && (int) $report->created_by === (int) auth()->id())
                        );
                @endphp
                <tr class="hover:bg-gray-50 align-top">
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

                    @include('complaint-reports.partials.approval-meta', ['report' => $report])

                    <td class="px-4 py-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($ap)
                                <a href="{{ route('approvals.show', $ap) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @else
                                <a href="{{ route('report-complaints.show', $report) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                            @endif
                            @if($canManageApproval)
                                <a href="{{ route('approvals.edit', $ap) }}" class="text-sp-primary hover:underline text-xs font-semibold">Persetujuan</a>
                            @endif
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
