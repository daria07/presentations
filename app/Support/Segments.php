<?php

namespace App\Support;

/**
 * Сегменты пользователей для метрик: кто делает презентации и кто платит.
 */
final class Segments
{
    public const LABELS = [
        'school' => 'Школьник',
        'student' => 'Студент',
        'teacher' => 'Учитель',
        'other' => 'Другое',
    ];

    /** При равенстве голосов — в таком порядке: учитель виден реже, но он важнее */
    private const PRIORITY = ['teacher', 'student', 'school', 'other'];

    public static function label(?string $segment): string
    {
        return self::LABELS[$segment ?? ''] ?? 'Не размечен';
    }

    /**
     * Сегмент человека по его презентациям: самый частый.
     *
     * @param  array<int, string|null>  $segments
     */
    public static function forUser(array $segments): ?string
    {
        $counts = array_count_values(array_filter($segments, fn ($s) => is_string($s) && isset(self::LABELS[$s])));

        if ($counts === []) {
            return null;
        }

        $best = max($counts);

        foreach (self::PRIORITY as $segment) {
            if (($counts[$segment] ?? 0) === $best) {
                return $segment;
            }
        }

        return null;
    }
}
