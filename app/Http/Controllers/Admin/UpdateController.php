<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DatabaseUpdate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Throwable;

class UpdateController extends Controller
{
    public function show(DatabaseUpdate $update): View
    {
        return view('admin.update', [
            'pending' => $update->pending(),
            'canBackUp' => $update->canBackUp(),
        ]);
    }

    public function run(DatabaseUpdate $update): RedirectResponse
    {
        try {
            $backup = $update->run();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.update.show')->with('error', "Das hat nicht geklappt: {$exception->getMessage()}"
                .($update->canBackUp() ? ' Sicherungen liegen auf dem Server unter storage/app/backups.' : ''));
        }

        return redirect()->route('admin.dashboard')
            ->with('status', 'Die Datenbank ist aktuell.'.($backup ? " Die Sicherung liegt auf dem Server unter {$backup}." : ''));
    }
}
