<?php

namespace App\Models;

use App\Enums\PresentationStatus;
use App\Services\Deck\DeckRenderer;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property string|null $paid_with
 * @property int $id
 * @property int $user_id
 * @property string|null $title
 * @property string $topic
 * @property string|null $source_text
 * @property int $slide_count
 * @property string|null $segment
 * @property array|null $clarifications
 * @property array<string, mixed>|null $brief
 * @property array|null $outline
 * @property PresentationStatus $status
 * @property string|null $file_path
 * @property string|null $file_format
 * @property string|null $theme
 * @property string $share_token
 * @property string|null $error_message
 * @property list<array{id: int, url: string, title: string, domain: string, text: string, kind?: string}>|null $sources
 * @property array{pending?: bool, path?: string, failed?: bool}|null $cover_image
 * @property int|null $rating
 * @property string|null $review
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $generated_at
 * @property Carbon|null $unlocked_at
 * @property Carbon|null $generation_started_at
 * @property Carbon|null $generation_finished_at
 * @property string|null $template
 * @property int $edits_count
 * @property Carbon|null $edited_at
 */
#[Fillable([
    'user_id', 'title', 'topic', 'source_text', 'slide_count',
    'clarifications', 'brief', 'sources', 'cover_image', 'outline', 'status',
    'file_path', 'file_format', 'theme', 'palette', 'template', 'generated_at', 'generation_started_at', 'generation_finished_at', 'unlocked_at', 'paid_with', 'error_message',
    'rating', 'review', 'reviewed_at',
])]
class Presentation extends Model
{
    protected function casts(): array
    {
        return [
            'clarifications' => 'array',
            'brief' => 'array',
            'sources' => 'array',
            'cover_image' => 'array',
            'outline' => 'array',
            'status' => PresentationStatus::class,
            'generated_at' => 'datetime',
            'unlocked_at' => 'datetime',
            'generation_started_at' => 'datetime',
            'generation_finished_at' => 'datetime',
            'edited_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Presentation $presentation) {
            $presentation->share_token ??= Str::lower(Str::random(12));
        });

        // Удаление записи забирает с собой файл — где бы удаление
        // ни случилось: в контроллере, в консоли или каскадом.
        static::deleting(function (Presentation $presentation) {
            $presentation->deleteFile();
        });
    }

    /** Есть ли хоть одна заполненная заметка докладчика */
    public function hasSpeakerNotes(): bool
    {
        foreach ($this->outline['slides'] ?? [] as $slide) {
            if (trim((string) ($slide['notes'] ?? '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * Удаляет картинки, на которые больше не ссылается ни один слайд:
     * человек убрал их в редакторе. Без этого файлы копились бы на
     * диске до удаления всей презентации.
     */
    public function pruneImages(): void
    {
        $disk = Storage::disk(config('deck.disk'));
        $used = [];

        // Картинки из прежних версий тоже нужны: откат к версии вернёт
        // и их, а удалённый файл уже не вернуть
        $outlines = [
            $this->outline,
            ...$this->versions()->pluck('outline')->all(),
        ];

        foreach ($outlines as $outline) {
            foreach (is_array($outline) ? ($outline['slides'] ?? []) : [] as $slide) {
                if (is_array($slide) && is_array($slide['image'] ?? null) && filled($slide['image']['path'] ?? null)) {
                    $used[] = $slide['image']['path'];
                }
            }
        }

        foreach ($disk->files(DeckRenderer::imageDir($this)) as $file) {
            if (! in_array($file, $used, true)) {
                $disk->delete($file);
            }
        }
    }

    /** Убирает готовый PDF с диска, если он там есть */
    public function deleteFile(): void
    {
        $disk = Storage::disk(config('deck.disk'));

        // Картинки слайдов лежат отдельной папкой — уходят вместе с файлом
        $disk->deleteDirectory(DeckRenderer::imageDir($this));

        if (blank($this->file_path)) {
            return;
        }

        $disk->delete($this->file_path);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function apiCalls(): HasMany
    {
        return $this->hasMany(ApiCall::class);
    }

    /** @return HasMany<PresentationVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PresentationVersion::class);
    }

    /**
     * История для «Отменить» и списка версий: всё, кроме шагов «Вернуть».
     *
     * @return HasMany<PresentationVersion, $this>
     */
    public function history(): HasMany
    {
        return $this->versions()->where('reason', 'not like', 'redo%');
    }

    /**
     * Отменённые шаги для «Вернуть»: последний отменённый — сверху.
     *
     * @return HasMany<PresentationVersion, $this>
     */
    public function redos(): HasMany
    {
        return $this->versions()->where('reason', 'like', 'redo%');
    }

    /** @return HasMany<AiEdit, $this> */
    public function aiEdits(): HasMany
    {
        return $this->hasMany(AiEdit::class);
    }

    /**
     * Сохраняет текущую структуру в историю перед тем, как её поменять.
     * Хранится KEEP последних версий; старые уходят.
     *
     * Новая правка обнуляет «Вернуть», как в любом редакторе: отменённые
     * шаги вели к другой версии, и вернуть их поверх новой уже нельзя.
     * Сам «Вернуть» кладёт шаг в историю, не обнуляя остальные ($keepRedo).
     */
    public function rememberVersion(string $reason, bool $keepRedo = false): ?PresentationVersion
    {
        if (blank($this->outline['slides'] ?? null)) {
            return null;
        }

        $version = $this->versions()->create([
            'outline' => $this->outline,
            'theme' => $this->theme,
            'palette' => $this->palette,
            'reason' => $reason,
        ]);

        if (! $keepRedo) {
            $this->redos()->delete();
        }

        $old = $this->history()->orderByDesc('id')->skip(PresentationVersion::KEEP)->take(1000)->pluck('id');

        if ($old->isNotEmpty()) {
            PresentationVersion::query()->whereIn('id', $old)->delete();
        }

        return $version;
    }

    /** Публичная ссылка вида /p/a7f3k9x2 */
    public function shareUrl(): string
    {
        // По ссылке открывается страница показа (PublicPresentationController):
        // слайды во всё окно, листание кликером, «На весь экран».
        // Старые ссылки с #view=Fit тоже ведут сюда — хвост сервер не видит
        return url('/p/'.$this->share_token);
    }

    /**
     * Бесплатная версия: сделана по пробной генерации и не открыта.
     * Видна только на сайте — с водяным знаком, без скачивания.
     */
    /**
     * Какая это версия — для админки:
     * trial — пробная, unlocked — пробная, открытая потом за генерацию,
     * paid — сделана за купленную генерацию, null — ещё не оплачена.
     */
    public function access(): ?string
    {
        return match ($this->paid_with) {
            'credit', 'plan' => 'paid',
            'unlocked' => 'unlocked',
            'trial' => 'trial',
            default => null,
        };
    }

    /**
     * Сколько секунд шла генерация: от ответов на вопросы до готового
     * PDF. null — ещё идёт, упала или время не известно.
     */
    public function generationSeconds(): ?int
    {
        if ($this->generation_started_at === null || $this->generation_finished_at === null) {
            return null;
        }

        $seconds = (int) $this->generation_started_at->diffInSeconds($this->generation_finished_at, true);

        return $seconds > 0 ? $seconds : null;
    }

    public function isLocked(): bool
    {
        return $this->unlocked_at === null;
    }

    /** Собираем по готовому тексту, а не по одной теме */
    public function hasSourceText(): bool
    {
        return filled($this->source_text);
    }

    public function isReady(): bool
    {
        return $this->status === PresentationStatus::Ready && $this->file_path !== null;
    }

    /** Сколько всего потрачено на эту презентацию, в сотых цента */
    public function totalCost(): int
    {
        return (int) $this->apiCalls()->sum('cost');
    }

    public function markFailed(string $message): void
    {
        $this->update([
            'status' => PresentationStatus::Failed,
            'error_message' => $message,
        ]);
    }
}
