<?php

namespace App\Http\Controllers;

use App\Services\LicenseService;
use Illuminate\Http\Request;
use Throwable;

class LicenseController extends Controller
{
    public function __construct(private LicenseService $license)
    {
    }

    private function authorizeIfUnlocked(): void
    {
        // Keep license page accessible when software is locked so the owner can upload a new key.
        if (! $this->license->isLocked()) {
            if (! auth()->check()) {
                abort(403, 'Authentication required.');
            }
            if (! auth()->user()->can('license.manage')) {
                abort(403, 'You do not have permission to manage the software license.');
            }
        }
    }

    public function show(Request $request)
    {
        // Desktop installer/updater health checks call GET /license without a
        // session and expect HTTP 200 once the license is active.
        if (! $this->license->isLocked()
            && str_starts_with((string) $request->userAgent(), 'GupshupRestaurant')) {
            return response('OK', 200);
        }

        $this->authorizeIfUnlocked();
        return response()->view('license.status', $this->license->statusData());
    }

    public function upload(Request $request)
    {
        $this->authorizeIfUnlocked();
        $request->validate([
            'license_file' => ['required', 'file', 'max:64'],
        ], [
            'license_file.required' => 'Please choose a license file.',
            'license_file.file' => 'The license could not be uploaded.',
            'license_file.max' => 'The license file is too large.',
        ]);

        try {
            $contents = file_get_contents($request->file('license_file')->getRealPath());

            if ($contents === false) {
                throw new \RuntimeException('Could not read the license file.');
            }

            $payload = $this->license->installLicense($contents);
            $expires = $this->license->expiresAt();
            $message = 'License updated successfully. Expires: '.($expires ? $expires->format('d M Y, h:i A') : 'never');

            // After a valid upload the software is usable again, so open the app.
            if (! $this->license->isLocked()) {
                return redirect()->route('home')
                    ->with('success', $message)
                    ->with('license_success', $message);
            }

            return redirect()->route('license.status')->with('license_success', $message);
        } catch (Throwable $e) {
            return redirect()->route('license.status')->with('license_error', $e->getMessage());
        }
    }
}
