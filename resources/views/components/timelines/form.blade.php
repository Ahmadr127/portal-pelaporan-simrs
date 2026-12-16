@props([
    'timeline' => null,
    'action',
    'method' => 'POST',
    'noteTypes' => [],
    'categories' => [],
])

@php
    $existingStages = $timeline
        ? $timeline->stages->map(fn ($t) => [
            'id' => $t->id,
            'stage_name' => $t->stage_name,
            'date_mode' => $t->isDateRange() ? 'range' : 'single',
            'planned_date' => $t->planned_date?->toDateString(),
            'planned_start_date' => $t->planned_start_date?->toDateString(),
            'planned_end_date' => $t->planned_end_date?->toDateString(),
            'actual_date' => $t->actual_date?->toDateString(),
            'status' => $t->status,
            'note_type' => $t->note_type,
            'note' => $t->note,
        ])->values()->all()
        : [];

    if (empty($existingStages)) {
        $existingStages = [[
            'id' => null,
            'stage_name' => '',
            'date_mode' => 'single',
            'planned_date' => '',
            'planned_start_date' => '',
            'planned_end_date' => '',
            'actual_date' => '',
            'status' => 'pending',
            'note_type' => 'fundamental',
            'note' => '',
        ]];
    }

    $oldTimelines = old('timelines', $existingStages);
@endphp

<form action="{{ $action }}" method="POST" autocomplete="off">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="md:col-span-2">
            <label for="name" class="block text-xs font-semibold text-gray-700 mb-1">Nama Sistem / Fitur <span class="text-red-500">*</span></label>
            <input id="name" type="text" name="name" required maxlength="200"
                   value="{{ old('name', $timeline->name ?? '') }}"
                   placeholder="Contoh: Aplikasi Antrian Poliklinik"
                   class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
            @error('name')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="timeline_category_id" class="block text-xs font-semibold text-gray-700 mb-1">Kategori Timeline <span class="text-red-500">*</span></label>
            <select id="timeline_category_id" name="timeline_category_id" required
                    class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                <option value="">-- Pilih kategori --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('timeline_category_id', $timeline->timeline_category_id ?? '') === (string) $category->id)>
                        {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </select>
            @error('timeline_category_id')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>

        <div class="md:col-span-2">
            <label for="description" class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi</label>
            <textarea id="description" name="description" rows="3" maxlength="5000"
                      placeholder="Jelaskan tujuan/ruang lingkup sistem atau fitur..."
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">{{ old('description', $timeline->description ?? '') }}</textarea>
            @error('description')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="mt-6" x-data="timelineForm(@js(array_values($oldTimelines)))">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <label class="block text-sm font-semibold text-sp-navy">Tahapan Timeline <span class="text-red-500">*</span></label>
                <p class="text-xs text-gray-500">Susun tahapan secara berurutan. Tipe catatan bersifat opsional (fundamental/alert).</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="addStage()" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-sp-primary border border-sp-primary/30 rounded-md hover:bg-sp-primary/5">
                    <i class="bi bi-plus-lg"></i> Tambah Tahap
                </button>
            </div>
        </div>

        @error('timelines')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror
        @error('timelines.*')<p class="mt-2 text-xs text-red-500">{{ $message }}</p>@enderror

        <div class="mt-3 space-y-3">
            <template x-for="(row, index) in rows" :key="row._key">
                <div class="rounded-lg border border-gray-200 bg-gray-50/60 p-3">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-sp-primary/10 text-xs font-bold text-sp-primary" x-text="index + 1"></span>
                            <span class="text-xs font-semibold text-gray-600">Tahap <span x-text="index + 1"></span></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="moveUp(index)" x-show="index > 0" class="text-xs font-semibold text-gray-500 hover:underline">Naik</button>
                            <button type="button" @click="moveDown(index)" x-show="index < rows.length - 1" class="text-xs font-semibold text-gray-500 hover:underline">Turun</button>
                            <button type="button" @click="removeStage(index)" x-show="rows.length > 1" class="text-xs font-semibold text-red-600 hover:underline">Hapus</button>
                        </div>
                    </div>

                    <input type="hidden" :name="`timelines[${index}][id]`" :value="row.id ?? ''">
                    <input type="hidden" :name="`timelines[${index}][status]`" :value="row.status">
                    <input type="hidden" :name="`timelines[${index}][actual_date]`" :value="row.actual_date ?? ''">

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div class="md:col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Nama Tahap <span class="text-red-500">*</span></label>
                            <input type="text" :name="`timelines[${index}][stage_name]`" x-model="row.stage_name" required maxlength="120"
                                   placeholder="Contoh: Analisa Kebutuhan"
                                   class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                        </div>
                        <div class="md:col-span-2">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label class="block text-xs font-semibold text-gray-700">Rencana Tanggal</label>
                                <div class="inline-flex rounded-md border border-gray-200 bg-gray-100 p-0.5 text-[11px] font-semibold">
                                    <button type="button" @click="row.date_mode = 'single'"
                                            :class="row.date_mode === 'single' ? 'bg-white text-sp-primary shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                                            class="px-2 py-0.5 rounded transition-colors">Hari H</button>
                                    <button type="button" @click="row.date_mode = 'range'"
                                            :class="row.date_mode === 'range' ? 'bg-white text-sp-primary shadow-sm' : 'text-gray-500 hover:text-gray-700'"
                                            class="px-2 py-0.5 rounded transition-colors">Rentang</button>
                                </div>
                            </div>
                            <input type="hidden" :name="`timelines[${index}][date_mode]`" :value="row.date_mode">
                            <div x-show="row.date_mode === 'single'">
                                <input type="date" :name="`timelines[${index}][planned_date]`" x-model="row.planned_date"
                                       :disabled="row.date_mode !== 'single'"
                                       aria-label="Tanggal Hari H"
                                       class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                            </div>
                            <div x-show="row.date_mode === 'range'" class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400 mb-0.5">Mulai</label>
                                    <input type="date" :name="`timelines[${index}][planned_start_date]`" x-model="row.planned_start_date"
                                           :disabled="row.date_mode !== 'range'"
                                           class="w-full px-2.5 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400 mb-0.5">Selesai</label>
                                    <input type="date" :name="`timelines[${index}][planned_end_date]`" x-model="row.planned_end_date"
                                           :min="row.planned_start_date || null"
                                           :disabled="row.date_mode !== 'range'"
                                           class="w-full px-2.5 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary">
                                </div>
                            </div>
                        </div>
                        <div class="md:col-span-2 lg:col-span-1">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tipe Catatan</label>
                            <select :name="`timelines[${index}][note_type]`" x-model="row.note_type"
                                    class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white">
                                <option value="">- Opsional -</option>
                                @foreach($noteTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2 lg:col-span-3">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Note Fundamental / Alert</label>
                            <textarea :name="`timelines[${index}][note]`" x-model="row.note" rows="2" maxlength="2000"
                                      :placeholder="row.note_type === 'alert' ? 'Tulis risiko/peringatan pada tahap ini...' : 'Tulis catatan fundamental pada tahap ini...'"
                                      class="w-full px-3 py-1.5 text-sm border border-gray-300 rounded-md bg-white focus:outline-none focus:ring-2 focus:ring-sp-primary/20 focus:border-sp-primary"></textarea>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="flex justify-end gap-2 mt-5 pt-3 border-t border-gray-100">
        <a href="{{ $timeline ? route('timelines.show', $timeline) : route('timelines.index') }}"
           class="px-4 py-2 text-sm font-semibold text-gray-600 border border-gray-300 rounded-md bg-white hover:bg-gray-50">Batal</a>
        <button class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-semibold text-white rounded-md bg-sp-primary hover:bg-sp-primary-dark">
            <i class="bi bi-check-lg"></i> Simpan Timeline
        </button>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('timelineForm', (initial = []) => ({
        rows: (initial.length ? initial : [{}]).map((row, index) => ({
            id: row.id ?? null,
            stage_name: row.stage_name ?? '',
            date_mode: row.date_mode ?? ((row.planned_start_date || row.planned_end_date) ? 'range' : 'single'),
            planned_date: row.planned_date ?? '',
            planned_start_date: row.planned_start_date ?? '',
            planned_end_date: row.planned_end_date ?? '',
            actual_date: row.actual_date ?? '',
            status: row.status ?? 'pending',
            note_type: row.note_type ?? 'fundamental',
            note: row.note ?? '',
            _key: 'row-' + index + '-' + Math.random().toString(16).slice(2),
        })),

        addStage() {
            this.rows.push(this.newRow(''));
        },

        newRow(name) {
            return {
                id: null,
                stage_name: name,
                date_mode: 'single',
                planned_date: '',
                planned_start_date: '',
                planned_end_date: '',
                actual_date: '',
                status: 'pending',
                note_type: 'fundamental',
                note: '',
                _key: 'row-' + Date.now() + '-' + Math.random().toString(16).slice(2),
            };
        },

        removeStage(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },

        moveUp(index) {
            if (index > 0) {
                const [row] = this.rows.splice(index, 1);
                this.rows.splice(index - 1, 0, row);
            }
        },

        moveDown(index) {
            if (index < this.rows.length - 1) {
                const [row] = this.rows.splice(index, 1);
                this.rows.splice(index + 1, 0, row);
            }
        },
    }));
});
</script>
@endpush
