@extends('layouts.app')

@section('title', 'Edit Approval')

@section('content')
<div class="max-w-full mx-auto space-y-4">
    <x-card>
        <x-slot name="title">Edit Approval</x-slot>
        <x-slot name="subtitle">#{{ $approval->id }} · Status: {{ $approval->statusLabel() }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('approvals.show', $approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        @if($approval->complaintReport)
            <div class="mb-4 rounded-lg border border-gray-200 bg-gray-50 p-3">
                <div class="text-[11px] uppercase font-semibold text-gray-400 mb-1">Keluhan yang diputuskan</div>
                <div class="text-sm text-gray-800 whitespace-pre-line">{{ $approval->complaintReport->keluhan }}</div>
                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-500">
                    <span><i class="bi bi-building"></i> {{ $approval->complaintReport->unit_name ?: '—' }}</span>
                    <span><i class="bi bi-tag"></i> {{ $approval->complaintReport->kategori_keluhan ?: '—' }}</span>
                    <a href="{{ route('complaint-reports.show', $approval->complaintReport) }}" class="text-sp-primary font-semibold hover:underline">
                        <i class="bi bi-box-arrow-up-right"></i> Lihat pelaporan
                    </a>
                </div>
            </div>
        @endif

        <x-approvals.form
            :approval="$approval"
            :action="route('approvals.update', $approval)"
            method="PUT"
            :statuses="$statuses"
            :note-types="$noteTypes"
            :priorities="$priorities"
        />
    </x-card>
</div>
@endsection
