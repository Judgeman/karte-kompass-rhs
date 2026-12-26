<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Backups;
use App\Support\DatabaseUpdate;
use App\Support\FileSwap;
use App\Support\UpdatePackage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class UpdateController extends Controller
{
    /** nginx nimmt ohne eigene Einstellung nur 1 MB je Anfrage an. */
    private const PART_BYTES = 768 * 1024;

    public function show(DatabaseUpdate $update, UpdatePackage $package, Backups $backups): View
    {
        $pending = $update->pending();
        $plan = $error = null;
        if ($pending === [] && $package->exists()) {
            try {
                $plan = $package->plan();
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }

        return view('admin.update', [
            'pending' => $pending,
            'canBackUp' => $backups->includesDatabase(),
            'plan' => $plan,
            'packageError' => $error,
            'rolledBack' => $package->rolledBack(),
            'partBytes' => min(self::PART_BYTES, (int) (UploadedFile::getMaxFilesize() * .8)),
            'backups' => $backups->all(),
            'phpUser' => function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? 'www-data') : 'www-data',
        ]);
    }

    public function run(DatabaseUpdate $update, Backups $backups): RedirectResponse
    {
        try {
            $backup = $update->run();
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('admin.update.show')->with('error', "Das hat nicht geklappt: {$exception->getMessage()}"
                .($backups->includesDatabase() ? ' Sicherungen liegen auf dem Server unter storage/app/backups.' : ''));
        }

        return redirect()->route('admin.dashboard')
            ->with('status', 'Die Datenbank ist aktuell.'.($backup ? " Die Sicherung liegt auf dem Server unter {$backup}." : ''));
    }

    public function upload(Request $request, UpdatePackage $package): JsonResponse
    {
        $data = $request->validate([
            'part' => ['required', 'file'],
            'offset' => ['required', 'integer', 'min:0'],
            'last' => ['required', 'boolean'],
        ]);

        return $this->attempt(function () use ($request, $data, $package) {
            $package->append((int) $data['offset'], $request->file('part')->getContent());
            if ($data['last']) {
                $package->completeUpload();
            }
        });
    }

    public function discard(UpdatePackage $package): RedirectResponse
    {
        $package->discard();

        return redirect()->route('admin.update.show')->with('status', 'Paket verworfen.');
    }

    public function start(Request $request, UpdatePackage $package): JsonResponse
    {
        // Ein Paket kann beliebigen Code auf den Server bringen, eine offene Sitzung reicht dafür nicht
        if (! Hash::check((string) $request->input('password'), $request->user()->password)) {
            return response()->json(['message' => 'Das Passwort stimmt nicht.'], 422);
        }

        $token = null;
        $response = $this->attempt(function () use ($package, &$token) {
            $token = $package->start();
        });

        return $token === null ? $response : $response->withCookie(cookie(
            FileSwap::COOKIE, $token, 60, '/', null, $request->isSecure(), true, false, 'strict',
        ));
    }

    public function finish(Request $request, UpdatePackage $package): JsonResponse
    {
        $response = $this->attempt(fn () => $package->finish());
        if ($response->isOk()) {
            $request->session()->flash('status', 'Update eingespielt. Jetzt läuft Version '.config('app.version').'.');
            $response->withCookie(cookie()->forget(FileSwap::COOKIE));
        }

        return $response;
    }

    private function attempt(callable $action): JsonResponse
    {
        try {
            $action();
        } catch (Throwable $exception) {
            if ($exception::class !== RuntimeException::class) {
                report($exception);
            }

            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['ok' => true]);
    }
}
