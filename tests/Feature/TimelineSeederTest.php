<?php

namespace Tests\Feature;

use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use Database\Seeders\TimelineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimelineSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_timeline_membuat_berbagai_skenario_dan_idempoten(): void
    {
        $this->seed(TimelineSeeder::class);

        $timelineCount = Timeline::count();
        $stageCount = TimelineStage::count();

        $this->assertSame(10, $timelineCount);
        $this->assertGreaterThanOrEqual(4, TimelineCategory::count());

        // Seeder ulang tidak boleh menggandakan data.
        $this->seed(TimelineSeeder::class);
        $this->assertSame($timelineCount, Timeline::count());
        $this->assertSame($stageCount, TimelineStage::count());

        // Skenario selesai 100%.
        $selesai = Timeline::with('stages')->where('name', 'Pendaftaran Online SIMRS')->firstOrFail();
        $this->assertTrue($selesai->isCompleted());
        $this->assertSame(100, $selesai->progressPercent());
        $this->assertSame('done', $selesai->progressStatus());
        $this->assertCount(3, $selesai->stages);

        // Skenario berjalan dengan tahap terlambat.
        $berjalan = Timeline::with('stages')->where('name', 'Rekam Medis Elektronik')->firstOrFail();
        $this->assertSame('in_progress', $berjalan->progressStatus());
        $this->assertSame(25, $berjalan->progressPercent());
        $this->assertTrue($berjalan->stages->contains(fn (TimelineStage $stage) => $stage->isOverdue()));

        // Skenario terhambat.
        $terhambat = Timeline::with('stages')->where('name', 'Upgrade Jaringan Backbone')->firstOrFail();
        $this->assertSame('blocked', $terhambat->progressStatus());
        $this->assertTrue($terhambat->stages->contains(fn (TimelineStage $stage) => $stage->status === 'blocked' && $stage->isOverdue()));

        // Skenario belum mulai.
        $belumMulai = Timeline::with('stages')->where('name', 'Aplikasi Antrian Poliklinik')->firstOrFail();
        $this->assertSame(0, $belumMulai->progressPercent());
        $this->assertSame('pending', $belumMulai->progressStatus());

        // Skenario satu tahap tanpa tanggal rencana.
        $tanpaTanggal = Timeline::with('stages')->where('name', 'Dashboard Eksekutif')->firstOrFail();
        $this->assertCount(1, $tanpaTanggal->stages);
        $this->assertSame('—', $tanpaTanggal->stages->first()->plannedPeriodLabel());

        // Skenario banyak tahap.
        $banyakTahap = Timeline::with('stages')->where('name', 'Integrasi LIS Laboratorium')->firstOrFail();
        $this->assertCount(7, $banyakTahap->stages);
        $this->assertSame(43, $banyakTahap->progressPercent());
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $banyakTahap->stages->pluck('sequence')->all());

        // Skenario lintas tahun (tahun lalu, tahun berjalan, tahun depan).
        $lintasTahun = Timeline::with('stages')->where('name', 'Transformasi Digital Lintas Tahun')->firstOrFail();
        $years = $lintasTahun->stages
            ->map(fn (TimelineStage $stage) => (int) $stage->planned_date->year)
            ->unique()
            ->sort()
            ->values()
            ->all();
        $this->assertSame([now()->year - 1, now()->year, now()->year + 1], $years);

        // Skenario tanpa kategori dan tanpa tahap.
        $tanpaKategori = Timeline::where('name', 'Backup Server Terpusat')->firstOrFail();
        $this->assertNull($tanpaKategori->timeline_category_id);
        $this->assertSame(2, $tanpaKategori->stages()->count());

        $tanpaTahap = Timeline::where('name', 'Timeline Belum Ada Tahap')->firstOrFail();
        $this->assertSame(0, $tanpaTahap->stages()->count());

        // Skenario konten panjang.
        $panjang = Timeline::with('stages')
            ->where('name', 'Modernisasi Bridging SIMRS ke BPJS Kesehatan dan Aplikasi Eksternal')
            ->firstOrFail();
        $this->assertCount(2, $panjang->stages);
        $this->assertGreaterThan(80, strlen($panjang->stages->first()->stage_name));
    }
}
