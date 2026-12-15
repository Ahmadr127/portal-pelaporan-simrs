@php
    // Partial ini dipakai halaman detail approval dan detail pelaporan.
    $canManageTimeline = $canManage ?? false;
@endphp

@if($approval->timelines->isEmpty())
    <div class="p-6 text-center text-sm text-gray-500">Belum ada timeline.</div>
@else
    <div class="p-4">
        <ol class="relative border-l-2 border-gray-200 ml-3 space-y-4">
            @foreach($approval->timelines as $timeline)
                @php
                    $stageColor = match ($timeline->status) {
                        'done' => 'bg-emerald-500',
                        'in_progress' => 'bg-blue-500',
                        'blocked' => 'bg-red-500',
                        default => 'bg-gray-300',
                    };
                    $stageBadge = match ($timeline->status) {
                        'done' => 'bg-emerald-100 text-emerald-800',
                        'in_progress' => 'bg-blue-100 text-blue-800',
                        'blocked' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-700',
                    };
                    $isAlert = $timeline->note_type === 'alert';
                @endphp
                <li class="ml-5">
                    <span class="absolute -left-[9px] mt-1 h-4 w-4 rounded-full border-2 border-white {{ $stageColor }}"></span>
                    <div class="rounded-lg border border-gray-200 bg-white p-3">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold text-gray-400">#{{ $timeline->sequence }}</span>
                                <span class="text-sm font-semibold text-sp-navy">{{ $timeline->stage_name }}</span>
                                @if($timeline->isGoLive())
                                    <span class="inline-flex px-2 py-0.5 rounded-full bg-sp-primary/10 text-sp-primary text-[11px] font-semibold">Go Live</span>
                                @endif
                                <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $stageBadge }}">{{ $timeline->statusLabel() }}</span>
                            </div>
                            @if($timeline->isOverdue())
                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-red-600"><i class="bi bi-exclamation-triangle"></i> Melewati rencana</span>
                            @endif
                        </div>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-[11px] text-gray-500">
                            <span><i class="bi bi-calendar-event"></i> Rencana: {{ $timeline->plannedPeriodLabel() }}</span>
                        </div>
                        @if($timeline->note)
                            <div class="mt-2 rounded-md px-3 py-2 text-xs {{ $isAlert ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-slate-50 border border-slate-200 text-slate-700' }}">
                                <div class="font-semibold mb-0.5">
                                    <i class="bi {{ $isAlert ? 'bi-exclamation-triangle' : 'bi-info-circle' }}"></i>
                                    Note {{ $timeline->noteTypeLabel() }}
                                </div>
                                <div class="whitespace-pre-line">{{ $timeline->note }}</div>
                            </div>
                        @endif
                        @if($canManageTimeline)
                            <form method="POST" action="{{ route('approvals.timelines.status', [$approval, $timeline]) }}"
                                  class="mt-2 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-2">
                                @csrf
                                <label class="text-[11px] font-semibold text-gray-500">Status Tahap</label>
                                <select name="status" class="px-2 py-1 text-xs border border-gray-300 rounded-md bg-white">
                                    @foreach(\App\Models\ApprovalTimeline::STATUS_LABELS as $value => $label)
                                        <option value="{{ $value }}" @selected($timeline->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button class="inline-flex items-center gap-1 px-2 py-1 text-[11px] font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                                    <i class="bi bi-check-lg"></i> Simpan
                                </button>
                            </form>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
