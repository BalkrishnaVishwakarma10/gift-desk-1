<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Services;

use App\Models\User;
use App\Modules\Rentals\Models\RentalSite;
use App\Modules\Rentals\Models\RentalVisit;
use App\Modules\Rentals\Models\RentalVisitPhoto;
use App\Services\Logging\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class RentalVisitService
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function createSite(array $data, User $actor, ?UploadedFile $contractDoc = null): RentalSite
    {
        return DB::transaction(function () use ($data, $actor, $contractDoc): RentalSite {
            $normalized = $this->normalizeSitePayload($data);

            $site = RentalSite::query()->create([
                ...$normalized,
                'site_code' => RentalSite::generateSiteCode(),
                'created_by' => $actor->id,
            ]);

            if ($contractDoc instanceof UploadedFile) {
                $this->storeContractDocument($site, $contractDoc);
            }

            $this->activityLogger->record(
                module: 'rental_sites',
                action: 'create',
                newValue: ['id' => $site->id, 'site_code' => $site->site_code, 'company_name' => $site->company_name],
                metadata: ['user_id' => $actor->id, 'record_name' => $site->site_code.' - '.$site->company_name],
            );

            return $site;
        });
    }

    public function updateSite(RentalSite $site, array $data, User $actor, ?UploadedFile $contractDoc = null): RentalSite
    {
        return DB::transaction(function () use ($site, $data, $actor, $contractDoc): RentalSite {
            $previous = $site->only(['company_name', 'site_name', 'status', 'site_mode', 'total_plants', 'total_pots', 'monthly_rent', 'visit_frequency', 'visit_interval_days', 'assigned_staff_id']);

            $normalized = $this->normalizeSitePayload($data, $site);
            $site->fill($normalized)->save();

            if ($contractDoc instanceof UploadedFile) {
                $this->storeContractDocument($site, $contractDoc);
            }

            $this->activityLogger->record(
                module: 'rental_sites',
                action: 'update',
                previousValue: $previous,
                newValue: $site->only(array_keys($previous)),
                metadata: ['id' => $site->id, 'user_id' => $actor->id, 'record_name' => $site->site_code.' - '.$site->company_name],
            );

            return $site;
        });
    }

    private function normalizeSitePayload(array $data, ?RentalSite $existing = null): array
    {
        unset($data['contract_doc']);

        if (array_key_exists('visit_frequency', $data)) {
            $data['visit_interval_days'] = $data['visit_frequency'] === RentalSite::FREQ_CUSTOM
                ? ((int) ($data['visit_interval_days'] ?? 0) ?: null)
                : null;
        }

        if (array_key_exists('assigned_staff_ids', $data)) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) $data['assigned_staff_ids']))));
            $data['assigned_staff_ids'] = ! empty($ids) ? $ids : null;
            $data['assigned_staff_id'] = $ids[0] ?? null;
        }

        if (array_key_exists('plant_items', $data)) {
            $plants = collect((array) $data['plant_items'])
                ->map(fn ($item): array => [
                    'name' => trim((string) ($item['name'] ?? '')),
                    'qty' => max(0, (int) ($item['qty'] ?? 0)),
                ])
                ->filter(fn (array $item): bool => $item['name'] !== '')
                ->values()
                ->all();

            $data['plant_items'] = ! empty($plants) ? $plants : null;
            $data['total_plants'] = array_sum(array_column($plants, 'qty'));
            $data['plant_details'] = ! empty($plants)
                ? implode(', ', array_map(fn (array $p): string => ($p['qty'] > 0 ? $p['qty'].' ' : '').$p['name'], $plants))
                : null;
        }

        if (array_key_exists('pot_items', $data)) {
            $pots = collect((array) $data['pot_items'])
                ->map(fn ($item): array => [
                    'name' => trim((string) ($item['name'] ?? '')),
                    'size' => trim((string) ($item['size'] ?? '')),
                    'qty' => max(0, (int) ($item['qty'] ?? 0)),
                ])
                ->filter(fn (array $item): bool => $item['name'] !== '' || $item['size'] !== '')
                ->values()
                ->all();

            $data['pot_items'] = ! empty($pots) ? $pots : null;
            $data['total_pots'] = array_sum(array_column($pots, 'qty'));
            $data['pot_details'] = ! empty($pots)
                ? implode(', ', array_map(fn (array $p): string => trim(($p['qty'] > 0 ? $p['qty'].' ' : '').$p['name'].($p['size'] !== '' ? ' ('.$p['size'].')' : '')), $pots))
                : null;
        }

        if (isset($data['gst_number']) && is_string($data['gst_number'])) {
            $data['gst_number'] = strtoupper(trim($data['gst_number'])) ?: null;
        }

        return $data;
    }

    private function storeContractDocument(RentalSite $site, UploadedFile $file): void
    {
        if ($site->contract_doc_path && Storage::disk('public')->exists($site->contract_doc_path)) {
            Storage::disk('public')->delete($site->contract_doc_path);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $filename = Str::uuid()->toString().'.'.$ext;
        $path = $file->storeAs('rental-contracts/'.$site->id, $filename, 'public');

        if ($path !== false) {
            $site->forceFill([
                'contract_doc_path' => $path,
                'contract_doc_name' => $file->getClientOriginalName(),
            ])->save();
        }
    }

    public function deleteSite(RentalSite $site, User $actor): void
    {
        DB::transaction(function () use ($site, $actor): void {
            $name = $site->site_code.' - '.$site->company_name;
            $id = $site->id;
            $site->delete();

            $this->activityLogger->record(
                module: 'rental_sites',
                action: 'delete',
                previousValue: ['id' => $id, 'site_code' => $site->site_code, 'company_name' => $site->company_name],
                metadata: ['user_id' => $actor->id, 'record_name' => $name],
            );
        });
    }

    public function scheduleVisit(RentalSite $site, array $data, User $actor): RentalVisit
    {
        return DB::transaction(function () use ($site, $data, $actor): RentalVisit {
            $visit = RentalVisit::query()->create([
                'rental_site_id' => $site->id,
                'assigned_staff_id' => $data['assigned_staff_id'] ?? $site->assigned_staff_id,
                'visit_type' => $data['visit_type'],
                'status' => RentalVisit::STATUS_SCHEDULED,
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_time_slot' => $data['scheduled_time_slot'] ?? null,
                'visit_notes' => $data['visit_notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->syncSiteNextVisitDate($site);

            $this->activityLogger->record(
                module: 'rental_visits',
                action: 'create',
                newValue: ['id' => $visit->id, 'site_code' => $site->site_code, 'visit_type' => $visit->visit_type, 'scheduled_date' => $visit->scheduled_date?->toDateString()],
                metadata: ['user_id' => $actor->id, 'record_name' => $site->site_code.' ('.$visit->type_label.')'],
            );

            return $visit;
        });
    }

    /**
     * Generate a series of scheduled visits between start_date and end_date (inclusive).
     * Skips dates that already have a non-cancelled visit of the same type for this site.
     */
    public function generateVisitSeries(RentalSite $site, array $data, User $actor): int
    {
        return DB::transaction(function () use ($site, $data, $actor): int {
            $start = Carbon::parse($data['start_date'])->startOfDay();
            $end = Carbon::parse($data['end_date'])->startOfDay();
            $intervalDays = max(1, (int) $data['interval_days']);
            $visitType = (string) ($data['visit_type'] ?? RentalVisit::TYPE_MAINTENANCE);
            $staffId = isset($data['assigned_staff_id']) && $data['assigned_staff_id'] !== ''
                ? (int) $data['assigned_staff_id']
                : $site->assigned_staff_id;
            $timeSlot = $data['scheduled_time_slot'] ?? null;

            $existingDates = RentalVisit::query()
                ->where('rental_site_id', $site->id)
                ->where('visit_type', $visitType)
                ->whereNotIn('status', [RentalVisit::STATUS_CANCELLED])
                ->whereDate('scheduled_date', '>=', $start->toDateString())
                ->whereDate('scheduled_date', '<=', $end->toDateString())
                ->pluck('scheduled_date')
                ->map(fn ($d): string => Carbon::parse($d)->toDateString())
                ->all();

            $existingLookup = array_flip($existingDates);
            $created = 0;
            $cursor = $start->copy();

            // Safety cap of 366 visits per generation call
            while ($cursor->lte($end) && $created < 366) {
                $dateStr = $cursor->toDateString();

                if (! isset($existingLookup[$dateStr])) {
                    RentalVisit::query()->create([
                        'rental_site_id' => $site->id,
                        'assigned_staff_id' => $staffId,
                        'visit_type' => $visitType,
                        'status' => RentalVisit::STATUS_SCHEDULED,
                        'scheduled_date' => $dateStr,
                        'scheduled_time_slot' => $timeSlot,
                        'created_by' => $actor->id,
                    ]);
                    $created++;
                }

                $cursor->addDays($intervalDays);
            }

            if ($created > 0) {
                $this->syncSiteNextVisitDate($site);

                $this->activityLogger->record(
                    module: 'rental_visits',
                    action: 'generate_series',
                    newValue: [
                        'site_id' => $site->id,
                        'site_code' => $site->site_code,
                        'visit_type' => $visitType,
                        'interval_days' => $intervalDays,
                        'start_date' => $start->toDateString(),
                        'end_date' => $end->toDateString(),
                        'created_count' => $created,
                    ],
                    metadata: [
                        'user_id' => $actor->id,
                        'record_name' => $site->site_code." · Generated {$created} visits",
                    ],
                );
            }

            return $created;
        });
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     * @param  array<string, array<int, UploadedFile>>  $categorizedPhotos
     */
    public function completeVisit(
        RentalVisit $visit,
        array $data,
        array $photos,
        User $actor,
        array $categorizedPhotos = []
    ): RentalVisit {
        return DB::transaction(function () use ($visit, $data, $photos, $actor, $categorizedPhotos): RentalVisit {
            $site = $visit->site()->lockForUpdate()->firstOrFail();

            $checklist = [];
            if ($visit->visit_type === RentalVisit::TYPE_MAINTENANCE) {
                $submittedChecklist = $data['checklist'] ?? [];
                foreach (array_keys(RentalVisit::DEFAULT_CHECKLIST) as $key) {
                    $checklist[$key] = (bool) ($submittedChecklist[$key] ?? false);
                }
            }

            $surveyDetails = null;
            if ($visit->visit_type === RentalVisit::TYPE_SURVEY) {
                $rawSurvey = $data['survey_details'] ?? [];
                $surveyDetails = [
                    'estimated_plants' => isset($rawSurvey['estimated_plants']) && $rawSurvey['estimated_plants'] !== ''
                        ? (int) $rawSurvey['estimated_plants']
                        : null,
                    'lighting_condition' => $rawSurvey['lighting_condition'] ?? null,
                    'ac_exposure' => $rawSurvey['ac_exposure'] ?? null,
                    'water_source_available' => (bool) ($rawSurvey['water_source_available'] ?? false),
                    'preferred_install_date' => $rawSurvey['preferred_install_date'] ?? null,
                ];
            }

            $plantsAdded = (int) ($data['plants_added'] ?? 0);
            $plantsRemoved = (int) ($data['plants_removed'] ?? 0);
            $plantsReplaced = (int) ($data['plants_replaced'] ?? 0);

            $completedAt = now();
            $checkInAt = $visit->check_in_at;
            $checkOutAt = $visit->check_out_at;
            $durationMinutes = $visit->duration_minutes;

            $baseDate = $completedAt->toDateString();
            if (! empty($data['check_in_time'])) {
                $checkInAt = Carbon::parse($baseDate.' '.$data['check_in_time']);
            }
            if (! empty($data['check_out_time'])) {
                $checkOutAt = Carbon::parse($baseDate.' '.$data['check_out_time']);
                if ($checkInAt && $checkOutAt->lt($checkInAt)) {
                    $checkOutAt->addDay();
                }
            }
            if ($checkInAt && $checkOutAt) {
                $durationMinutes = (int) max(0, $checkInAt->diffInMinutes($checkOutAt));
            } elseif (isset($data['duration_minutes']) && $data['duration_minutes'] !== '') {
                $durationMinutes = (int) $data['duration_minutes'];
            }

            $autoScheduleNext = (bool) ($data['auto_schedule_next'] ?? false);
            $nextVisitDateInput = ! empty($data['next_visit_date'])
                ? Carbon::parse($data['next_visit_date'])->startOfDay()
                : null;

            $nextVisit = null;
            if ($visit->visit_type === RentalVisit::TYPE_MAINTENANCE && $autoScheduleNext) {
                $nextDate = $nextVisitDateInput ?? $site->calculateNextVisitDate($completedAt);

                if ($nextDate !== null && ! $visit->next_visit_id) {
                    $nextVisit = RentalVisit::query()->create([
                        'rental_site_id' => $site->id,
                        'assigned_staff_id' => $visit->assigned_staff_id ?? $site->assigned_staff_id,
                        'visit_type' => RentalVisit::TYPE_MAINTENANCE,
                        'status' => RentalVisit::STATUS_SCHEDULED,
                        'scheduled_date' => $nextDate->toDateString(),
                        'scheduled_time_slot' => $visit->scheduled_time_slot,
                        'created_by' => $actor->id,
                    ]);
                }
            }

            $visit->fill([
                'status' => RentalVisit::STATUS_COMPLETED,
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'duration_minutes' => $durationMinutes,
                'completed_at' => $completedAt,
                'completed_by' => $actor->id,
                'checklist' => $visit->visit_type === RentalVisit::TYPE_MAINTENANCE ? $checklist : null,
                'plants_checked' => isset($data['plants_checked']) && $data['plants_checked'] !== ''
                    ? (int) $data['plants_checked']
                    : null,
                'plants_healthy' => isset($data['plants_healthy']) && $data['plants_healthy'] !== ''
                    ? (int) $data['plants_healthy']
                    : null,
                'plants_replaced' => $plantsReplaced,
                'plants_added' => $plantsAdded,
                'plants_removed' => $plantsRemoved,
                'replacement_notes' => $data['replacement_notes'] ?? null,
                'visit_notes' => $data['visit_notes'] ?? null,
                'survey_details' => $surveyDetails,
                'client_feedback' => $data['client_feedback'] ?? null,
                'next_visit_date' => $nextVisit?->scheduled_date ?? $nextVisitDateInput,
                'next_visit_id' => $nextVisit?->id ?? $visit->next_visit_id,
            ])->save();

            if ($plantsAdded > 0 || $plantsRemoved > 0) {
                $site->total_plants = max(0, $site->total_plants + $plantsAdded - $plantsRemoved);
                $site->save();
            }

            $this->syncSiteNextVisitDate($site);

            if (! empty($photos)) {
                $category = (string) ($data['photo_category'] ?? ($visit->visit_type === RentalVisit::TYPE_SURVEY
                    ? RentalVisitPhoto::CATEGORY_SURVEY
                    : RentalVisitPhoto::CATEGORY_AFTER));
                $caption = $data['photo_caption'] ?? null;
                $this->storePhotos($visit, $photos, $category, $actor, $caption);
            }

            foreach ($categorizedPhotos as $categoryKey => $files) {
                if (is_array($files) && ! empty($files) && array_key_exists($categoryKey, RentalVisitPhoto::CATEGORIES)) {
                    $this->storePhotos($visit, $files, $categoryKey, $actor);
                }
            }

            $this->activityLogger->record(
                module: 'rental_visits',
                action: 'complete',
                newValue: [
                    'id' => $visit->id,
                    'status' => $visit->status,
                    'plants_replaced' => $plantsReplaced,
                    'plants_added' => $plantsAdded,
                    'plants_removed' => $plantsRemoved,
                    'next_visit_id' => $visit->next_visit_id,
                ],
                metadata: ['user_id' => $actor->id, 'record_name' => $site->site_code.' Visit #'.$visit->id],
            );

            return $visit->fresh(['site', 'photos', 'nextVisit']);
        });
    }

    public function assignStaff(RentalVisit $visit, ?int $staffId, User $actor): RentalVisit
    {
        $previous = ['assigned_staff_id' => $visit->assigned_staff_id];
        $visit->update(['assigned_staff_id' => $staffId]);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'assign_staff',
            previousValue: $previous,
            newValue: ['id' => $visit->id, 'assigned_staff_id' => $staffId],
            metadata: ['user_id' => $actor->id, 'record_name' => $visit->site->site_code.' Visit #'.$visit->id],
        );

        return $visit->fresh(['site', 'assignedStaff']);
    }

    public function assignReplacementStaff(RentalVisit $visit, ?int $replacementStaffId, ?string $note, User $actor): RentalVisit
    {
        $previous = [
            'replacement_staff_id' => $visit->replacement_staff_id,
            'replacement_staff_note' => $visit->replacement_staff_note,
        ];

        $visit->update([
            'replacement_staff_id' => $replacementStaffId,
            'replacement_staff_note' => $replacementStaffId ? $note : null,
        ]);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'assign_replacement_staff',
            previousValue: $previous,
            newValue: [
                'id' => $visit->id,
                'assigned_staff_id' => $visit->assigned_staff_id,
                'replacement_staff_id' => $replacementStaffId,
            ],
            metadata: [
                'user_id' => $actor->id,
                'record_name' => $visit->site->site_code.' Visit #'.$visit->id,
            ],
        );

        return $visit->fresh(['site', 'assignedStaff', 'replacementStaff']);
    }

    public function markDone(RentalVisit $visit, User $actor): RentalVisit
    {
        $visit->update([
            'status' => RentalVisit::STATUS_COMPLETED,
            'completed_at' => $visit->completed_at ?? now(),
            'completed_by' => $visit->completed_by ?? $actor->id,
        ]);

        $this->syncSiteNextVisitDate($visit->site);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'mark_done',
            newValue: ['id' => $visit->id, 'status' => $visit->status],
            metadata: ['user_id' => $actor->id, 'record_name' => $visit->site->site_code.' Visit #'.$visit->id],
        );

        return $visit->fresh(['site', 'completedBy']);
    }

    public function markMissed(RentalVisit $visit, User $actor): RentalVisit
    {
        $visit->update(['status' => RentalVisit::STATUS_MISSED]);
        $this->syncSiteNextVisitDate($visit->site);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'mark_missed',
            newValue: ['id' => $visit->id, 'status' => $visit->status],
            metadata: ['user_id' => $actor->id, 'record_name' => $visit->site->site_code.' Visit #'.$visit->id],
        );

        return $visit;
    }

    public function cancelVisit(RentalVisit $visit, User $actor): RentalVisit
    {
        $visit->update(['status' => RentalVisit::STATUS_CANCELLED]);
        $this->syncSiteNextVisitDate($visit->site);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'cancel',
            newValue: ['id' => $visit->id, 'status' => $visit->status],
            metadata: ['user_id' => $actor->id, 'record_name' => $visit->site->site_code.' Visit #'.$visit->id],
        );

        return $visit;
    }

    public function deleteVisit(RentalVisit $visit, User $actor): void
    {
        $site = $visit->site;
        $id = $visit->id;
        $visit->delete();
        $this->syncSiteNextVisitDate($site);

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'delete',
            previousValue: ['id' => $id, 'site_code' => $site->site_code],
            metadata: ['user_id' => $actor->id, 'record_name' => $site->site_code.' Visit #'.$id],
        );
    }

    /**
     * @param  array<int, UploadedFile>  $photos
     */
    public function storePhotos(
        RentalVisit $visit,
        array $photos,
        string $category,
        User $actor,
        ?string $caption = null
    ): void {
        foreach ($photos as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $filename = Str::uuid()->toString().'.'.$ext;
            $path = $file->storeAs('rental-visits/'.$visit->id, $filename, 'public');

            if ($path === false) {
                continue;
            }

            RentalVisitPhoto::query()->create([
                'rental_visit_id' => $visit->id,
                'uploaded_by' => $actor->id,
                'category' => $category,
                'file_path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'caption' => $caption,
            ]);
        }
    }

    public function deletePhoto(RentalVisitPhoto $photo, User $actor): void
    {
        $path = $photo->file_path;
        $visitId = $photo->rental_visit_id;
        $photoId = $photo->id;

        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        $photo->delete();

        $this->activityLogger->record(
            module: 'rental_visits',
            action: 'delete_photo',
            previousValue: ['photo_id' => $photoId, 'visit_id' => $visitId],
            metadata: ['user_id' => $actor->id, 'record_name' => 'Visit #'.$visitId.' Photo #'.$photoId],
        );
    }

    public function syncSiteNextVisitDate(RentalSite $site): void
    {
        $nextDate = RentalVisit::query()
            ->where('rental_site_id', $site->id)
            ->whereIn('status', [RentalVisit::STATUS_SCHEDULED, RentalVisit::STATUS_IN_PROGRESS])
            ->orderBy('scheduled_date')
            ->value('scheduled_date');

        $site->forceFill(['next_visit_date' => $nextDate])->save();
    }
}
