<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Contracts\DocumentServiceInterface;
use Illuminate\Http\RedirectResponse;

final class DocumentController extends Controller
{
    public function __construct(private readonly DocumentServiceInterface $documents)
    {
    }

    public function label(Order $order): RedirectResponse
    {
        $this->documents->generateLabel($order);

        return back()->with('status', 'label-generated');
    }

    public function invoice(Order $order): RedirectResponse
    {
        $this->documents->generateInvoice($order);

        return back()->with('status', 'invoice-generated');
    }
}

