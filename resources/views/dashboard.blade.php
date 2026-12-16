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

                        <div class="bg-white p-4 md:px-5 md:py-5">
                            @if($card['stage_count'] === 0)
                                <div class="text-xs text-gray-400">Belum ada tahap.</div>
                            @else
                                <div class="timeline-scroll -mx-1 overflow-x-auto px-1 pt-2 pb-2">
                                    <ol class="flex items-stretch">
                                        @php
                                            $lineColors = [
                                                'done' => 'bg-sp-primary',
                                                'in_progress' => 'bg-blue-500',
                                                'blocked' => 'bg-red-500',
                                            ];
                                        @endphp
                                        @foreach($card['stages'] as $stage)
                                            @php
                                                $position = $loop->count === 1
                                                    ? 'single'
                                                    : ($loop->first ? 'start' : ($loop->last ? 'end' : 'between'));
                                                $nodeColor = match ($stage['status']) {
                                                    'done' => 'bg-sp-primary',
                                                    'in_progress' => 'bg-blue-500',
                                                    'blocked' => 'bg-red-500',
                                                    default => 'bg-gray-400',
                                                };
                                                $stageBadge = match ($stage['status']) {
                                                    'done' => 'bg-sp-primary/10 text-sp-primary',
                                                    'in_progress' => 'bg-blue-50 text-blue-700',
                                                    'blocked' => 'bg-red-50 text-red-700',
                                                    default => 'bg-gray-100 text-gray-600',
                                                };
                                                $noteIsAlert = $stage['note_type'] === 'alert';
                                                $currentLineColor = $lineColors[$stage['status']] ?? 'bg-gray-300';
                                                $previousLineColor = $loop->first
                                                    ? 'bg-transparent'
                                                    : ($lineColors[$card['stages'][$loop->index - 1]['status']] ?? 'bg-gray-300');
                                            @endphp
                                            <li class="flex min-w-[220px] flex-1 flex-col">
                                                {{-- Garis horizontal dan node --}}
                                                <div class="flex w-full items-center" aria-hidden="true">
                                                    <span class="h-0.5 flex-1 {{ $previousLineColor }}"></span>
                                                    <span class="h-3 w-3 shrink-0 rounded-full ring-4 ring-white {{ $nodeColor }}"></span>
                                                    <span class="h-0.5 flex-1 {{ $loop->last ? 'bg-transparent' : $currentLineColor }}"></span>
                                                </div>

                                                {{-- Card milestone di bawah node: struktur dua kolom (50:50) yang sama untuk semua posisi --}}
                                                <div class="mt-2.5 flex flex-1 flex-col px-1.5">
                                                    <div class="flex h-full flex-1 flex-col rounded-lg border border-[#E2E8F0] bg-white p-3 shadow-[0_1px_2px_rgba(15,23,42,0.05)]"
                                                         data-milestone-position="{{ $position }}">
                                                        <div class="grid grid-cols-2 gap-3">
                                                            {{-- Kolom kiri: informasi tanggal (rata kiri, sekunder) --}}
                                                            <div class="min-w-0 text-left">
                                                                <div class="break-words text-[10px] leading-snug tabular-nums text-gray-500">
                                                                    Rencana: {{ $stage['planned_label'] }}
                                                                </div>
                                                                @if($stage['actual_label'])
                                                                    <div class="mt-1 break-words text-[10px] leading-snug tabular-nums text-gray-400">
                                                                        Realisasi: {{ $stage['actual_label'] }}
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            {{-- Kolom kanan: informasi utama (rata kanan) --}}
                                                            <div class="min-w-0 text-right">
                                                                <div class="break-words text-sm font-semibold leading-snug text-sp-navy">
                                                                    {{ $stage['stage_name'] }}
                                                                </div>
                                                                <div class="mt-1.5 flex flex-wrap items-center justify-end gap-1">
                                                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $stageBadge }}">
                                                                        {{ $stage['status_label'] }}
                                                                    </span>
                                                                    @if($stage['is_overdue'])
                                                                        <span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-red-600">
                                                                            <i class="bi bi-exclamation-triangle"></i> Terlambat
                                                                        </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>

                                                        @if($stage['note'])
                                                            <div class="mt-2.5 border-t border-gray-200 pt-2 text-[10px] leading-relaxed {{ $noteIsAlert ? 'text-amber-700' : 'text-gray-600' }}">
                                                                <span class="font-semibold">{{ $stage['note_type_label'] }}:</span>
                                                                <span class="whitespace-pre-line break-words">{{ $stage['note'] }}</span>
                                                            </div>
                                                        @endif
                                                    </div>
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
