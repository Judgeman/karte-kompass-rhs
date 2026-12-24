<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'pending' => User::whereNull('approved_at')->oldest()->get(),
            'members' => User::whereNotNull('approved_at')->withSum('solutions', 'points')->orderBy('name')->get(),
            'invitations' => Invitation::unused()->latest('id')->get(),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        if (! $user->isApproved()) {
            $user->forceFill(['approved_at' => now()])->save();
        }

        return back()->with('status', "{$user->name} ist freigegeben und kann sich jetzt anmelden.");
    }

    /** Lehnt eine Anfrage ab. Freigegebene Konten lassen sich hierüber nicht löschen. */
    public function reject(User $user): RedirectResponse
    {
        abort_if($user->isApproved(), 404);
        $user->delete();

        return back()->with('status', "Die Anfrage von {$user->name} ist abgelehnt und gelöscht.");
    }

    public function storeInvitations(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'count' => ['required', 'integer', 'between:1,50'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        for ($i = 0; $i < $data['count']; $i++) {
            Invitation::create(['code' => Invitation::generateCode(), 'note' => $data['note'] ?? null]);
        }

        return back()->with('status', $data['count'] > 1 ? "{$data['count']} Codes erstellt." : 'Code erstellt.');
    }

    public function destroyInvitation(Invitation $invitation): RedirectResponse
    {
        abort_if($invitation->used_at !== null, 404);
        $invitation->delete();

        return back()->with('status', 'Code gelöscht.');
    }
}
