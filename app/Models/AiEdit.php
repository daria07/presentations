<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Правка презентации через ИИ: просьба → предложенная структура.
 * Ничего не сохраняет сама: результат человек видит в редакторе
 * и применяет или отменяет.
 *
 * @property int $id
 * @property int $presentation_id
 * @property int|null $user_id
 * @property string $instruction
 * @property int|null $slide_index
 * @property array<string, mixed> $source
 * @property string $status pending | done | failed
 * @property array<string, mixed>|null $result
 * @property string|null $error
 * @property string|null $reply что ИИ сделал — для чата
 * @property int|null $version_id версия «до правки»: её возвращает чат
 * @property Carbon|null $hidden_at чат очищен
 * @property Carbon|null $created_at
 */
#[Fillable(['presentation_id', 'user_id', 'instruction', 'slide_index', 'source', 'status', 'result', 'error', 'reply', 'version_id', 'hidden_at'])]
class AiEdit extends Model
{
    public const PENDING = 'pending';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected function casts(): array
    {
        return [
            'source' => 'array',
            'result' => 'array',
            'hidden_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Presentation, $this> */
    public function presentation(): BelongsTo
    {
        return $this->belongsTo(Presentation::class);
    }
}
