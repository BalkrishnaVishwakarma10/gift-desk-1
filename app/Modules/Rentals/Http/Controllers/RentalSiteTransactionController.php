<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalSiteTransaction;
use App\Services\Logging\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class RentalSiteTransactionController extends Controller
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function store(Request $request, RentalSite $site): RedirectResponse
    {
        $type = (string) $request->input('type', RentalSiteTransaction::TYPE_EXPENSE);
        $allowedCategories = array_keys(RentalSiteTransaction::categoriesFor($type));

        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(RentalSiteTransaction::TYPES))],
            'category' => ['required', Rule::in($allowedCategories)],
            'title' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'unit_rate' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'amount' => ['nullable', 'numeric', 'min:0.01', 'max:999999999.99'],
            'transaction_date' => ['required', 'date'],
            'party_name' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $amount = isset($validated['amount']) && $validated['amount'] !== ''
            ? (float) $validated['amount']
            : 0.0;

        if ($amount <= 0 && ! empty($validated['quantity']) && ! empty($validated['unit_rate'])) {
            $amount = round((float) $validated['quantity'] * (float) $validated['unit_rate'], 2);
        }

        if ($amount <= 0) {
            return back()
                ->withErrors(['amount' => 'Please enter a valid amount (or both quantity and unit rate).'])
                ->withInput();
        }

        if ($validated['type'] === RentalSiteTransaction::TYPE_INCOME) {
            $validated['quantity'] = null;
            $validated['unit_rate'] = null;
        }

        $transaction = $site->transactions()->create([
            ...$validated,
            'amount' => $amount,
            'created_by' => $request->user()?->id,
        ]);

        $this->activityLogger->record(
            module: 'rental_sites',
            action: 'add_'.$transaction->type,
            newValue: [
                'id' => $transaction->id,
                'site_code' => $site->site_code,
                'type' => $transaction->type,
                'category' => $transaction->category,
                'title' => $transaction->title,
                'amount' => (float) $transaction->amount,
            ],
            metadata: [
                'user_id' => $request->user()?->id,
                'record_name' => $site->site_code.' · '.ucfirst($transaction->type).' ₹'.number_format((float) $transaction->amount, 2),
            ],
        );

        $label = $transaction->type === RentalSiteTransaction::TYPE_INCOME ? 'Income' : 'Expense';

        return redirect()
            ->route('rentals.sites.show', $site)
            ->with('status', "{$label} of ₹".number_format((float) $transaction->amount, 2).' recorded under '.$transaction->category_label.'.');
    }

    public function destroy(Request $request, RentalSite $site, RentalSiteTransaction $transaction): RedirectResponse
    {
        abort_unless($request->user()?->isAdmin(), 403, 'Only admins can delete financial entries.');
        abort_unless((int) $transaction->rental_site_id === (int) $site->id, 404);

        $snapshot = [
            'id' => $transaction->id,
            'type' => $transaction->type,
            'category' => $transaction->category,
            'amount' => (float) $transaction->amount,
        ];

        $transaction->delete();

        $this->activityLogger->record(
            module: 'rental_sites',
            action: 'delete_'.$snapshot['type'],
            previousValue: $snapshot,
            metadata: [
                'user_id' => $request->user()?->id,
                'record_name' => $site->site_code.' · Deleted '.ucfirst($snapshot['type']).' #'.$snapshot['id'],
            ],
        );

        return redirect()
            ->route('rentals.sites.show', $site)
            ->with('status', 'Entry deleted.');
    }
}
