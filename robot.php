<?php
declare(strict_types=1);

// Направления: 0 = N (вверх), 1 = E (вправо), 2 = S (вниз), 3 = W (влево)
const ROBOT_DIRS = [
    [-1, 0],
    [0, 1],
    [1, 0],
    [0, -1],
];

function robotParseMaze(array $lines): array
{
    if ($lines === [] || !isset($lines[0]) || !is_string($lines[0]) || strlen($lines[0]) === 0) {
        throw new InvalidArgumentException('Empty map');
    }

    $width = strlen($lines[0]);
    $grid = [];
    $starts = [];
    $goals = [];

    foreach ($lines as $r => $line) {
        if (!is_string($line) || strlen($line) !== $width || preg_match('/[^#.SG]/', $line) === 1) {
            throw new InvalidArgumentException('Map must be rectangular ASCII: # . S G');
        }

        $grid[] = str_split($line);
        for ($c = 0; $c < $width; $c++) {
            if ($line[$c] === 'S') {
                $starts[] = [$r, $c];
            } elseif ($line[$c] === 'G') {
                $goals[] = [$r, $c];
            }
        }
    }

    if (count($starts) !== 1 || count($goals) !== 1) {
        throw new InvalidArgumentException('Exactly one S and one G are required');
    }

    return [
        'grid' => $grid,
        'start' => $starts[0],
        'goal' => $goals[0],
    ];
}

function robotKey(array $pos): string
{
    return $pos[0] . ',' . $pos[1];
}

function robotCanStep(array $grid, array $pos): bool
{
    $r = $pos[0];
    $c = $pos[1];
    return isset($grid[$r][$c]) && $grid[$r][$c] !== '#';
}

function robotTurn(int $direction, int $quarterTurns): int
{
    return (($direction + $quarterTurns) % 4 + 4) % 4;
}

function robotForward(array $pos, int $direction): array
{
    [$dr, $dc] = ROBOT_DIRS[$direction];
    return [$pos[0] + $dr, $pos[1] + $dc];
}

function robotAtGoal(array $pos, array $goal): bool
{
    return $pos === $goal;
}

function robotRightHand(array $maze, int $direction = 1): array
{
    if ($direction < 0 || $direction > 3) {
        throw new InvalidArgumentException('Direction must be in 0..3');
    }

    $grid = $maze['grid'];
    $goal = $maze['goal'];
    $pos = $maze['start'];

    $path = [$pos];
    $visitedStates = [];
    $checks = 0;

    // Порядок проверки: направо (+1), прямо (0), налево (-1), назад (+2)
    $order = [1, 0, -1, 2];

    while (true) {
        if (robotAtGoal($pos, $goal)) {
            return [
                'status' => 'found',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($visitedStates),
                'checks' => $checks,
            ];
        }

        $state = robotKey($pos) . ',' . $direction;
        if (isset($visitedStates[$state])) {
            return [
                'status' => 'cycle',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($visitedStates),
                'checks' => $checks,
            ];
        }
        $visitedStates[$state] = true;

        $moved = false;
        foreach ($order as $rotation) {
            $nextDir = robotTurn($direction, $rotation);
            $nextPos = robotForward($pos, $nextDir);
            $checks++;

            if (robotCanStep($grid, $nextPos)) {
                $direction = $nextDir;
                $pos = $nextPos;
                $path[] = $pos;
                $moved = true;
                break;
            }
        }

        if (!$moved) {
            return [
                'status' => 'trapped',
                'path' => $path,
                'moves' => count($path) - 1,
                'processed' => count($visitedStates),
                'checks' => $checks,
            ];
        }
    }
}

// Наборы карт A–E + Вариант 2
$cases = [
    'A_corridor' => ['#######', '#S...G#', '#######'],
    'B_dead_end' => ['#######', '#S#..G#', '#.#.#.#', '#...#.#', '#######'],
    'C_no_path'  => ['#####', '#S#G#', '#####'],
    'D_open_room'=> ['#######', '#S....#', '#.....#', '#..G..#', '#.....#', '#.....#', '#######'],
    'E_boundary' => ['S.G'],
    'variant_2'  => [
        '########',
        '#S.....#',
        '#..##..#',
        '#..G...#',
        '#......#',
        '########',
    ],
];

$invalidCases = [
    'empty'         => [],
    'diff_lengths'  => ['SG', '...'],
    'missing_goal'  => ['S..'],
    'two_starts'    => ['SSG'],
    'bad_symbol'    => ['S?G'],
];

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    foreach ($cases as $name => $lines) {
        $maze = robotParseMaze($lines);
        $res = robotRightHand($maze, 1);
        echo json_encode(['case' => $name, 'right_hand' => $res], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    }

    foreach ($invalidCases as $name => $lines) {
        try {
            robotParseMaze($lines);
            echo json_encode(['case' => $name, 'error' => 'UNEXPECTED_OK'], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        } catch (InvalidArgumentException $e) {
            echo json_encode(['case' => $name, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . PHP_EOL;
        }
    }
}