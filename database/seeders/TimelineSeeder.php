<?php

namespace Database\Seeders;

use App\Models\Timeline;
use App\Models\TimelineCategory;
use App\Models\TimelineStage;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeder berbagai skenario timeline mandiri untuk pengujian UI/dashboard:
 * selesai 100%, berjalan, terhambat, belum mulai, banyak tahap, lintas tahun,
 * tanpa tanggal, tanpa kategori, tanpa tahap, dan konten panjang.
 *
 * Jalankan: php artisan db:seed --class=TimelineSeeder
 */
class TimelineSeeder extends Seeder
{
    public function run(): void
    {
        $today = now()->startOfDay();
        $d = static fn (int $offsetDays): string => $today->copy()->addDays($offsetDays)->toDateString();
        $creatorId = User::query()->orderBy('id')->value('id');

        $categories = [];

        foreach (['SIMRS', 'Jaringan', 'Aplikasi Penunjang', 'Lainnya'] as $name) {
            $categories[$name] = TimelineCategory::query()->updateOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }

        $scenarios = [
            [
                'name' => 'Pendaftaran Online SIMRS',
                'category' => 'SIMRS',
                'description' => 'Digitalisasi alur pendaftaran pasien rawat jalan dari loket hingga antrean poli.',
                'stages' => [
                    [
                        'stage_name' => 'Analisa Kebutuhan',
                        'planned_start_date' => $d(-70),
                        'planned_end_date' => $d(-60),
                        'actual_date' => $d(-58),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Kebutuhan pengguna dan alur loket sudah disepakati.',
                    ],
                    [
                        'stage_name' => 'Pengembangan & Uji Coba',
                        'planned_start_date' => $d(-55),
                        'planned_end_date' => $d(-20),
                        'actual_date' => $d(-18),
                        'status' => 'done',
                        'note_type' => 'alert',
                        'note' => 'Sempat terkendala antrean server saat uji beban.',
                    ],
                    [
                        'stage_name' => 'Peluncuran',
                        'planned_date' => $d(-10),
                        'actual_date' => $d(-10),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Berjalan lancar di seluruh poli rawat jalan.',
                    ],
                ],
            ],
            [
                'name' => 'Rekam Medis Elektronik',
                'category' => 'SIMRS',
                'description' => 'Implementasi rekam medis elektronik terintegrasi untuk seluruh unit pelayanan.',
                'stages' => [
                    [
                        'stage_name' => 'Analisa Alur',
                        'planned_start_date' => $d(-80),
                        'planned_end_date' => $d(-70),
                        'actual_date' => $d(-72),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Alur rekam medis tiap unit sudah dipetakan.',
                    ],
                    [
                        'stage_name' => 'Migrasi Data Pasien',
                        'planned_start_date' => $d(-65),
                        'planned_end_date' => $d(-15),
                        'status' => 'in_progress',
                        'note_type' => 'alert',
                        'note' => 'Menunggu kelengkapan data dari unit rekam medis.',
                    ],
                    [
                        'stage_name' => 'Integrasi BPJS',
                        'planned_date' => $d(10),
                        'status' => 'pending',
                        'note_type' => 'alert',
                        'note' => 'Butuh koordinasi dengan tim BPJS Kesehatan.',
                    ],
                    [
                        'stage_name' => 'Peluncuran',
                        'planned_date' => $d(30),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                ],
            ],
            [
                'name' => 'Upgrade Jaringan Backbone',
                'category' => 'Jaringan',
                'description' => 'Peningkatan kapasitas jaringan backbone antar gedung untuk mendukung layanan digital.',
                'stages' => [
                    [
                        'stage_name' => 'Survei Lokasi',
                        'planned_start_date' => $d(-50),
                        'planned_end_date' => $d(-40),
                        'actual_date' => $d(-42),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Titik instalasi dan jalur kabel sudah disurvei.',
                    ],
                    [
                        'stage_name' => 'Pengadaan Perangkat',
                        'planned_date' => $d(-5),
                        'status' => 'blocked',
                        'note_type' => 'alert',
                        'note' => 'Pengadaan tertunda karena persetujuan anggaran belum keluar.',
                    ],
                    [
                        'stage_name' => 'Instalasi & Cutover',
                        'planned_start_date' => $d(7),
                        'planned_end_date' => $d(10),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                        'note' => 'Dijadwalkan di luar jam layanan.',
                    ],
                ],
            ],
            [
                'name' => 'Aplikasi Antrian Poliklinik',
                'category' => 'Aplikasi Penunjang',
                'description' => 'Aplikasi antrean mandiri untuk mengurangi penumpukan pasien di ruang tunggu.',
                'stages' => [
                    [
                        'stage_name' => 'Kickoff Proyek',
                        'planned_date' => $d(10),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                    [
                        'stage_name' => 'Pengembangan Aplikasi',
                        'planned_start_date' => $d(20),
                        'planned_end_date' => $d(25),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                    [
                        'stage_name' => 'Peluncuran',
                        'planned_date' => $d(30),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                ],
            ],
            [
                'name' => 'Dashboard Eksekutif',
                'category' => 'Aplikasi Penunjang',
                'description' => 'Dashboard ringkasan indikator manajemen rumah sakit. Tanggal rencana belum ditentukan.',
                'stages' => [
                    [
                        'stage_name' => 'Perencanaan Kebutuhan',
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                        'note' => 'Tanggal rencana belum ditentukan.',
                    ],
                ],
            ],
            [
                'name' => 'Integrasi LIS Laboratorium',
                'category' => 'SIMRS',
                'description' => 'Integrasi sistem informasi laboratorium dengan SIMRS untuk percepatan hasil pemeriksaan.',
                'stages' => [
                    [
                        'stage_name' => 'Kickoff',
                        'planned_date' => $d(-40),
                        'actual_date' => $d(-40),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                    ],
                    [
                        'stage_name' => 'Analisa Kebutuhan',
                        'planned_start_date' => $d(-38),
                        'planned_end_date' => $d(-30),
                        'actual_date' => $d(-31),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Format hasil lab dan kode pemeriksaan disepakati.',
                    ],
                    [
                        'stage_name' => 'Desain Integrasi',
                        'planned_start_date' => $d(-28),
                        'planned_end_date' => $d(-20),
                        'actual_date' => $d(-20),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                    ],
                    [
                        'stage_name' => 'Pengembangan API',
                        'planned_date' => $d(-2),
                        'status' => 'in_progress',
                        'note_type' => 'alert',
                        'note' => 'Masih ada kendala pada pemetaan kode parameter lab.',
                    ],
                    [
                        'stage_name' => 'Uji Integrasi',
                        'planned_date' => $d(10),
                        'status' => 'pending',
                        'note_type' => 'alert',
                        'note' => 'Perlu uji ulang dengan alat analyzer.',
                    ],
                    [
                        'stage_name' => 'Pelatihan Pengguna',
                        'planned_start_date' => $d(15),
                        'planned_end_date' => $d(18),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                    [
                        'stage_name' => 'Peluncuran',
                        'planned_date' => $d(25),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                ],
            ],
            [
                'name' => 'Transformasi Digital Lintas Tahun',
                'category' => 'SIMRS',
                'description' => 'Program transformasi digital bertahap yang rencananya tersebar dari tahun lalu hingga tahun depan.',
                'stages' => [
                    [
                        'stage_name' => 'Evaluasi Sistem Lama',
                        'planned_date' => $today->copy()->subYear()->toDateString(),
                        'actual_date' => $today->copy()->subYear()->toDateString(),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Evaluasi selesai pada tahun sebelumnya.',
                    ],
                    [
                        'stage_name' => 'Pembangunan Modul Inti',
                        'planned_date' => $today->toDateString(),
                        'actual_date' => $today->toDateString(),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Modul inti selesai pada tahun berjalan.',
                    ],
                    [
                        'stage_name' => 'Ekspansi Layanan',
                        'planned_date' => $today->copy()->addYear()->toDateString(),
                        'status' => 'pending',
                        'note_type' => 'alert',
                        'note' => 'Direncanakan pada tahun berikutnya.',
                    ],
                ],
            ],
            [
                'name' => 'Backup Server Terpusat',
                'category' => null,
                'description' => 'Implementasi backup otomatis terpusat untuk server layanan kritikal (tanpa kategori).',
                'stages' => [
                    [
                        'stage_name' => 'Evaluasi Kebutuhan Backup',
                        'planned_date' => $d(-20),
                        'actual_date' => $d(-20),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Kebutuhan retensi dan jadwal backup sudah ditetapkan.',
                    ],
                    [
                        'stage_name' => 'Implementasi Backup Otomatis',
                        'planned_date' => $d(3),
                        'status' => 'pending',
                        'note_type' => 'fundamental',
                    ],
                ],
            ],
            [
                'name' => 'Timeline Belum Ada Tahap',
                'category' => 'Lainnya',
                'description' => 'Contoh timeline tanpa tahapan untuk menguji tampilan kosong di dashboard dan halaman detail.',
                'stages' => [],
            ],
            [
                'name' => 'Modernisasi Bridging SIMRS ke BPJS Kesehatan dan Aplikasi Eksternal',
                'category' => 'Jaringan',
                'description' => 'Pembaruan integrasi bridging dengan BPJS Kesehatan, antrean online, dan aplikasi eksternal lainnya.',
                'stages' => [
                    [
                        'stage_name' => 'Analisa Kebutuhan Integrasi Bridging BPJS Kesehatan, Antrean Online, dan Rekam Medis Elektronik',
                        'planned_start_date' => $d(-25),
                        'planned_end_date' => $d(-15),
                        'actual_date' => $d(-16),
                        'status' => 'done',
                        'note_type' => 'fundamental',
                        'note' => 'Seluruh pemetaan endpoint, format pertukaran data, dan kebutuhan keamanan integrasi telah didokumentasikan bersama tim terkait.',
                    ],
                    [
                        'stage_name' => 'Implementasi dan Uji Coba Terintegrasi Seluruh Layanan',
                        'planned_date' => $d(14),
                        'status' => 'pending',
                        'note_type' => 'alert',
                        'note' => 'Perlu koordinasi lintas vendor agar jadwal cutover tidak bentrok dengan jadwal layanan rumah sakit.',
                    ],
                ],
            ],
        ];

        foreach ($scenarios as $scenario) {
            $timeline = Timeline::query()->updateOrCreate(
                ['name' => $scenario['name']],
                [
                    'timeline_category_id' => $scenario['category'] ? $categories[$scenario['category']]->id : null,
                    'description' => $scenario['description'],
                    'created_by' => $creatorId,
                ]
            );

            // Buang tahap lama agar seeder idempoten saat dijalankan ulang.
            $timeline->stages()->delete();

            foreach (array_values($scenario['stages']) as $index => $stage) {
                $timeline->stages()->create(array_merge([
                    'sequence' => $index + 1,
                    'planned_date' => null,
                    'planned_start_date' => null,
                    'planned_end_date' => null,
                    'actual_date' => null,
                    'status' => TimelineStage::STATUS_PENDING,
                    'note_type' => 'fundamental',
                    'note' => null,
                ], $stage));
            }
        }
    }
}
