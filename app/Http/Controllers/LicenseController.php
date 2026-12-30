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

    public function show()
    {
        return response()->view('license.status', $this->license->statusData());
    }

    public function upload(Request $request)
    {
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
