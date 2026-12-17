<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthSessionController extends Controller
{
    /**
     * Tampilkan Halaman_Login untuk membuat Sesi_Web.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Coba buat Sesi_Web dari email dan password.
     *
     * @return RedirectResponse Redirect ke Halaman_Dasbor sesuai peran bila sukses,
     *                          atau kembali ke Halaman_Login beserta pesan error.
     */
    public function attempt(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $email = $request->input('email');

        $attempted = Auth::guard('web')->attempt([
            'email' => $email,
            'password' => $request->input('password'),
            'status_aktif' => true,
        ], $request->boolean('remember'));

        if (! $attempted) {
            $inactiveAccountExists = User::query()
                ->where('email', $email)
                ->where('status_aktif', false)
                ->exists();

            $message = $inactiveAccountExists
                ? 'Akun Anda tidak aktif. Silakan hubungi supervisor.'
                : 'Email atau password salah.';

            return back()->withErrors(['email' => $message])->withInput(['email' => $email]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('web')->user();

        return redirect()->route($this->dashboardRouteFor($user->peran));
    }

    /**
     * Akhiri Sesi_Web pengguna yang login.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('login')->with('flash_success', 'Anda telah keluar.');
    }

    /**
     * Peta peran pengguna ke nama rute Halaman_Dasbor.
     */
    private function dashboardRouteFor(string $peran): string
    {
        return match ($peran) {
            'supervisor' => 'supervisor.dashboard',
            'manajemen' => 'manajemen.dashboard',
            default => 'petugas.dashboard',
        };
    }
}
