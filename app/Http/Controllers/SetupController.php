<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Einmalige Registrierung des ersten Admins, abgesichert durch EnsureInstalled */
class SetupController extends Controller
{
    public function show(): View
    {
        return view('auth.setup');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(AuthController::accountRules());

        // Die Sperre verhindert zwei Admins bei gleichzeitigen Anfragen
        $admin = Cache::lock('setup', 10)->block(5, function () use ($data) {
            abort_if(User::where('is_admin', true)->exists(), 404);

            $user = new User($data);
            $user->forceFill(['is_admin' => true, 'approved_at' => now()])->save();

            return $user;
        });

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('status', 'Willkommen! Du bist jetzt Admin. Die Einrichtungsseite ist ab sofort gesperrt.');
    }
}
