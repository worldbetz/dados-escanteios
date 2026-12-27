<?php
declare(strict_types=1);

$ligas = [
    ['liga' => 'Premier League', 'url' => 'https://www.football-data.co.uk/mmz4281/2526/E0.csv'],
    ['liga' => 'Championship',   'url' => 'https://www.football-data.co.uk/mmz4281/2526/E1.csv'],
    ['liga' => 'La Liga',         'url' => 'https://www.football-data.co.uk/mmz4281/2526/SP1.csv'],
    ['liga' => 'Serie A',         'url' => 'https://www.football-data.co.uk/mmz4281/2526/I1.csv'],
    ['liga' => 'Bundesliga',      'url' => 'https://www.football-data.co.uk/mmz4281/2526/D1.csv'],
    ['liga' => 'Ligue 1',         'url' => 'https://www.football-data.co.uk/mmz4281/2526/F1.csv'],
];

function baixarCsv(string $url): ?string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $code >= 400) {
        return null;
    }
    return $body;
}

$resultado = [];

foreach ($ligas as $cfg) {
    $csv = baixarCsv($cfg['url']);
    if ($csv === null) {
        continue;
    }

    $linhas = preg_split('/\r\n|\r|\n/', trim($csv));
    if (!$linhas || count($linhas) < 2) {
        continue;
    }

    $cabecalho = str_getcsv(array_shift($linhas));
    $idxHC = array_search('HC', $cabecalho, true);
    $idxAC = array_search('AC', $cabecalho, true);
    if ($idxHC === false || $idxAC === false) {
        continue;
    }

    $jogos = 0;
    $somaHC = 0.0;
    $somaAC = 0.0;
    $over95 = 0;

    foreach ($linhas as $linha) {
        if (trim($linha) === '') {
            continue;
        }
        $cols = str_getcsv($linha);
        if (!isset($cols[$idxHC], $cols[$idxAC]) || !is_numeric($cols[$idxHC]) || !is_numeric($cols[$idxAC])) {
            continue;
        }
        $hc = (float) $cols[$idxHC];
        $ac = (float) $cols[$idxAC];
        $total = $hc + $ac;

        $jogos++;
        $somaHC += $hc;
        $somaAC += $ac;
        if ($total > 9.5) {
            $over95++;
        }
    }

    if ($jogos === 0) {
        continue;
    }

    $resultado[] = [
        'liga' => $cfg['liga'],
        'jogos' => $jogos,
        'media_casa' => round($somaHC / $jogos, 2),
        'media_fora' => round($somaAC / $jogos, 2),
        'media_total' => round(($somaHC + $somaAC) / $jogos, 2),
        'over_9_5_pct' => round(($over95 / $jogos) * 100, 1),
    ];
}

usort($resultado, fn($a, $b) => $b['media_total'] <=> $a['media_total']);

$payload = [
    'atualizado_em' => gmdate('c'),
    'fonte' => 'football-data.co.uk',
    'ligas' => $resultado,
];

file_put_contents('medias_ligas.json', json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
