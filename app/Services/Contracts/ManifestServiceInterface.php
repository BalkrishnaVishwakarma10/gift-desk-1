<?php

declare(strict_types=1);

namespace App\Services\Contracts;

use App\Models\Manifest;
use App\Models\ManifestItem;

interface ManifestServiceInterface
{
    public function createDraft(int $projectId): Manifest;

    public function scan(Manifest $manifest, string $awb): ManifestItem;

    public function finalize(Manifest $manifest): Manifest;

    public function cancel(Manifest $manifest): Manifest;

    public function getReport(Manifest $manifest): array;
}
