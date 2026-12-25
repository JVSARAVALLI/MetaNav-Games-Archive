<?php
header('Content-Type: application/json; charset=utf-8');

// ==================================================
// CONFIGURAÇÕES (protegidas pelo .gitignore)
// ==================================================
$steamKey = 'SUA_STEAM_API_KEY_AQUI'; 
$steamId  = 'SEU_STEAMID64_AQUI';

$dbHost = '127.0.0.1';
$dbName = 'seu_banco_de_dados';
$dbUser = 'root';
$dbPass = '';

// Opcional: ?limite=5 para testar rapidamente antes de sincronizar toda a biblioteca
$limite = isset($_GET['limite']) ? (int)$_GET['limite'] : 0;

function fetchJson(string $url): ?array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_USERAGENT      => 'MetaNav-Games-Archive/1.0',
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false || $httpCode !== 200) {
        return null;
    }

    return json_decode($response, true);
}

function traduzirParaPtBr(string $texto): string {
    $texto = trim($texto);
    if ($texto === '') {
        return $texto;
    }

    $texto = function_exists('mb_substr')
        ? mb_substr($texto, 0, 450)
        : substr($texto, 0, 450);

    $url = 'https://api.mymemory.translated.net/get?q='
         . urlencode($texto)
         . '&langpair=en|pt-BR';

    $res = fetchJson($url);
    return $res['responseData']['translatedText'] ?? $texto;
}

try {
    $pdo = new PDO(
        "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(
        ['status' => 'erro', 'mensagem' => 'Erro no MySQL: ' . $e->getMessage()],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// ==================================================
// 1. BIBLIOTECA DE JOGOS + MINUTOS JOGADOS
// ==================================================
$urlOwned = "https://api.steampowered.com/IPlayerService/GetOwnedGames/v0001/"
          . "?key={$steamKey}&steamid={$steamId}&include_appinfo=true&include_played_free_games=true&format=json";

$ownedData = fetchJson($urlOwned);
$games = $ownedData['response']['games'] ?? [];

if (empty($games)) {
    echo json_encode([
        'status'   => 'erro',
        'mensagem' => 'Nenhum jogo retornado. Verifique a Steam Key, SteamID64 e se o perfil/jogos estão públicos.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Statements preparados para as 3 tabelas (`games`, `capas`, `conquistas`)
$stmtFindGame = $pdo->prepare("
    SELECT id, genero FROM games
    WHERE plataforma = 'Steam' AND external_id = ?
    LIMIT 1
");

$stmtInsertGame = $pdo->prepare("
    INSERT INTO games (nome, descricao, genero, empresa, ano, plataforma, external_id)
    VALUES (:nome, :descricao, :genero, :empresa, :ano, 'Steam', :external_id)
");

$stmtUpdateGame = $pdo->prepare("
    UPDATE games
    SET nome = :nome,
        descricao = COALESCE(:descricao, descricao),
        genero = COALESCE(:genero, genero),
        empresa = COALESCE(:empresa, empresa),
        ano = COALESCE(:ano, ano)
    WHERE id = :id
");

$stmtCheckCapa = $pdo->prepare("SELECT id FROM capas WHERE game_id = ? LIMIT 1");
$stmtInsertCapa = $pdo->prepare("
    INSERT INTO capas (game_id, capa_url, cor_aura)
    VALUES (:game_id, :capa_url, :cor_aura)
");

$stmtCheckConq = $pdo->prepare("SELECT id FROM conquistas WHERE game_id = ? LIMIT 1");
$stmtInsertConq = $pdo->prepare("
    INSERT INTO conquistas (
        game_id, status, minutos_jogados, desbloqueadas, total_conquistas,
        gamerscore_atual, gamerscore_total
    ) VALUES (
        :game_id, :status, :minutos_jogados, :desbloqueadas, :total_conquistas,
        0, 0
    )
");
$stmtUpdateConq = $pdo->prepare("
    UPDATE conquistas
    SET minutos_jogados = :minutos_jogados,
        desbloqueadas = :desbloqueadas,
        total_conquistas = :total_conquistas
    WHERE game_id = :game_id
");

$processados = 0;
$detalhes = [];

foreach ($games as $game) {
    if ($limite > 0 && $processados >= $limite) {
        break;
    }

    $appId   = (string)$game['appid'];
    $nome    = $game['name'] ?? "App {$appId}";
    $minutos = (int)($game['playtime_forever'] ?? 0);
    // Capa em formato pôster vertical (600x900)
    $capaUrl = "https://cdn.cloudflare.steamstatic.com/steam/apps/{$appId}/library_600x900.jpg";

    $stmtFindGame->execute([$appId]);
    $existente = $stmtFindGame->fetch(PDO::FETCH_ASSOC);

    $descricao = null;
    $genero    = $existente['genero'] ?? null;
    $empresa   = null;
    $ano       = null;

    // ==================================================
    // 2. GÊNERO, DESCRIÇÃO (TRADUZIDA), EMPRESA E ANO (Store API)
    // ==================================================
    if (empty($genero)) {
        $urlStore = "https://store.steampowered.com/api/appdetails?appids={$appId}&l=brazilian";
        $storeData = fetchJson($urlStore);

        if (!empty($storeData[$appId]['success'])) {
            $info = $storeData[$appId]['data'];

            if (!empty($info['genres'])) {
                $nomesGeneros = array_column($info['genres'], 'description');
                $genero = implode(', ', array_slice($nomesGeneros, 0, 3));
            }
            if (!empty($info['short_description'])) {
                $textoLimpo = strip_tags($info['short_description']);
                $descricao = function_exists('mb_substr')
                    ? mb_substr($textoLimpo, 0, 450)
                    : substr($textoLimpo, 0, 450);
                $descricao = traduzirParaPtBr($descricao);
            }
            if (!empty($info['developers'][0])) {
                $empresa = $info['developers'][0];
            } elseif (!empty($info['publishers'][0])) {
                $empresa = $info['publishers'][0];
            }
            if (!empty($info['release_date']['date']) && preg_match('/(\d{4})/', $info['release_date']['date'], $m)) {
                $ano = (int)$m[1];
            }
        }
        usleep(250000); // pausa para evitar rate limit na Store API
    }

    // ==================================================
    // 3. CONQUISTAS DO JOGO (desbloqueadas / total)
    // ==================================================
    $desbloqueadas = 0;
    $totalConquistas = 0;

    $urlAch = "https://api.steampowered.com/ISteamUserStats/GetPlayerAchievements/v0001/"
            . "?appid={$appId}&key={$steamKey}&steamid={$steamId}";
    $achData = fetchJson($urlAch);

    if (!empty($achData['playerstats']['success']) && !empty($achData['playerstats']['achievements'])) {
        $listaAch = $achData['playerstats']['achievements'];
        $totalConquistas = count($listaAch);
        foreach ($listaAch as $ach) {
            if (($ach['achieved'] ?? 0) == 1) {
                $desbloqueadas++;
            }
        }
    }

    // Grava nas 3 tabelas dentro de uma transação
    $pdo->beginTransaction();
    try {
        if ($existente) {
            $gameId = (int)$existente['id'];
            $stmtUpdateGame->execute([
                ':nome'      => $nome,
                ':descricao' => $descricao,
                ':genero'    => $genero,
                ':empresa'   => $empresa,
                ':ano'       => $ano,
                ':id'        => $gameId,
            ]);
        } else {
            $stmtInsertGame->execute([
                ':nome'        => $nome,
                ':descricao'   => $descricao,
                ':genero'      => $genero,
                ':empresa'     => $empresa,
                ':ano'         => $ano,
                ':external_id' => $appId,
            ]);
            $gameId = (int)$pdo->lastInsertId();
        }

        // Capa (insere apenas se ainda não existir, preservando cor_aura personalizada)
        $stmtCheckCapa->execute([$gameId]);
        if (!$stmtCheckCapa->fetchColumn()) {
            $stmtInsertCapa->execute([
                ':game_id'  => $gameId,
                ':capa_url' => $capaUrl,
                ':cor_aura' => '#1b2838',
            ]);
        }

        // Conquistas (insere ou atualiza minutos e contagem)
        $stmtCheckConq->execute([$gameId]);
        if ($stmtCheckConq->fetchColumn()) {
            $stmtUpdateConq->execute([
                ':minutos_jogados'  => $minutos,
                ':desbloqueadas'    => $desbloqueadas,
                ':total_conquistas' => $totalConquistas,
                ':game_id'          => $gameId,
            ]);
        } else {
            $stmtInsertConq->execute([
                ':game_id'          => $gameId,
                ':status'           => $minutos > 0 ? 'JOGANDO' : 'PRETENDO JOGAR',
                ':minutos_jogados'  => $minutos,
                ':desbloqueadas'    => $desbloqueadas,
                ':total_conquistas' => $totalConquistas,
            ]);
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        continue;
    }

    $detalhes[] = [
        'game_id'    => $gameId,
        'appid'      => $appId,
        'nome'       => $nome,
        'genero'     => $genero ?? 'Sem gênero',
        'minutos'    => $minutos,
        'conquistas' => "{$desbloqueadas}/{$totalConquistas}",
    ];

    $processados++;
}

echo json_encode([
    'status'        => 'ok',
    'sincronizados' => $processados,
    'total_conta'   => count($games),
    'jogos'         => $detalhes,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);