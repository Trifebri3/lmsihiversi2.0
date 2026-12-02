<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Provinsi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $provinsiId = Provinsi::where('nama', 'DKI Jakarta')->value('id')
            ?? Provinsi::query()->value('id');

        $accounts = [
            [
                'name' => 'Demo Super Admin',
                'email' => 'superadmin@lmsihi.test',
                'role' => 'superadmin',
                'nama_panggilan' => 'Super Admin',
                'jenis_kelamin' => 'Laki-laki',
                'nomor_hp' => '081200000001',
                'pekerjaan' => 'Administrator Sistem',
            ],
            [
                'name' => 'Demo Admin Program',
                'email' => 'adminprogram@lmsihi.test',
                'role' => 'adminprogram',
                'nama_panggilan' => 'Admin Program',
                'jenis_kelamin' => 'Perempuan',
                'nomor_hp' => '081200000002',
                'pekerjaan' => 'Koordinator Program',
            ],
            [
                'name' => 'Demo Instructor',
                'email' => 'instructor@lmsihi.test',
                'role' => 'instructor',
                'nama_panggilan' => 'Instruktur',
                'jenis_kelamin' => 'Laki-laki',
                'nomor_hp' => '081200000003',
                'pekerjaan' => 'Instruktur',
            ],
            [
                'name' => 'Demo Participant',
                'email' => 'participant@lmsihi.test',
                'role' => 'participant',
                'nama_panggilan' => 'Peserta Demo',
                'jenis_kelamin' => 'Perempuan',
                'nomor_hp' => '081200000004',
                'pekerjaan' => 'Mahasiswa',
            ],
        ];

        $now = now();

        foreach ($accounts as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password123'),
                    'role' => $data['role'],
                    'agreed_to_tos_at' => $now,
                ]
            );

            // email_verified_at tidak ada di $fillable, set secara eksplisit
            if (is_null($user->email_verified_at)) {
                $user->email_verified_at = $now;
                $user->save();
            }

            Profile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'is_complete' => true,
                    'telah_redeem' => true,
                    'nama_panggilan' => $data['nama_panggilan'],
                    'jenis_kelamin' => $data['jenis_kelamin'],
                    'tempat_lahir' => 'Jakarta',
                    'tanggal_lahir' => '1998-01-01',
                    'kewarganegaraan' => 'WNI',
                    'agama' => 'Islam',
                    'jenis_identitas' => 'KTP',
                    'nomor_identitas' => '317100000000000' . $user->id,
                    'nomor_hp' => $data['nomor_hp'],
                    'provinsi_id' => $provinsiId,
                    'kabupaten_kota' => 'Jakarta Pusat',
                    'alamat_lengkap' => 'Jl. Demo LMS IHI No. ' . $user->id,
                    'pekerjaan' => $data['pekerjaan'],
                ]
            );
        }
    }
}
