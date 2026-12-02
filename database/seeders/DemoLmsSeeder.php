<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Answer;
use App\Models\Assignment;
use App\Models\BadgeTemplate;
use App\Models\ClassReport;
use App\Models\CustomGrade;
use App\Models\CustomGradeColumn;
use App\Models\CustomGradeUser;
use App\Models\CustomGradeValue;
use App\Models\DirectMessage;
use App\Models\EssayAnswer;
use App\Models\EssayExam;
use App\Models\EssayQuestion;
use App\Models\EssaySubmission;
use App\Models\Forum;
use App\Models\ForumPost;
use App\Models\GradeSetting;
use App\Models\Kelas;
use App\Models\LearningPath;
use App\Models\Module;
use App\Models\Narasumber;
use App\Models\NomorInduk;
use App\Models\PathSection;
use App\Models\Piagam;
use App\Models\PresensiHasil;
use App\Models\PresensiSetup;
use App\Models\Profile;
use App\Models\Program;
use App\Models\Provinsi;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAnswer;
use App\Models\QuizAttempt;
use App\Models\Resource;
use App\Models\Submission;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\VideoEmbed;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoLmsSeeder extends Seeder
{
    private string $passwordHash;
    private array $provinsiIds = [];

    public function run(): void
    {
        // Hindari duplikasi jika sudah pernah diseed
        if (Program::whereIn('redeem_code', ['YOURINGS-2025', 'GLI-2025', 'CIVIC-2025'])->exists()) {
            $this->command?->info('DemoLmsSeeder: Data demo 3 program sudah ada, melewati seeding ulang.');
            return;
        }

        $this->passwordHash = Hash::make('password123');
        $this->provinsiIds = Provinsi::pluck('id')->all();

        // Pastikan akun demo utama tersedia
        $this->call(DemoUserSeeder::class);

        $superAdmin = User::where('email', 'superadmin@lmsihi.test')->firstOrFail();
        $mainAdminProgram = User::where('email', 'adminprogram@lmsihi.test')->firstOrFail();
        $mainInstructor = User::where('email', 'instructor@lmsihi.test')->firstOrFail();
        $mainParticipant = User::where('email', 'participant@lmsihi.test')->firstOrFail();

        $programConfigs = $this->getProgramConfigs();

        $createdPrograms = [];
        $allInstructorsByProgram = [];
        $allParticipantsByProgram = [];
        $allAdminsByProgram = [];

        // 1. Buat 3 Program + Admin Program + Instruktur + Peserta + Narasumber + Badge
        foreach ($programConfigs as $pKey => $cfg) {
            $program = Program::create([
                'title' => $cfg['title'],
                'redeem_code' => $cfg['redeem_code'],
                'deskripsi_singkat' => $cfg['deskripsi_singkat'],
                'deskripsi_lengkap' => $cfg['deskripsi_lengkap'],
                'waktu_mulai' => Carbon::now()->subDays(21),
                'waktu_selesai' => Carbon::now()->addDays(60),
                'kuota' => $cfg['kuota'],
                'lokasi' => $cfg['lokasi'],
            ]);
            $createdPrograms[$pKey] = $program;

            // Badge template program
            $badge = BadgeTemplate::create([
                'program_id' => $program->id,
                'title' => 'Lencana ' . $cfg['short_name'],
                'description' => 'Diberikan kepada peserta aktif yang menyelesaikan modul dan kelas pada ' . $cfg['title'] . '.',
                'image_path' => 'images/badge-' . $pKey . '.png',
            ]);

            // Admin Program dedicated + main admin
            $adminUser = $this->createUserWithProfile(
                name: $cfg['admin']['name'],
                email: $cfg['admin']['email'],
                role: 'adminprogram',
                gender: $cfg['admin']['gender'],
                job: 'Koordinator ' . $cfg['short_name'],
                org: 'Institut Hijau Indonesia',
                daysAgo: 10
            );
            $allAdminsByProgram[$pKey] = [$mainAdminProgram, $adminUser];

            foreach ($allAdminsByProgram[$pKey] as $adm) {
                $this->attachAdminToProgram($program->id, $adm->id);
            }

            // Instruktur dedicated (2 per program) + main instructor
            $instructors = [$mainInstructor];
            foreach ($cfg['instructors'] as $idx => $instData) {
                $inst = $this->createUserWithProfile(
                    name: $instData['name'],
                    email: $instData['email'],
                    role: 'instructor',
                    gender: $instData['gender'],
                    job: $instData['job'],
                    org: $instData['org'],
                    daysAgo: 9 - $idx
                );
                $instructors[] = $inst;
            }
            $allInstructorsByProgram[$pKey] = $instructors;

            foreach ($instructors as $inst) {
                $this->attachInstructorToProgram($program->id, $inst->id);
            }

            // Peserta: mainParticipant + peserta dedicated tersebar merata 7 hari terakhir
            $participants = [$mainParticipant];
            foreach ($cfg['participants'] as $idx => $partData) {
                $pUser = $this->createUserWithProfile(
                    name: $partData['name'],
                    email: $partData['email'],
                    role: 'participant',
                    gender: $partData['gender'],
                    job: $partData['status'],
                    org: $partData['kampus'],
                    jurusan: $partData['jurusan'],
                    daysAgo: $idx % 7
                );
                $participants[] = $pUser;
            }
            $allParticipantsByProgram[$pKey] = $participants;

            // Enroll peserta + buat Nomor Induk + berikan Badge ke sebagian peserta
            $nomorIndukMap = [];
            foreach ($participants as $pIdx => $pUser) {
                $this->enrollParticipantToProgram($program->id, $pUser->id);

                $niCode = sprintf('%s-2025-%03d', $cfg['ni_prefix'], $pIdx + 1);
                $ni = NomorInduk::create([
                    'user_id' => $pUser->id,
                    'program_id' => $program->id,
                    'nomor_induk' => $niCode,
                    'is_active' => true,
                ]);
                $nomorIndukMap[$pUser->id] = $ni;

                // Berikan badge ke ~65% peserta (termasuk mainParticipant)
                if ($pIdx === 0 || $pIdx % 3 !== 2) {
                    DB::table('badge_user')->insert([
                        'user_id' => $pUser->id,
                        'badge_template_id' => $badge->id,
                        'earned_at' => Carbon::now()->subDays(rand(1, 10)),
                    ]);
                }
            }

            // Narasumber (3 per program)
            $narasumbers = [];
            foreach ($cfg['narasumbers'] as $ns) {
                $narasumbers[] = Narasumber::create([
                    'program_id' => $program->id,
                    'nama' => $ns['nama'],
                    'jabatan' => $ns['jabatan'],
                    'deskripsi' => $ns['deskripsi'],
                    'kontak' => $ns['kontak'],
                ]);
            }

            // 2. Buat Kelas (4 per program) beserta seluruh komponen pembelajaran
            foreach ($cfg['classes'] as $cIdx => $classCfg) {
                $classDate = Carbon::now()->subDays(14 - ($cIdx * 5));
                $isPast = $cIdx < 3; // 3 kelas sudah/sedang berjalan, 1 kelas akan datang

                $kelas = Kelas::create([
                    'program_id' => $program->id,
                    'title' => $classCfg['title'],
                    'tipe' => $classCfg['tipe'],
                    'link_zoom' => $classCfg['tipe'] === 'interaktif'
                        ? 'https://zoom.us/j/' . (91000000000 + ($program->id * 100) + $cIdx)
                        : null,
                    'deskripsi' => $classCfg['deskripsi'],
                    'tanggal' => $classDate->toDateString(),
                    'jam_mulai' => '09:00:00',
                    'jam_selesai' => '11:30:00',
                    'tempat' => $classCfg['tempat'],
                    'is_published' => true,
                ]);

                // Hubungkan kelas_user & kelas_narasumber
                $nowTs = now();
                foreach ($participants as $pUser) {
                    DB::table('kelas_user')->insertOrIgnore([
                        'kelas_id' => $kelas->id,
                        'user_id' => $pUser->id,
                        'created_at' => $nowTs,
                        'updated_at' => $nowTs,
                    ]);
                }

                $assignedSpeaker = $narasumbers[$cIdx % count($narasumbers)];
                DB::table('kelas_narasumber')->insert([
                    'kelas_id' => $kelas->id,
                    'narasumber_id' => $assignedSpeaker->id,
                    'created_at' => $nowTs,
                    'updated_at' => $nowTs,
                ]);

                // 2a. Presensi Setup & Presensi Hasil
                $tokenPrefix = strtoupper($cfg['ni_prefix']) . 'K' . ($cIdx + 1);
                PresensiSetup::create([
                    'kelas_id' => $kelas->id,
                    'token_awal' => $tokenPrefix . '-AWAL',
                    'token_akhir' => $tokenPrefix . '-AKHIR',
                    'buka_awal' => $classDate->copy()->setTime(8, 45),
                    'tutup_awal' => $classDate->copy()->setTime(9, 30),
                    'buka_akhir' => $classDate->copy()->setTime(11, 0),
                    'tutup_akhir' => $classDate->copy()->setTime(12, 0),
                    'is_active' => true,
                ]);

                $presensiScoreByUser = [];
                foreach ($participants as $pIdx => $pUser) {
                    if (!$isPast && $pIdx > 2) {
                        $presensiScoreByUser[$pUser->id] = 0;
                        continue;
                    }
                    $statuses = ['hadir_full', 'hadir_full', 'hadir_full', 'hadir_awal', 'hadir_akhir', 'alpha'];
                    $status = $pIdx === 0 ? 'hadir_full' : $statuses[($pIdx + $cIdx) % count($statuses)];

                    $waktuAwal = in_array($status, ['hadir_full', 'hadir_awal'])
                        ? $classDate->copy()->setTime(8, 55)->addMinutes($pIdx % 20)
                        : null;
                    $waktuAkhir = in_array($status, ['hadir_full', 'hadir_akhir'])
                        ? $classDate->copy()->setTime(11, 10)->addMinutes($pIdx % 25)
                        : null;

                    PresensiHasil::create([
                        'user_id' => $pUser->id,
                        'kelas_id' => $kelas->id,
                        'nomor_induk_id' => $nomorIndukMap[$pUser->id]->id,
                        'refleksi_awal' => $waktuAwal ? 'Siap mengikuti sesi ' . $classCfg['title'] . ' dan mendalami studi kasus lapangan.' : null,
                        'waktu_presensi_awal' => $waktuAwal,
                        'refleksi_akhir' => $waktuAkhir ? 'Materi sangat aplikatif, terutama kerangka aksi yang bisa diterapkan di komunitas.' : null,
                        'waktu_presensi_akhir' => $waktuAkhir,
                        'status_kehadiran' => $status,
                    ]);

                    $presensiScoreByUser[$pUser->id] = match ($status) {
                        'hadir_full' => 100,
                        'hadir_awal', 'hadir_akhir' => 65,
                        default => 0,
                    };
                }

                // 2b. Modules + module_user
                $modules = [];
                foreach ($classCfg['modules'] as $mIdx => $modTitle) {
                    $modules[] = Module::create([
                        'kelas_id' => $kelas->id,
                        'title' => $modTitle,
                        'content' => "<h3>{$modTitle}</h3><p>Modul ini membahas secara mendalam konsep inti, studi kasus nasional, serta langkah implementasi praktis untuk topik <strong>{$classCfg['title']}</strong> pada {$cfg['title']}.</p><ul><li>Pemahaman kerangka teoritis dan konteks Indonesia</li><li>Analisis studi kasus berbasis data lapangan</li><li>Rencana tindak lanjut dan evaluasi dampak</li></ul>",
                        'is_mandatory' => true,
                        'order' => $mIdx + 1,
                    ]);
                }

                // 2c. Learning Path + Path Sections + path_section_user
                $learningPath = LearningPath::create([
                    'kelas_id' => $kelas->id,
                    'title' => 'Alur Belajar: ' . $classCfg['title'],
                ]);
                $sections = [];
                $sectionTemplates = [
                    'Tahap 1: Pengantar & Pemetaan Masalah',
                    'Tahap 2: Pendalaman Konsep & Studi Kasus',
                    'Tahap 3: Simulasi Aksi & Refleksi Kritis',
                ];
                foreach ($sectionTemplates as $sIdx => $secTitle) {
                    $sections[] = PathSection::create([
                        'learning_path_id' => $learningPath->id,
                        'title' => $secTitle,
                        'content' => "Panduan belajar {$secTitle} untuk kelas {$classCfg['title']}. Pastikan peserta membaca ringkasan materi, mencatat poin penting, dan mendiskusikannya di forum kelas.",
                        'order' => $sIdx + 1,
                    ]);
                }

                // 2d. Video Embeds + video_embed_user
                $youtubeIds = ['dQw4w9WgXcQ', 'M7lc1UVf-VE', 'aqz-KE-bpKQ', 'ysz5S6PUM-U', 'jNQXAC9IVRw', 'ScMzIvxBSi4'];
                $videos = [];
                for ($v = 0; $v < 2; $v++) {
                    $videos[] = VideoEmbed::create([
                        'kelas_id' => $kelas->id,
                        'title' => ($v === 0 ? 'Rekaman Sesi Utama: ' : 'Video Studi Kasus: ') . $classCfg['title'],
                        'youtube_id' => $youtubeIds[($program->id + $cIdx + $v) % count($youtubeIds)],
                        'description' => 'Materi video pembelajaran untuk memperdalam pemahaman peserta mengenai ' . $classCfg['title'] . '.',
                        'is_published' => true,
                    ]);
                }

                // 2e. Resources + resource_user
                $resources = [];
                $resList = [
                    [
                        'title' => 'Slide Presentasi - ' . $classCfg['title'],
                        'description' => 'Salinan materi presentasi narasumber dalam format ringkas.',
                        'link_url' => 'https://drive.google.com/file/d/demo-slide-' . $kelas->id,
                    ],
                    [
                        'title' => 'Referensi Bacaan & Policy Brief - ' . $classCfg['title'],
                        'description' => 'Dokumen referensi pendukung, data riset, dan panduan praktik baik.',
                        'link_url' => 'https://drive.google.com/file/d/demo-reading-' . $kelas->id,
                    ],
                ];
                foreach ($resList as $res) {
                    $resources[] = Resource::create([
                        'kelas_id' => $kelas->id,
                        'title' => $res['title'],
                        'description' => $res['description'],
                        'link_url' => $res['link_url'],
                        'is_published' => true,
                    ]);
                }

                // Progress completion (module_user, path_section_user, video_embed_user, resource_user)
                $progressScoreByUser = [];
                foreach ($participants as $pIdx => $pUser) {
                    $completedCount = 0;
                    $totalItems = count($modules) + count($sections) + count($videos) + count($resources);
                    $completionRatio = $pIdx === 0 ? 1.0 : (0.45 + (($pIdx * 13 + $cIdx * 7) % 55) / 100);

                    foreach ($modules as $mIdx => $mod) {
                        if (($mIdx + 1) / count($modules) <= $completionRatio) {
                            DB::table('module_user')->insert([
                                'user_id' => $pUser->id,
                                'module_id' => $mod->id,
                                'completed_at' => Carbon::now()->subDays(rand(1, 10)),
                            ]);
                            $completedCount++;
                        }
                    }
                    foreach ($sections as $sIdx => $sec) {
                        if (($sIdx + 1) / count($sections) <= $completionRatio) {
                            DB::table('path_section_user')->insert([
                                'user_id' => $pUser->id,
                                'path_section_id' => $sec->id,
                                'completed_at' => Carbon::now()->subDays(rand(1, 10)),
                            ]);
                            $completedCount++;
                        }
                    }
                    foreach ($videos as $vIdx => $vid) {
                        if (($vIdx + 1) / count($videos) <= $completionRatio) {
                            DB::table('video_embed_user')->insert([
                                'user_id' => $pUser->id,
                                'video_embed_id' => $vid->id,
                                'watched_at' => Carbon::now()->subDays(rand(1, 10)),
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ]);
                            $completedCount++;
                        }
                    }
                    foreach ($resources as $rIdx => $res) {
                        if (($rIdx + 1) / count($resources) <= $completionRatio) {
                            DB::table('resource_user')->insert([
                                'user_id' => $pUser->id,
                                'resource_id' => $res->id,
                                'opened_at' => Carbon::now()->subDays(rand(1, 10)),
                                'created_at' => $nowTs,
                                'updated_at' => $nowTs,
                            ]);
                            $completedCount++;
                        }
                    }
                    $progressScoreByUser[$pUser->id] = $totalItems > 0 ? round(($completedCount / $totalItems) * 100, 2) : 0;
                }

                // 2f. Assignments (2 per kelas) + Submissions
                $tugasScoreByUser = array_fill_keys(array_map(fn($u) => $u->id, $participants), []);
                foreach ($classCfg['assignments'] as $aIdx => $asgCfg) {
                    $dueDate = $isPast
                        ? $classDate->copy()->addDays(4 + $aIdx * 2)->setTime(23, 59)
                        : Carbon::now()->addDays(5 + $aIdx * 3)->setTime(23, 59);

                    $assignment = Assignment::create([
                        'kelas_id' => $kelas->id,
                        'title' => $asgCfg['title'],
                        'description' => $asgCfg['description'],
                        'due_date' => $dueDate,
                        'max_points' => 100,
                        'is_published' => true,
                    ]);

                    foreach ($participants as $pIdx => $pUser) {
                        // Untuk kelas mendatang, hanya sebagian peserta yg sudah submit lebih awal
                        if (!$isPast && $pIdx > 3) {
                            continue;
                        }
                        // Sisakan ~15% peserta belum submit agar realistis
                        if ($pIdx > 0 && ($pIdx + $aIdx + $cIdx) % 7 === 0) {
                            continue;
                        }

                        $isLate = ($pIdx > 0 && ($pIdx + $cIdx) % 5 === 0);
                        // Sebagian submission belum dinilai agar muncul di "Pending Grading" dashboard admin/instruktur
                        $isGraded = !($cIdx === 2 && $aIdx === 1 && $pIdx % 3 === 0) && !(!$isPast);
                        $score = $isGraded ? (75 + (($pIdx * 7 + $cIdx * 5 + $aIdx * 3) % 24)) : null;

                        Submission::create([
                            'assignment_id' => $assignment->id,
                            'user_id' => $pUser->id,
                            'submission_link' => 'https://drive.google.com/file/d/tugas-' . $assignment->id . '-u' . $pUser->id . '/view',
                            'notes' => 'Berikut hasil pengerjaan ' . $asgCfg['title'] . ' beserta lampiran analisis.',
                            'submitted_at' => $isLate
                                ? $dueDate->copy()->addHours(4)
                                : $dueDate->copy()->subHours(6 + ($pIdx % 18)),
                            'is_late' => $isLate,
                            'is_graded' => $isGraded,
                            'score' => $score,
                        ]);

                        if ($score !== null) {
                            $tugasScoreByUser[$pUser->id][] = $score;
                        }
                    }
                }

                // 2g. Quizzes (1 per kelas) + 4 Questions + 4 Answers + QuizAttempts + QuizAnswers
                $quiz = Quiz::create([
                    'kelas_id' => $kelas->id,
                    'title' => 'Evaluasi Pemahaman: ' . $classCfg['title'],
                    'description' => 'Kuis pilihan ganda untuk mengukur penguasaan materi pada kelas ' . $classCfg['title'] . '.',
                    'duration_minutes' => 30,
                    'max_attempts' => 2,
                    'is_published' => true,
                ]);

                $quizQuestions = [];
                foreach ($classCfg['quiz_questions'] as $qIdx => $qCfg) {
                    $question = Question::create([
                        'quiz_id' => $quiz->id,
                        'question_text' => $qCfg['q'],
                        'order' => $qIdx + 1,
                    ]);
                    $answers = [];
                    foreach ($qCfg['options'] as $optIdx => $optText) {
                        $answers[] = Answer::create([
                            'question_id' => $question->id,
                            'option_text' => $optText,
                            'is_correct' => $optIdx === $qCfg['correct'],
                        ]);
                    }
                    $quizQuestions[] = ['question' => $question, 'answers' => $answers, 'correct_idx' => $qCfg['correct']];
                }

                $quizScoreByUser = [];
                foreach ($participants as $pIdx => $pUser) {
                    if (!$isPast && $pIdx > 2) {
                        $quizScoreByUser[$pUser->id] = 0;
                        continue;
                    }
                    $started = $classDate->copy()->addDay()->setTime(10, 0)->addMinutes($pIdx * 3);
                    $finished = $started->copy()->addMinutes(12 + ($pIdx % 15));

                    $correctCount = 0;
                    $chosenAnswers = [];
                    foreach ($quizQuestions as $qIdx => $qq) {
                        // Peserta menjawab benar mayoritas soal
                        $shouldBeCorrect = ($pIdx === 0) ? ($qIdx < 4) : ((($pIdx + $qIdx + $cIdx) % 4) !== 0);
                        $chosenIdx = $shouldBeCorrect ? $qq['correct_idx'] : (($qq['correct_idx'] + 1) % count($qq['answers']));
                        $isCorrect = $chosenIdx === $qq['correct_idx'];
                        if ($isCorrect) {
                            $correctCount++;
                        }
                        $chosenAnswers[] = [
                            'question_id' => $qq['question']->id,
                            'answer_id' => $qq['answers'][$chosenIdx]->id,
                            'is_correct' => $isCorrect,
                        ];
                    }

                    $totalQ = count($quizQuestions);
                    $score = $totalQ > 0 ? round(($correctCount / $totalQ) * 100, 2) : 0;

                    $attempt = QuizAttempt::create([
                        'user_id' => $pUser->id,
                        'quiz_id' => $quiz->id,
                        'started_at' => $started,
                        'finished_at' => $finished,
                        'score' => $score,
                        'correct_count' => $correctCount,
                        'wrong_count' => $totalQ - $correctCount,
                        'admin_feedback' => $score >= 75 ? 'Pemahaman konsep sangat baik.' : 'Perlu mengulang kembali materi modul utama.',
                        'graded_at' => $finished->copy()->addMinutes(5),
                    ]);

                    foreach ($chosenAnswers as $ca) {
                        QuizAnswer::create([
                            'quiz_attempt_id' => $attempt->id,
                            'question_id' => $ca['question_id'],
                            'answer_id' => $ca['answer_id'],
                            'is_correct' => $ca['is_correct'],
                        ]);
                    }
                    $quizScoreByUser[$pUser->id] = $score;
                }

                // 2h. Essay Exam (untuk 2 kelas pertama di tiap program) + Questions + Submissions + Answers
                $essayScoreByUser = [];
                if ($cIdx < 2) {
                    $essayExam = EssayExam::create([
                        'kelas_id' => $kelas->id,
                        'title' => 'Ujian Esai Reflektif: ' . $classCfg['title'],
                        'instructions' => 'Jawablah setiap pertanyaan esai secara terstruktur, sertakan argumen berbasis data dan contoh konkret di lingkungan sekitar Anda.',
                        'duration_minutes' => 60,
                        'is_published' => true,
                    ]);

                    $essayQuestions = [];
                    foreach ($classCfg['essay_questions'] as $eqText) {
                        $essayQuestions[] = EssayQuestion::create([
                            'essay_exam_id' => $essayExam->id,
                            'question_text' => $eqText,
                            'max_score' => 35,
                        ]);
                    }

                    foreach ($participants as $pIdx => $pUser) {
                        // Sebagian status 'submitted' (belum dikoreksi) agar muncul di antrian koreksi
                        $isGraded = !($cIdx === 1 && $pIdx % 4 === 1);
                        $started = $classDate->copy()->addDays(2)->setTime(14, 0);
                        $submitted = $started->copy()->addMinutes(38 + ($pIdx % 18));

                        $totalEssayScore = 0;
                        $eqScores = [];
                        foreach ($essayQuestions as $eqIdx => $eq) {
                            $sc = $isGraded ? (26 + (($pIdx * 3 + $eqIdx * 2 + $cIdx) % 9)) : null;
                            $eqScores[$eq->id] = $sc;
                            if ($sc !== null) {
                                $totalEssayScore += $sc;
                            }
                        }
                        $finalEssay = $isGraded ? min(100, round(($totalEssayScore / (count($essayQuestions) * 35)) * 100, 2)) : null;

                        $essaySub = EssaySubmission::create([
                            'essay_exam_id' => $essayExam->id,
                            'user_id' => $pUser->id,
                            'started_at' => $started,
                            'submitted_at' => $submitted,
                            'status' => $isGraded ? 'graded' : 'submitted',
                            'final_score' => $finalEssay,
                            'admin_feedback' => $isGraded ? 'Analisis tajam dan relevan dengan konteks lokal. Pertahankan kualitas argumentasi.' : null,
                        ]);

                        foreach ($essayQuestions as $eq) {
                            EssayAnswer::create([
                                'essay_submission_id' => $essaySub->id,
                                'essay_question_id' => $eq->id,
                                'answer_text' => 'Berdasarkan materi ' . $classCfg['title'] . ', pendekatan kolaboratif lintas pemangku kepentingan sangat diperlukan. Implementasi nyata dapat dimulai dari pemetaan kebutuhan komunitas, penyusunan indikator terukur, hingga evaluasi berkala secara transparan.',
                                'score' => $eqScores[$eq->id],
                                'notes' => $isGraded ? 'Argumentasi terstruktur dengan baik.' : null,
                            ]);
                        }

                        $essayScoreByUser[$pUser->id] = $finalEssay ?? 0;
                    }
                }

                // 2i. Grade Settings, Custom Grades, Custom Grade Columns & Values, Class Reports (E-Rapor)
                GradeSetting::create([
                    'kelas_id' => $kelas->id,
                    'weight_presensi' => 15,
                    'weight_tugas' => 25,
                    'weight_quiz' => 20,
                    'weight_essay' => $cIdx < 2 ? 20 : 0,
                    'weight_progress' => $cIdx < 2 ? 10 : 20,
                    'weight_custom' => $cIdx < 2 ? 10 : 20,
                ]);

                $colAktif = CustomGradeColumn::create(['kelas_id' => $kelas->id, 'name' => 'Keaktifan Diskusi']);
                $colSikap = CustomGradeColumn::create(['kelas_id' => $kelas->id, 'name' => 'Kolaborasi & Sikap']);

                $customGrade = CustomGrade::create([
                    'kelas_id' => $kelas->id,
                    'title' => 'Partisipasi Sesi & Diskusi - ' . $classCfg['title'],
                ]);

                foreach ($participants as $pIdx => $pUser) {
                    if (!$isPast) {
                        continue;
                    }
                    $vAktif = 78 + (($pIdx * 5 + $cIdx * 3) % 21);
                    $vSikap = 80 + (($pIdx * 4 + $cIdx * 7) % 19);
                    $avgCustom = round(($vAktif + $vSikap) / 2, 2);

                    CustomGradeValue::create([
                        'custom_grade_column_id' => $colAktif->id,
                        'user_id' => $pUser->id,
                        'score' => $vAktif,
                    ]);
                    CustomGradeValue::create([
                        'custom_grade_column_id' => $colSikap->id,
                        'user_id' => $pUser->id,
                        'score' => $vSikap,
                    ]);
                    CustomGradeUser::create([
                        'custom_grade_id' => $customGrade->id,
                        'user_id' => $pUser->id,
                        'score' => $avgCustom,
                        'feedback' => 'Aktif berdiskusi dan menyampaikan gagasan konstruktif.',
                    ]);

                    $sPresensi = $presensiScoreByUser[$pUser->id] ?? 80;
                    $tugasScores = $tugasScoreByUser[$pUser->id] ?? [];
                    $sTugas = count($tugasScores) > 0 ? round(array_sum($tugasScores) / count($tugasScores), 2) : 70;
                    $sQuiz = $quizScoreByUser[$pUser->id] ?? 75;
                    $sEssay = $cIdx < 2 ? ($essayScoreByUser[$pUser->id] ?? 80) : 0;
                    $sProgress = $progressScoreByUser[$pUser->id] ?? 80;

                    if ($cIdx < 2) {
                        $finalScore = round(
                            ($sPresensi * 0.15) + ($sTugas * 0.25) + ($sQuiz * 0.20) + ($sEssay * 0.20) + ($sProgress * 0.10) + ($avgCustom * 0.10),
                            2
                        );
                    } else {
                        $finalScore = round(
                            ($sPresensi * 0.15) + ($sTugas * 0.25) + ($sQuiz * 0.20) + ($sProgress * 0.20) + ($avgCustom * 0.20),
                            2
                        );
                    }

                    $letter = match (true) {
                        $finalScore >= 85 => 'A',
                        $finalScore >= 75 => 'B',
                        $finalScore >= 65 => 'C',
                        $finalScore >= 55 => 'D',
                        default => 'E',
                    };

                    ClassReport::create([
                        'kelas_id' => $kelas->id,
                        'user_id' => $pUser->id,
                        'score_presensi' => $sPresensi,
                        'score_tugas' => $sTugas,
                        'score_quiz' => $sQuiz,
                        'score_essay' => $sEssay,
                        'score_progress' => $sProgress,
                        'score_custom' => $avgCustom,
                        'final_score' => $finalScore,
                        'letter_grade' => $letter,
                        'feedback' => $finalScore >= 80
                            ? 'Performa sangat baik dan konsisten selama kelas berlangsung.'
                            : 'Cukup baik, tingkatkan partisipasi dan ketepatan pengumpulan tugas.',
                        'is_passed' => $finalScore >= 70,
                        'is_published' => true,
                        'generated_at' => Carbon::now()->subDays(1),
                    ]);
                }
            }

            // 3. Pengumuman per program
            foreach ($cfg['announcements'] as $annIdx => $ann) {
                $announcement = Announcement::create([
                    'created_by' => $adminUser->id,
                    'type' => 'program',
                    'program_id' => $program->id,
                    'title' => $ann['title'],
                    'content' => $ann['content'],
                    'priority' => $ann['priority'],
                ]);

                foreach (array_slice($participants, 0, 6) as $pUser) {
                    DB::table('announcement_user')->insert([
                        'user_id' => $pUser->id,
                        'announcement_id' => $announcement->id,
                        'read_at' => Carbon::now()->subHours(rand(2, 48)),
                    ]);
                }
            }

            // 4. Forum Diskusi per program (2 forum) + Forum Posts
            foreach ($cfg['forums'] as $fIdx => $fCfg) {
                $forum = Forum::create([
                    'title' => $fCfg['title'],
                    'description' => $fCfg['description'],
                    'program_id' => $program->id,
                    'created_by' => $instructors[1]->id,
                ]);

                // Posting pembuka instruktur + balasan beberapa peserta
                ForumPost::create([
                    'forum_id' => $forum->id,
                    'user_id' => $instructors[1]->id,
                    'message' => $fCfg['starter_post'],
                ]);

                foreach ($fCfg['replies'] as $rIdx => $replyMsg) {
                    $poster = $participants[($rIdx + $fIdx) % count($participants)];
                    ForumPost::create([
                        'forum_id' => $forum->id,
                        'user_id' => $poster->id,
                        'message' => $replyMsg,
                    ]);
                }
            }

            // 5. Support Tickets (3-4 per program)
            foreach ($cfg['tickets'] as $tIdx => $tCfg) {
                $ticketUser = $participants[($tIdx + 1) % count($participants)];
                SupportTicket::create([
                    'user_id' => $ticketUser->id,
                    'program_id' => $program->id,
                    'category' => $tCfg['category'],
                    'subject' => $tCfg['subject'],
                    'description' => $tCfg['description'],
                    'status' => $tCfg['status'],
                    'priority' => $tCfg['priority'],
                    'admin_reply' => $tCfg['reply'],
                ]);
            }

            // 6. Piagam (sebagian approved, sebagian pending pengajuan)
            foreach (array_slice($participants, 0, 7) as $pIdx => $pUser) {
                $approved = $pIdx < 5;
                Piagam::create([
                    'user_id' => $pUser->id,
                    'program_id' => $program->id,
                    'serial_number' => $approved
                        ? sprintf('%s/2025/IHI/%04d', $cfg['ni_prefix'], $pIdx + 1)
                        : 'TEMP/' . (time() + $program->id * 100 + $pIdx),
                    'grade' => $approved ? ($pIdx % 2 === 0 ? 'A' : 'B+') : null,
                    'issued_at' => $approved ? Carbon::now()->subDays(2)->toDateString() : Carbon::now()->toDateString(),
                    'is_approved' => $approved,
                ]);
            }

            // 7. Direct Messages antara peserta, instruktur, dan admin
            DirectMessage::create([
                'sender_id' => $participants[1]->id,
                'receiver_id' => $instructors[1]->id,
                'message' => 'Selamat pagi Kak, izin bertanya untuk tugas kelas pertama pada ' . $cfg['short_name'] . ' apakah boleh melampirkan infografis?',
                'is_read' => true,
            ]);
            DirectMessage::create([
                'sender_id' => $instructors[1]->id,
                'receiver_id' => $participants[1]->id,
                'message' => 'Halo! Boleh sekali, infografis justru akan memperkuat penyajian data analisis kamu. Semangat mengerjakan ya!',
                'is_read' => true,
            ]);
            DirectMessage::create([
                'sender_id' => $mainParticipant->id,
                'receiver_id' => $adminUser->id,
                'message' => 'Halo Admin ' . $cfg['short_name'] . ', apakah rekaman sesi minggu lalu sudah tersedia di halaman video?',
                'is_read' => false,
            ]);
        }

        // 8. Pengumuman Global & Forum Global
        Announcement::create([
            'created_by' => $superAdmin->id,
            'type' => 'global',
            'program_id' => null,
            'title' => 'Selamat Datang di LMS Institut Hijau Indonesia 2025',
            'content' => 'Selamat bergabung seluruh peserta Program YOU-RINGS, Green Leadership Indonesia 2025, dan Civic Education 2025. Pastikan Anda mengisi presensi awal & akhir di setiap sesi kelas serta memantau tenggat waktu tugas pada dashboard.',
            'priority' => 'important',
        ]);
        Announcement::create([
            'created_by' => $superAdmin->id,
            'type' => 'global',
            'program_id' => null,
            'title' => 'Jadwal Pemeliharaan Sistem & Panduan Penggunaan E-Rapor',
            'content' => 'Fitur E-Rapor dan pengajuan Piagam kini aktif untuk seluruh program batch 2025. Jika mengalami kendala teknis, silakan buat tiket melalui menu Support Ticket.',
            'priority' => 'normal',
        ]);

        $globalForum = Forum::create([
            'title' => 'Perkenalan & Jejaring Lintas Program 2025',
            'description' => 'Ruang perkenalan antar peserta YOU-RINGS, Green Leadership Indonesia 2025, dan Civic Education 2025 dari seluruh Indonesia.',
            'program_id' => null,
            'created_by' => $superAdmin->id,
        ]);
        ForumPost::create([
            'forum_id' => $globalForum->id,
            'user_id' => $superAdmin->id,
            'message' => 'Halo semuanya! Silakan perkenalkan nama, asal daerah, dan program yang sedang diikuti di sini.',
        ]);
        ForumPost::create([
            'forum_id' => $globalForum->id,
            'user_id' => $mainParticipant->id,
            'message' => 'Halo rekan-rekan! Saya Peserta Demo dari Jakarta, sangat antusias belajar bersama di batch 2025 ini.',
        ]);
        ForumPost::create([
            'forum_id' => $globalForum->id,
            'user_id' => $allParticipantsByProgram['yourings'][1]->id,
            'message' => 'Salam kenal semua! Saya dari Program YOU-RINGS, fokus di isu riset inovasi berkelanjutan.',
        ]);
        ForumPost::create([
            'forum_id' => $globalForum->id,
            'user_id' => $allParticipantsByProgram['gli'][1]->id,
            'message' => 'Halo! Saya peserta Green Leadership Indonesia 2025, siap berkolaborasi untuk gerakan transisi energi hijau!',
        ]);
        ForumPost::create([
            'forum_id' => $globalForum->id,
            'user_id' => $allParticipantsByProgram['civic'][1]->id,
            'message' => 'Salam demokrasi! Saya dari Civic Education 2025, senang bisa berjejaring dengan kawan-kawan lintas daerah.',
        ]);

        $this->command?->info('DemoLmsSeeder: Berhasil membuat 3 program, akun user tersebar, kelas, tugas, kuis, esai, presensi, forum, pengumuman, e-rapor, piagam, dan tiket bantuan.');
    }

    private function createUserWithProfile(
        string $name,
        string $email,
        string $role,
        string $gender,
        string $job,
        string $org,
        string $jurusan = 'Ilmu Lingkungan & Kebijakan Publik',
        int $daysAgo = 3
    ): User {
        $createdAt = Carbon::now()->subDays($daysAgo)->subHours(rand(1, 10));

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $this->passwordHash,
                'role' => $role,
                'agreed_to_tos_at' => $createdAt,
            ]
        );
        $user->email_verified_at = $createdAt;
        $user->created_at = $createdAt;
        $user->updated_at = $createdAt;
        $user->save();

        $provId = !empty($this->provinsiIds)
            ? $this->provinsiIds[$user->id % count($this->provinsiIds)]
            : null;

        $cities = ['Jakarta Selatan', 'Bandung', 'Yogyakarta', 'Surabaya', 'Semarang', 'Medan', 'Makassar', 'Denpasar', 'Malang', 'Bogor', 'Balikpapan', 'Palembang'];
        $city = $cities[$user->id % count($cities)];
        $firstName = explode(' ', $name)[0];

        Profile::updateOrCreate(
            ['user_id' => $user->id],
            [
                'is_complete' => true,
                'telah_redeem' => true,
                'nama_panggilan' => $firstName,
                'jenis_kelamin' => $gender,
                'tempat_lahir' => $city,
                'tanggal_lahir' => Carbon::create(1996 + ($user->id % 9), 1 + ($user->id % 12), 1 + ($user->id % 25))->toDateString(),
                'kewarganegaraan' => 'WNI',
                'agama' => 'Islam',
                'golongan_darah' => ['A', 'B', 'AB', 'O'][$user->id % 4],
                'deskripsi_singkat' => "Peserta aktif dan pegiat muda di bidang {$jurusan}.",
                'jenis_identitas' => 'KTP',
                'nomor_identitas' => sprintf('3273%012d', 100000 + $user->id),
                'nomor_hp' => sprintf('0813%08d', 20000000 + $user->id),
                'provinsi_id' => $provId,
                'kabupaten_kota' => $city,
                'alamat_lengkap' => "Jl. Merdeka Raya No. {$user->id}, {$city}",
                'status_peserta' => $job,
                'pendidikan_terakhir' => 'S1',
                'nama_sekolah_kampus' => $org,
                'jurusan' => $jurusan,
                'pekerjaan' => $job,
                'instansi_perusahaan' => $org,
            ]
        );

        return $user;
    }

    private function attachAdminToProgram(int $programId, int $userId): void
    {
        $now = now();
        DB::table('program_admin')->insertOrIgnore([
            'program_id' => $programId,
            'user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('program_admins')->insertOrIgnore([
            'program_id' => $programId,
            'user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function attachInstructorToProgram(int $programId, int $userId): void
    {
        $now = now();
        DB::table('program_instructor')->insertOrIgnore([
            'program_id' => $programId,
            'user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function enrollParticipantToProgram(int $programId, int $userId): void
    {
        $now = now();
        DB::table('program_user')->insertOrIgnore([
            'program_id' => $programId,
            'user_id' => $userId,
            'enrollment_method' => 'redeemed',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        // Model User::programs() dan Program::participants() menggunakan tabel program_instructor
        DB::table('program_instructor')->insertOrIgnore([
            'program_id' => $programId,
            'user_id' => $userId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function getProgramConfigs(): array
    {
        return [
            'yourings' => [
                'title' => 'Program YOU-RINGS',
                'short_name' => 'YOU-RINGS',
                'redeem_code' => 'YOURINGS-2025',
                'ni_prefix' => 'YR',
                'kuota' => 150,
                'lokasi' => 'Hybrid (Jakarta & Zoom Meeting)',
                'deskripsi_singkat' => 'Program inkubasi riset, inovasi sosial, dan kolaborasi pemuda untuk ketahanan berkelanjutan (Youth Research, Innovation & Global Sustainability).',
                'deskripsi_lengkap' => 'Program YOU-RINGS dirancang bagi pemuda Indonesia untuk mengembangkan kapasitas riset terapan, desain inovasi sosial, advokasi berbasis bukti, serta jejaring kolaborasi nasional dan global dalam mendorong pembangunan berkelanjutan.',
                'admin' => ['name' => 'Rina Kartika', 'email' => 'admin.yourings@lmsihi.test', 'gender' => 'Perempuan'],
                'instructors' => [
                    ['name' => 'Dr. Bagus Prakoso', 'email' => 'instructor.yourings1@lmsihi.test', 'gender' => 'Laki-laki', 'job' => 'Peneliti Senior Inovasi Sosial', 'org' => 'Pusat Riset Pemuda Indonesia'],
                    ['name' => 'Larasati Wulandari, M.Sc.', 'email' => 'instructor.yourings2@lmsihi.test', 'gender' => 'Perempuan', 'job' => 'Mentor Design Thinking', 'org' => 'Impact Hub Nusantara'],
                ],
                'narasumbers' => [
                    ['nama' => 'Prof. Hendra Wijaya', 'jabatan' => 'Guru Besar Kebijakan Inovasi', 'deskripsi' => 'Pakar riset kebijakan publik dan ekosistem inovasi pemuda di Asia Tenggara.', 'kontak' => 'hendra.wijaya@example.org'],
                    ['nama' => 'Nadia Kusuma, M.A.', 'jabatan' => 'Direktur Program Sustainability', 'deskripsi' => 'Praktisi pengembangan proyek sosial berbasis SDGs dan pendanaan dampak.', 'kontak' => 'nadia.kusuma@example.org'],
                    ['nama' => 'Fajar Ramadhan, M.T.', 'jabatan' => 'Lead Social Technologist', 'deskripsi' => 'Spesialis pemanfaatan teknologi digital dan data terbuka untuk komunitas.', 'kontak' => 'fajar.ramadhan@example.org'],
                ],
                'participants' => [
                    ['name' => 'Aditya Pratama', 'email' => 'peserta.yourings01@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Indonesia', 'jurusan' => 'Ilmu Ekonomi'],
                    ['name' => 'Salsabila Putri', 'email' => 'peserta.yourings02@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Institut Teknologi Bandung', 'jurusan' => 'Perencanaan Wilayah dan Kota'],
                    ['name' => 'Dimas Saputra', 'email' => 'peserta.yourings03@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Peneliti Muda', 'kampus' => 'Universitas Gadjah Mada', 'jurusan' => 'Sosiologi'],
                    ['name' => 'Aulia Rahmawati', 'email' => 'peserta.yourings04@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Airlangga', 'jurusan' => 'Kesehatan Masyarakat'],
                    ['name' => 'Reza Mahendra', 'email' => 'peserta.yourings05@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Aktivis Pemuda', 'kampus' => 'Universitas Padjadjaran', 'jurusan' => 'Hubungan Internasional'],
                    ['name' => 'Intan Permatasari', 'email' => 'peserta.yourings06@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Diponegoro', 'jurusan' => 'Teknik Lingkungan'],
                    ['name' => 'Gilang Nusantara', 'email' => 'peserta.yourings07@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Wirausaha Sosial', 'kampus' => 'Universitas Brawijaya', 'jurusan' => 'Agribisnis'],
                    ['name' => 'Nabila Azzahra', 'email' => 'peserta.yourings08@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Hasanuddin', 'jurusan' => 'Ilmu Komunikasi'],
                    ['name' => 'Raka Febriansyah', 'email' => 'peserta.yourings09@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Institut Pertanian Bogor', 'jurusan' => 'Ekonomi Sumberdaya'],
                    ['name' => 'Citra Maharani', 'email' => 'peserta.yourings10@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Analis Muda', 'kampus' => 'Universitas Sumatera Utara', 'jurusan' => 'Administrasi Publik'],
                    ['name' => 'Taufik Hidayat', 'email' => 'peserta.yourings11@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Udayana', 'jurusan' => 'Teknologi Informasi'],
                ],
                'classes' => [
                    [
                        'title' => 'Orientasi YOU-RINGS & Kerangka Inovasi Sosial',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Meeting Room A',
                        'deskripsi' => 'Pengenalan ekosistem Program YOU-RINGS, pemetaan isu strategis pemuda, dan pengantar metode inovasi sosial berdampak.',
                        'modules' => ['Pengantar Ekosistem YOU-RINGS', 'Pemetaan Masalah Sosial Berbasis Data'],
                        'assignments' => [
                            ['title' => 'Peta Isu Komunitas Lokal', 'description' => 'Buat pemetaan 3 masalah utama di komunitas Anda lengkap dengan akar masalah dan pihak terdampak (format PDF/Google Docs).'],
                            ['title' => 'Refleksi Profil Inovator Muda', 'description' => 'Tuliskan refleksi singkat 500 kata mengenai peran pemuda dalam mendorong solusi berkelanjutan.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Apa tahap pertama dalam pendekatan Design Thinking untuk inovasi sosial?', 'options' => ['Empathize (Berempati)', 'Prototype (Purwarupa)', 'Scale Up', 'Monetisasi'], 'correct' => 0],
                            ['q' => 'Mengapa pemetaan pemangku kepentingan penting sebelum menyusun proyek sosial?', 'options' => ['Menambah biaya proyek', 'Memastikan solusi tepat sasaran dan kolaboratif', 'Menghindari evaluasi', 'Mengganti riset lapangan'], 'correct' => 1],
                            ['q' => 'Indikator utama inovasi sosial yang berkelanjutan adalah...', 'options' => ['Viral sesaat', 'Dampak terukur jangka panjang bagi komunitas', 'Jumlah rapat terbanyak', 'Anggaran paling besar'], 'correct' => 1],
                            ['q' => 'Data primer dalam riset komunitas dapat diperoleh melalui...', 'options' => ['Asumsi pribadi', 'Wawancara dan survei lapangan langsung', 'Komentar anonim', 'Tebakan tim'], 'correct' => 1],
                        ],
                        'essay_questions' => [
                            'Jelaskan satu isu sosial-ekologi paling mendesak di daerah Anda dan bagaimana pemuda dapat berperan sebagai katalisator solusi.',
                            'Bagaimana cara memastikan riset pemuda benar-benar partisipatif dan melibatkan kelompok rentan?',
                            'Susun 3 indikator keberhasilan awal untuk menilai dampak sebuah inisiatif sosial skala komunitas.',
                        ],
                    ],
                    [
                        'title' => 'Metodologi Riset Partisipatif & Analisis Data',
                        'tipe' => 'materi',
                        'tempat' => 'LMS Asynchronous & Lab Data',
                        'deskripsi' => 'Teknik pengumpulan data lapangan, wawancara mendalam, serta pengolahan bukti untuk penyusunan rekomendasi kebijakan.',
                        'modules' => ['Desain Instrumen Riset Lapangan', 'Analisis Kualitatif & Visualisasi Data'],
                        'assignments' => [
                            ['title' => 'Draft Panduan Wawancara Lapangan', 'description' => 'Susun minimal 8 pertanyaan wawancara semi-terstruktur untuk responden proyek YOU-RINGS Anda.'],
                            ['title' => 'Ringkasan Temuan Data Sekunder', 'description' => 'Kumpulkan minimal 3 sumber data resmi (BPS/Kementerian/Jurnal) yang mendukung topik proyek Anda.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Apa tujuan triangulasi data dalam penelitian kualitatif?', 'options' => ['Memperbanyak halaman laporan', 'Meningkatkan validitas dan keandalan temuan', 'Menghapus data berbeda', 'Mempercepat penulisan tanpa verifikasi'], 'correct' => 1],
                            ['q' => 'Prinsip etika riset wajib sebelum mewawancarai responden adalah...', 'options' => ['Informed consent (persetujuan sadar)', 'Mempublikasikan identitas tanpa izin', 'Memberi jawaban yang diarahkan', 'Merekam diam-diam'], 'correct' => 0],
                            ['q' => 'Visualisasi data yang baik harus mengutamakan...', 'options' => ['Warna sebanyak mungkin', 'Kejelasan pesan dan akurasi skala', 'Efek 3D rumit', 'Menghilangkan sumber data'], 'correct' => 1],
                            ['q' => 'Manakah contoh data sekunder?', 'options' => ['Catatan observasi langsung', 'Laporan statistik BPS tahunan', 'Transkrip FGD tim sendiri', 'Kuesioner baru'], 'correct' => 1],
                        ],
                        'essay_questions' => [
                            'Bandingkan kelebihan dan keterbatasan metode survei kuantitatif versus FGD kualitatif untuk proyek inovasi pemuda.',
                            'Bagaimana strategi Anda menjaga objektivitas dan etika saat meneliti komunitas lokal?',
                            'Jelaskan cara mengubah temuan riset menjadi narasi yang mudah dipahami pembuat kebijakan.',
                        ],
                    ],
                    [
                        'title' => 'Prototyping Solusi & Model Keberlanjutan Proyek',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Meeting Room B',
                        'deskripsi' => 'Merancang purwarupa solusi cepat, uji coba pengguna, serta menyusun model keberlanjutan dan kemitraan.',
                        'modules' => ['Rapid Prototyping untuk Proyek Sosial', 'Strategi Kemitraan & Pendanaan Dampak'],
                        'assignments' => [
                            ['title' => 'Kanvas Model Solusi (Social Business Canvas)', 'description' => 'Lengkapi kanvas model solusi untuk inisiatif tim Anda termasuk mitra kunci dan ukuran dampak.'],
                            ['title' => 'Laporan Uji Coba Purwarupa Awal', 'description' => 'Dokumentasikan umpan balik dari minimal 3 calon pengguna terhadap purwarupa solusi Anda.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Tujuan utama membuat Minimum Viable Prototype (MVP) adalah...', 'options' => ['Langsung sempurna sejak hari pertama', 'Menguji asumsi inti secara cepat dan hemat biaya', 'Menghindari masukan pengguna', 'Menunggu dana miliaran'], 'correct' => 1],
                            ['q' => 'Komponen penting dalam Social Business Model Canvas yang membedakannya dari bisnis biasa adalah...', 'options' => ['Pernyataan dampak sosial/lingkungan', 'Logo perusahaan', 'Jumlah karyawan', 'Warna kemasan'], 'correct' => 0],
                            ['q' => 'Saat uji coba purwarupa mendapat kritik dari pengguna, langkah terbaik adalah...', 'options' => ['Mengabaikan kritik', 'Melakukan iterasi perbaikan berdasarkan umpan balik', 'Membatalkan proyek langsung', 'Menyalahkan pengguna'], 'correct' => 1],
                            ['q' => 'Kemitraan pentahelix melibatkan unsur berikut, KECUALI...', 'options' => ['Pemerintah', 'Akademisi', 'Komunitas', 'Monopoli ilegal'], 'correct' => 3],
                        ],
                        'essay_questions' => [],
                    ],
                    [
                        'title' => 'Pitching Proyek & Advokasi Jejaring Global',
                        'tipe' => 'interaktif',
                        'tempat' => 'Hybrid Auditorium Jakarta & Zoom',
                        'deskripsi' => 'Persiapan presentasi akhir (pitch deck), teknik storytelling berdampak, serta strategi kolaborasi lintas negara.',
                        'modules' => ['Struktur Pitch Deck Berdampak', 'Public Speaking & Negosiasi Kemitraan'],
                        'assignments' => [
                            ['title' => 'Final Pitch Deck YOU-RINGS (Maks. 10 Slide)', 'description' => 'Unggah tautan slide presentasi akhir proyek Anda mencakup masalah, bukti riset, solusi, dan rencana aksi 6 bulan.'],
                            ['title' => 'Rencana Tindak Lanjut Pasca Program', 'description' => 'Susun timeline implementasi proyek 3 bulan pertama setelah kelulusan program.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Elemen pembuka paling efektif dalam sebuah pitch proyek sosial adalah...', 'options' => ['Daftar pustaka lengkap', 'Kait cerita & data masalah yang kuat', 'Ucapan terima kasih panjang', 'Tabel anggaran detail'], 'correct' => 1],
                            ['q' => 'Berapa pesan utama ideal pada setiap slide pitch deck?', 'options' => ['1 pesan fokus yang jelas', '5 paragraf penuh', '10 grafik berbeda', 'Tanpa judul'], 'correct' => 0],
                            ['q' => 'Call to Action (CTA) di akhir presentasi berfungsi untuk...', 'options' => ['Menutup tanpa arah', 'Mengajak mitra mengambil langkah dukungan konkret', 'Mengulang biodata', 'Menjelaskan definisi kamus'], 'correct' => 1],
                            ['q' => 'Kolaborasi jejaring global paling efektif dibangun melalui...', 'options' => ['Kesamaan visi, transparansi, dan kontribusi timbal balik', 'Komunikasi satu arah', 'Menyembunyikan capaian', 'Kerja tanpa target'], 'correct' => 0],
                        ],
                        'essay_questions' => [],
                    ],
                ],
                'announcements' => [
                    ['title' => 'Panduan Pengumpulan Tugas Peta Isu YOU-RINGS', 'content' => 'Mohon pastikan tautan Google Drive sudah diset ke "Anyone with the link can view" sebelum dikumpulkan pada menu Tugas.', 'priority' => 'important'],
                    ['title' => 'Jadwal Sesi Mentoring Kelompok YOU-RINGS', 'content' => 'Sesi mentoring mingguan bersama instruktur dilaksanakan setiap hari Kamis pukul 19.00 WIB melalui Zoom.', 'priority' => 'normal'],
                ],
                'forums' => [
                    [
                        'title' => 'Diskusi Topik Riset & Inovasi Sosial YOU-RINGS',
                        'description' => 'Bagikan ide awal riset sosial Anda dan saling bertukar masukan dengan sesama peserta.',
                        'starter_post' => 'Selamat datang di forum YOU-RINGS! Silakan ceritakan topik riset atau inovasi sosial yang ingin Anda kembangkan di daerah masing-masing.',
                        'replies' => [
                            'Halo Kak, saya tertarik meneliti pengelolaan sampah organik pasar tradisional berbasis komunitas pemuda di Bandung.',
                            'Keren! Di Surabaya kami sedang mencoba pemetaan akses air bersih di wilayah pesisir, mungkin metodenya bisa saling melengkapi.',
                            'Saya fokus pada literasi digital bagi pelaku UMKM ramah lingkungan agar bisa memperluas pasar secara berkelanjutan.',
                        ],
                    ],
                    [
                        'title' => 'Tanya Jawab Teknis Pitch Deck & Prototyping',
                        'description' => 'Ruang konsultasi penyusunan purwarupa dan presentasi akhir.',
                        'starter_post' => 'Jika ada kendala dalam menyusun Social Business Canvas atau MVP, silakan tulis pertanyaannya di sini ya.',
                        'replies' => [
                            'Kak, apakah MVP harus berupa aplikasi digital atau bisa berbentuk modul pelatihan/kampanye komunitas?',
                            'Bisa sekali berbentuk modul atau layanan komunitas, yang penting bisa diuji langsung ke calon penerima manfaat!',
                        ],
                    ],
                ],
                'tickets' => [
                    ['category' => 'academic', 'subject' => 'Kendala akses tautan referensi kelas 2', 'description' => 'Halo admin, saya ingin menanyakan apakah ada versi PDF offline untuk bacaan policy brief kelas 2?', 'status' => 'open', 'priority' => 'medium', 'reply' => null],
                    ['category' => 'permission', 'subject' => 'Izin keterlambatan presensi awal sesi Zoom', 'description' => 'Mohon izin, jaringan internet sempat terputus pukul 09.00 WIB sehingga baru bisa masuk sesi pukul 09.20.', 'status' => 'in_progress', 'priority' => 'low', 'reply' => 'Terima kasih konfirmasinya, tim sedang memverifikasi log kehadiran Zoom Anda.'],
                    ['category' => 'system', 'subject' => 'Nilai kuis sudah muncul namun progres belum 100%', 'description' => 'Saya sudah menyelesaikan kuis evaluasi kelas 1 tetapi bar progres masih 85%.', 'status' => 'resolved', 'priority' => 'medium', 'reply' => 'Pastikan seluruh bagian Learning Path dan Video juga sudah ditandai selesai. Saat ini status sudah sinkron.'],
                ],
            ],

            'gli' => [
                'title' => 'GREEN LEADERSHIP INDONESIA 2025',
                'short_name' => 'GLI 2025',
                'redeem_code' => 'GLI-2025',
                'ni_prefix' => 'GLI',
                'kuota' => 200,
                'lokasi' => 'Nasional (Online & Green Camp Bogor)',
                'deskripsi_singkat' => 'Program pendidikan kepemimpinan hijau nasional untuk melahirkan pemimpin muda berkeadilan ekologis dan sosial.',
                'deskripsi_lengkap' => 'GREEN LEADERSHIP INDONESIA 2025 merupakan program unggulan Institut Hijau Indonesia yang membekali generasi muda dengan perspektif keadilan iklim, tata kelola sumber daya alam berkelanjutan, ekonomi hijau, serta aksi nyata restorasi lingkungan di berbagai daerah Indonesia.',
                'admin' => ['name' => 'Fauzan Hakim', 'email' => 'admin.gli@lmsihi.test', 'gender' => 'Laki-laki'],
                'instructors' => [
                    ['name' => 'Dr. Ratna Dewi Lestari', 'email' => 'instructor.gli1@lmsihi.test', 'gender' => 'Perempuan', 'job' => 'Pakar Kebijakan Iklim & Kehutanan', 'org' => 'Institut Hijau Indonesia'],
                    ['name' => 'Bima Sakti Nugroho, M.Si.', 'email' => 'instructor.gli2@lmsihi.test', 'gender' => 'Laki-laki', 'job' => 'Koordinator Transisi Energi', 'org' => 'Koalisi Energi Bersih Nusantara'],
                ],
                'narasumbers' => [
                    ['nama' => 'Ir. Suryo Wibowo, M.Env.', 'jabatan' => 'Direktur Konservasi & Restorasi Gambut', 'deskripsi' => 'Berpengalaman lebih dari 20 tahun dalam perlindungan hutan tropis dan pemberdayaan masyarakat adat.', 'kontak' => 'suryo.wibowo@example.org'],
                    ['nama' => 'Dr. Mira Santika', 'jabatan' => 'Ekonom Lingkungan & Ekonomi Sirkular', 'deskripsi' => 'Peneliti kebijakan pajak karbon, ekonomi sirkular, dan green jobs bagi pemuda.', 'kontak' => 'mira.santika@example.org'],
                    ['nama' => 'Arif Budiman, S.Hut.', 'jabatan' => 'Pegiat Advokasi Keadilan Iklim', 'deskripsi' => 'Aktivis lingkungan dan mentor kampanye publik untuk mitigasi krisis iklim.', 'kontak' => 'arif.budiman@example.org'],
                ],
                'participants' => [
                    ['name' => 'Farhan Alamsyah', 'email' => 'peserta.gli01@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Institut Pertanian Bogor', 'jurusan' => 'Konservasi Sumberdaya Hutan'],
                    ['name' => 'Dewi Anggraini', 'email' => 'peserta.gli02@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Aktivis Lingkungan', 'kampus' => 'Universitas Gadjah Mada', 'jurusan' => 'Geografi Lingkungan'],
                    ['name' => 'Yusuf Maulana', 'email' => 'peserta.gli03@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Mulawarman', 'jurusan' => 'Kehutanan'],
                    ['name' => 'Putri Wulansari', 'email' => 'peserta.gli04@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Penggerak Bank Sampah', 'kampus' => 'Universitas Brawijaya', 'jurusan' => 'Teknik Lingkungan'],
                    ['name' => 'Ilham Kurniawan', 'email' => 'peserta.gli05@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Riau', 'jurusan' => 'Ilmu Lingkungan'],
                    ['name' => 'Maya Puspitasari', 'email' => 'peserta.gli06@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Andalas', 'jurusan' => 'Biologi'],
                    ['name' => 'Bayu Setiawan', 'email' => 'peserta.gli07@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Relawan Iklim', 'kampus' => 'Universitas Lambung Mangkurat', 'jurusan' => 'Ilmu Kelautan'],
                    ['name' => 'Anisa Fitria', 'email' => 'peserta.gli08@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Sebelas Maret', 'jurusan' => 'Ilmu Tanah'],
                    ['name' => 'Darmawan Putra', 'email' => 'peserta.gli09@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Peneliti Muda', 'kampus' => 'Institut Teknologi Sepuluh Nopember', 'jurusan' => 'Teknik Sistem Perkapalan'],
                    ['name' => 'Lestari Handayani', 'email' => 'peserta.gli10@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Tanjungpura', 'jurusan' => 'Perencanaan Wilayah'],
                    ['name' => 'Rizky Ramadhan', 'email' => 'peserta.gli11@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Pegiat Energi Surya', 'kampus' => 'Institut Teknologi Bandung', 'jurusan' => 'Teknik Fisika'],
                    ['name' => 'Shinta Kusuma', 'email' => 'peserta.gli12@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Mataram', 'jurusan' => 'Agroteknologi'],
                ],
                'classes' => [
                    [
                        'title' => 'Krisis Iklim Global & Keadilan Ekologis di Indonesia',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Main Hall GLI',
                        'deskripsi' => 'Memahami dinamika krisis iklim, kerentanan wilayah kepulauan Indonesia, dan prinsip keadilan ekologis antargenerasi.',
                        'modules' => ['Sains Dasar Perubahan Iklim', 'Keadilan Iklim & Perlindungan Kelompok Rentan'],
                        'assignments' => [
                            ['title' => 'Analisis Kerentanan Iklim Daerah Asal', 'description' => 'Identifikasi dampak perubahan iklim yang paling terasa di kota/kabupaten Anda (banjir rob, kekeringan, kualitas udara) beserta bukti lapangan.'],
                            ['title' => 'Esai Pendek: Makna Kepemimpinan Hijau', 'description' => 'Tuliskan pandangan Anda tentang nilai-nilai pemimpin hijau masa depan Indonesia (maks. 2 halaman).'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Apa target utama Perjanjian Paris terkait kenaikan suhu global?', 'options' => ['Menjaga di bawah 2°C dan berupaya membatasi di 1,5°C', 'Menaikkan suhu hingga 4°C', 'Menghapus energi surya', 'Membatasi reboisasi'], 'correct' => 0],
                            ['q' => 'Keadilan iklim menekankan bahwa...', 'options' => ['Semua pihak menanggung dampak sama persis', 'Kelompok yang berkontribusi emisi paling kecil sering paling rentan sehingga perlu perlindungan berkeadilan', 'Isu iklim hanya urusan negara industri', 'Mitigasi tidak butuh partisipasi lokal'], 'correct' => 1],
                            ['q' => 'Ekosistem mangrove dan gambut berperan besar dalam iklim karena...', 'options' => ['Menyimpan cadangan karbon dalam jumlah sangat besar (blue & peat carbon)', 'Meningkatkan suhu permukaan laut', 'Menghambat keanekaragaman hayati', 'Tidak menyerap CO2'], 'correct' => 0],
                            ['q' => 'Manakah contoh upaya adaptasi perubahan iklim?', 'options' => ['Membangun sistem peringatan dini banjir dan pertanian tahan kekeringan', 'Menambah pembangkit batu bara', 'Membuka hutan lindung', 'Membakar sampah plastik'], 'correct' => 0],
                        ],
                        'essay_questions' => [
                            'Analisis mengapa negara kepulauan seperti Indonesia memiliki kepentingan strategis dalam mendorong keadilan iklim global.',
                            'Bagaimana peran generasi muda dalam menjembatani pengetahuan ilmiah iklim dengan aksi masyarakat sehari-hari?',
                            'Berikan contoh konflik ekologis di Indonesia dan usulkan pendekatan resolusi yang adil bagi masyarakat dan alam.',
                        ],
                    ],
                    [
                        'title' => 'Transisi Energi Berkeadilan & Ekonomi Sirkular',
                        'tipe' => 'materi',
                        'tempat' => 'LMS Green Learning Space',
                        'deskripsi' => 'Mengkaji potensi energi terbarukan Indonesia, dekarbonisasi sektor energi, dan praktik ekonomi sirkular di tingkat lokal.',
                        'modules' => ['Peta Jalan Transisi Energi Terbarukan', 'Prinsip 5R & Model Ekonomi Sirkular'],
                        'assignments' => [
                            ['title' => 'Audit Jejak Karbon & Pengelolaan Sampah Kampus/Kantor', 'description' => 'Lakukan audit sederhana penggunaan listrik dan timbulan sampah di lingkungan Anda selama 7 hari serta usulkan strategi reduksi.'],
                            ['title' => 'Studi Kasus Inisiatif Energi Bersih Komunitas', 'description' => 'Review satu contoh pembangkit energi terbarukan berbasis komunitas (PLTS/Mikrohidro/Biogas) di Indonesia.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Apa yang dimaksud dengan Just Energy Transition (Transisi Energi Berkeadilan)?', 'options' => ['Peralihan ke energi bersih yang juga melindungi pekerja dan masyarakat terdampak', 'Penutupan listrik mendadak', 'Penggunaan energi fosil lebih murah', 'Privatisasi seluruh sumber air'], 'correct' => 0],
                            ['q' => 'Perbedaan utama ekonomi sirkular dibanding ekonomi linear adalah...', 'options' => ['Take-make-dispose', 'Merancang produk agar minim limbah dan material terus berputar kembali', 'Mempercepat pembuangan ke TPA', 'Menggunakan plastik sekali pakai'], 'correct' => 1],
                            ['q' => 'Sumber energi terbarukan dengan potensi terbesar di Indonesia meliputi...', 'options' => ['Surya, panas bumi, air, angin, dan bioenergi berkelanjutan', 'Batu bara dan minyak bumi', 'Gas alam cair', 'Diesel konvensional'], 'correct' => 0],
                            ['q' => 'Hierarki pengelolaan sampah yang paling diutamakan adalah...', 'options' => ['Pembuangan akhir (landfill)', 'Pengurangan dari sumber (reduce)', 'Pembakaran terbuka', 'Penimbunan di sungai'], 'correct' => 1],
                        ],
                        'essay_questions' => [
                            'Apa tantangan utama percepatan transisi energi terbarukan di Indonesia dan solusi kebijakan apa yang Anda rekomendasikan?',
                            'Rancang satu skema ekonomi sirkular skala desa/kelurahan yang juga mampu menciptakan lapangan kerja hijau.',
                            'Mengapa aspek sosial-ekonomi pekerja sektor fosil tidak boleh diabaikan dalam agenda dekarbonisasi?',
                        ],
                    ],
                    [
                        'title' => 'Tata Kelola Hutan, Agraria & Masyarakat Adat',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Meeting Room GLI-2',
                        'deskripsi' => 'Membahas perhutanan sosial, pengakuan wilayah adat, restorasi ekosistem, serta ketahanan pangan berkelanjutan.',
                        'modules' => ['Perhutanan Sosial & Konservasi Partisipatif', 'Kearifan Lokal Masyarakat Adat dalam Menjaga Alam'],
                        'assignments' => [
                            ['title' => 'Ringkasan Studi Perhutanan Sosial', 'description' => 'Buat analisis singkat mengenai dampak skema Perhutanan Sosial terhadap kesejahteraan masyarakat dan tutupan hutan.'],
                            ['title' => 'Infografis Kearifan Lokal Ekologis', 'description' => 'Dokumentasikan satu praktik kearifan lokal penjagaan alam dari Nusantara (misal Sasi, Lubuk Larangan, Subak).'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Salah satu skema resmi dalam program Perhutanan Sosial di Indonesia adalah...', 'options' => ['Hutan Desa dan Hutan Adat', 'Hutan Beton Kota', 'Lahan Parkir Terpadu', 'Tambang Terbuka'], 'correct' => 0],
                            ['q' => 'Praktik "Sasi" di Maluku dan Papua berfungsi untuk...', 'options' => ['Mengatur jeda panen sumber daya alam agar ekosistem pulih', 'Membuka lahan secara masif', 'Menjual tanah adat', 'Membangun jalan tol'], 'correct' => 0],
                            ['q' => 'Pengakuan hak masyarakat adat berkontribusi pada konservasi karena...', 'options' => ['Masyarakat adat memiliki sistem pengelolaan lestari turun-temurun', 'Menghapus seluruh aturan hukum', 'Mendorong eksploitasi cepat', 'Mengurangi pengawasan'], 'correct' => 0],
                            ['q' => 'Deforestasi berdampak langsung pada hal berikut, KECUALI...', 'options' => ['Hilangnya keanekaragaman hayati', 'Meningkatnya emisi karbon', 'Meningkatnya risiko banjir bandang', 'Bertambahnya cadangan air tanah alami'], 'correct' => 3],
                        ],
                        'essay_questions' => [],
                    ],
                    [
                        'title' => 'Kampanye Publik & Proyek Aksi Hijau Daerah',
                        'tipe' => 'interaktif',
                        'tempat' => 'Green Camp Bogor & Zoom Hybrid',
                        'deskripsi' => 'Perencanaan aksi lingkungan nyata di daerah masing-masing, komunikasi krisis iklim kreatif, dan pelaporan dampak.',
                        'modules' => ['Strategi Komunikasi & Kampanye Hijau', 'Manajemen Proyek Aksi Lingkungan Daerah'],
                        'assignments' => [
                            ['title' => 'Proposal Proyek Aksi Hijau GLI 2025', 'description' => 'Susun proposal aksi lingkungan yang akan dieksekusi di daerah Anda mencakup target lokasi, mitra, anggaran, dan indikator dampak.'],
                            ['title' => 'Materi Kampanye Digital #PemimpinHijau2025', 'description' => 'Buat konsep konten edukasi iklim untuk media sosial yang persuasif dan berbasis fakta.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Komunikasi iklim yang efektif kepada publik umum sebaiknya...', 'options' => ['Menggunakan jargon teknis rumit saja', 'Mengaitkan isu iklim dengan kehidupan sehari-hari dan menawarkan aksi konkret', 'Hanya menakut-nakuti tanpa solusi', 'Mengabaikan konteks budaya lokal'], 'correct' => 1],
                            ['q' => 'Komponen penting dalam evaluasi Proyek Aksi Hijau adalah...', 'options' => ['Output dan outcome lingkungan yang terukur', 'Banyaknya spanduk plastik sekali pakai', 'Foto seremonial semata', 'Tidak perlu dokumentasi'], 'correct' => 0],
                            ['q' => 'Kolaborasi dengan komunitas lokal dalam aksi tanam pohon penting agar...', 'options' => ['Pohon dirawat berkelanjutan pasca penanaman', 'Acara selesai dalam 10 menit', 'Tidak perlu memilih jenis bibit', 'Menghindari pemantauan'], 'correct' => 0],
                            ['q' => 'Apa prinsip utama "Green Event" saat menggelar kegiatan kampanye?', 'options' => ['Minim sampah sekali pakai, hemat energi, dan konsumsi lokal', 'Menggunakan botol plastik masal', 'Mencetak ribuan brosur tidak terpakai', 'Mengabaikan pemilahan sampah'], 'correct' => 0],
                        ],
                        'essay_questions' => [],
                    ],
                ],
                'announcements' => [
                    ['title' => 'Informasi Persiapan Green Camp GLI 2025', 'content' => 'Peserta yang lolos tahap kelas online akan diundang mengikuti sesi lapangan Green Camp di Bogor. Lengkapi seluruh tugas dan presensi minimal 80%.', 'priority' => 'critical'],
                    ['title' => 'Pembukaan Pengajuan Proposal Proyek Aksi Hijau', 'content' => 'Template proposal Proyek Aksi Hijau sudah tersedia pada menu Resource di Kelas 4. Batas pengumpulan akhir bulan ini.', 'priority' => 'important'],
                ],
                'forums' => [
                    [
                        'title' => 'Forum Diskusi Aksi Iklim Regional GLI 2025',
                        'description' => 'Koordinasi ide aksi lingkungan berdasarkan wilayah Sumatera, Jawa, Kalimantan, Sulawesi, Bali-Nusra, dan Maluku-Papua.',
                        'starter_post' => 'Salam Lestari! Silakan tulis rencana Proyek Aksi Hijau di daerah kalian agar bisa saling berkolaborasi antar regional.',
                        'replies' => [
                            'Salam Lestari! Dari Kalimantan Timur kami berencana mengadakan edukasi restorasi mangrove bersama karang taruna pesisir.',
                            'Di Jawa Timur kami fokus mendorong kebijakan kantin minim plastik sekali pakai di 5 kampus mitra.',
                            'Dari Sumatera Barat kami ingin mendokumentasikan kearifan lokal Lubuk Larangan dan melibatkan siswa SMA.',
                        ],
                    ],
                    [
                        'title' => 'Bedah Buku & Referensi Transisi Energi',
                        'description' => 'Berbagi tautan laporan, jurnal, dan studi kasus energi terbarukan di Indonesia.',
                        'starter_post' => 'Apakah ada laporan atau studi kasus energi terbarukan lokal yang paling menginspirasi teman-teman? Bagikan di sini!',
                        'replies' => [
                            'Studi PLTMH di desa-desa lereng gunung sangat menarik karena dikelola koperasi warga dan menjaga kelestarian hutan hulu.',
                            'Setuju! Selain listrik bersih, warga jadi punya insentif langsung untuk menjaga daerah tangkapan air.',
                        ],
                    ],
                ],
                'tickets' => [
                    ['category' => 'academic', 'subject' => 'Pertanyaan format proposal Proyek Aksi Hijau', 'description' => 'Apakah proyek aksi hijau boleh dilakukan secara berkelompok dengan sesama peserta satu provinsi?', 'status' => 'open', 'priority' => 'high', 'reply' => null],
                    ['category' => 'general', 'subject' => 'Update alamat pengiriman atribut Green Camp', 'description' => 'Saya baru pindah domisili ke Bogor, bagaimana cara memperbarui alamat untuk keperluan logistik?', 'status' => 'open', 'priority' => 'medium', 'reply' => null],
                    ['category' => 'academic', 'subject' => 'Konfirmasi koreksi Ujian Esai Kelas 1', 'description' => 'Terima kasih, nilai esai kelas 1 saya sudah muncul dan sangat membantu masukannya.', 'status' => 'closed', 'priority' => 'low', 'reply' => 'Sama-sama! Sukses terus untuk kelas selanjutnya di GLI 2025.'],
                ],
            ],

            'civic' => [
                'title' => 'CIVIC EDUCATION 2025',
                'short_name' => 'CIVIC 2025',
                'redeem_code' => 'CIVIC-2025',
                'ni_prefix' => 'CE',
                'kuota' => 180,
                'lokasi' => 'Nasional (Online & Forum Warga Daerah)',
                'deskripsi_singkat' => 'Program pendidikan kewarganegaraan kritis untuk memperkuat partisipasi demokrasi, literasi kebijakan publik, dan hak warga negara.',
                'deskripsi_lengkap' => 'CIVIC EDUCATION 2025 membekali warga muda dengan pemahaman konstitusi, tata kelola pemerintahan demokratis, pengawasan kebijakan publik, literasi media & anti-disinformasi, serta keterampilan advokasi ruang sipil yang inklusif.',
                'admin' => ['name' => 'Siti Nurhaliza', 'email' => 'admin.civic@lmsihi.test', 'gender' => 'Perempuan'],
                'instructors' => [
                    ['name' => 'Dr. Teguh Santoso, S.H., M.H.', 'email' => 'instructor.civic1@lmsihi.test', 'gender' => 'Laki-laki', 'job' => 'Ahli Hukum Tata Negara', 'org' => 'Pusat Studi Demokrasi & Konstitusi'],
                    ['name' => 'Dian Pratiwi, M.Pol.', 'email' => 'instructor.civic2@lmsihi.test', 'gender' => 'Perempuan', 'job' => 'Peneliti Kebijakan Publik', 'org' => 'Forum Warga Transparan'],
                ],
                'narasumbers' => [
                    ['nama' => 'Prof. Bambang Sudirman', 'jabatan' => 'Pengamat Demokrasi & Tata Kelola', 'deskripsi' => 'Akademisi ilmu politik yang fokus pada partisipasi publik dan reformasi birokrasi.', 'kontak' => 'bambang.sudirman@example.org'],
                    ['nama' => 'Kartika Sari, M.I.Kom.', 'jabatan' => 'Direktur Literasi Digital & Cek Fakta', 'deskripsi' => 'Praktisi media dan pegiat ketahanan informasi publik terhadap hoaks politik.', 'kontak' => 'kartika.sari@example.org'],
                    ['nama' => 'Yudha Pratama, S.Sos.', 'jabatan' => 'Koordinator Advokasi Anggaran Publik', 'deskripsi' => 'Spesialis transparansi APBD dan pengawasan layanan publik berbasis warga.', 'kontak' => 'yudha.pratama@example.org'],
                ],
                'participants' => [
                    ['name' => 'Kevin Gunawan', 'email' => 'peserta.civic01@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Indonesia', 'jurusan' => 'Ilmu Politik'],
                    ['name' => 'Putri Melati', 'email' => 'peserta.civic02@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Airlangga', 'jurusan' => 'Ilmu Hukum'],
                    ['name' => 'Hafizh Alfarizi', 'email' => 'peserta.civic03@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Jurnalis Kampus', 'kampus' => 'Universitas Gadjah Mada', 'jurusan' => 'Manajemen & Kebijakan Publik'],
                    ['name' => 'Nadia Safitri', 'email' => 'peserta.civic04@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Padjadjaran', 'jurusan' => 'Ilmu Pemerintahan'],
                    ['name' => 'Rendra Kusuma', 'email' => 'peserta.civic05@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Aktivis Mahasiswa', 'kampus' => 'Universitas Diponegoro', 'jurusan' => 'Hukum'],
                    ['name' => 'Tiara Anggraeni', 'email' => 'peserta.civic06@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Pendidik Muda', 'kampus' => 'Universitas Pendidikan Indonesia', 'jurusan' => 'Pendidikan Kewarganegaraan'],
                    ['name' => 'Akbar Ramadhan', 'email' => 'peserta.civic07@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Hasanuddin', 'jurusan' => 'Administrasi Negara'],
                    ['name' => 'Vina Oktaviani', 'email' => 'peserta.civic08@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Peneliti Junior', 'kampus' => 'Universitas Sriwijaya', 'jurusan' => 'Sosiologi'],
                    ['name' => 'Galih Prakasa', 'email' => 'peserta.civic09@lmsihi.test', 'gender' => 'Laki-laki', 'status' => 'Mahasiswa', 'kampus' => 'Universitas Negeri Malang', 'jurusan' => 'PPKn'],
                    ['name' => 'Rahma Hidayati', 'email' => 'peserta.civic10@lmsihi.test', 'gender' => 'Perempuan', 'status' => 'Pegiat Komunitas', 'kampus' => 'Universitas Syiah Kuala', 'jurusan' => 'Ilmu Komunikasi'],
                ],
                'classes' => [
                    [
                        'title' => 'Fondasi Demokrasi, Konstitusi & Hak Warga Negara',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Civic Hall 1',
                        'deskripsi' => 'Membahas prinsip negara hukum demokratis, checks and balances, serta hak konstitusional warga negara dalam ruang publik.',
                        'modules' => ['Prinsip Negara Hukum & Demokrasi Substantif', 'Hak dan Kewajiban Warga Negara dalam Konstitusi'],
                        'assignments' => [
                            ['title' => 'Analisis Kasus Hak Konstitusional Warga', 'description' => 'Pilih satu isu layanan publik di daerah Anda dan analisis keterkaitannya dengan hak konstitusional warga negara.'],
                            ['title' => 'Peta Kelembagaan Pengawasan Publik', 'description' => 'Buat ringkasan peran Ombudsman, DPRD, dan masyarakat sipil dalam menjaga akuntabilitas layanan publik.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Apa makna prinsip "checks and balances" dalam sistem demokrasi?', 'options' => ['Pemusatan kekuasaan pada satu lembaga', 'Saling mengawasi dan mengimbangi antar cabang kekuasaan', 'Menghapus peran parlemen', 'Membatasi kebebasan pers'], 'correct' => 1],
                            ['q' => 'Demokrasi substantif tidak hanya berhenti pada pemilu, tetapi juga mencakup...', 'options' => ['Partisipasi bermakna warga, transparansi, dan perlindungan HAM', 'Larangan kritik publik', 'Keputusan tertutup tanpa konsultasi', 'Penghapusan lembaga peradilan'], 'correct' => 0],
                            ['q' => 'Lembaga negara independen yang berwenang mengawasi penyelenggaraan pelayanan publik adalah...', 'options' => ['Ombudsman RI', 'Kamar Dagang', 'Klub Olahraga', 'Asosiasi Periklanan'], 'correct' => 0],
                            ['q' => 'Kebebasan berserikat, berkumpul, dan mengeluarkan pendapat dijamin dalam UUD 1945 pasal...', 'options' => ['Pasal 28 dan 28E', 'Pasal 1 ayat 1 saja', 'Pasal 36', 'Pasal 37'], 'correct' => 0],
                        ],
                        'essay_questions' => [
                            'Mengapa partisipasi warga di luar momentum pemilu sangat krusial bagi kualitas demokrasi lokal?',
                            'Jelaskan contoh mekanisme partisipasi publik yang bermakna (meaningful participation) dalam penyusunan peraturan daerah.',
                            'Bagaimana generasi muda dapat menjaga ruang sipil tetap inklusif dan bebas dari intoleransi?',
                        ],
                    ],
                    [
                        'title' => 'Transparansi Kebijakan & Pengawasan Anggaran Publik',
                        'tipe' => 'materi',
                        'tempat' => 'LMS Civic Policy Lab',
                        'deskripsi' => 'Cara membaca dokumen perencanaan dan anggaran daerah (RPJMD/APBD), keterbukaan informasi publik, serta Musrenbang partisipatif.',
                        'modules' => ['Undang-Undang Keterbukaan Informasi Publik (UU KIP)', 'Membaca APBD & Partisipasi dalam Musrenbang'],
                        'assignments' => [
                            ['title' => 'Telaah Dokumen Informasi Publik Daerah', 'description' => 'Kunjungi portal PPID pemerintah daerah Anda dan evaluasi ketersediaan informasi anggaran serta layanan pengaduan.'],
                            ['title' => 'Policy Brief Singkat Layanan Publik', 'description' => 'Susun policy brief 2 halaman berisi rekomendasi perbaikan satu layanan publik prioritas di daerah Anda.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Undang-Undang yang menjamin hak warga memperoleh informasi dari badan publik di Indonesia adalah...', 'options' => ['UU No. 14 Tahun 2008 tentang KIP', 'UU Lalu Lintas', 'UU Merek', 'UU Pelayaran'], 'correct' => 0],
                            ['q' => 'Forum perencanaan pembangunan partisipatif dari tingkat desa/kelurahan hingga nasional disebut...', 'options' => ['Musrenbang', 'Rapat Tertutup', 'Lelang Proyek', 'Konferensi Pers'], 'correct' => 0],
                            ['q' => 'Pejabat yang bertanggung jawab melayani permohonan informasi publik di instansi pemerintah adalah...', 'options' => ['PPID (Pejabat Pengelola Informasi dan Dokumentasi)', 'Panitia Lomba', 'Bendahara Pribadi', 'Staf Keamanan'], 'correct' => 0],
                            ['q' => 'Tujuan utama transparansi anggaran daerah (APBD) adalah...', 'options' => ['Mencegah korupsi dan memastikan anggaran sesuai kebutuhan warga', 'Menghambat pembangunan', 'Mempersulit layanan kesehatan', 'Menghapus audit'], 'correct' => 0],
                        ],
                        'essay_questions' => [
                            'Jelaskan langkah-langkah yang dapat dilakukan warga ketika permohonan informasi publik tidak ditanggapi oleh badan publik.',
                            'Bagaimana keterlibatan pemuda dalam Musrenbang dapat meningkatkan kualitas kebijakan publik daerah?',
                            'Berikan analisis mengenai pentingnya keterbukaan data kontrak pengadaan barang dan jasa pemerintah.',
                        ],
                    ],
                    [
                        'title' => 'Literasi Digital, Etika Ruang Publik & Anti-Disinformasi',
                        'tipe' => 'interaktif',
                        'tempat' => 'Zoom Civic Hall 2',
                        'deskripsi' => 'Teknik verifikasi fakta (fact-checking), mengenali manipulasi algoritma & hoaks, serta membangun dialog sipil sehat di media sosial.',
                        'modules' => ['Anatomi Misinformasi, Disinformasi & Malinformasi', 'Toolkit Cek Fakta untuk Warga Muda'],
                        'assignments' => [
                            ['title' => 'Laporan Cek Fakta 2 Informasi Viral', 'description' => 'Pilih 2 klaim informasi publik yang beredar di media sosial, lakukan verifikasi dengan sumber kredibel, dan tulis laporan cek fakta.'],
                            ['title' => 'Kampanye Etika Diskusi Ruang Digital', 'description' => 'Buat poster atau utas edukasi mengenai cara berdiskusi sehat tanpa ujaran kebencian di media sosial.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Informasi palsu yang sengaja dibuat dan disebarkan untuk menipu atau merugikan disebut...', 'options' => ['Disinformasi', 'Jurnalisme Data', 'Fakta Primer', 'Opini Akademik'], 'correct' => 0],
                            ['q' => 'Langkah pertama saat menerima berita sensasional di grup pesan adalah...', 'options' => ['Langsung meneruskan ke semua grup', 'Berhenti sejenak dan verifikasi sumber asli serta media kredibel', 'Menghapus konteks tanggal', 'Mempercayai judul saja'], 'correct' => 1],
                            ['q' => 'Fenomena ketika algoritma media sosial hanya menampilkan pandangan yang sejalan dengan kita disebut...', 'options' => ['Echo chamber / Filter bubble', 'Transparansi penuh', 'Debat terbuka', 'Literasi data'], 'correct' => 0],
                            ['q' => 'Alat yang dapat membantu memeriksa keaslian foto yang beredar di internet adalah...', 'options' => ['Reverse Image Search', 'Kalkulator biasa', 'Pengubah font', 'Pemutar musik'], 'correct' => 0],
                        ],
                        'essay_questions' => [],
                    ],
                    [
                        'title' => 'Advokasi Kebijakan & Simulasi Forum Warga Daerah',
                        'tipe' => 'interaktif',
                        'tempat' => 'Hybrid Forum Warga & Zoom',
                        'deskripsi' => 'Menyusun strategi advokasi berbasis bukti, membangun koalisi warga, dan simulasi dengar pendapat kebijakan publik.',
                        'modules' => ['Strategi Advokasi Berbasis Bukti', 'Simulasi Audiensi & Dialog Kebijakan'],
                        'assignments' => [
                            ['title' => 'Rencana Strategi Advokasi Isu Lokal', 'description' => 'Susun dokumen strategi advokasi mencakup tujuan kebijakan, pemetaan aktor, pesan kunci, dan kanal komunikasi publik.'],
                            ['title' => 'Naskah Audiensi Forum Warga', 'description' => 'Buat poin-poin presentasi 5 menit untuk simulasi audiensi bersama pemangku kebijakan daerah.'],
                        ],
                        'quiz_questions' => [
                            ['q' => 'Advokasi kebijakan yang efektif selalu bertumpu pada...', 'options' => ['Bukti data, koalisi luas, dan usulan solusi konkret', 'Serangan personal', 'Rumor tanpa sumber', 'Aksi tanpa tujuan jelas'], 'correct' => 0],
                            ['q' => 'Dalam pemetaan aktor advokasi, pihak yang mendukung tujuan kita disebut...', 'options' => ['Sekutu / Allies', 'Penghambat mutlak', 'Pihak tidak terkait', 'Anonim'], 'correct' => 0],
                            ['q' => 'Mengapa penting menyiapkan rekomendasi alternatif saat mengkritisi sebuah kebijakan?', 'options' => ['Agar dialog menghasilkan solusi perbaikan yang realistis dan konstruktif', 'Agar diskusi makin rumit', 'Untuk menunda keputusan selamanya', 'Tidak ada manfaatnya'], 'correct' => 0],
                            ['q' => 'Forum Warga berfungsi sebagai ruang untuk...', 'options' => ['Menghimpun aspirasi lintas kelompok secara setara dan deliberatif', 'Monolog satu pihak', 'Menyaring hanya satu golongan', 'Menutup masukan masyarakat'], 'correct' => 0],
                        ],
                        'essay_questions' => [],
                    ],
                ],
                'announcements' => [
                    ['title' => 'Jadwal Simulasi Forum Warga CIVIC EDUCATION 2025', 'content' => 'Simulasi audiensi kebijakan publik akan dilaksanakan pada sesi Kelas 4. Setiap peserta diminta menyiapkan poin rekomendasi policy brief.', 'priority' => 'important'],
                    ['title' => 'Ketersediaan Modul UU KIP & Cek Fakta', 'content' => 'Materi bacaan tambahan untuk Kelas 2 dan Kelas 3 telah diunggah di menu Resource masing-masing kelas.', 'priority' => 'normal'],
                ],
                'forums' => [
                    [
                        'title' => 'Diskusi Isu Layanan Publik & Transparansi Daerah',
                        'description' => 'Bahas pengalaman mengakses informasi publik (PPID) dan layanan warga di daerah masing-masing.',
                        'starter_post' => 'Halo peserta Civic Education 2025! Bagaimana pengalaman kalian saat mengecek portal keterbukaan informasi (PPID) di daerah masing-masing?',
                        'replies' => [
                            'Di kota saya portal PPID sudah ada, namun dokumen ringkasan APBD tahun berjalan masih agak sulit ditemukan menunya.',
                            'Menarik! Di daerah saya justru kanal pengaduan warga lewat aplikasi sudah cukup responsif, biasanya dibalas dalam 2 hari kerja.',
                            'Menurut saya edukasi ke warga tentang hak bertanya lewat PPID perlu terus digencarkan agar pemanfaatannya makin tinggi.',
                        ],
                    ],
                    [
                        'title' => 'Klinik Policy Brief & Strategi Advokasi',
                        'description' => 'Diskusikan kerangka policy brief dan dapatkan masukan dari instruktur maupun rekan peserta.',
                        'starter_post' => 'Silakan unggah ringkasan masalah dan 2 rekomendasi utama policy brief kalian di thread ini untuk kita bedah bersama.',
                        'replies' => [
                            'Saya mengangkat isu aksesibilitas trotoar dan transportasi ramah disabilitas di pusat kota, dengan rekomendasi audit rutin bersama komunitas.',
                            'Topik yang sangat relevan! Pastikan juga mencantumkan estimasi dampak positif bagi kelompok lansia dan pejalan kaki umum.',
                        ],
                    ],
                ],
                'tickets' => [
                    ['category' => 'academic', 'subject' => 'Permintaan template Policy Brief Word/Docs', 'description' => 'Apakah ada template resmi format Policy Brief untuk tugas Kelas 2 Civic Education?', 'status' => 'open', 'priority' => 'medium', 'reply' => null],
                    ['category' => 'permission', 'subject' => 'Izin mengikuti sesi Kelas 3 via rekaman', 'description' => 'Pada jadwal Kelas 3 saya sedang ada ujian akhir semester di kampus, mohon arahan untuk presensi pengganti.', 'status' => 'in_progress', 'priority' => 'low', 'reply' => 'Silakan menyimak rekaman video dan melengkapi refleksi tertulis di tugas kelas 3 sebagai kompensasi.'],
                    ['category' => 'system', 'subject' => 'Konfirmasi penerbitan Piagam Civic Education', 'description' => 'Kapan piagam digital bisa diunduh setelah status disetujui admin?', 'status' => 'resolved', 'priority' => 'low', 'reply' => 'Begitu admin menyetujui pengajuan Anda, tombol unduh PDF langsung aktif di halaman Piagam.'],
                ],
            ],
        ];
    }
}
