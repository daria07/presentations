<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Прежняя версия структуры презентации — для отката.
 *
 * @property int $id
 * @property int $presentation_id
 * @property array<string, mixed> $outline
 * @property string|null $theme
 * @property string|null $palette
 * @property string $reason
 * @property Carbon|null $created_at
 */
#[Fillable(['presentation_id', 'outline', 'theme', 'palette', 'reason'])]
class PresentationVersion extends Model
{
    /** Сколько версий храним на презентацию */
    public const KEEP = 30;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['outline' => 'array'];
    }

    /** @return BelongsTo<Presentation, $this> */
    public function presentation(): BelongsTo
    {
        return $this->belongsTo(Presentation::class);
    }

    /** Подпись для списка: что это была за правка */
    public function reasonLabel(): string
    {
        return match ($this->reason) {
            'ai' => 'До правки ИИ',
            'template' => 'До смены шаблона',
            'restore' => 'До отката',
            default => 'До сохранения',
        };
    }
}
