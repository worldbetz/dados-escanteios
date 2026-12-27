<?php
declare(strict_types=1);

date_default_timezone_set('UTC');

// Temporada atual (ex.: 2627 para 2026/2027; ajuste se precisar)
$season = '2627';

// Códigos do football-data.co.uk (principais + 2ª divisões + extras)
$ligas = [
    // Inglaterra
    ['codigo' => 'E0',  'nome' => 'Premier League',          'pais' => 'Inglaterra', 'grupo' => '1ª Divisão'],
    ['codigo' => 'E1',  'nome' => 'Championship',            'pais' => 'Inglaterra', 'grupo' => '2ª Divisão'],
    ['codigo' => 'E2',  'nome' => 'League One',              'pais' => 'Inglaterra', 'grupo' => '3ª Divisão'],
    ['codigo' => 'E3',  'nome' => 'League Two',              'pais' => 'Inglaterra', 'grupo' => '4ª Divisão'],
    // Espanha
    ['codigo' => 'SP1', 'nome' => 'La Liga',                 'pais' => 'Espanha',    'grupo' => '1ª Divisão'],
    ['codigo' => 'SP2', 'nome' => 'La Liga 2',               'pais' => 'Espanha',    'grupo' => '2ª Divisão'],
    // Itália
    ['codigo' => 'I1',  'nome' => 'Serie A',                 'pais' => 'Itália',     'grupo' => '1ª Divisão'],
    ['codigo' => 'I2',  'nome' => 'Serie B',                 'pais' => 'Itália',     'grupo' => '2ª Divisão'],
    // Alemanha
    ['codigo' => 'D1',  'nome' => 'Bundesliga',              'pais' => 'Alemanha',   'grupo' => '1ª Divisão'],
    ['codigo' => 'D2',  'nome' => '2. Bundesliga',           'pais' => 'Alemanha',   'grupo' => '2ª Divisão'],
    // França
    ['codigo' => 'F1',  'nome' => 'Ligue 1',                 'pais' => 'França',     'grupo' => '1ª Divisão'],
    ['codigo' => 'F2',  'nome' => 'Ligue 2',                 'pais' => 'França',     'grupo' => '2ª Divisão'],
    // Outras ligas europeias
    ['codigo' => 'N1',  'nome' => 'Eredivisie',              'pais' => 'Holanda',    'grupo' => '1ª Divisão'],
    ['codigo' => 'P1',  'nome' => 'Liga Portugal',           'pais' => 'Portugal',   'grupo' => '1ª Divisão'],
    ['codigo' => 'B1',  'nome' => 'Pro League',              'pais' => 'Bélgica',    'grupo' => '1ª Divisão'],
    ['codigo' => 'T1',  'nome' => 'Süper Lig',               'pais' => 'Turquia',    'grupo' => '1ª Divisão'],
    ['codigo' => 'G1',  'nome' => 'Super League',            'pais' => 'Grécia',     'grupo' => '1ª Divisão'],
    ['codigo' => 'SC0', 'nome' => 'Premiership',             'pais' => 'Escócia',    'grupo' => '1ª Divisão'],
];

function baixarCsv(string $url): ?string
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 15,
            'header'  => "User-Agent: Mozilla/5.0\r\n",
        ],
    ]);
    $raw = @file_get_contents($url, false, $ctx);
    return ($raw !== false && trim($raw) !== '') ? $raw : null;
}

$resultadoLigas = [];

foreach ($ligas as $liga) {
    $url = "https://www.football-data.co.uk/mmz4281/{$season}/{$liga['codigo']}.csv";
    $csv = baixarCsv($url);
    if ($csv === null) {
        continue;
    }

    $linhas = preg_split("/\r\n|\n|\r/", trim($csv));
    if (!$linhas || count($linhas) < 2) {
        continue;
    }

    $cabecalho = str_getcsv(array_shift($linhas));
    $idxH = array_search('HC', $cabecalho, true);
    $idxA = array_search('AC', $cabecalho, true);
    if ($idxH === false || $idxA === false) {
        continue;
    }

    $jogos = 0;
    $somaCasa = 0;
    $somaFora = 0;
    $over85 = 0;
    $over95 = 0;
    $over105 = 0;
    $over115 = 0;
    $casaMais = 0;
    $foraMais = 0;
    $empateEsc = 0;

    foreach ($linhas as $linha) {
        if (trim($linha) === '') {
            continue;
        }
        $cols = str_getcsv($linha);
        if (!isset($cols[$idxH], $cols[$idxA])) {
            continue;
        }
        if (!is_numeric($cols[$idxH]) || !is_numeric($cols[$idxA])) {
            continue;
        }

        $hc = (int) $cols[$idxH];
        $ac = (int) $cols[$idxA];
        $tot = $hc + $ac;

        $jogos++;
        $somaCasa += $hc;
        $somaFora += $ac;

        if ($tot > 8.5)  $over85++;
        if ($tot > 9.5)  $over95++;
        if ($tot > 10.5) $over105++;
        if ($tot > 11.5) $over115++;

        if ($hc > $ac) $casaMais++;
        elseif ($ac > $hc) $foraMais++;
        else $empateEsc++;
    }

    if ($jogos === 0) {
        continue;
    }

    $mediaCasa = $somaCasa / $jogos;
    $mediaFora = $somaFora / $jogos;
    $mediaTotal = ($somaCasa + $somaFora) / $jogos;

    $resultadoLigas[] = [
        'codigo'          => $liga['codigo'],
        'liga'            => $liga['nome'],
        'pais'            => $liga['pais'],
        'grupo'           => $liga['grupo'],
        'jogos'           => $jogos,
        'escanteios_total'=> $somaCasa + $somaFora,
        'media_total'     => round($mediaTotal, 2),
        'media_casa'      => round($mediaCasa, 2),
        'media_fora'      => round($mediaFora, 2),
        'diferenca_esc'   => round($mediaCasa - $mediaFora, 2),
        'over_85_pct'     => round(($over85 / $jogos) * 100, 1),
        'over_95_pct'     => round(($over95 / $jogos) * 100, 1),
        'over_105_pct'    => round(($over105 / $jogos) * 100, 1),
        'over_115_pct'    => round(($over115 / $jogos) * 100, 1),
        'casa_mais_pct'   => round(($casaMais / $jogos) * 100, 1),
        'fora_mais_pct'   => round(($foraMais / $jogos) * 100, 1),
        'empate_esc_pct'  => round(($empateEsc / $jogos) * 100, 1),
    ];
}

usort($resultadoLigas, static fn($a, $b) => $b['media_total'] <=> $a['media_total']);

$payload = [
    'atualizado_em' => gmdate('c'),
    'temporada'     => $season,
    'total_ligas'   => count($resultadoLigas),
    'ligas'         => $resultadoLigas,
];

file_put_contents(
    'medias_ligas.json',
    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL
);
