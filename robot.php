<?php
declare(strict_types=1);

// Направления: 0 = Север (вверх), 1 = Восток (вправо), 2 = Юг (вниз), 3 = Запад (влево)
const DIRECTIONS = [[-1, 0], [0, 1], [1, 0], [0, -1]];

function turnRobot(int $direction, int $quarterTurns): int {
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function canStep(array $map, int $row, int $col): bool {
    if ($row < 0 || $row >= count($map)) {
        return false;
    }
    if ($col < 0 || $col >= strlen($map[$row])) {
        return false;
    }
    return $map[$row][$col] !== '#';
}

function atGoal(array $position, array $goal): bool {
    return $position === $goal;
}

function validateAndParse(array $map): array {
    if (empty($map) || !is_string($map[0]) || strlen($map[0]) === 0) {
        throw new InvalidArgumentException('Ошибка входа: карта пуста.');
    }

    $width = strlen($map[0]);
    $starts = [];
    $goals = [];

    foreach ($map as $r => $row) {
        if (!is_string($row) || strlen($row) !== $width) {
            throw new InvalidArgumentException('Ошибка входа: строки карты имеют разную длину.');
        }
        if (preg_match('/[^#.SG]/', $row)) {
            throw new InvalidArgumentException('Ошибка входа: обнаружен недопустимый символ.');
        }
        for ($c = 0; $c < $width; $c++) {
            if ($row[$c] === 'S') $starts[] = [$r, $c];
            if ($row[$c] === 'G') $goals[] = [$r, $c];
        }
    }

    if (count($starts) !== 1 || count($goals) !== 1) {
        throw new InvalidArgumentException('Ошибка входа: требуется ровно один старт (S) и одна цель (G).');
    }

    return ['start' => $starts[0], 'goal' => $goals[0]];
}

function runRightHand(array $map): array {
    $parsed = validateAndParse($map);
    $pos = $parsed['start'];
    $goal = $parsed['goal'];
    $dir = 1; // Начинает и смотрит вправо (восток)

    $path = [$pos];
    $visitedStates = [];
    $checks = 0;

    while (true) {
        if (atGoal($pos, $goal)) {
            return [
                'status' => 'found',
                'moves' => count($path) - 1,
                'checks' => $checks,
                'path' => $path
            ];
        }

        $stateKey = "{$pos[0]},{$pos[1]},{$dir}";
        if (isset($visitedStates[$stateKey])) {
            return [
                'status' => 'cycle',
                'moves' => count($path) - 1,
                'checks' => $checks,
                'path' => $path
            ];
        }
        $visitedStates[$stateKey] = true;

        $moved = false;
        // Порядок: направо (+1), прямо (0), налево (-1), назад (+2)
        foreach ([1, 0, -1, 2] as $turn) {
            $nextDir = turnRobot($dir, $turn);
            $nextRow = $pos[0] + DIRECTIONS[$nextDir][0];
            $nextCol = $pos[1] + DIRECTIONS[$nextDir][1];
            $checks++;

            if (canStep($map, $nextRow, $nextCol)) {
                $dir = $nextDir;
                $pos = [$nextRow, $nextCol];
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'moves' => count($path) - 1,
                'checks' => $checks,
                'path' => $path
            ];
        }
    }
}

// Тестирование карт A-E и Варианта 1
$maps = [
    'A (Прямой коридор)' => ['#######', '#S...G#', '#######'],
    'B (Коридор с поворотами)' => ['#######', '#S#..G#', '#.#.#.#', '#...#.#', '#######'],
    'C (Изолированный старт)' => ['#####', '#S#G#', '#####'],
    'D (Цель внутри комнаты)' => ['#######', '#S....#', '#.....#', '#..G..#', '#.....#', '#.....#', '#######'],
    'E (Без внешних стен)' => ['S.G'],
    'Вариант 1' => [
        '########',
        '#S...G.#',
        '#.###..#',
        '#...##.#',
        '########'
    ]
];

foreach ($maps as $name => $map) {
    $res = runRightHand($map);
    echo "{$name}: status={$res['status']}, moves={$res['moves']}, checks={$res['checks']}\n";
}

// Проверка некорректных входов (Пункт F)
echo "\n--- Проверка некорректных входов (F) ---\n";
$invalidMaps = [
    'Пустой ввод' => [],
    'Разная длина строк' => ['###', '#SG'],
    'Нет цели G' => ['#S.#'],
    'Два старта S' => ['#SSG#'],
    'Неизвестный символ' => ['#S?G#']
];

foreach ($invalidMaps as $label => $badMap) {
    try {
        runRightHand($badMap);
    } catch (InvalidArgumentException $e) {
        echo "{$label} -> Перехвачено: {$e->getMessage()}\n";
    }
}
