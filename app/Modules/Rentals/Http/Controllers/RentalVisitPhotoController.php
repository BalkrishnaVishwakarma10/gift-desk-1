<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Models\RentalVisitPhoto;
use App\Modules\Rentals\Services\RentalVisitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class RentalVisitPhotoController extends Controller
{
    public function __construct(private readonly RentalVisitService $service) {}

    public function show(Request $request, RentalVisitPhoto $photo): StreamedResponse
    {
        $user = $request->user();
        $visit = $photo->visit;

        $allowed = $user && (
            $user->canManageOffice()
            || ($user->isFieldStaff() && $visit && $visit->isAssignedTo($user))
        );
        abort_unless($allowed, 403, 'You do not have permission to view this photo.');
        abort_unless($photo->file_path && Storage::disk('public')->exists($photo->file_path), 404, 'Photo file not found.');

        return Storage::disk('public')->response($photo->file_path, $photo->original_name ?: basename($photo->file_path), [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function store(Request $request, RentalVisit $visit): RedirectResponse
    {
        $user = $request->user();
        $allowed = $user && (
            $user->canManageOffice()
            || ($user->isFieldStaff() && $visit->isAssignedTo($user))
        );
        abort_unless($allowed, 403, 'You do not have permission to upload photos for this visit.');

        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(RentalVisitPhoto::CATEGORIES))],
            'caption' => ['nullable', 'string', 'max:255'],
            'photos' => ['required', 'array', 'min:1', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->service->storePhotos(
            $visit,
            $request->file('photos', []),
            $validated['category'],
            $user,
            $validated['caption'] ?? null
        );

        return back()->with('status', 'Photo(s) uploaded successfully.');
    }

    public function destroy(Request $request, RentalVisitPhoto $photo): RedirectResponse
    {
        $user = $request->user();
        $visit = $photo->visit;

        $allowed = $user && (
            $user->canManageOffice()
            || (
                $user->isFieldStaff()
                && (int) $photo->uploaded_by === (int) $user->id
                && $visit?->status !== RentalVisit::STATUS_CANCELLED
            )
        );
        abort_unless($allowed, 403, 'You do not have permission to delete this photo.');

        $this->service->deletePhoto($photo, $user);

        return back()->with('status', 'Photo deleted.');
    }
}
