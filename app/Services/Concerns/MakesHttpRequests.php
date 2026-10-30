<?php

declare(strict_types=1);

namespace App\Services\Concerns;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

trait MakesHttpRequests
{
    protected function httpClient(): PendingRequest
    {
        return Http::withOptions([
            'verify' => (bool) config('services.courier_verify_ssl', true),
        ]);
    }
}
