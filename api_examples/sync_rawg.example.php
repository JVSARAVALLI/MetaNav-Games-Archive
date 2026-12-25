<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
set_time_limit(180);

header('Content-Type: application/json; charset=utf-8');

$rawgKey = 'SUA_RAWG_API_KEY';

$host   = '127.0.0.1';
$port   = '3306';
$dbname = 'games_statics';
$user   = 'root';
$pass   = 'SUA_SENHA_MYSQL'; // <-- deixe vazio se não houver senha

// Opcional: ?limite=5 para testar rapidamente
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 0;

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => 'Erro no banco: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
}

function consultarRawgPorTermo(string $termo, string $rawgKey): ?array {
    $url = 'https://api.rawg.io/api/games?key=' . urlencode($rawgKey)
         . '&search=' . urlencode($termo)
         . '&page_size=1';

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT      => 'MetaNav-Games-Archive/1.0',
    ]);
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($res === false || $code !== 200) {
        return ['erro_http' => $code, 'erro_curl' => $err];
    }

    $json = json_decode($res, true);
    $item = $json['results'][0] ?? null;
    if (!$item) {
        return null;
    }

    $ano = null;
    if (!empty($item['released']) && preg_match('/^(\d{4})/', $item['released'], $m)) {
        $ano = (int)$m[1];
    }

    $genero = null;
    if (!empty($item['genres'])) {
        $nomes = array_column($item['genres'], 'name');
        $genero = implode(', ', array_slice($nomes, 0, 3));
    }

    return [
        'ano'      => $ano,
        'genero'   => $genero,
        'capa_url' => $item['background_image'] ?? null,
    ];
}

function buscarNaRawg(string $nomeJogo, string $rawgKey): ?array {
    if (empty($rawgKey) || $rawgKey === 'SUA_RAWG_API_KEY') {
        return ['erro_http' => 0, 'erro_curl' => 'RAWG API Key não configurada'];
    }

    // Remove símbolos, parênteses de plataforma e sufixos da Xbox Store
    $nomeLimpo = str_replace(['®', '™'], '', $nomeJogo);
    $nomeLimpo = preg_replace('/\((xbox\s*(one|series\s*x\|s|360)?|windows|pc|microsoft\s*store)[^)]*\)/iu', '', $nomeLimpo);
    $nomeLimpo = preg_replace('/\b(para|for)\s+(xbox\s*(one|series\s*x\|s|360)?|windows|pc)\b/iu', '', $nomeLimpo);
    $nomeLimpo = preg_replace('/\b(remastered|employee of the month)\b/iu', '', $nomeLimpo);

    $principal = trim(preg_replace('/\s+/', ' ', str_replace(':', '', $nomeLimpo)));
    $meta = consultarRawgPorTermo($principal, $rawgKey);

    if (strpos($nomeLimpo, ':') !== false && (!$meta || (!isset($meta['erro_http']) && (empty($meta['ano']) || empty($meta['genero']))))) {
        $antesDoisPontos = trim(preg_replace('/\s+/', ' ', explode(':', $nomeLimpo, 2)[0]));
        if ($antesDoisPontos !== '' && $antesDoisPontos !== $principal) {
            $metaCurta = consultarRawgPorTermo($antesDoisPontos, $rawgKey);
            if ($metaCurta && !isset($metaCurta['erro_http'])) {
                $meta = [
                    'ano'      => !empty($meta['ano']) ? $meta['ano'] : ($metaCurta['ano'] ?? null),
                    'genero'   => !empty($meta['genero']) ? $meta['genero'] : ($metaCurta['genero'] ?? null),
                    'capa_url' => !empty($meta['capa_url']) ? $meta['capa_url'] : ($metaCurta['capa_url'] ?? null),
                ];
            }
        }
    }

    return $meta;
}

// Busca apenas jogos com ano, gênero ou capa faltando
$jogos = $pdo->query("
    SELECT g.id, g.nome, g.ano, g.genero, c.id AS capa_id, c.capa_url
    FROM games g
    LEFT JOIN capas c ON c.game_id = g.id
    WHERE g.ano IS NULL
       OR g.genero IS NULL OR g.genero = ''
       OR c.capa_url IS NULL OR c.capa_url = ''
")->fetchAll(PDO::FETCH_ASSOC);

$stmtUpdateGame = $pdo->prepare("
    UPDATE games
    SET ano    = COALESCE(ano, :ano),
        genero = IF(genero = '' OR genero IS NULL, :genero, genero)
    WHERE id = :id
");

$stmtInsertCapa = $pdo->prepare("
    INSERT INTO capas (game_id, capa_url, cor_aura)
    VALUES (:game_id, :capa_url, '#71717a')
");

$stmtUpdateCapa = $pdo->prepare("
    UPDATE capas
    SET capa_url = :capa_url
    WHERE game_id = :game_id
");

$atualizados = [];

foreach ($jogos as $j) {
    if ($limite > 0 && count($atualizados) >= $limite) {
        break;
    }

    $meta = buscarNaRawg($j['nome'], $rawgKey);
    if (!$meta || isset($meta['erro_http'])) {
        continue;
    }

    $novoAno    = empty($j['ano']) ? ($meta['ano'] ?? null) : null;
    $novoGenero = empty($j['genero']) ? ($meta['genero'] ?? '') : '';
    $novaCapa   = empty($j['capa_url']) ? ($meta['capa_url'] ?? '') : '';

    if ($novoAno === null && $novoGenero === '' && $novaCapa === '') {
        continue;
    }

    $pdo->beginTransaction();
    try {
        $stmtUpdateGame->execute([
            ':ano'    => $novoAno,
            ':genero' => $novoGenero,
            ':id'     => $j['id'],
        ]);

        if ($novaCapa !== '') {
            if (empty($j['capa_id'])) {
                $stmtInsertCapa->execute([
                    ':game_id'  => $j['id'],
                    ':capa_url' => $novaCapa,
                ]);
            } else {
                $stmtUpdateCapa->execute([
                    ':game_id'  => $j['id'],
                    ':capa_url' => $novaCapa,
                ]);
            }
        }

        $pdo->commit();

        $atualizados[] = [
            'id'     => (int)$j['id'],
            'nome'   => $j['nome'],
            'ano'    => $novoAno ?? $j['ano'],
            'genero' => $novoGenero !== '' ? $novoGenero : $j['genero'],
            'capa'   => $novaCapa !== '' ? 'preenchida' : 'mantida',
        ];
    } catch (Exception $e) {
        $pdo->rollBack();
        continue;
    }

    usleep(150000);
}

echo json_encode([
    'sucesso'     => true,
    'verificados' => count($jogos),
    'atualizados' => count($atualizados),
    'jogos'       => $atualizados,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);