<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PwaAssetController extends Controller
{
    public function manifest(): BinaryFileResponse
    {
        return response()->file(public_path('manifest.webmanifest'), [
            'Content-Type' => 'application/manifest+json',
        ]);
    }

    public function serviceWorker(): BinaryFileResponse
    {
        return response()->file(public_path('service-worker.js'), [
            'Content-Type' => 'application/javascript',
        ]);
    }
}
