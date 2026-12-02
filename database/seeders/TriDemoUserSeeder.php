<?php

namespace Database\Seeders;

use App\Models\BadgeTemplate;
use App\Models\ClassReport;
use App\Models\Kelas;
use App\Models\NomorInduk;
use App\Models\Piagam;
use App\Models\PresensiHasil;
use App\Models\Profile;
use App\Models\Program;
use App\Models\Provinsi;
use App\Models\QuizAttempt;
use App\Models\Submission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class TriDemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $provinsiId = Provinsi::where('nama', 'DKI Jakarta')->value('id')
            ?? Provinsi::query()->value('id');

        $user = User::updateOrCreate(
            ['email' => 'tri.dti@ihi'],
            [
                'name' => 'Tri DTI',
                'password' => Hash::make('1'),
                'role' => 'participant',
                'agreed_to_tos_at' => $now,
            ]
        );

        $user->email_verified_at = $now;
        $user->save();

        Profile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_complete' => true,
                'telah_redeem' => true,
                'nama_panggilan' => 'Tri',
                'jenis_kelamin' => 'Laki-laki',
                'tempat_lahir' => 'Jakarta',
                'tanggal_lahir' => '1997-02-15',
                'kewarganegaraan' => 'WNI',
                'agama' => 'Islam',
                'golongan_darah' => 'O',
                'deskripsi_singkat' => 'Peserta aktif seluruh program Institut Hijau Indonesia 2025.',
                'jenis_identitas' => 'KTP',
                'nomor_identitas' => '3171021502970001',
                'nomor_hp' => '081299990001',
                'provinsi_id' => $provinsiId,
                'kabupaten_kota' => 'Jakarta Selatan',
                'alamat_lengkap' => 'Jl. Institut Hijau Indonesia No. 1, Jakarta Selatan',
                'status_peserta' => 'Profesional',
                'pendidikan_terakhir' => 'S1',
                'nama_sekolah_kampus' => 'Universitas Indonesia',
                'jurusan' => 'Teknologi Informasi',
                'pekerjaan' => 'Digital Technology & Innovation',
                'instansi_perusahaan' => 'Institut Hijau Indonesia',
            ]
        );

        // Ikutkan ke SEMUA program yang ada di database
        $programs = Program::with(['kelas.assignments', 'kelas.quizzes', 'badgeTemplate'])->get();

        foreach ($programs as $pIdx => $program) {
            DB::table('program_user')->insertOrIgnore([
                'program_id' => $program->id,
                'user_id' => $user->id,
                'enrollment_method' => 'redeemed',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('program_instructor')->insertOrIgnore([
                'program_id' => $program->id,
                'user_id' => $user->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $ni = NomorInduk::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'program_id' => $program->id,
                ],
                [
                    'nomor_induk' => sprintf('IHI-TRI-2025-%02d', $program->id),
                    'is_active' => true,
                ]
            );

            // Berikan badge program jika ada
            if ($program->badgeTemplate) {
                $hasBadge = DB::table('badge_user')
                    ->where('user_id', $user->id)
                    ->where('badge_template_id', $program->badgeTemplate->id)
                    ->exists();
                if (!$hasBadge) {
                    DB::table('badge_user')->insert([
                        'user_id' => $user->id,
                        'badge_template_id' => $program->badgeTemplate->id,
                        'earned_at' => Carbon::now()->subDays(2),
                    ]);
                }
            }

            // Piagam disetujui untuk semua program
            Piagam::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'program_id' => $program->id,
                ],
                [
                    'serial_number' => sprintf('TRI/2025/IHI/%04d', $program->id),
                    'grade' => 'A',
                    'issued_at' => Carbon::now()->subDay()->toDateString(),
                    'is_approved' => true,
                ]
            );

            // Daftarkan ke semua kelas + isi presensi, submission tugas, kuis, dan e-rapor
            foreach ($program->kelas as $cIdx => $kelas) {
                DB::table('kelas_user')->insertOrIgnore([
                    'kelas_id' => $kelas->id,
                    'user_id' => $user->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                PresensiHasil::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'kelas_id' => $kelas->id,
                    ],
                    [
                        'nomor_induk_id' => $ni->id,
                        'refleksi_awal' => 'Siap mengikuti sesi ' . $kelas->title . '.',
                        'waktu_presensi_awal' => Carbon::now()->subDays(5 - min($cIdx, 4)),
                        'refleksi_akhir' => 'Sesi sangat bermanfaat dan aplikatif.',
                        'waktu_presensi_akhir' => Carbon::now()->subDays(5 - min($cIdx, 4))->addHours(2),
                        'status_kehadiran' => 'hadir_full',
                    ]
                );

                foreach ($kelas->assignments as $assignment) {
                    Submission::firstOrCreate(
                        [
                            'assignment_id' => $assignment->id,
                            'user_id' => $user->id,
                        ],
                        [
                            'submission_link' => 'https://drive.google.com/file/d/tri-tugas-' . $assignment->id . '/view',
                            'notes' => 'Pengumpulan tugas ' . $assignment->title . ' oleh Tri DTI.',
                            'submitted_at' => Carbon::now()->subDays(2),
                            'is_late' => false,
                            'is_graded' => true,
                            'score' => 92,
                        ]
                    );
                }

                foreach ($kelas->quizzes as $quiz) {
                    QuizAttempt::firstOrCreate(
                        [
                            'user_id' => $user->id,
                            'quiz_id' => $quiz->id,
                        ],
                        [
                            'started_at' => Carbon::now()->subDays(2),
                            'finished_at' => Carbon::now()->subDays(2)->addMinutes(15),
                            'score' => 100,
                            'correct_count' => 4,
                            'wrong_count' => 0,
                            'admin_feedback' => 'Sangat baik, seluruh jawaban benar.',
                            'graded_at' => Carbon::now()->subDays(2)->addMinutes(16),
                        ]
                    );
                }

                ClassReport::firstOrCreate(
                    [
                        'kelas_id' => $kelas->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'score_presensi' => 100,
                        'score_tugas' => 92,
                        'score_quiz' => 100,
                        'score_essay' => 90,
                        'score_progress' => 100,
                        'score_custom' => 94,
                        'final_score' => 95.40,
                        'letter_grade' => 'A',
                        'feedback' => 'Performa sangat unggul dan aktif di seluruh sesi.',
                        'is_passed' => true,
                        'is_published' => true,
                        'generated_at' => Carbon::now()->subDay(),
                    ]
                );
            }
        }

        $this->command?->info('TriDemoUserSeeder: Akun tri.dti@ihi (password: 1) berhasil dibuat dan didaftarkan ke ' . $programs->count() . ' program.');
    }
}
