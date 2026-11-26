<?php

namespace App\Http\Controllers\Api;

use App\Exports\CredentialsExport;
use App\Http\Controllers\Controller;
use App\Services\CredentialStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CredentialController extends Controller
{
    public function __construct(private readonly CredentialStore $store)
    {
    }

    /** Unduh kredensial awal sebagai Excel. SEKALI PAKAI: salinan dihapus setelah diambil. */
    public function download(Request $request, string $token): BinaryFileResponse
    {
        $data = $this->store->pull($request->user(), $token);

        abort_if($data === null, 404, 'Kredensial sudah kedaluwarsa atau pernah diunduh.');

        $response = Excel::download(
            new CredentialsExport($data['rows'], $data['role']),
            'kredensial-'.$data['role'].'-'.now()->format('Ymd-His').'.xlsx'
        );

        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /** Buang kredensial tanpa mengunduh. */
    public function discard(Request $request, string $token): JsonResponse
    {
        $this->store->forget($request->user(), $token);

        return response()->json(['message' => 'Kredensial dibuang.']);
    }
}
