<?php

namespace App\Http\Controllers\Printing;

use App\Enums\Ability;
use App\Models\Buyback;
use App\Services\BuybackService;
use App\Services\StoreSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BuybackReceiptPrintController
{
    public function show(Buyback $buyback, Request $request, StoreSettingsService $settingsService): View
    {
        Gate::authorize(Ability::ManageBuybacks->value);

        $settings = $settingsService->current();
        $paperSize = (string) $request->query('size', $settings->default_receipt_size);
        abort_unless(in_array($paperSize, ['58', '80', 'a4'], true), 404);

        $hasImageProof = $buyback->isProofImage()
            && Storage::disk(BuybackService::PROOF_DISK)->exists($buyback->proof_path);

        $showProof = $hasImageProof && $request->query('proof', '1') !== '0';

        $buyback->load(['handler:id,name', 'customer:id,name,customer_code,address']);

        return view('printing.buyback-receipt', [
            'buyback' => $buyback,
            'settings' => $settings,
            'logoUrl' => $settings->logo_path !== null ? Storage::disk('public')->url($settings->logo_path) : null,
            'paperSize' => $paperSize,
            'paperWidth' => $paperSize === 'a4' ? 210 : (int) $paperSize,
            'hasImageProof' => $hasImageProof,
            'showProof' => $showProof,
            'proofUrl' => $hasImageProof ? route('buybacks.proof', $buyback) : null,
        ]);
    }
}
