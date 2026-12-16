@extends('layouts.app')

@section('title', 'Detail Pelaporan')

@section('content')
@php
    $user = auth()->user();
    $canManage = $user->hasPermission('manage_complaint_reports');
    $canDecide = $user->canDecideComplaintReports();
    $backRoute = ($user->hasPermission('view_all_complaint_reports') && ! $canManage)
        ? route('report-complaints.index')
        : route('complaint-reports.index');
    $latestHistory = $complaintReport->statusHistories->first();
    $decisionStatuses = \App\Models\ComplaintReport::DECISION_STATUSES;
    $currentIsDecision = in_array($complaintReport->status, $decisionStatuses, true);
@endphp

<div class="max-w-full mx-auto grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
    <x-card class="xl:col-span-7 min-w-0">
        <x-slot name="title">{{ $complaintReport->kategori_keluhan ?: ($complaintReport->category->name ?? 'Detail Pelaporan') }} — {{ \Illuminate\Support\Str::limit($complaintReport->keluhan, 80) }}</x-slot>
        <x-slot name="subtitle">#{{ $complaintReport->id }} · Dilaporkan {{ $complaintReport->created_at?->format('d/m/Y H:i') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ $backRoute }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if($canManage)
                <a href="{{ route('complaint-reports.edit', $complaintReport) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit Pelaporan
                </a>
            @endif
        </x-slot>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm mb-4">
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Unit</div>
                <div class="font-semibold text-gray-800">{{ $complaintReport->unit_name ?: '—' }}</div>
                <div class="text-xs text-gray-400">ID Unit: {{ $complaintReport->unit_id ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Pelapor</div>
                <div class="text-gray-800">{{ $complaintReport->creator->name ?? $complaintReport->creator->username ?? '—' }}</div>
                <div class="text-xs text-gray-400">{{ $complaintReport->created_at?->format('d/m/Y H:i:s') ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Status</div>
                <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $complaintReport->statusColor() }}">{{ $complaintReport->statusLabel() }}</span>
            </div>
        </div>

        @include('complaint-reports.partials.report-content', ['complaintReport' => $complaintReport])

        <div class="mt-5 border-t border-gray-100 pt-4">
            <div class="text-[11px] uppercase font-semibold text-gray-400 mb-1">Harapan / Solusi</div>
            @if($complaintReport->harapan_solusi)
                <div class="text-sm text-gray-800 whitespace-pre-line">{{ $complaintReport->harapan_solusi }}</div>
            @else
                <div class="text-sm text-gray-500">Tidak ada harapan/solusi yang diisi.</div>
            @endif
        </div>
    </x-card>

    <div class="xl:col-span-5 min-w-0 space-y-4">
        <x-card>
            <x-slot name="title">Status Pelaporan</x-slot>
            <x-slot name="subtitle">Status penanganan pelaporan keluhan.</x-slot>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold {{ $complaintReport->statusColor() }}">{{ $complaintReport->statusLabel() }}</span>
                @if($latestHistory)
                    <span class="text-[11px] text-gray-400">Diperbarui {{ $latestHistory->created_at?->format('d/m/Y H:i') }}</span>
                @endif
            </div>

            @if($latestHistory && $latestHistory->note)
                <div class="mt-2 rounded-md bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-700 whitespace-pre-line">{{ $latestHistory->note }}</div>
            @endif

            @if($canDecide)
                <form method="POST" action="{{ route('complaint-reports.status', $complaintReport) }}" class="mt-4 border-t border-gray-100 pt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="report-status-{{ $complaintReport->id }}" class="block text-[11px] font-semibold text-gray-500 mb-1">Ubah Status</label>
                        <select id="report-status-{{ $complaintReport->id }}" name="status" required
                                class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                            @unless($currentIsDecision && ! old('status'))
                                <option value="" disabled @selected(! old('status'))>-- Pilih status --</option>
                            @endunless
                            @foreach($decisionStatuses as $statusValue)
                                <option value="{{ $statusValue }}" @selected(old('status', $complaintReport->status) === $statusValue)>
                                    {{ \App\Models\ComplaintReport::STATUS_LABELS[$statusValue] ?? $statusValue }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="report-note-{{ $complaintReport->id }}" class="block text-[11px] font-semibold text-gray-500 mb-1">Catatan (opsional)</label>
                        <textarea id="report-note-{{ $complaintReport->id }}" name="note" rows="2" maxlength="2000"
                                  placeholder="Catatan perubahan status..."
                                  class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('note') }}</textarea>
                        @error('note')<p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex justify-end">
                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                            <i class="bi bi-check2-circle"></i> Simpan Status
                        </button>
                    </div>
                </form>
            @endif
        </x-card>

        <x-card padding="false">
            <x-slot name="title">Riwayat Status</x-slot>
            <x-slot name="subtitle">Jejak perubahan status pelaporan.</x-slot>

            @if($complaintReport->statusHistories->isEmpty())
                <div class="p-6 text-center text-sm text-gray-500">Belum ada riwayat status.</div>
            @else
                <ol class="divide-y divide-gray-100">
                    @foreach($complaintReport->statusHistories as $history)
                        <li class="px-4 py-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-gray-800">{{ $history->actionLabel() }}</span>
                                <span class="text-[11px] text-gray-400 whitespace-nowrap">{{ $history->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <div class="mt-1 text-[11px] text-gray-600">
                                @if($history->from_status)
                                    {{ $history->fromStatusLabel() }}
                                    <i class="bi bi-arrow-right mx-1 text-gray-400"></i>
                                @endif
                                <span class="font-semibold">{{ $history->toStatusLabel() }}</span>
                            </div>
                            <div class="mt-0.5 text-[11px] text-gray-400">Oleh: {{ $history->actor->name ?? $history->actor->username ?? '—' }}</div>
                            @if($history->note)
                                <div class="mt-1 rounded-md bg-gray-50 border border-gray-200 px-2 py-1 text-xs text-gray-600 whitespace-pre-line">{{ $history->note }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </x-card>
    </div>
</div>
@endsection
