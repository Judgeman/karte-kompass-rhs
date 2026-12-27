<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\AccountApproved;
use App\Support\Ascent;
use App\Support\Badges;
use App\Support\Mailing;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $members = User::whereNotNull('approved_at')->withSum('solutions', 'points')->withExists(['solutions', 'attempts', 'hintUses'])->orderBy('name')->get();
        $ranked = $members->where('solutions_sum_points', '>', 0)->sortByDesc('solutions_sum_points');

        return view('admin.users', [
            'pending' => User::whereNull('approved_at')->oldest()->get(),
            'members' => $members,
            'ranking' => $ranked->map(fn (User $user) => [
                // Gleich viele Punkte ergeben denselben Platz
                'rank' => 1 + $ranked->where('solutions_sum_points', '>', $user->solutions_sum_points)->count(),
                'user' => $user,
                'points' => (int) $user->solutions_sum_points,
                'badges' => array_intersect_key(Badges::ALL, (new Ascent((int) $user->solutions_sum_points))->reached()),
            ]),
            'invitations' => Invitation::unused()->latest('id')->get(),
        ]);
    }

    public function approve(User $user): RedirectResponse
    {
        if ($user->isApproved()) {
            return back()->with('status', "{$user->name} war schon freigegeben.");
        }

        $user->forceFill(['approved_at' => now()])->save();

        $mail = match (true) {
            ! Mailing::isConfigured() => 'Gib bitte selbst Bescheid, der E-Mail-Versand ist nicht eingerichtet.',
            Mailing::attempt(fn () => $user->notify(new AccountApproved)) => 'Eine E-Mail ist unterwegs.',
            default => 'Die E-Mail konnte nicht verschickt werden, gib bitte selbst Bescheid.',
        };

        return back()->with('status', "{$user->name} ist freigegeben. {$mail}");
    }

    /** Lehnt eine Anfrage ab. Freigegebene Konten lassen sich hierüber nicht löschen. */
    public function reject(User $user): RedirectResponse
    {
        abort_if($user->isApproved(), 404);
        $user->delete();

        return back()->with('status', "Die Anfrage von {$user->name} ist abgelehnt und gelöscht.");
    }

    public function confirmReset(User $user): View
    {
        return view('admin.user-reset', ['user' => $user]);
    }

    public function reset(Request $request, User $user): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']], ['accepted' => 'Setz bitte das Häkchen, um das Zurücksetzen zu bestätigen.']);
        $user->resetProgress();

        return redirect()->route('admin.users.index')->with('status', "{$user->name} fängt wieder bei null an.");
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

    /** Kärtchen zum Ausschneiden, auf Wunsch nur die mit einer bestimmten Notiz */
    public function printInvitations(Request $request): View
    {
        $open = Invitation::unused()->oldest('id')->get();
        $note = $request->string('notiz')->toString();

        return view('admin.invitation-sheet', [
            'invitations' => $note === '' ? $open : $open->where('note', $note)->values(),
            'notes' => $open->pluck('note')->filter()->unique()->values(),
            'note' => $note,
            'address' => preg_replace('#^https?://#', '', route('register')),
            'perPage' => 8,
        ]);
    }

    public function showInvitation(Invitation $invitation): View
    {
        abort_if($invitation->used_at !== null, 404);

        return view('admin.invitation', [
            'invitation' => $invitation,
            'link' => $invitation->link(),
            'qrCode' => QrCode::svg($invitation->link()),
        ]);
    }

    public function destroyInvitation(Invitation $invitation): RedirectResponse
    {
        abort_if($invitation->used_at !== null, 404);
        $invitation->delete();

        return back()->with('status', 'Code gelöscht.');
    }
}
