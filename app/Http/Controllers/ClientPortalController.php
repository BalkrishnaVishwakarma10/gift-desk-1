<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Project;
use App\Support\CsvSanitizer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ClientPortalController extends Controller
{
    public const SESSION_TIMEOUT_SECONDS = 1800; // 30 minutes

    public function showLoginForm()
    {
        return view('portal.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'client_id' => 'required|string|max:64',
        ]);

        $clientId = trim((string) $validated['client_id']);

        $project = Project::where('client_access_id', $clientId)->first();

        if (! $project) {
            return back()->withErrors(['client_id' => 'Invalid Client ID. Please check the ID provided.'])->withInput();
        }

        if (! $project->isClientAccessValid($clientId)) {
            if (in_array(strtolower((string) $project->status), ['completed', 'archived', 'cancelled'], true)) {
                return back()->withErrors(['client_id' => 'Access to this project has expired because the project is completed.'])->withInput();
            }

            return back()->withErrors(['client_id' => 'Access to this project has expired or is inactive.'])->withInput();
        }

        // Daily access limit check and increment on login
        if (! $project->recordClientPortalVisit()) {
            return response()->view('portal.rate-limited', [
                'project' => $project,
                'limit' => $project->daily_access_limit,
            ], 429);
        }

        $request->session()->put('portal_authenticated_project_id', $project->id);
        $request->session()->put('portal_authenticated_at', now()->timestamp);

        $intendedToken = $request->session()->pull('portal_intended_token', $project->client_token);

        return redirect()->route('portal.project.show', $intendedToken);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('portal_authenticated_project_id');
        $request->session()->forget('portal_authenticated_at');
        $request->session()->forget('portal_intended_token');

        return redirect()->route('portal.login')->with('status', 'Logged out successfully.');
    }

    public function show(Request $request, string $token)
    {
        $project = Project::where('client_token', $token)->first();

        if (! $project) {
            abort(404, 'Invalid project access link.');
        }

        if (! $project->isClientAccessValid($token)) {
            return response()->view('portal.expired', ['project' => $project], 403);
        }

        // Require client to enter Client ID before viewing project details
        if ($request->session()->get('portal_authenticated_project_id') !== $project->id) {
            $request->session()->put('portal_intended_token', $token);

            return redirect()->route('portal.login');
        }

        // Check 30-minute session expiration
        $authenticatedAt = (int) $request->session()->get('portal_authenticated_at', 0);
        if ($authenticatedAt <= 0 || (now()->timestamp - $authenticatedAt) > self::SESSION_TIMEOUT_SECONDS) {
            $request->session()->forget(['portal_authenticated_project_id', 'portal_authenticated_at']);
            $request->session()->put('portal_intended_token', $token);

            return redirect()->route('portal.login');
        }

        $sessionRemainingSeconds = max(0, self::SESSION_TIMEOUT_SECONDS - (now()->timestamp - $authenticatedAt));

        $metrics = $project->getShipmentMetrics();

        // Query shipment orders with search and status filters
        $ordersQuery = $project->orders()->latest('id');

        if ($request->filled('status')) {
            $status = strtolower(trim((string) $request->input('status')));
            if ($status === 'dispatched') {
                $ordersQuery->whereIn('shipment_status', ['manifest_pending', 'manifested']);
            } elseif ($status === 'in_transit') {
                $ordersQuery->whereIn('shipment_status', ['in_transit', 'ofd']);
            } elseif ($status === 'exceptions') {
                $ordersQuery->where(function ($q) {
                    $q->whereIn('shipment_status', ['ndr', 'rto'])->orWhere('is_stuck', true);
                });
            } else {
                $ordersQuery->where('shipment_status', $status);
            }
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('awb_number', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%");
            });
        }

        $orders = $ordersQuery->paginate(25)->withQueryString();

        return view('portal.project-details', [
            'project' => $project,
            'metrics' => $metrics,
            'orders' => $orders,
            'token' => $token,
            'sessionRemainingSeconds' => $sessionRemainingSeconds,
        ]);
    }

    public function export(Request $request, string $token): StreamedResponse
    {
        $project = Project::where('client_token', $token)->first();

        if (! $project || ! $project->isClientAccessValid($token)) {
            abort(403, 'Invalid or expired project link.');
        }

        if ($request->session()->get('portal_authenticated_project_id') !== $project->id) {
            abort(403, 'Please login with your Client ID first.');
        }

        $authenticatedAt = (int) $request->session()->get('portal_authenticated_at', 0);
        if ($authenticatedAt <= 0 || (now()->timestamp - $authenticatedAt) > self::SESSION_TIMEOUT_SECONDS) {
            $request->session()->forget(['portal_authenticated_project_id', 'portal_authenticated_at']);
            abort(403, 'Your session has expired (30-minute limit). Please log in again.');
        }

        $ordersQuery = $project->orders()->orderBy('id', 'asc');

        if ($request->filled('status')) {
            $status = strtolower(trim((string) $request->input('status')));
            if ($status === 'dispatched') {
                $ordersQuery->whereIn('shipment_status', ['manifest_pending', 'manifested']);
            } elseif ($status === 'in_transit') {
                $ordersQuery->whereIn('shipment_status', ['in_transit', 'ofd']);
            } elseif ($status === 'exceptions') {
                $ordersQuery->where(function ($q) {
                    $q->whereIn('shipment_status', ['ndr', 'rto'])->orWhere('is_stuck', true);
                });
            } else {
                $ordersQuery->where('shipment_status', $status);
            }
        }

        if ($request->filled('date_from')) {
            $ordersQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $ordersQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('awb_number', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $filename = 'Project_' . ($project->code ?: $project->id) . '_Shipments_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($ordersQuery) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for seamless Excel compatibility across all locales
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Serial No',
                'Customer Name',
                'Destination',
                'Courier',
                'AWB Number',
                'Shipment Status',
                'Booked Date',
            ]);

            $serialNo = 1;
            $ordersQuery->chunk(200, function ($orders) use ($handle, &$serialNo) {
                foreach ($orders as $order) {
                    $rawStatus = strtolower((string) ($order->shipment_status ?: 'not_booked'));
                    $statusLabel = match ($rawStatus) {
                        'delivered' => 'Delivered',
                        'rto' => 'RTO',
                        'manifested', 'manifest_pending', 'in_transit', 'ofd', 'ndr', 'dispatched' => 'On The Way',
                        'booked' => 'Ready For Pick Up',
                        default => 'Pending',
                    };

                    $city = trim((string) $order->city);
                    $pincode = trim((string) $order->pincode);
                    if ($city !== '' && $pincode !== '') {
                        $destination = $city . ', ' . $pincode;
                    } elseif ($city !== '') {
                        $destination = $city;
                    } elseif ($pincode !== '') {
                        $destination = $pincode;
                    } else {
                        $destination = '-';
                    }

                    $courier = trim((string) $order->courier_name);
                    $courierValue = $courier !== '' ? $courier : '-';

                    $awb = trim((string) $order->awb_number);
                    if ($awb === '') {
                        $awbValue = '-';
                    } elseif (is_numeric($awb)) {
                        // Prevent Excel from displaying long numeric AWB in scientific notation (e.g. 2.60102E+13)
                        $awbValue = '="' . $awb . '"';
                    } else {
                        $awbValue = $awb;
                    }

                    $bookedDate = $order->order_date ? $order->order_date->format('d M Y') : '-';

                    fputcsv($handle, [
                        $serialNo++,
                        CsvSanitizer::sanitize($order->customer_name ?: '-'),
                        CsvSanitizer::sanitize($destination),
                        CsvSanitizer::sanitize($courierValue),
                        $awbValue,
                        CsvSanitizer::sanitize($statusLabel),
                        CsvSanitizer::sanitize($bookedDate),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
