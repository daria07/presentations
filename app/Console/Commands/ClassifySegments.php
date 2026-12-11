<?php

namespace App\Console\Commands;

use App\Models\Presentation;
use App\Models\User;
use App\Services\Claude\ClaudeException;
use App\Services\Claude\SegmentClassifier;
use App\Support\Segments;
use Illuminate\Console\Command;

/**
 * Разметка по сегментам для метрик:
 *   php artisan segments:classify            неразмеченные презентации
 *   php artisan segments:classify --again    все заново
 *   php artisan segments:classify --users    только пересчитать людей
 *
 * Презентацию размечает ИИ по теме и ответам на уточнения, человека —
 * самый частый сегмент его презентаций.
 */
class ClassifySegments extends Command
{
    protected $signature = 'segments:classify
                            {--again : Разметить заново и уже размеченные}
                            {--users : Не звать ИИ, только пересчитать сегменты людей}
                            {--batch=40 : Презентаций в одной просьбе к ИИ}';

    protected $description = 'Размечает презентации и пользователей: школьник, студент, учитель, другое';

    public function handle(): int
    {
        if (! $this->option('users')) {
            $this->presentations();
        }

        $this->users();

        return self::SUCCESS;
    }

    private function presentations(): void
    {
        $query = Presentation::query()
            ->whereNotNull('topic')
            ->when(! $this->option('again'), fn ($q) => $q->whereNull('segment'));

        $total = $query->count();
        $batch = max(5, min(80, (int) $this->option('batch')));

        if ($total === 0) {
            $this->info('Размечать нечего.');

            return;
        }

        $this->info("Презентаций к разметке: {$total}");
        $bar = $this->output->createProgressBar($total);
        $classifier = SegmentClassifier::make();
        $cost = 0;
        $failed = 0;

        $query->select(['id', 'topic', 'clarifications'])->chunkById($batch, function ($chunk) use ($classifier, $bar, &$cost, &$failed) {
            try {
                $result = $classifier->classify($chunk);
            } catch (ClaudeException $e) {
                $failed += $chunk->count();
                $this->newLine();
                $this->warn('Пачка не размечена: '.$e->getMessage());
                $bar->advance($chunk->count());

                return;
            }

            $cost += $result['cost'];

            foreach ($result['segments'] as $id => $segment) {
                Presentation::query()->whereKey($id)->update(['segment' => $segment]);
            }

            $failed += $chunk->count() - count($result['segments']);
            $bar->advance($chunk->count());
        });

        $bar->finish();
        $this->newLine(2);
        $this->info(sprintf('Готово. Стоимость ≈ $%.2f%s', $cost / 10000, $failed ? ", без разметки осталось: {$failed} — запустите ещё раз" : ''));
    }

    private function users(): void
    {
        $segments = Presentation::query()
            ->whereNotNull('segment')
            ->get(['user_id', 'segment'])
            ->groupBy('user_id');

        foreach ($segments as $userId => $rows) {
            User::query()->whereKey($userId)->update([
                'segment' => Segments::forUser($rows->pluck('segment')->all()),
            ]);
        }

        $this->table(
            ['Сегмент', 'Людей'],
            User::query()->real()->whereNotNull('segment')->toBase()
                ->selectRaw('segment, count(*) as n')->groupBy('segment')->get()
                ->map(fn (object $r): array => [Segments::label(is_string($r->segment ?? null) ? $r->segment : null), (int) ($r->n ?? 0)])
                ->all(),
        );
    }
}
