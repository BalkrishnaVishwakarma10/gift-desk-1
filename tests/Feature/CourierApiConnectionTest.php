<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class CourierApiConnectionTest extends TestCase
{
    public function test_query_rate_calculator(): void
    {
        $url = 'https://shipping-api.com/app/api/v1/rate-calculator';
        $publicKey = 'EG0TR1OkhnZv2mLWtpN6';
        $privateKey = 'QUOCfIA8hGlTVXreK0s2';

        $payload = [
            "order_id" => "", 
            "pickup_pincode" => 411001, 
            "delivery_pincode" => 110001, 
            "payment_type" => "PREPAID", 
            "shipment_type" => "FORWARD", 
            "order_amount" => 1000, 
            "type_of_package" => "SPS", 
            "rov_type" => "ROV_OWNER", 
            "cod_amount" => "", 
            "weight" => 500, 
            "dimensions" => [ 
                [ 
                    "no_of_box" => "1", 
                    "length" => "22", 
                    "width" => "10",
                    "height" => "10" 
                ] 
            ] 
        ];

        $response = Http::withoutVerifying()
            ->withHeaders([
                'public-key' => $publicKey,
                'private-key' => $privateKey
            ])
            ->post($url, $payload);

        fwrite(STDERR, "STATUS: " . $response->status() . "\n");
        fwrite(STDERR, "BODY: " . json_encode($response->json(), JSON_PRETTY_PRINT) . "\n");

        $this->assertEquals(200, $response->status());
    }
}
