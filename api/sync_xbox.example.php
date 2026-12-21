<?php
header('Content-Type: application/json; charset=utf-8');

// 1. Configurações do Banco de Dados (Substitua pelos seus dados locais)
$host = 'localhost';
$db   = 'games_statics';
$user = 'SEU_USUARIO_MYSQL';
$pass = 'SUA_SENHA_MYSQL';
$charset = 'utf8mb4';

// 2. Chave da API OpenXBL (Gere gratuitamente em https://xbl.io/)
$apiKey = 'SUA_API_KEY_DO_OPENXBL_AQUI';

if ($apiKey === 'SUA_API_KEY_DO_OPENXBL_AQUI' || empty($apiKey)) {
    http_response_code(400);
    echo json_encode([
        'sucesso' => false,
        'erro' => 'Configure sua API Key do OpenXBL no arquivo api/sync_xbox.php.'
    ]);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=$charset",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => 'Falha ao conectar no MySQL.']);
    exit;
}

// Consulta o histórico de títulos do perfil Xbox na OpenXBL
$ch = curl_init('https://xbl.io/api/v2/achievements');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'X-Authorization: ' . $apiKey,
        'Accept: application/json',
        'Accept-Language: pt-BR',
    ],
    CURLOPT_TIMEOUT => 30,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || $httpCode !== 200) {
    http_response_code(502);
    echo json_encode([
        'sucesso' => false,
        'erro' => $curlErr ?: "Erro HTTP $httpCode ao consultar a OpenXBL."
    ]);
    exit;
}

$data = json_decode($response, true);
$titulos = $data['titles'] ?? [];
$atualizados = 0;

$stmtSelect = $pdo->query("SELECT id, nome FROM games");
$jogosLocais = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);

$stmtUpdate = $pdo->prepare("
    UPDATE conquistas
    SET desbloqueadas = :desb,
        gamerscore_atual = :gs_atual,
        gamerscore_total = :gs_total
    WHERE game_id = :game_id
");

foreach ($titulos as $titulo) {
    $nomeXbox = mb_strtolower(trim($titulo['name'] ?? ''));
    $ach = $titulo['achievement'] ?? [];

    $desb    = (int)($ach['currentAchievements'] ?? 0);
    $gsAtual = (int)($ach['currentGamerscore'] ?? 0);
    $gsTotal = (int)($ach['totalGamerscore'] ?? 0);

    foreach ($jogosLocais as $jogo) {
        if (mb_strtolower(trim($jogo['nome'])) === $nomeXbox) {
            $stmtUpdate->execute([
                ':desb'     => $desb,
                ':gs_atual' => $gsAtual,
                ':gs_total' => $gsTotal,
                ':game_id'  => $jogo['id'],
            ]);
            $atualizados++;
            break;
        }
    }
}

echo json_encode([
    'sucesso' => true,
    'atualizados' => $atualizados,
    'total_xbox' => count($titulos),
]);