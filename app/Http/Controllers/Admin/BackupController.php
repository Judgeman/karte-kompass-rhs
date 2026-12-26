<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Backups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class BackupController extends Controller
{
    public function __construct(private readonly Backups $backups) {}

    public function store(): RedirectResponse
    {
        try {
            $this->backups->create();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.update.show')->with('error', "Die Sicherung hat nicht geklappt: {$exception->getMessage()}");
        }

        return redirect()->route('admin.update.show')->with('status', 'Sicherung angelegt. Lade sie herunter, damit du sie auch bei einem Serverausfall hast.');
    }

    public function download(string $name): BinaryFileResponse
    {
        return response()->download($this->path($name));
    }

    public function destroy(string $name): RedirectResponse
    {
        $this->path($name);
        $this->backups->delete($name);

        return redirect()->route('admin.update.show')->with('status', 'Sicherung gelöscht.');
    }

    public function confirmRestore(string $name): View
    {
        $this->path($name);

        return view('admin.backup-restore', ['backup' => collect($this->backups->all())->firstWhere('name', $name)]);
    }

    public function restore(Request $request, string $name): RedirectResponse
    {
        $this->path($name);
        if (! Hash::check((string) $request->input('password'), $request->user()->password)) {
            throw ValidationException::withMessages(['password' => 'Das Passwort stimmt nicht.']);
        }

        try {
            $this->backups->restore($name);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.update.show')->with('error', "Nicht wiederhergestellt: {$exception->getMessage()}");
        }

        // Das eigene Konto kann in der Sicherung anders aussehen oder fehlen
        Auth::guard('web')->forgetUser();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Sicherung wiederhergestellt. Melde dich bitte neu an, mit dem Passwort von damals.');
    }

    private function path(string $name): string
    {
        return $this->backups->path($name) ?? abort(404);
    }
}
