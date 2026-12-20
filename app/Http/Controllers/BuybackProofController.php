<?php

namespace App\Http\Controllers;

use App\Enums\Ability;
use App\Models\Buyback;
use App\Services\BuybackService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BuybackProofController extends Controller
{
    public function __invoke(Request $request, Buyback $buyback): StreamedResponse
    {
        abort_unless($request->user()?->can(Ability::ManageBuybacks->value), 403);

        $disk = Storage::disk(BuybackService::PROOF_DISK);

        abort_unless($disk->exists($buyback->proof_path), 404, 'File bukti jual tidak ditemukan.');

        $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', $buyback->proof_original_name) ?: 'bukti-jual';

        $headers = [
            'Content-Type' => $buyback->proof_mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ];

        if ($request->boolean('download')) {
            return $disk->download($buyback->proof_path, $safeFileName, $headers);
        }

        return $disk->response($buyback->proof_path, $safeFileName, $headers);
    }
}
