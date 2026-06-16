<?php

namespace App\Http\Controllers\AdminProgram;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Str;
use App\Models\User;
use App\Models\NomorInduk;

class NomorIndukControllerAP extends Controller
{
    /**
     * Halaman Utama Manajemen Nomor Induk
     */
    public function index(Request $request)
    {
        $admin = Auth::user();
        $programIds = $admin->administeredPrograms()->pluck('programs.id');

        // Default Variables
        $candidates  = collect();
        $existingNIs = collect();
        $isSearched  = false;

        // FILTER KETAT: Hanya jalankan query jika ada pencarian 'minat'
        if ($request->filled('search_minat')) {
            $isSearched = true;
            $search = $request->search_minat;

            // --- 1. QUERY KANDIDAT (Siap Generate) ---
            $candidatesQuery = User::where('role', 'participant')
                // Filter Kelengkapan Data Profile
                ->whereHas('profile', function ($q) use ($search) {
                    $q->whereNotNull('nomor_hp')
                      ->whereNotNull('alamat_lengkap')
                      ->whereNotNull('tanggal_lahir')
                      ->where('minat_program', 'like', "%{$search}%");
                })
                // Filter: Belum punya NI di program admin ini
                ->whereDoesntHave('nomorInduks', function ($q) use ($programIds) {
                    $q->whereIn('program_id', $programIds)
                      ->orWhereNull('program_id');
                });

            // Sorting
            if ($request->sort === 'oldest') {
                $candidatesQuery->orderBy('created_at', 'asc');
            } else {
                $candidatesQuery->orderBy('created_at', 'desc');
            }

            $candidates = $candidatesQuery->paginate(10, ['*'], 'candidates_page')->withQueryString();

            // --- 2. QUERY EXISTING (Sudah Punya NI) ---
            $existingNIs = NomorInduk::with(['user.profile'])
                ->whereHas('user.profile', function ($q) use ($search) {
                    $q->where('minat_program', 'like', "%{$search}%");
                })
                ->where(function ($q) use ($programIds) {
                    $q->whereIn('program_id', $programIds)
                      ->orWhereNull('program_id');
                })
                ->latest()
                ->get();
        }

        return view('adminprogram.nomorinduk.index', compact('candidates', 'existingNIs', 'isSearched'));
    }

    /**
     * Proses Simpan Nomor Induk (Manual / Auto)
     */
    public function store(Request $request)
    {
        $request->validate([
            'user_id'     => 'required|exists:users,id',
            'custom_code' => 'nullable|string|max:50|unique:nomor_induks,nomor_induk',
        ]);

        $user = User::with('profile')->findOrFail($request->user_id);

        // Validasi Ulang Server Side (Keamanan)
        if (!$user->profile || !$user->profile->nomor_hp || !$user->profile->minat_program) {
            return back()->with('error', 'Gagal! Biodata peserta belum lengkap.');
        }

        // LOGIKA UTAMA: Manual vs Auto
        // Jika custom_code diisi -> Pakai itu.
        // Jika kosong -> Generate otomatis format NI-TANGGAL-ACAK
        $code = $request->custom_code 
             ?? 'NI-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));

        NomorInduk::create([
            'user_id'     => $user->id,
            'nomor_induk' => $code,
            'is_active'   => true,
            'program_id'  => null, // Belum diredeem
        ]);

        return back()->with('success', "Nomor Induk berhasil dibuat untuk {$user->name}: $code");
    }

    /**
     * Toggle Status Aktif/Nonaktif
     */
    public function toggle($id)
    {
        $ni = NomorInduk::findOrFail($id);
        $ni->update(['is_active' => !$ni->is_active]);
        return back()->with('success', 'Status Nomor Induk diperbarui.');
    }
}