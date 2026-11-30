<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CalendarDayFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $day
 * @property CarbonImmutable $available_at
 * @property string $challenge_type
 * @property array|null $challenge_data
 * @property string|null $gift_title
 * @property string|null $gift_message
 * @property string|null $gift_image_path
 * @property string|null $gift_link_url
 * @property string|null $gift_link_label
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'day',
    'available_at',
    'challenge_type',
    'challenge_data',
    'gift_title',
    'gift_message',
    'gift_image_path',
    'gift_link_url',
    'gift_link_label',
])]
class CalendarDay extends Model
{
    /** @use HasFactory<CalendarDayFactory> */
    use HasFactory;

    public const string CHALLENGE_RIDDLE = 'riddle';

    public const string CHALLENGE_QCM = 'qcm';

    public const string CHALLENGE_GAME = 'game';

    protected function casts(): array
    {
        return [
            'day' => 'integer',
            'available_at' => 'date',
            'challenge_data' => 'array',
        ];
    }

    /**
     * The users who solved this day's challenge.
     *
     * @return BelongsToMany<User, $this>
     */
    public function solvers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'calendar_day_user')
            ->withPivot('solved_at');
    }

    /**
     * Public URL of the gift image.
     *
     * External image URLs are stored verbatim; stored files are exposed with a
     * root-relative path so the image resolves on whatever host serves the app.
     */
    public function giftImageUrl(): ?string
    {
        $path = $this->gift_image_path;

        if ($path === null) {
            return null;
        }

        if (preg_match('#^(https?:)?//#i', $path) === 1) {
            return $path;
        }

        return (string) parse_url(Storage::disk('public')->url($path), PHP_URL_PATH);
    }

    public function isAvailableOn(CarbonImmutable $date, ?User $user = null): bool
    {
        // Admins open every door regardless of its date, so they can test
        // the whole flow before December.
        if ($user?->isAdmin()) {
            return true;
        }

        return $date->startOfDay()->greaterThanOrEqualTo($this->available_at);
    }
}
