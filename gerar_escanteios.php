<?php
declare(strict_types=1);

$janelaJogos = 8;

// Temporada 2026/2027 (e fallback 2526 se precisar)
$ligas = [
    'Premier League' => [
        'https://www.football-data.co.uk/mmz4281/2627/E0.csv',
        'https://www.football-data.co.uk/mmz4281/2526/E0.csv',
    ],
    'Championship' => [
        'https://www.football-data.co.uk/mmz4281/2627/E1.csv',
        'https://www.football-data.co.uk/mmz4281/2526/E1.csv',
    ],
    'La Liga' => [
        'https://www.football-data.co.uk/mmz4281/2627/SP1.csv',
        'https://www.football-data.co.uk/mmz4281/2526/SP1.csv',
    ],
    'Serie A' => [
        'https://www.football-data.co.uk/mmz4281/2627/I1.csv',
        'https://www.football-data.co.uk/mmz4281/2526/I1.csv',
    ],
    'Bundesliga' => [
        'https://www.football-data.co.uk/mmz4281/2627/D1.csv',
        'https://www.football-data.co.uk/mmz4281/2526/D1.csv',
    ],
    'Ligue 1' => [
        'https://www.football-data.co.uk/mmz4281/2627/F1.csv',
        'https://www.football-data.co.uk/mmz4281/2526/F1.csv',
    ],
];

function baixarCsv(string $url): ?string {
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0 (compatible; EscanteiosBot/1.0)',
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false || strlen($raw) < 100) {
        return null;
    }
    return $raw;
}

$historicoTimes = [];
$diagnostico = [];

foreach ($ligas as $liga => $urls) {
    $csvUsado = null;
    $conteudo = null;

    foreach ($urls as $url) {
        $raw = baixarCsv($url);
        if ($raw !== null && strpos($raw, 'HomeTeam') !== false && strpos($raw, 'HC') !== false) {
            $conteudo = $raw;
            $csvUsado = $url;
            break;
        }
    }

    if ($conteudo === null) {
        $diagnostico[$liga] = 'falha_download';
        continue;
    }

    $linhas = preg_split('/\r\n|\r|\n/', trim($conteudo));
    if (!$linhas || count($linhas) < 2) {
        $diagnostico[$liga] = 'csv_vazio';
        continue;
    }

    $cabecalho = str_getcsv(array_shift($linhas));
    $idx = array_flip($cabecalho);

    if (!isset($idx['HomeTeam'], $idx['AwayTeam'], $idx['HC'], $idx['AC'])) {
        $diagnostico[$liga] = 'colunas_ausentes';
        continue;
    }

    $jogosLidos = 0;
    foreach ($linhas as $linha) {
        if (trim($linha) === '') {
            continue;
        }
        $cols = str_getcsv($linha);
        $casa = trim((string)($cols[$idx['HomeTeam']] ?? ''));
        $fora = trim((string)($cols[$idx['AwayTeam']] ?? ''));
        $hc = $cols[$idx['HC']] ?? '';
        $ac = $cols[$idx['AC']] ?? '';

        if ($casa === '' || $fora === '' || !is_numeric($hc) || !is_numeric($ac)) {
            continue;
        }

        $totalEsc = (float)$hc + (float)$ac;
        $chaveCasa = $liga . '|' . $casa;
        $chaveFora = $liga . '|' . $fora;

        $historicoTimes[$chaveCasa]['liga'] = $liga;
        $historicoTimes[$chaveCasa]['time'] = $casa;
        $historicoTimes[$chaveCasa]['totais'][] = $totalEsc;

        $historicoTimes[$chaveFora]['liga'] = $liga;
        $historicoTimes[$chaveFora]['time'] = $fora;
        $historicoTimes[$chaveFora]['totais'][] = $totalEsc;

        $jogosLidos++;
    }

    $diagnostico[$liga] = 'ok (' . $jogosLidos . ' jogos)';
}

$medias = [];
foreach ($historicoTimes as $entry) {
    $ultimos = array_slice($entry['totais'], -$janelaJogos);
    $qtd = count($ultimos);
    if ($qtd < 4) {
        continue;
    }
    $media = round(array_sum($ultimos) / $qtd, 2);
    $medias[] = [
        'liga' => $entry['liga'],
        'time' => $entry['time'],
        'jogos' => $qtd,
        'media_total_escanteios' => $media,
    ];
}

usort($medias, fn($a, $b) => $b['media_total_escanteios'] <=> $a['media_total_escanteios']);
$altaTendencia = array_slice($medias, 0, 10);

usort($medias, fn($a, $b) => $a['media_total_escanteios'] <=> $b['media_total_escanteios']);
$baixaTendencia = array_slice($medias, 0, 10);

$saida = [
    'atualizado_em' => gmdate('c'),
    'janela_jogos' => $janelaJogos,
    'alta_tendencia' => $altaTendencia,
    'baixa_tendencia' => $baixaTendencia,
    'diagnostico' => $diagnostico,
];

file_put_contents(
    'escanteios.json',
    json_encode($saida, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL
);
