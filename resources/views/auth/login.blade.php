<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\FeatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt(array_merge($credentials, ['is_active' => 1]), $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            $branch = $user->branch_id
                ? DB::table('branches')->where('id', $user->branch_id)->first()
                : DB::table('branches')->first();

            if ($branch) {
                session([
                    'active_company_id'  => $branch->company_id,
                    'active_branch_id'   => $branch->id,
                    'active_branch_name' => $branch->branch_name,
                ]);
                FeatureService::refreshSessionFeatures($branch->id);
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi salah, atau akun tidak aktif.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
