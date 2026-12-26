<?php

namespace App\Services;

class DiceService
{
    public const VALID_SIDES = [4, 6, 8, 10, 12, 20, 100];

    /**
     * Бросает $count кубов с $sides гранями и прибавляет $modifier.
     * Возвращает массив с отдельными значениями и итогом.
     */
    public function roll(int $count, int $sides, int $modifier = 0): array
    {
        if ($count < 1 || $count > 100) {
            throw new \InvalidArgumentException('Количество кубов должно быть от 1 до 100');
        }
        if (!in_array($sides, self::VALID_SIDES, true)) {
            throw new \InvalidArgumentException('Недопустимый тип куба');
        }
        if ($modifier < -100 || $modifier > 100) {
            throw new \InvalidArgumentException('Модификатор должен быть от -100 до 100');
        }

        $rolls = [];
        for ($i = 0; $i < $count; $i++) {
            $rolls[] = random_int(1, $sides);
        }

        $sum = array_sum($rolls);
        $total = $sum + $modifier;

        return [
            'rolls'    => $rolls,
            'sum'      => $sum,
            'modifier' => $modifier,
            'total'    => $total,
            'formula'  => "{$count}d{$sides}" . ($modifier >= 0 ? "+{$modifier}" : $modifier),
        ];
    }
}