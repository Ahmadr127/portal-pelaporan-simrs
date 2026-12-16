@extends('layouts.app')

@section('title', 'Edit Timeline')

@section('content')
<div class="max-w-full mx-auto">
    <x-card>
        <x-slot name="title">Edit Timeline</x-slot>
        <x-slot name="subtitle">#{{ $timeline->id }} · {{ $timeline->name }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timelines.show', $timeline) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
        </x-slot>

        <x-timelines.form
            :timeline="$timeline"
            :action="route('timelines.update', $timeline)"
            method="PUT"
            :categories="$categories"
            :note-types="$noteTypes"
        />
    </x-card>
</div>
@endsection
