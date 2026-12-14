@extends('layouts.app')

@section('title', 'Buat Pengajuan Approval')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Buat Pengajuan Approval</x-slot>
        <x-slot name="subtitle">Isi usulan, pilih unit, lalu susun timeline sampai tahap Go Live.</x-slot>
        <x-slot name="actions">
            <a href="{{ route('approvals.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <x-approvals.form
            :action="route('approvals.store')"
            method="POST"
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
