<?php

namespace App\Http\Controllers\Printing;

use App\Enums\Ability;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\AuditLogService;
use App\Services\ProofImageService;
use App\Services\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ReceiptPrintController
{
    public const string PROOF_DISK = 'local';

    public const string PROOF_DIRECTORY = 'sales/proofs';

    public function show(Sale $sale, Request $request, StoreSettingsService $settingsService): View
    {
        Gate::authorize(Ability::PrintReceipts->value);
        abort_unless(in_array($sale->status, [SaleStatus::Completed, SaleStatus::Cancelled], true), 404);

        $settings = $settingsService->current();
        $paperSize = (string) $request->query('size', $settings->default_receipt_size);
        abort_unless(in_array($paperSize, ['58', '80', 'a4'], true), 404);

        $hasProof = $sale->proof_path !== null
            && is_string($sale->proof_mime_type)
            && str_starts_with($sale->proof_mime_type, 'image/')
            && Storage::disk(self::PROOF_DISK)->exists($sale->proof_path);

        $showProof = $hasProof && $request->query('proof', '1') !== '0';

        $sale->load(['cashier:id,name', 'customer:id,address', 'payment']);
        $sale->setRelation('items', SaleItem::query()
            ->with('inventoryItem:id,image_path')
            ->select([
                'id', 'sale_id', 'inventory_item_id', 'sku_snapshot', 'item_name_snapshot', 'gold_purity_snapshot',
                'weight_grams_snapshot', 'quantity', 'unit_snapshot', 'pricing_type_snapshot', 'making_fee_snapshot', 'unit_price', 'discount_amount', 'subtotal',
            ])
            ->where('sale_id', $sale->id)
            ->orderBy('id')
            ->get());

        $photoSlots = [];
        if ($showProof) {
            $photoSlots[] = route('sales.proof', $sale);
        }
        foreach ($sale->items as $item) {
            if (count($photoSlots) >= 4) {
                break;
            }
            $imagePath = $item->inventoryItem?->image_path;
            if ($imagePath !== null && Storage::disk('public')->exists($imagePath)) {
                $photoSlots[] = Storage::disk('public')->url($imagePath);
            }
        }

        return view('printing.receipt', [
            'sale' => $sale,
            'settings' => $settings,
            'logoUrl' => $settings->logo_path !== null ? Storage::disk('public')->url($settings->logo_path) : null,
            'paperSize' => $paperSize,
            'paperWidth' => $paperSize === 'a4' ? 210 : (int) $paperSize,
            'hasProof' => $hasProof,
            'showProof' => $showProof,
            'proofUrl' => $hasProof ? route('sales.proof', $sale) : null,
            'photoSlots' => $photoSlots,
        ]);
    }

    public function uploadProof(Sale $sale, Request $request, AuditLogService $auditLogService, ProofImageService $proofImageService): RedirectResponse
    {
        Gate::authorize(Ability::PrintReceipts->value);
        abort_unless(in_array($sale->status, [SaleStatus::Completed, SaleStatus::Cancelled], true), 404);

        $validated = $request->validate([
            'proof_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'size' => ['nullable', 'in:58,80,a4'],
        ], [
            'proof_photo.required' => 'Pilih foto bukti terlebih dahulu.',
            'proof_photo.image' => 'File bukti harus berupa gambar.',
            'proof_photo.mimes' => 'Format foto bukti harus JPG, PNG, atau WebP.',
            'proof_photo.max' => 'Ukuran foto bukti maksimal 5 MB.',
        ]);

        $file = $validated['proof_photo'];
        $previousPath = $sale->proof_path;
        $stored = $proofImageService->store($file, self::PROOF_DIRECTORY, self::PROOF_DISK);
        $storedPath = $stored['path'];

        try {
            $sale->forceFill([
                'proof_path' => $storedPath,
                'proof_original_name' => $file->getClientOriginalName(),
                'proof_mime_type' => $stored['mime_type'],
                'proof_size_bytes' => $stored['size_bytes'],
            ])->save();

            $auditLogService->record($request->user(), 'sale.proof_uploaded', $sale, null, [
                'proof_original_name' => $sale->proof_original_name,
                'proof_mime_type' => $sale->proof_mime_type,
            ]);
        } catch (Throwable $exception) {
            Storage::disk(self::PROOF_DISK)->delete($storedPath);

            throw $exception;
        }

        if ($previousPath !== null && $previousPath !== $storedPath) {
            Storage::disk(self::PROOF_DISK)->delete($previousPath);
        }

        $query = ['sale' => $sale->id, 'proof' => '1'];
        if (! empty($validated['size'])) {
            $query['size'] = $validated['size'];
        }

        return redirect()
            ->route('sales.receipt', $query)
            ->with('proof_status', 'Foto bukti berhasil dilampirkan ke nota.');
    }

    public function proof(Sale $sale, Request $request): StreamedResponse
    {
        abort_unless(
            $request->user()?->can(Ability::PrintReceipts->value) || $request->user()?->can(Ability::ViewSalesHistory->value),
            403,
        );
        abort_unless($sale->proof_path !== null, 404, 'Foto bukti tidak ditemukan.');

        $disk = Storage::disk(self::PROOF_DISK);
        abort_unless($disk->exists($sale->proof_path), 404, 'Foto bukti tidak ditemukan.');

        $safeFileName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $sale->proof_original_name) ?: 'bukti-nota';

        return $disk->response($sale->proof_path, $safeFileName, [
            'Content-Type' => $sale->proof_mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
