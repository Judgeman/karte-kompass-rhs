<?php

namespace App\Http\Controllers;

use App\Support\Ascent;
use App\Support\Badges;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BadgeController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('badges', [
            'earned' => Badges::earnedBy($request->user()),
            'ascent' => new Ascent($request->user()->totalPoints()),
        ]);
    }
}
