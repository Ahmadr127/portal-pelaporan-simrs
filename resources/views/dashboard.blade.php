@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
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
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-sp-navy">Timeline Pelaporan &amp; Tindak Lanjut</h3>
                <p class="text-xs text-gray-500 mt-0.5">
                    Gantt Chart jadwal pelaporan, tahapan tindak lanjut, dan target Go Live tahun {{ $selectedYear }}.
                    @if($selectedUnitLabel) Unit {{ $selectedUnitLabel }}. @endif
                    @if($overdueCount > 0)
                        <span class="text-red-600 font-semibold">{{ $overdueCount }} approval melewati target Go Live.</span>
                    @endif
                </p>
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="gantt_zoom" value="{{ $ganttZoom }}">
                <input type="hidden" name="gantt_date" value="{{ $ganttPeriod['anchor']->toDateString() }}">
                <label for="dashboard-search" class="text-xs font-semibold text-gray-600">Cari</label>
                <div class="relative">
                    <i class="bi bi-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-gray-400"></i>
                    <input id="dashboard-search" type="search" name="q" value="{{ $search }}"
                           placeholder="Keluhan, unit, pembuat…"
                           class="w-52 pl-7 pr-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                </div>
                <button type="submit"
                        class="inline-flex h-[34px] w-9 items-center justify-center text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark"
                        title="Cari">
                    <i class="bi bi-search text-[12px]"></i>
                </button>
                @if($search)
                    <a href="{{ route('dashboard', array_filter(['year' => $selectedYear, 'unit_id' => $selectedUnitId, 'gantt_zoom' => $ganttZoom, 'gantt_date' => $ganttPeriod['anchor']->toDateString()])) }}"
                       class="text-xs font-semibold text-gray-500 hover:text-sp-primary"
                       title="Hapus pencarian">
                        Reset
                    </a>
                @endif
                <label for="dashboard-unit" class="text-xs font-semibold text-gray-600">Unit</label>
                <select id="dashboard-unit" name="unit_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white max-w-[220px] focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                    <option value="">Semua Unit</option>
                    @if($selectedUnitId && !$units->contains(fn ($unit) => (int) $unit->id === $selectedUnitId))
                        <option value="{{ $selectedUnitId }}" selected>{{ $selectedUnitLabel ?? 'Unit #'.$selectedUnitId }}</option>
                    @endif
                    @foreach($units as $unit)
                        <option value="{{ $unit->id }}" @selected($selectedUnitId === (int) $unit->id)>
                            {{ $unit->nama_unit }}{{ $unit->kode_unit ? ' ('.$unit->kode_unit.')' : '' }}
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

        <x-card :padding="false">
            <x-gantt-chart
                :period="$ganttPeriod"
                :rows="$ganttRows"
                :navigation="$ganttNavigation"
                :zoom="$ganttZoom"
            />
        </x-card>
    </div>

    
    </div>
</div>
@endsection
