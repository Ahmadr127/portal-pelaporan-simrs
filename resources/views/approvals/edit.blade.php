@extends('layouts.app')

@section('title', 'Edit Pengajuan Approval')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Edit Pengajuan Approval</x-slot>
        <x-slot name="subtitle">#{{ $approval->id }} · Status: {{ $approval->statusLabel() }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('approvals.show', $approval) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <x-approvals.form
            :approval="$approval"
            :action="route('approvals.update', $approval)"
            method="PUT"
            :units="$units"
            :units-error="$unitsError"
            :default-unit-id="$defaultUnitId"
            :statuses="$statuses"
            :note-types="$noteTypes"
            :priorities="$priorities"
        />
    </x-card>
</div>
@endsection
