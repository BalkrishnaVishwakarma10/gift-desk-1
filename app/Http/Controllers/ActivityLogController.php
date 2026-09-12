<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Contracts\ActivityLogServiceInterface;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogServiceInterface $logs)
    {
    }

    public function index(Request $request): View
    {
        return view('activity-logs.index', [
            'logs' => $this->logs->paginate($request->only(['module', 'action', 'status', 'search', 'date_from', 'date_to', 'per_page'])),
        ]);
    }
}

