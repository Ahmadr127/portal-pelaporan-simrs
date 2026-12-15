@props([
    'approval',
    'allowedActions' => [],
])

@php
    $user = auth()->user();
    $isOwner = (int) $approval->requester_id === (int) $user->id;

    $canSubmit = $isOwner
        && $user->hasPermission('manage_approvals')
        && in_array('submit', $allowedActions, true);

    $canReview = $user->hasPermission('review_approvals')
        && in_array('review', $allowedActions, true);

    $canApprove = $user->hasPermission('approve_approvals')
        && (
            in_array('approve', $allowedActions, true)
            || in_array('revision', $allowedActions, true)
            || in_array('reject', $allowedActions, true)
        );

    $canImplement = ($isOwner || $user->hasPermission('approve_approvals'))
        && $approval->isEditable()
        && in_array('implementation', $allowedActions, true);

    $hasAnyAction = $canSubmit || $canReview || $canApprove || $canImplement;
@endphp

@if($hasAnyAction)
<div x-data="{ actionModal: false }" @keydown.escape.window="actionModal = false">
    <button type="button" @click="actionModal = true"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-sp-primary border border-sp-primary/30 rounded-md bg-white hover:bg-sp-primary/5">
        <i class="bi bi-lightning-charge"></i> Aksi Tersedia
    </button>

    <div x-show="actionModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-gray-900/50" @click="actionModal = false"></div>

        <div class="relative mx-auto my-8 w-full max-w-lg px-4">
            <div class="bg-white rounded-lg border border-gray-200 shadow-xl overflow-hidden">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100">
                    <div>
                        <h5 class="font-bold text-sp-navy">Aksi Tersedia</h5>
                        <p class="text-xs text-gray-500 mt-0.5">Status saat ini: {{ $approval->statusLabel() }}</p>
                    </div>
                    <button type="button" @click="actionModal = false"
                            class="inline-flex h-8 w-8 items-center justify-center rounded-md text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                            title="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="p-4 space-y-4">
                    @if($canApprove)
                        <div class="rounded-lg border border-gray-200 p-3 space-y-3">
                            <div class="text-xs font-semibold uppercase text-gray-400">Keputusan</div>

                            @if(in_array('approve', $allowedActions, true))
                                <form method="POST" action="{{ route('approvals.approve', $approval) }}">
                                    @csrf
                                    <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                                        <i class="bi bi-check2-circle"></i> Setujui
                                    </button>
                                </form>
                            @endif

                            @if(in_array('revision', $allowedActions, true))
                                <form method="POST" action="{{ route('approvals.revision', $approval) }}" class="flex flex-col sm:flex-row sm:items-center gap-2">
                                    @csrf
                                    <input type="text" name="note" placeholder="Catatan revisi..." maxlength="2000"
                                           class="flex-1 px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                                    <button class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-amber-700 border border-amber-300 rounded-md bg-white hover:bg-amber-50">
                                        <i class="bi bi-arrow-counterclockwise"></i> Minta Revisi
                                    </button>
                                </form>
                            @endif

                            @if(in_array('reject', $allowedActions, true))
                                <form method="POST" action="{{ route('approvals.reject', $approval) }}" class="flex flex-col sm:flex-row sm:items-center gap-2"
                                      onsubmit="return confirm('Tolak keluhan ini?')">
                                    @csrf
                                    <input type="text" name="note" placeholder="Alasan penolakan..." maxlength="2000"
                                           class="flex-1 px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                                    <button class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-red-600 hover:bg-red-700">
                                        <i class="bi bi-x-circle"></i> Tolak
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if($canSubmit || $canReview || $canImplement)
                        <div class="rounded-lg border border-gray-200 p-3">
                            <div class="text-xs font-semibold uppercase text-gray-400 mb-2">Alur Status</div>
                            <div class="flex flex-wrap gap-2">
                                @if($canSubmit)
                                    <form method="POST" action="{{ route('approvals.submit', $approval) }}"
                                          onsubmit="return confirm('Ajukan keluhan ini untuk direview?')">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
                                            <i class="bi bi-send"></i> Ajukan
                                        </button>
                                    </form>
                                @endif

                                @if($canReview)
                                    <form method="POST" action="{{ route('approvals.review', $approval) }}">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-blue-600 hover:bg-blue-700">
                                            <i class="bi bi-search"></i> Mulai Review
                                        </button>
                                    </form>
                                @endif

                                @if($canImplement)
                                    <form method="POST" action="{{ route('approvals.implementation', $approval) }}">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-indigo-600 hover:bg-indigo-700">
                                            <i class="bi bi-gear"></i> Masuk Implementasi
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif
