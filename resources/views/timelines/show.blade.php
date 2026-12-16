@extends('layouts.app')

@section('title', 'Detail Timeline')

@section('content')
@php
    $canManage = auth()->user()->canManageTimelines();
    $progressStatus = $timeline->progressStatus();
    $statusColor = match ($progressStatus) {
        'done' => 'bg-emerald-100 text-emerald-800',
        'in_progress' => 'bg-blue-100 text-blue-800',
        'blocked' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-700',
    };
@endphp

<div class="max-w-full mx-auto grid grid-cols-1 xl:grid-cols-12 gap-4 items-start">
    <x-card class="xl:col-span-5 min-w-0">
        <x-slot name="title">{{ $timeline->name }}</x-slot>
        <x-slot name="subtitle">#{{ $timeline->id }} · {{ $timeline->category?->name ?? 'Tanpa kategori' }} · Dibuat {{ $timeline->created_at?->format('d/m/Y H:i') }}</x-slot>
        <x-slot name="actions">
            <a href="{{ route('timelines.index') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">
                <i class="bi bi-arrow-left"></i> Kembali
            </a>
            @if($canManage)
                <a href="{{ route('timelines.edit', $timeline) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                    <i class="bi bi-pencil"></i> Edit
                </a>
                <form action="{{ route('timelines.destroy', $timeline) }}" method="POST" onsubmit="return confirm('Hapus timeline ini beserta seluruh tahapannya?')">
                    @csrf
                    @method('DELETE')
                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-red-600 border border-red-200 rounded-md bg-white hover:bg-red-50">
                        <i class="bi bi-trash"></i> Hapus
                    </button>
                </form>
            @endif
        </x-slot>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Kategori</div>
                <div class="mt-0.5">
                    @if($timeline->category)
                        <span class="inline-flex px-2 py-0.5 rounded-full bg-sp-primary/10 text-sp-primary text-xs font-semibold">{{ $timeline->category->name }}</span>
                    @else
                        <span class="text-gray-500">—</span>
                    @endif
                </div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Pembuat</div>
                <div class="text-gray-800">{{ $timeline->creator->name ?? $timeline->creator->username ?? '—' }}</div>
            </div>
            <div>
                <div class="text-[11px] uppercase font-semibold text-gray-400">Status</div>
                <span class="inline-flex mt-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusColor }}">{{ $timeline->progressStatusLabel() }}</span>
            </div>
            <div class="sm:col-span-2">
                <div class="text-[11px] uppercase font-semibold text-gray-400">Progres Timeline</div>
                <div class="mt-1 flex items-center gap-2">
                    <div class="h-2 flex-1 rounded-full bg-gray-200 overflow-hidden">
                        <div class="h-full bg-sp-primary" style="width: {{ $timeline->progressPercent() }}%"></div>
                    </div>
                    <span class="text-xs font-semibold text-sp-primary">{{ $timeline->progressPercent() }}%</span>
                </div>
            </div>
        </div>

        <div class="mt-4 border-t border-gray-100 pt-4">
            <div class="text-[11px] uppercase font-semibold text-gray-400 mb-1">Deskripsi</div>
            @if($timeline->description)
                <div class="text-sm text-gray-800 whitespace-pre-line">{{ $timeline->description }}</div>
            @else
                <div class="text-sm text-gray-500">Tidak ada deskripsi.</div>
            @endif
        </div>
    </x-card>

    <x-card padding="false" class="xl:col-span-7 min-w-0">
        <x-slot name="title">Tahapan Timeline</x-slot>
        <x-slot name="subtitle">Tahapan sistem/fitur beserta catatan fundamental/alert dan progresnya.</x-slot>

        @include('timelines.partials.stages', ['timeline' => $timeline, 'canManage' => $canManage])
    </x-card>
</div>
@endsection
