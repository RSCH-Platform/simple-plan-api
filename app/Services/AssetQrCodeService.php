<?php

namespace App\Services;

use App\Models\Asset;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

class AssetQrCodeService
{
    public function generateSvg(Asset $asset): string
    {
        $qrCode = new QrCode(
            data: $this->url($asset),
            size: 300,
            margin: 10,
            errorCorrectionLevel: ErrorCorrectionLevel::Medium
        );

        $writer = new SvgWriter;

        return $writer->write($qrCode)->getString();
    }

    public function url(Asset $asset): string
    {
        return rtrim((string) config('app.frontend_url'), '/').'/helpdesk/inventory-detail?uid='.rawurlencode($asset->asset_uid);
    }
}
