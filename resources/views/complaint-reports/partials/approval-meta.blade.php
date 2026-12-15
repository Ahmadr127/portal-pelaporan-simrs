@php
    $ap = $report->approval;
    $apColor = $ap ? match ($ap->status) {
        'draft' => 'bg-gray-100 text-gray-700',
        'submitted' => 'bg-sky-100 text-sky-800',
        'review' => 'bg-blue-100 text-blue-800',
        'revision' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-emerald-100 text-emerald-800',
        'implementation' => 'bg-indigo-100 text-indigo-800',
        'go_live' => 'bg-sp-primary/15 text-sp-primary',
        'rejected' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-700',
    } : 'bg-gray-100 text-gray-700';
    $stage = $ap?->currentStage();
    $days = $ap?->daysToGoLive();
@endphp

<td class="px-4 py-2.5 text-xs whitespace-nowrap">
    @if($ap)
        @if(auth()->user()->canAccessApprovals())
            <a href="{{ route('approvals.show', $ap) }}" class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $apColor }}">{{ $ap->statusLabel() }}</a>
        @else
            <span class="inline-flex px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $apColor }}">{{ $ap->statusLabel() }}</span>
        @endif
        <div class="mt-1 text-[11px] text-gray-400">{{ $ap->priorityLabel() }}</div>
    @else
        <span class="text-gray-400">—</span>
    @endif
</td>

<td class="px-4 py-2.5 text-xs whitespace-nowrap">
    @if($stage)
        <div class="font-semibold text-gray-800">{{ $stage->stage_name }}</div>
        <div class="text-gray-400">{{ $stage->statusLabel() }} · {{ $ap->progressPercent() }}%</div>
        <div class="mt-1 h-1.5 w-24 rounded-full bg-gray-200 overflow-hidden">
            <div class="h-full bg-sp-primary" style="width: {{ $ap->progressPercent() }}%"></div>
        </div>
    @else
        <span class="text-gray-400">Belum ada timeline</span>
    @endif
</td>

<td class="px-4 py-2.5 text-xs whitespace-nowrap">
    @if($ap?->target_go_live)
        <div class="font-semibold text-gray-800">{{ $ap->target_go_live->format('d/m/Y') }}</div>
        @if($ap->status === \App\Models\Approval::STATUS_GO_LIVE)
            <div class="text-emerald-600">Selesai</div>
        @elseif($days !== null && $days < 0)
            <div class="text-red-600 font-semibold">Lewat {{ abs($days) }} hari</div>
        @elseif($days !== null)
            <div class="text-gray-400">{{ $days }} hari lagi</div>
        @endif
    @else
        <span class="text-gray-400">—</span>
    @endif
</td>
