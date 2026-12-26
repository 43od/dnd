<?php

namespace App\Services;

class InitiativeService
{
    /**
     * Бросает d20 + модификатор DEX для каждого юнита.
     * Возвращает массив [combatant_id => initiative] и отсортированный порядок.
     */
    public function rollForAll(array $combatants): array
    {
        $result = [];

        foreach ($combatants as $c) {
            // Модификатор DEX берём у монстра из бестиария, если есть
            $dexMod = 0;
            if (!empty($c['dex_score'])) {
                $dexMod = (int)floor(((int)$c['dex_score'] - 10) / 2);
            }

            $roll = random_int(1, 20);
            $total = $roll + $dexMod;

            $result[] = [
                'id'        => (int)$c['id'],
                'name'      => $c['name'],
                'roll'      => $roll,
                'dex_mod'   => $dexMod,
                'total'     => $total,
            ];
        }

        // Сортировка по убыванию инициативы
        usort($result, fn($a, $b) => $b['total'] <=> $a['total']);

        return $result;
    }
}