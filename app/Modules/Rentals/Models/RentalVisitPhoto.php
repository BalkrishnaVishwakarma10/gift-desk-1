<?php

declare(strict_types=1);

namespace App\Modules\Rentals\Models;

use App\Models\User;
use App\Modules\Rentals\Database\Factories\RentalVisitPhotoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

final class RentalVisitPhoto extends Model
{
    use HasFactory;

    public const CATEGORY_BEFORE = 'before';
    public const CATEGORY_AFTER = 'after';
    public const CATEGORY_ISSUE = 'issue';
    public const CATEGORY_SURVEY = 'survey';

    public const CATEGORIES = [
        self::CATEGORY_BEFORE => 'Before',
        self::CATEGORY_AFTER => 'After',
        self::CATEGORY_ISSUE => 'Issue',
        self::CATEGORY_SURVEY => 'Survey',
    ];

    protected $table = 'rental_visit_photos';

    protected $fillable = [
        'rental_visit_id',
        'uploaded_by',
        'category',
        'file_path',
        'original_name',
        'caption',
    ];

    protected static function newFactory(): RentalVisitPhotoFactory
    {
        return RentalVisitPhotoFactory::new();
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(RentalVisit::class, 'rental_visit_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        return route('rentals.photos.view', $this);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
