@extends('layouts.app')

@section('title', 'Detail Pelaporan')

@section('content')
<div class="max-w-full mx-auto space-y-4">
    <x-card>
        <x-slot name="title">Detail Pelaporan</x-slot>
        <x-slot name="subtitle">#{{ $complaintReport->id }} · {{ $complaintReport->created_at?->format('d/m/Y H:i') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('complaint-reports.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if($complaintReport->approval && auth()->user()->canAccessApprovals())
                <a href="{{ route('approvals.show', $complaintReport->approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-check2-square"></i> Detail Persetujuan
                </a>
            @endif
            <a href="{{ route('complaint-reports.edit', $complaintReport) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-pencil"></i> Edit
            </a>
        </x-slot>

        @if($complaintReport->approval)
            @php
                $ap = $complaintReport->approval;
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
                $stage = $ap->currentStage();
            @endphp
            <div class="mb-4 rounded-lg border border-sp-primary/20 bg-sp-primary/5 p-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[11px] uppercase font-semibold text-gray-400">Status Approval</span>
                    <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $apColor }}">{{ $ap->statusLabel() }}</span>
                    @if($stage)
                        <span class="text-[11px] text-gray-500">Tahap: <strong>{{ $stage->stage_name }}</strong> · {{ $ap->progressPercent() }}%</span>
                    @endif
                    @if($ap->target_go_live)
                        <span class="text-[11px] text-gray-500">Target Go Live: <strong>{{ $ap->target_go_live->format('d/m/Y') }}</strong></span>
                    @endif
                    @if(auth()->user()->canAccessApprovals())
                        <a href="{{ route('approvals.show', $ap) }}" class="ml-auto text-[11px] font-semibold text-sp-primary hover:underline">Detail persetujuan &rarr;</a>
                    @endif
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm mb-4">
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Unit</div>
                <div class="font-semibold text-gray-800">{{ $complaintReport->unit_name ?: '—' }}</div>
                <div class="text-xs text-gray-400">ID Unit: {{ $complaintReport->unit_id ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Dibuat Oleh</div>
                <div>{{ $complaintReport->creator->name ?? $complaintReport->creator->username ?? '—' }}</div>
                <div class="text-xs text-gray-400">{{ $complaintReport->created_at?->format('d/m/Y H:i:s') ?? '—' }}</div>
            </div>
        </div>

        <div class="space-y-3">
            <div class="text-sm font-semibold text-sp-navy">Daftar Keluhan ({{ $complaintReport->items->count() ?: 1 }})</div>
            @forelse($complaintReport->items as $idx => $item)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="text-xs font-semibold text-gray-500">Keluhan #{{ $idx + 1 }}</div>
                        <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ $item->kategori_keluhan ?: ($item->category->name ?? '-') }}</span>
                    </div>
                    <div class="text-sm text-gray-800 whitespace-pre-line">{{ $item->keluhan }}</div>
                </div>
            @empty
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="text-xs font-semibold text-gray-500">Keluhan</div>
                        <span class="inline-flex px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ $complaintReport->kategori_keluhan ?: ($complaintReport->category->name ?? '-') }}</span>
                    </div>
                    <div class="text-sm text-gray-800 whitespace-pre-line">{{ $complaintReport->keluhan }}</div>
                </div>
            @endforelse
        </div>

        <div class="mt-5">
            <div class="text-sm font-semibold text-sp-navy mb-2">Lampiran ({{ $complaintReport->attachments->count() }})</div>
            @if($complaintReport->attachments->isEmpty())
                <div class="text-sm text-gray-500">Tidak ada lampiran.</div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                    @foreach($complaintReport->attachments as $att)
                        <a href="{{ asset('storage/'.$att->file_path) }}" target="_blank" class="flex items-center gap-3 rounded-md border border-gray-200 px-3 py-2 hover:bg-gray-50">
                            <i class="bi bi-paperclip text-gray-400"></i>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-sp-primary truncate">{{ $att->file_name }}</div>
                                <div class="text-xs text-gray-400">{{ $att->mime_type ?: 'file' }} · {{ $att->file_size ? number_format($att->file_size/1024, 1).' KB' : '-' }}</div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </x-card>
</div>
@endsection
