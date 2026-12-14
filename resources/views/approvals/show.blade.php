@extends('layouts.app')

@section('title', 'Detail Approval')

@section('content')
@php
    $user = auth()->user();
    $isOwner = (int) $approval->requester_id === (int) $user->id;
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
    $canReview = $user->hasPermission('review_approvals') && in_array('review', $allowedActions, true);
    $canApprove = $user->hasPermission('approve_approvals') && (in_array('approve', $allowedActions, true) || in_array('reject', $allowedActions, true) || in_array('revision', $allowedActions, true) || in_array('go_live', $allowedActions, true));
    // Pemilik keluhan atau pihak berwenang approve boleh mengelola timeline.
    $canManage = ($isOwner || $user->hasPermission('approve_approvals')) && $approval->isEditable();
    $canSubmit = $isOwner && in_array('submit', $allowedActions, true);
@endphp

<div class="max-w-full mx-auto space-y-4">
    <x-card>
        <x-slot name="title">{{ $approval->complaintReport?->kategori_keluhan ? $approval->complaintReport->kategori_keluhan.' — ' : '' }}{{ \Illuminate\Support\Str::limit($approval->complaintReport?->keluhan ?? $approval->title, 90) }}</x-slot>
        <x-slot name="subtitle">#{{ $approval->id }} · Dilaporkan {{ $approval->created_at?->format('d/m/Y H:i') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ $user->canViewAllApprovals() ? route('approvals-all.index') : route('approvals.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if($canManage)
                <a href="{{ route('approvals.edit', $approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
            @endif
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-sm">
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Unit</div>
                <div class="font-semibold text-gray-800">{{ $approval->unit_name ?: '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Pengusul</div>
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
            <div class="md:col-span-2">
                <div class="text-[11px] uppercase font-semibold text-gray-400">Progres Timeline</div>
                <div class="mt-1 flex items-center gap-2">
                    <div class="h-2 flex-1 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full bg-sp-primary" style="width: {{ $approval->progressPercent() }}%"></div>
                    </div>
                    <span class="text-xs font-semibold text-sp-primary">{{ $approval->progressPercent() }}%</span>
                </div>
            </div>
        </div>

        @if($approval->complaintReport)
            <div class="mt-4 rounded-lg border border-gray-200 bg-gray-50 p-3">
                <div class="flex items-start justify-between gap-2 mb-1">
                    <div class="text-[11px] uppercase font-semibold text-gray-400">Keluhan yang diputuskan</div>
                    <a href="{{ route('complaint-reports.show', $approval->complaintReport) }}" class="text-[11px] font-semibold text-sp-primary hover:underline whitespace-nowrap">
                        <i class="bi bi-box-arrow-up-right"></i> Lihat pelaporan
                    </a>
                </div>
                <div class="text-sm text-gray-800 whitespace-pre-line">{{ $approval->complaintReport->keluhan }}</div>

                @if($approval->complaintReport->attachments->isNotEmpty())
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach($approval->complaintReport->attachments as $att)
                            <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank"
                               class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-white px-2 py-1 text-[11px] font-semibold text-sp-primary hover:bg-gray-50">
                                <i class="bi bi-paperclip"></i> {{ \Illuminate\Support\Str::limit($att->file_name, 28) }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @if(!empty($allowedActions))
            <div class="mt-4 rounded-lg border border-sp-primary/20 bg-sp-primary/5 p-3">
                <div class="text-xs font-semibold text-sp-navy mb-2">Aksi Tersedia</div>
                <div class="flex flex-wrap gap-2">
                    @if($canSubmit)
                        <form method="POST" action="{{ route('approvals.submit', $approval) }}" onsubmit="return confirm('Ajukan pengajuan ini untuk direview?')">
                            @csrf
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                                <i class="bi bi-send"></i> Ajukan
                            </button>
                        </form>
                    @endif

                    @if($canReview)
                        <form method="POST" action="{{ route('approvals.review', $approval) }}">
                            @csrf
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-blue-600 hover:bg-blue-700">
                                <i class="bi bi-search"></i> Mulai Review
                            </button>
                        </form>
                    @endif

                    @if($canApprove && in_array('approve', $allowedActions, true))
                        <form method="POST" action="{{ route('approvals.approve', $approval) }}">
                            @csrf
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                                <i class="bi bi-check2-circle"></i> Setujui
                            </button>
                        </form>
                    @endif

                    @if($canApprove && in_array('revision', $allowedActions, true))
                        <form method="POST" action="{{ route('approvals.revision', $approval) }}" class="flex items-center gap-2">
                            @csrf
                            <input type="text" name="note" placeholder="Catatan revisi..." maxlength="2000"
                                   class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-amber-700 border border-amber-300 rounded-md bg-white hover:bg-amber-50">
                                <i class="bi bi-arrow-counterclockwise"></i> Minta Revisi
                            </button>
                        </form>
                    @endif

                    @if($canApprove && in_array('reject', $allowedActions, true))
                        <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="flex items-center gap-2" onsubmit="return confirm('Tolak pengajuan ini?')">
                            @csrf
                            <input type="text" name="note" placeholder="Alasan penolakan..." maxlength="2000"
                                   class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-red-600 hover:bg-red-700">
                                <i class="bi bi-x-circle"></i> Tolak
                            </button>
                        </form>
                    @endif

                    @if($canManage && in_array('implementation', $allowedActions, true))
                        <form method="POST" action="{{ route('approvals.implementation', $approval) }}">
                            @csrf
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-indigo-600 hover:bg-indigo-700">
                                <i class="bi bi-gear"></i> Masuk Implementasi
                            </button>
                        </form>
                    @endif

                    @if($canApprove && in_array('go_live', $allowedActions, true))
                        <form method="POST" action="{{ route('approvals.go-live', $approval) }}" onsubmit="return confirm('Tandai pengajuan ini sebagai Go Live?')">
                            @csrf
                            <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                                <i class="bi bi-flag-fill"></i> Go Live
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endif
    </x-card>

    <x-card padding="false">
        <x-slot name="title">Timeline Approval</x-slot>
        <x-slot name="subtitle">Tahapan pengajuan sampai Go Live beserta catatan fundamental/alert.</x-slot>

        @if($approval->timelines->isEmpty())
            <div class="p-6 text-center text-sm text-gray-500">Belum ada timeline.</div>
        @else
            <div class="p-4">
                <ol class="relative border-l-2 border-gray-200 ml-3 space-y-4">
                    @foreach($approval->timelines as $timeline)
                        @php
                            $stageColor = match ($timeline->status) {
                                'done' => 'bg-emerald-500',
                                'in_progress' => 'bg-blue-500',
                                'blocked' => 'bg-red-500',
                                default => 'bg-gray-300',
                            };
                            $stageBadge = match ($timeline->status) {
                                'done' => 'bg-emerald-100 text-emerald-800',
                                'in_progress' => 'bg-blue-100 text-blue-800',
                                'blocked' => 'bg-red-100 text-red-800',
                                default => 'bg-gray-100 text-gray-700',
                            };
                            $isAlert = $timeline->note_type === 'alert';
                        @endphp
                        <li class="ml-5">
                            <span class="absolute -left-[9px] mt-1 h-4 w-4 rounded-full border-2 border-white {{ $stageColor }}"></span>
                            <div class="rounded-lg border border-gray-200 bg-white p-3">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-gray-400">#{{ $timeline->sequence }}</span>
                                        <span class="text-sm font-semibold text-sp-navy">{{ $timeline->stage_name }}</span>
                                        @if($timeline->isGoLive())
                                            <span class="inline-flex px-2 py-0.5 rounded-full bg-sp-primary/10 text-sp-primary text-[11px] font-semibold">Go Live</span>
                                        @endif
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $stageBadge }}">{{ $timeline->statusLabel() }}</span>
                                    </div>
                                    @if($timeline->isOverdue())
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-red-600"><i class="bi bi-exclamation-triangle"></i> Melewati rencana</span>
                                    @endif
                                </div>
                                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-500">
                                    <span><i class="bi bi-calendar-event"></i> Rencana: {{ $timeline->planned_date?->format('d/m/Y') ?? '—' }}</span>
                                    <span><i class="bi bi-calendar-check"></i> Realisasi: {{ $timeline->actual_date?->format('d/m/Y') ?? '—' }}</span>
                                </div>
                                @if($timeline->note)
                                    <div class="mt-2 rounded-md px-3 py-2 text-xs {{ $isAlert ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-slate-50 border border-slate-200 text-slate-700' }}">
                                        <div class="font-semibold mb-0.5">
                                            <i class="bi {{ $isAlert ? 'bi-exclamation-triangle' : 'bi-info-circle' }}"></i>
                                            Note {{ $timeline->noteTypeLabel() }}
                                        </div>
                                        <div class="whitespace-pre-line">{{ $timeline->note }}</div>
                                    </div>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif
    </x-card>

    <x-card padding="false">
        <x-slot name="title">Riwayat Aksi</x-slot>
        <x-slot name="subtitle">Jejak pengajuan, review, dan keputusan approval.</x-slot>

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
