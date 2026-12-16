<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migrasi modul approval lama:
 * - status approval -> status pelaporan (complaint_reports.status)
 * - harapan_solusi approval -> complaint_reports.harapan_solusi
 * - riwayat approval -> complaint_report_status_histories
 * - approval yang memiliki timeline -> timeline mandiri + tahapan
 * - tabel & permission approval lama dihapus
 */
return new class extends Migration
{
    private const LEGACY_PERMISSIONS = [
        'manage_approvals',
        'review_approvals',
        'approve_approvals',
        'view_all_approvals',
        'manage_approval_timelines',
        'decide_approvals',
    ];

    private const NEW_PERMISSIONS = [
        [
            'name' => 'decide_complaint_reports',
            'display_name' => 'Putuskan Pelaporan',
            'description' => 'Mengubah status pelaporan keluhan (In Progress, Reject, Selesai) beserta catatan (khusus admin)',
        ],
        [
            'name' => 'manage_timelines',
            'display_name' => 'Kelola Timeline',
            'description' => 'Mengelola timeline sistem/fitur beserta tahapan dan status tahap',
        ],
        [
            'name' => 'manage_timeline_categories',
            'display_name' => 'Kelola Kategori Timeline',
            'description' => 'Mengelola kategori timeline dinamis',
        ],
    ];

    public function up(): void
    {
        if (Schema::hasTable('approvals')) {
            $this->migrateApprovalData();

            Schema::dropIfExists('approval_histories');
            Schema::dropIfExists('approval_timelines');
            Schema::dropIfExists('approvals');
        }

        $this->syncPermissions();
    }

    private function migrateApprovalData(): void
    {
        $hasTimelines = Schema::hasTable('approval_timelines');
        $hasHistories = Schema::hasTable('approval_histories');
        $now = now();

        $approvals = DB::table('approvals')->orderBy('id')->get();

        foreach ($approvals as $approval) {
            $report = null;

            if (! empty($approval->complaint_report_id)) {
                $report = DB::table('complaint_reports')->where('id', $approval->complaint_report_id)->first();
            }

            if ($report) {
                $updates = ['status' => $this->mapStatus($approval->status)];

                if (filled($approval->harapan_solusi ?? null)) {
                    $updates['harapan_solusi'] = $approval->harapan_solusi;
                }

                DB::table('complaint_reports')->where('id', $report->id)->update($updates);

                if ($hasHistories) {
                    $histories = DB::table('approval_histories')
                        ->where('approval_id', $approval->id)
                        ->orderBy('id')
                        ->get();

                    foreach ($histories as $history) {
                        $createdAt = $history->created_at ?? $now;
                        $updatedAt = $history->updated_at ?? $createdAt;

                        DB::table('complaint_report_status_histories')->insert([
                            'complaint_report_id' => $report->id,
                            'action' => $history->action ?: 'status',
                            'from_status' => $this->mapNullableStatus($history->from_status),
                            'to_status' => $this->mapNullableStatus($history->to_status),
                            'note' => $history->note,
                            'actor_id' => $this->validUserId($history->actor_id),
                            'created_at' => $createdAt,
                            'updated_at' => $updatedAt,
                        ]);
                    }
                }
            }

            if (! $hasTimelines) {
                continue;
            }

            $stages = DB::table('approval_timelines')
                ->where('approval_id', $approval->id)
                ->orderBy('sequence')
                ->orderBy('id')
                ->get();

            if ($stages->isEmpty()) {
                continue;
            }

            $timelineName = trim((string) ($approval->title ?? ''));
            if ($timelineName === '') {
                $timelineName = 'Timeline #'.$approval->id;
            }

            $createdAt = $approval->created_at ?? $now;
            $updatedAt = $approval->updated_at ?? $createdAt;

            $timelineId = DB::table('timelines')->insertGetId([
                'name' => mb_substr($timelineName, 0, 200),
                'timeline_category_id' => $report ? $this->resolveCategoryId($report) : null,
                'description' => $report?->keluhan,
                'created_by' => $this->validUserId($approval->requester_id ?? null),
                'created_at' => $createdAt,
                'updated_at' => $updatedAt,
            ]);

            foreach ($stages as $stage) {
                $stageCreatedAt = $stage->created_at ?? $createdAt;
                $stageUpdatedAt = $stage->updated_at ?? $stageCreatedAt;

                $stageAttributes = [
                    'timeline_id' => $timelineId,
                    'stage_name' => mb_substr(trim((string) ($stage->stage_name ?? '')) ?: 'Tahap', 0, 120),
                    'sequence' => (int) ($stage->sequence ?? 1),
                    'planned_date' => $this->dateValue($stage->planned_date ?? null),
                    'planned_start_date' => $this->dateValue($stage->planned_start_date ?? null),
                    'planned_end_date' => $this->dateValue($stage->planned_end_date ?? null),
                    'status' => $stage->status ?: 'pending',
                    'note_type' => $stage->note_type ?: 'fundamental',
                    'note' => $stage->note,
                    'created_at' => $stageCreatedAt,
                    'updated_at' => $stageUpdatedAt,
                ];

                // Kolom actual_date dihapus migration 000005; isi hanya bila masih ada.
                if (Schema::hasColumn('timeline_stages', 'actual_date')) {
                    $stageAttributes['actual_date'] = $this->dateValue($stage->actual_date ?? null);
                }

                DB::table('timeline_stages')->insert($stageAttributes);
            }
        }
    }

    private function resolveCategoryId(object $report): ?int
    {
        $name = trim((string) ($report->kategori_keluhan ?? ''));

        if ($name === '' && ! empty($report->category_id)) {
            $name = trim((string) (DB::table('complaint_categories')
                ->where('id', $report->category_id)
                ->value('name') ?? ''));
        }

        if ($name === '') {
            $name = trim((string) (DB::table('complaint_report_items')
                ->where('complaint_report_id', $report->id)
                ->value('kategori_keluhan') ?? ''));
        }

        if ($name === '') {
            return null;
        }

        $name = mb_substr($name, 0, 100);
        $existingId = DB::table('timeline_categories')->where('name', $name)->value('id');

        if ($existingId) {
            return (int) $existingId;
        }

        return (int) DB::table('timeline_categories')->insertGetId([
            'name' => $name,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function validUserId(mixed $id): ?int
    {
        if (empty($id)) {
            return null;
        }

        $exists = DB::table('users')->where('id', $id)->exists();

        return $exists ? (int) $id : null;
    }

    private function mapNullableStatus(?string $status): ?string
    {
        if ($status === null || trim($status) === '') {
            return null;
        }

        return $this->mapStatus($status);
    }

    private function mapStatus(?string $status): string
    {
        return match ((string) $status) {
            'draft', 'submitted' => 'submitted',
            'review', 'revision', 'approved', 'implementation', 'in_progress' => 'in_progress',
            'go_live', 'selesai' => 'selesai',
            'rejected' => 'rejected',
            default => 'submitted',
        };
    }

    private function dateValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function syncPermissions(): void
    {
        $legacyIds = DB::table('permissions')
            ->whereIn('name', self::LEGACY_PERMISSIONS)
            ->pluck('id');

        if ($legacyIds->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $legacyIds)->delete();
            DB::table('permissions')->whereIn('id', $legacyIds)->delete();
        }

        $admin = DB::table('roles')->where('name', 'admin')->first();
        $now = now();

        foreach (self::NEW_PERMISSIONS as $permission) {
            $permissionId = DB::table('permissions')->where('name', $permission['name'])->value('id');

            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $permission['name'],
                    'display_name' => $permission['display_name'],
                    'description' => $permission['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($admin) {
                $assigned = DB::table('role_permission')
                    ->where('role_id', $admin->id)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (! $assigned) {
                    DB::table('role_permission')->insert([
                        'role_id' => $admin->id,
                        'permission_id' => $permissionId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $newIds = DB::table('permissions')
            ->whereIn('name', array_column(self::NEW_PERMISSIONS, 'name'))
            ->pluck('id');

        if ($newIds->isNotEmpty()) {
            DB::table('role_permission')->whereIn('permission_id', $newIds)->delete();
            DB::table('permissions')->whereIn('id', $newIds)->delete();
        }

        if (! Schema::hasTable('approvals')) {
            Schema::create('approvals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('complaint_report_id')
                    ->nullable()
                    ->unique()
                    ->constrained('complaint_reports')
                    ->cascadeOnDelete();
                $table->string('title', 200);
                $table->unsignedBigInteger('unit_id')->index();
                $table->string('unit_name', 255)->nullable();
                $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('draft')->index();
                $table->string('priority', 20)->default('medium');
                $table->date('target_go_live')->nullable()->index();
                $table->text('harapan_solusi')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('go_live_at')->nullable();
                $table->timestamps();

                $table->index(['unit_id', 'status']);
                $table->index(['status', 'target_go_live']);
            });
        }

        if (! Schema::hasTable('approval_timelines')) {
            Schema::create('approval_timelines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
                $table->string('stage_name', 120);
                $table->unsignedInteger('sequence')->default(1);
                $table->date('planned_date')->nullable();
                $table->date('planned_start_date')->nullable();
                $table->date('planned_end_date')->nullable();
                $table->date('actual_date')->nullable();
                $table->string('status', 20)->default('pending');
                $table->string('note_type', 20)->default('fundamental');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['approval_id', 'sequence']);
            });
        }

        if (! Schema::hasTable('approval_histories')) {
            Schema::create('approval_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
                $table->string('action', 30);
                $table->string('from_status', 30)->nullable();
                $table->string('to_status', 30)->nullable();
                $table->text('note')->nullable();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['approval_id', 'created_at']);
            });
        }

        $now = now();
        $admin = DB::table('roles')->where('name', 'admin')->first();

        foreach (self::LEGACY_PERMISSIONS as $name) {
            $permissionId = DB::table('permissions')->where('name', $name)->value('id');

            if (! $permissionId) {
                $permissionId = DB::table('permissions')->insertGetId([
                    'name' => $name,
                    'display_name' => $name,
                    'description' => $name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($admin && ! DB::table('role_permission')->where('role_id', $admin->id)->where('permission_id', $permissionId)->exists()) {
                DB::table('role_permission')->insert([
                    'role_id' => $admin->id,
                    'permission_id' => $permissionId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
};
