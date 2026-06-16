<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Profile;

class CheckProfileCompletion
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Paksa muat ulang relasi profile dari database
        $user->load('profile');

        // Buat profile awal jika belum ada
        if (!$user->profile) {
            Profile::create([
                'user_id'       => $user->id,
                'minat_program' => '', // WAJIB karena NOT NULL
            ]);

            // Reload relasi setelah create
            $user->load('profile');
        }

        // Route yang diizinkan walau profile belum lengkap
        $allowedRoutes = [
            'profile-data.edit',
            'profile-data.update',
            'logout',
        ];

        // Redirect jika profile belum lengkap
        if (
            !$user->profile->is_complete &&
            !in_array($request->route()->getName(), $allowedRoutes)
        ) {
            return redirect()
                ->route('profile-data.edit')
                ->with('warning', 'Harap lengkapi Data Diri Anda untuk melanjutkan.');
        }

        return $next($request);
    }
}
