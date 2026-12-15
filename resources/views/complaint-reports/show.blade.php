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
            <a href="{{ route('complaint-reports.edit', $complaintReport) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                <i class="bi bi-pencil"></i> Edit
            </a>
        </x-slot>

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

        @include('complaint-reports.partials.report-content', ['complaintReport' => $complaintReport])
    </x-card>

    <x-card padding="false">
        <x-slot name="title">Timeline Tindak Lanjut</x-slot>
        <x-slot name="subtitle">Tahapan penanganan keluhan beserta catatan dan progresnya.</x-slot>

        @if($complaintReport->approval)
            {{-- Halaman detail pelaporan hanya menampilkan timeline (read-only). --}}
            @include('complaint-reports.partials.approval-timeline', [
                'approval' => $complaintReport->approval,
                'canManage' => false,
            ])
        @else
            <div class="p-6 text-center text-sm text-gray-500">Belum ada timeline.</div>
        @endif
    </x-card>
</div>
@endsection
