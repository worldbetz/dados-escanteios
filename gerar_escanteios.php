<?php
declare(strict_types=1);

// Configuração
$csvUrls = [
    'Premier League' => 'https://www.football-data.co.uk/mmz4281/2627/E0.csv',
    'La Liga'         => 'https://www.football-data.co.uk/mmz4281/2627/SP1.csv',
];

$lastN = 8;               // Janela de jogos recentes por equipa
$highThreshold = 10.5;    // Média combinada >= 10.5 -> tendência alta
$lowThreshold  = 8.5;     // Média combinada <= 8.5  -> tendência baixa
$outputFile = __DIR__ . '/escanteios.json';

function fetchCsvRows(string $url): array
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0',
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        return [];
    }

    $lines = preg_split("/\r\n|\n|\r/", trim($raw));
    if (!$lines || count($lines) < 2) {
        return [];
    }

    $headers = str_getcsv(array_shift($lines));
    $rows = [];
    foreach ($lines as $line) {
        if ($line === '') continue;
        $cols = str_getcsv($line);
        if (count($cols) !== count($headers)) continue;
        $rows[] = array_combine($headers, $cols);
    }
    return $rows;
}

$teamCorners = []; // [liga][equipa] => [totais por jogo...]

foreach ($csvUrls as $league => $url) {
    $rows = fetchCsvRows($url);
    foreach ($rows as $r) {
        $home = trim((string)($r['HomeTeam'] ?? ''));
        $away = trim((string)($r['AwayTeam'] ?? ''));
        $hc = $r['HC'] ?? null;
        $ac = $r['AC'] ?? null;

        if ($home === '' || $away === '' || !is_numeric($hc) || !is_numeric($ac)) {
            continue;
        }

        $total = (float)$hc + (float)$ac;
        $teamCorners[$league][$home][] = $total;
        $teamCorners[$league][$away][] = $total;
    }
}

$averages = [];
foreach ($teamCorners as $league => $teams) {
    foreach ($teams as $team => $totals) {
        $slice = array_slice($totals, -$lastN);
        if (count($slice) < 3) continue;
        $averages[$league][$team] = round(array_sum($slice) / count($slice), 2);
    }
}

// Exemplo de agenda/confrontos para avaliar (pode vir de um JSON/CSV externo)
$fixtures = [
    ['liga' => 'Premier League', 'data' => '2026-12-26', 'casa' => 'Arsenal', 'fora' => 'Chelsea'],
    ['liga' => 'La Liga',         'data' => '2026-12-26', 'casa' => 'Getafe',  'fora' => 'Mallorca'],
];

$alta = [];
$baixa = [];

foreach ($fixtures as $fx) {
    $liga = $fx['liga'];
    $casa = $fx['casa'];
    $fora = $fx['fora'];

    if (!isset($averages[$liga][$casa], $averages[$liga][$fora])) {
        continue;
    }

    $avgCasa = $averages[$liga][$casa];
    $avgFora = $averages[$liga][$fora];
    $expected = round(($avgCasa + $avgFora) / 2, 2);

    $item = [
        'liga' => $liga,
        'data' => $fx['data'],
        'jogo' => "{$casa} x {$fora}",
        'media_esperada' => $expected,
        'media_casa' => $avgCasa,
        'media_fora' => $avgFora,
    ];

    if ($expected >= $highThreshold) {
        $alta[] = $item;
    } elseif ($expected <= $lowThreshold) {
        $baixa[] = $item;
    }
}

usort($alta, fn($a, $b) => $b['media_esperada'] <=> $a['media_esperada']);
usort($baixa, fn($a, $b) => $a['media_esperada'] <=> $b['media_esperada']);

$payload = [
    'atualizado_em' => gmdate('c'),
    'janela_jogos' => $lastN,
    'alta_tendencia' => array_slice($alta, 0, 10),
    'baixa_tendencia' => array_slice($baixa, 0, 10),
];

file_put_contents(
    $outputFile,
    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
);

echo "OK: {$outputFile}\n";
