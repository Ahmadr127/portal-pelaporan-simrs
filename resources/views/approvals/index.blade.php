@extends('layouts.app')

@section('title', $ownOnly ? 'Approval Saya' : 'Semua Approval')

@section('content')
<div class="space-y-4">
    <x-card padding="false">
        <x-slot name="title">{{ $ownOnly ? 'Approval Saya' : 'Semua Approval' }}</x-slot>
        <x-slot name="subtitle">
            {{ $ownOnly
                ? 'Keputusan approval atas keluhan yang Anda laporkan, beserta timeline tindak lanjut sampai Go Live.'
                : 'Seluruh keputusan approval atas keluhan dari semua pengguna beserta milestone-nya.' }}
        </x-slot>
        <x-slot name="actions">
            @if($ownOnly)
                <a href="{{ route('complaint-reports.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark transition-colors">
                    <i class="bi bi-plus-lg"></i> Buat Pelaporan
                </a>
            @endif
            @if($ownOnly && auth()->user()->canViewAllApprovals())
                <a href="{{ route('approvals-all.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50 transition-colors">
                    <i class="bi bi-clipboard-check"></i> Semua Approval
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
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua Status</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected((string)($filters['status'] ?? '') === (string)$value)>{{ $label }}</option>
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
                <label class="block text-xs font-semibold text-gray-600 mb-1">Prioritas</label>
                <select name="priority" class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md">
                    <option value="">Semua Prioritas</option>
                    @foreach($priorities as $value => $label)
                        <option value="{{ $value }}" @selected((string)($filters['priority'] ?? '') === (string)$value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tahun Go Live</label>
                <input type="number" name="year" min="2000" max="2100" value="{{ $filters['year'] ?? '' }}" placeholder="Semua"
                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            </div>
            <div class="sm:col-span-2 lg:col-span-6 flex items-center justify-end gap-2 pt-1">
                <button class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"><i class="bi bi-search"></i> Filter</button>
                <a href="{{ route($routeName) }}" class="px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Reset</a>
            </div>
        </form>

        <x-table :columns="['Keluhan', 'Unit', 'Pelapor', 'Tahap Saat Ini', 'Target Go Live', 'Status', 'Aksi']" :pagination="$approvals" class="border-0 rounded-none shadow-none" empty="Belum ada approval. Approval terbentuk otomatis saat keluhan dilaporkan.">
            @foreach($approvals as $approval)
                @php
                    $stage = $approval->currentStage();
                    $days = $approval->daysToGoLive();
                    $isDone = $approval->status === \App\Models\Approval::STATUS_GO_LIVE;
                    $report = $approval->complaintReport;
                @endphp
                <tr class="hover:bg-gray-50 align-top">
                    <td class="px-4 py-2.5">
                        <a href="{{ route('approvals.show', $approval) }}" class="text-sm font-semibold text-sp-primary hover:underline">
                            {{ \Illuminate\Support\Str::limit($report->keluhan ?? $approval->title, 70) }}
                        </a>
                        <div class="text-[11px] text-gray-400 mt-0.5">
                            #{{ $approval->id }}
                            @if($report?->kategori_keluhan) · {{ $report->kategori_keluhan }} @endif
                            · {{ $approval->created_at?->format('d/m/Y') }}
                        </div>
                        <div class="mt-1 flex items-center gap-1">
                            @php $priorityColor = ['low' => 'bg-gray-100 text-gray-700', 'medium' => 'bg-blue-50 text-blue-700', 'high' => 'bg-amber-50 text-amber-700', 'critical' => 'bg-red-50 text-red-700'][$approval->priority] ?? 'bg-gray-100 text-gray-700'; @endphp
                            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $priorityColor }}">{{ $approval->priorityLabel() }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-2.5 text-sm">{{ $approval->unit_name ?: '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">{{ $approval->requester->name ?? $approval->requester->username ?? '—' }}</td>
                    <td class="px-4 py-2.5 text-xs">
                        @if($stage)
                            <div class="font-semibold text-gray-800">{{ $stage->stage_name }}</div>
                            <div class="text-gray-400">{{ $stage->statusLabel() }} · {{ $approval->progressPercent() }}%</div>
                            <div class="mt-1 h-1.5 w-24 rounded-full bg-gray-200 overflow-hidden">
                                <div class="h-full bg-sp-primary" style="width: {{ $approval->progressPercent() }}%"></div>
                            </div>
                        @else
                            <span class="text-gray-400">Belum ada timeline</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5 text-xs whitespace-nowrap">
                        @if($approval->target_go_live)
                            <div class="font-semibold text-gray-800">{{ $approval->target_go_live->format('d/m/Y') }}</div>
                            @if($isDone)
                                <div class="text-emerald-600">Sudah Go Live</div>
                            @elseif($days !== null && $days < 0)
                                <div class="text-red-600 font-semibold">Lewat {{ abs($days) }} hari</div>
                            @elseif($days !== null)
                                <div class="text-gray-400">{{ $days }} hari lagi</div>
                            @endif
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-2.5">
                        @php
                            $statusColor = match ($approval->status) {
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
                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusColor }}">{{ $approval->statusLabel() }}</span>
                    </td>
                    <td class="px-4 py-2.5 whitespace-nowrap">
                        <a href="{{ route('approvals.show', $approval) }}" class="text-sp-primary hover:underline text-xs font-semibold">Detail</a>
                        @if($approval->isEditable() && (int) $approval->requester_id === (int) auth()->id())
                            <a href="{{ route('approvals.edit', $approval) }}" class="ml-2 text-sp-primary hover:underline text-xs font-semibold">Edit</a>
                        @endif
                        @if($report)
                            <a href="{{ route('complaint-reports.show', $report) }}" class="ml-2 text-gray-500 hover:underline text-xs font-semibold">Keluhan</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </x-table>
    </x-card>
</div>
@endsection
