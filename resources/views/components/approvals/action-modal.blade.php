@props([
    'approval',
    'allowedActions' => [],
])

@php
    $user = auth()->user();

    // Aksi keputusan (Implementasi, Tolak, Selesai/Go Live) khusus admin
    // pemegang permission decide_approvals. Pemilik keluhan tidak memiliki
    // aksi status apa pun di halaman detail.
    $canDecide = $user->canDecideApprovals()
        && (
            in_array('implementation', $allowedActions, true)
            || in_array('reject', $allowedActions, true)
            || in_array('go_live', $allowedActions, true)
        );

    $hasAnyAction = $canDecide;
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
                    @if($canDecide)
                        <div class="rounded-lg border border-gray-200 p-3">
                            <div class="text-xs font-semibold uppercase text-gray-400 mb-2">Aksi</div>
                            <div class="flex flex-col gap-2">
                                @if(in_array('implementation', $allowedActions, true))
                                    <form method="POST" action="{{ route('approvals.implementation', $approval) }}">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-indigo-600 hover:bg-indigo-700">
                                            <i class="bi bi-gear"></i> Masuk Implementasi
                                        </button>
                                    </form>
                                @endif

                                @if(in_array('go_live', $allowedActions, true))
                                    <form method="POST" action="{{ route('approvals.go-live', $approval) }}"
                                          onsubmit="return confirm('Tandai keluhan ini sudah Go Live?')">
                                        @csrf
                                        <button class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-semibold text-white rounded-md bg-emerald-600 hover:bg-emerald-700">
                                            <i class="bi bi-rocket-takeoff"></i> Selesai / Go Live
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
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endif
