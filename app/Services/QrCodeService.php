<?php

namespace App\Services;

use App\Models\InventoryItem;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;
use InvalidArgumentException;

class QrCodeService
{
    public function svgForItem(InventoryItem $item): string
    {
        if (! Str::isUuid($item->qr_token)) {
            throw new InvalidArgumentException('Inventory QR token must be a UUID.');
        }

        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'scale' => 5,
            'addQuietzone' => true,
            'quietzoneSize' => 4,
            'svgAddXmlHeader' => false,
        ]);

        return (string) (new QRCode($options))->render($item->qr_token);
    }
}
