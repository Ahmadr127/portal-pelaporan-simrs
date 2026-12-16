@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        @foreach($stats as $stat)
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <div class="flex items-start justify-between">
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-gray-500 uppercase tracking-wide">{{ $stat['label'] }}</div>
                        <div class="text-3xl font-bold text-sp-navy mt-1">{{ number_format($stat['value'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-gray-400 mt-0.5">{{ $stat['hint'] }}</div>
                    </div>
                    <div class="w-11 h-11 {{ $stat['color'] }} rounded-lg flex items-center justify-center text-white flex-shrink-0">
                        <i class="bi {{ $stat['icon'] }} text-lg"></i>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="space-y-3">
        <div class="flex flex-col xl:flex-row xl:items-end xl:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sp-navy">Milestone Timeline Sistem &amp; Fitur</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Milestone tahapan dari timeline mandiri tahun {{ $selectedYear }}.
                    @if($selectedCategoryLabel) Kategori {{ $selectedCategoryLabel }}. @endif
                    @if($overdueCount > 0)
                        <span class="text-red-600 font-semibold">{{ $overdueCount }} timeline memiliki tahap terlambat.</span>
                    @endif
                </p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <label for="dashboard-search" class="text-xs font-semibold text-gray-600">Cari</label>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-gray-400"></i>
                    <input id="dashboard-search" type="search" name="q" value="{{ $search }}"
                           placeholder="Timeline, kategori, tahap, pembuat…"
                           class="w-56 pl-7 pr-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                </div>
                <button type="submit"
                        class="inline-flex h-[34px] w-9 items-center justify-center text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"
                        title="Cari">
                    <i class="bi bi-search text-[12px]"></i>
                </button>
                @if($search)
                    <a href="{{ route('dashboard', array_filter(['year' => $selectedYear, 'category_id' => $selectedCategoryId])) }}"
                       class="text-xs font-semibold text-gray-500 hover:text-sp-primary"
                       title="Hapus pencarian">
                        Reset
                    </a>
                @endif
                <label for="dashboard-category" class="text-xs font-semibold text-gray-600">Kategori</label>
                <select id="dashboard-category" name="category_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white max-w-[220px] focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <option value="">Semua Kategori</option>
                    @if($selectedCategoryId && !$categories->contains(fn ($category) => (int) $category->id === $selectedCategoryId))
                        <option value="{{ $selectedCategoryId }}" selected>{{ $selectedCategoryLabel ?? 'Kategori #'.$selectedCategoryId }}</option>
                    @endif
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategoryId === (int) $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
                <label for="dashboard-year" class="text-xs font-semibold text-gray-600">Tahun</label>
                <select id="dashboard-year" name="year" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    @foreach($availableYears as $year)
                        <option value="{{ $year }}" @selected($year === $selectedYear)>{{ $year }}</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">Terapkan</button>
                </noscript>
            </form>
        </div>

        @if(count($milestoneCards) === 0)
            <x-card>
                <div class="py-10 text-center">
                    <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                        <i class="bi bi-flag text-lg"></i>
                    </div>
                    <div class="text-sm font-semibold text-gray-600">Belum ada timeline.</div>
                    <div class="mt-1 text-xs text-gray-400">Timeline yang sesuai filter akan tampil di sini.</div>
                </div>
            </x-card>
        @else
            <div class="grid grid-cols-1 gap-4">
                @foreach($milestoneCards as $card)
                    @php
                        $statusBadge = match ($card['status']) {
                            'done' => 'bg-sp-primary text-white',
                            'in_progress' => 'bg-blue-600 text-white',
                            'blocked' => 'bg-red-600 text-white',
                            default => 'bg-gray-500 text-white',
                        };
                    @endphp
                    <x-card padding="false">
                        <div class="p-4 border-b border-gray-100">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    {{-- <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center gap-1 rounded-full bg-sp-primary px-2 py-0.5 text-[11px] font-semibold text-white">
                                            <i class="bi bi-tag"></i> {{ $card['category'] }}
                                        </span>
                                        <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $statusBadge }}">
                                            {{ $card['status_label'] }}
                                        </span>
                                        <span class="text-[11px] text-gray-400">{{ $card['stage_count'] }} tahap</span>
                                    </div> --}}
                                    <div class="mt-1.5">
                                        @if($card['detail_url'])
                                            <a href="{{ $card['detail_url'] }}" class="text-sm font-bold text-sp-navy hover:text-sp-primary hover:underline">
                                                {{ $card['name'] }}
                                            </a>
                                        @else
                                            <span class="text-sm font-bold text-sp-navy">{{ $card['name'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 md:px-5 md:py-5">
                            @if($card['stage_count'] === 0)
                                <div class="text-xs text-gray-400">Belum ada tahap.</div>
                            @else
                                <div class="overflow-x-auto pb-1">
                                    <ol class="flex flex-col md:flex-row md:items-start">
                                        @foreach($card['stages'] as $stage)
                                            @php
                                                $nodeColor = match ($stage['status']) {
                                                    'done' => 'bg-sp-primary',
                                                    'in_progress' => 'bg-blue-500',
                                                    'blocked' => 'bg-red-500',
                                                    default => 'bg-gray-400',
                                                };
                                                $statusText = match ($stage['status']) {
                                                    'done' => 'text-sp-primary',
                                                    'in_progress' => 'text-blue-600',
                                                    'blocked' => 'text-red-600',
                                                    default => 'text-gray-500',
                                                };
                                                $noteIsAlert = $stage['note_type'] === 'alert';
                                            @endphp
                                            <li class="relative pb-5 pl-5 last:pb-0 md:min-w-[180px] md:flex-1 md:basis-0 md:pb-0 md:pl-0">
                                                {{-- Garis vertikal untuk tampilan mobile --}}
                                                @unless($loop->first)
                                                    <span class="absolute left-[4px] top-0 h-2.5 w-px bg-gray-200 md:hidden" aria-hidden="true"></span>
                                                @endunless
                                                @unless($loop->last)
                                                    <span class="absolute left-[4px] top-2.5 bottom-0 w-px bg-gray-200 md:hidden" aria-hidden="true"></span>
                                                @endunless

                                                {{-- Node untuk tampilan mobile --}}
                                                <span class="absolute left-0 top-1 h-3 w-3 rounded-full {{ $nodeColor }} md:hidden" aria-hidden="true"></span>

                                                {{-- Sumbu horizontal dan node untuk tampilan desktop --}}
                                                <div class="hidden w-full items-center md:flex" aria-hidden="true">
                                                    <span class="h-0.5 flex-1 {{ $loop->first ? 'bg-transparent' : 'bg-gray-200' }}"></span>
                                                    <span class="h-3 w-3 shrink-0 rounded-full ring-4 ring-white {{ $nodeColor }}"></span>
                                                    <span class="h-0.5 flex-1 {{ $loop->last ? 'bg-transparent' : 'bg-gray-200' }}"></span>
                                                </div>

                                                <div class="md:flex md:flex-col md:items-center md:px-3 md:text-center">
                                                    <div class="text-xs font-semibold leading-snug text-sp-navy md:mt-2.5 md:max-w-[220px]">
                                                        {{ $stage['stage_name'] }}
                                                    </div>
                                                    <div class="mt-0.5 text-[11px] tabular-nums text-gray-500">
                                                        {{ $stage['planned_label'] }}
                                                    </div>
                                                    @if($stage['actual_label'])
                                                        <div class="text-[10px] tabular-nums text-gray-400">
                                                            Realisasi: {{ $stage['actual_label'] }}
                                                        </div>
                                                    @endif
                                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 md:justify-center">
                                                        <span class="text-[10px] font-semibold {{ $statusText }}">{{ $stage['status_label'] }}</span>
                                                        @if($stage['is_overdue'])
                                                            <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-red-600">
                                                                <i class="bi bi-exclamation-triangle"></i> Terlambat
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if($stage['note'])
                                                        <div class="mt-1.5 max-w-sm text-[11px] leading-snug {{ $noteIsAlert ? 'text-amber-700' : 'text-gray-500' }} md:mx-auto md:max-w-[240px]">
                                                            <i class="bi {{ $noteIsAlert ? 'bi-exclamation-triangle' : 'bi-info-circle' }}"></i>
                                                            <span class="font-semibold">{{ $stage['note_type_label'] }}:</span>
                                                            <span class="whitespace-pre-line">{{ $stage['note'] }}</span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
