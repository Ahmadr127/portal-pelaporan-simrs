@extends('layouts.app')

@section('title', 'Detail Pelaporan & Persetujuan')

@section('content')
@php
    $user = auth()->user();
    $complaintReport = $approval->complaintReport;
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
    $priorityColor = ['low' => 'bg-gray-100 text-gray-700', 'medium' => 'bg-blue-50 text-blue-700', 'high' => 'bg-amber-50 text-amber-700', 'critical' => 'bg-red-50 text-red-700'][$approval->priority] ?? 'bg-gray-100 text-gray-700';
    $days = $approval->daysToGoLive();
    // Tindak Lanjut & status tahap: khusus admin pemegang manage_approval_timelines.
    $canManage = $user->canManageApprovalTimelines() && $approval->isEditable();
    $canEditReport = $complaintReport && $user->hasPermission('manage_complaint_reports');
    $backRoute = $user->hasPermission('view_all_complaint_reports')
        ? route('report-complaints.index')
        : ($user->hasPermission('manage_complaint_reports') ? route('complaint-reports.index') : route('dashboard'));
@endphp

<div class="max-w-full mx-auto grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
    <x-card class="xl:col-span-5 min-w-0">
        <x-slot name="title">{{ $approval->complaintReport?->kategori_keluhan ? $approval->complaintReport->kategori_keluhan.' — ' : '' }}{{ \Illuminate\Support\Str::limit($approval->complaintReport?->keluhan ?? $approval->title, 90) }}</x-slot>
        <x-slot name="subtitle">#{{ $approval->id }} · Dilaporkan {{ $approval->created_at?->format('d/m/Y H:i') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ $backRoute }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if($canEditReport)
                <a href="{{ route('complaint-reports.edit', $complaintReport) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit Pelaporan
                </a>
            @endif
        </x-slot>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 xl:grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Unit</div>
                <div class="font-semibold text-gray-800">{{ $approval->unit_name ?: '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Pelapor</div>
                <div class="text-gray-800">{{ $approval->requester->name ?? $approval->requester->username ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Status</div>
                <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusColor }}">{{ $approval->statusLabel() }}</span>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Prioritas</div>
                <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $priorityColor }}">{{ $approval->priorityLabel() }}</span>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Target Go Live</div>
                <div class="font-semibold text-gray-800">{{ $approval->target_go_live?->format('d/m/Y') ?? '—' }}</div>
                @if($days !== null && $approval->status !== \App\Models\Approval::STATUS_GO_LIVE)
                    <div class="text-xs {{ $days < 0 ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
                        {{ $days < 0 ? 'Lewat '.abs($days).' hari' : $days.' hari lagi' }}
                    </div>
                @endif
            </div>
            <div class="sm:col-span-2">
                <div class="text-[11px] uppercase font-semibold text-gray-400">Progres Timeline</div>
                <div class="mt-1 flex items-center gap-2">
                    <div class="h-2 flex-1 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full bg-sp-primary" style="width: {{ $approval->progressPercent() }}%"></div>
                    </div>
                    <span class="text-xs font-semibold text-sp-primary">{{ $approval->progressPercent() }}%</span>
                </div>
            </div>
        </div>

        @if($complaintReport)
            <div class="mt-4 border-t border-gray-100 pt-4">
                @include('complaint-reports.partials.report-content', ['complaintReport' => $complaintReport])
            </div>
        @endif

        @if($approval->harapan_solusi)
            <div class="mt-4 border-t border-gray-100 pt-4">
                <div class="text-[11px] uppercase font-semibold text-gray-400 mb-1">Harapan / Solusi</div>
                <div class="text-sm text-gray-800 whitespace-pre-line">{{ $approval->harapan_solusi }}</div>
            </div>
        @endif

        @if(auth()->user()->canDecideApprovals())
            <div class="mt-4">
                <x-approvals.action-modal :approval="$approval" :allowed-actions="$allowedActions" />
            </div>
        @endif
    </x-card>

    <x-card padding="false" class="xl:col-span-7 min-w-0">
        <x-slot name="title">Timeline Tindak Lanjut</x-slot>
        <x-slot name="subtitle">Tahapan penanganan keluhan beserta catatan fundamental/alert dan progresnya.</x-slot>
        <x-slot name="actions">
            @if($canManage)
                <a href="{{ route('approvals.edit', $approval) }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Tindak Lanjut
                </a>
            @endif
        </x-slot>

        @include('complaint-reports.partials.approval-timeline', ['approval' => $approval, 'canManage' => $canManage])
    </x-card>

    <x-card padding="false" class="xl:col-span-12">
        <x-slot name="title">Riwayat Aksi</x-slot>
        <x-slot name="subtitle">Jejak review dan keputusan persetujuan.</x-slot>

        @if($approval->histories->isEmpty())
            <div class="p-6 text-center text-sm text-gray-500">Belum ada riwayat aksi.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm min-w-max">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold text-gray-700">Waktu</th>
                            <th class="px-4 py-2.5 text-left font-semibold text-gray-700">Aksi</th>
                            <th class="px-4 py-2.5 text-left font-semibold text-gray-700">Status</th>
                            <th class="px-4 py-2.5 text-left font-semibold text-gray-700">Oleh</th>
                            <th class="px-4 py-2.5 text-left font-semibold text-gray-700">Catatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($approval->histories as $history)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2.5 text-xs whitespace-nowrap">{{ $history->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-4 py-2.5 text-xs font-semibold">{{ $history->actionLabel() }}</td>
                                <td class="px-4 py-2.5 text-xs">
                                    @if($history->from_status)
                                        {{ \App\Models\Approval::STATUS_LABELS[$history->from_status] ?? $history->from_status }}
                                        <i class="bi bi-arrow-right mx-1 text-gray-400"></i>
                                    @endif
                                    {{ \App\Models\Approval::STATUS_LABELS[$history->to_status] ?? ($history->to_status ?? '—') }}
                                </td>
                                <td class="px-4 py-2.5 text-xs">{{ $history->actor->name ?? $history->actor->username ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-600">{{ $history->note ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>
@endsection
