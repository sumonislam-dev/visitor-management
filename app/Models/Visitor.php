<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Visitor extends Model
{
    use HasFactory;

    /** Placeholder shown when a visitor has no photo. */
    public const PLACEHOLDER_IMAGE = 'images/no-image.png';

    protected $fillable = [
        "employee_id",
        "department_id",
        "visitor_card_id",
        "name",
        "visitor_type",
        "organization",
        "phone",
        "email",
        "reason",
        "address",
        "remarks",
        "image",
        "in_time",
    ];

    public function employee(){
        return $this->belongsTo(Employee::class);
    }

    public function guests(){
        return $this->hasMany(VisitorGuest::class);
    }

    /**
     * Visitors who are still on site. The `checkout` flag is the single source of truth;
     * `out_time` is only the timestamp, set together with it in VisitorController@checkout.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('checkout', false);
    }

    /**
     * Who is currently holding this card: 'visitor', 'guest', or null if it is free.
     * Used by the kiosk live check, both registration forms and the save-time re-check,
     * so they can never disagree.
     */
    public static function cardHolder(?string $cardId): ?string
    {
        $cardId = trim((string) $cardId);
        if ($cardId === '') {
            return null;
        }

        if (static::active()->where('visitor_card_id', $cardId)->exists()) {
            return 'visitor';
        }

        if (VisitorGuest::active()->where('visitor_card_id', $cardId)->exists()) {
            return 'guest';
        }

        return null;
    }

    /**
     * Public URL of the visitor photo, or the placeholder when there is none.
     */
    public function getPhotoUrlAttribute(): string
    {
        if (empty($this->image) || $this->image === 'no-image.png') {
            return asset(self::PLACEHOLDER_IMAGE);
        }

        return asset($this->image);
    }
}
