<?php

namespace App\Http\Controllers;

use App\Models\Leaderboard;
use App\Models\User;
use App\Support\Ranking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class LeaderboardController extends Controller
{
    /** Oft ohne Anmeldung erreichbar. Von allen anderen Benutzern darf hier nur die Anzahl nach außen. */
    public function __invoke(Leaderboard $leaderboard): Response|RedirectResponse
    {
        abort_unless($leaderboard->is_active, 404);
        if ($leaderboard->requires_login && auth()->guest()) {
            return redirect()->guest(route('login'))->with('status', 'Melde dich an, dann siehst du die Bestenliste.');
        }

        $everyone = User::whereNotNull('approved_at')->withSum('solutions', 'points')->orderBy('name')->get();

        return response()->view('leaderboard', [
            'title' => $leaderboard->title,
            'ranking' => Ranking::of($everyone->whereIn('id', $leaderboard->users()->pluck('users.id'))),
            'overall' => $leaderboard->shows_overall ? Ranking::of($everyone)->pluck('rank', 'user.id') : null,
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
