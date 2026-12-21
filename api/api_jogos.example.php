<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Configurações do Banco de Dados (Substitua pelos seus dados locais)
$host = 'localhost';
$db   = 'games_statics';$user = 'SEU_USUARIO_MYSQL';
$pass = 'SUA_SENHA_MYSQL';$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn,$user, $pass,$options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => 'Falha na conexão com o banco de dados.']);
    exit;
}

$method =$_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {$sql = "
            SELECT
                g.id,
                g.nome,
                g.descricao,
                g.genero,
                g.empresa,
                g.ano,
                c.status,
                c.minutos_jogados,
                c.desbloqueadas,
                c.total_conquistas,
                c.gamerscore_atual,
                c.gamerscore_total,
                cp.capa_url,
                cp.cor_aura
            FROM games g
            LEFT JOIN conquistas c ON c.game_id = g.id
            LEFT JOIN capas cp ON cp.game_id = g.id
            ORDER BY g.id DESC
        ";
        $stmt = $pdo->query($sql);
        $jogos =$stmt->fetchAll();

        $total = count($jogos);$zerados = 0;
        $totalMinutos = 0;

        foreach ($jogos as$j) {
            if (($j['status'] ?? '') === 'Zerado') {$zerados++;
            }
            $totalMinutos += (int)($j['minutos_jogados'] ?? 0);
        }

        echo json_encode([
            'sucesso' => true,
            'jogos' => $jogos,
            'estatisticas' => [
                'total' => $total,
                'zerados' => $zerados,
                'horas' => (int)floor($totalMinutos / 60),
            ],
        ]);
        exit;
    }

    $input = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($method === 'POST') {$pdo->beginTransaction();

        $stmt =$pdo->prepare("
            INSERT INTO games (nome, descricao, genero, empresa, ano)
            VALUES (:nome, :descricao, :genero, :empresa, :ano)
        ");
        $stmt->execute([
            ':nome'      => $input['nome'] ?? 'PLACEHOLDER',
            ':descricao' => $input['descricao'] ?? '',
            ':genero'    => $input['genero'] ?? '',
            ':empresa'   => $input['empresa'] ?? '',
            ':ano'       => !empty($input['ano']) ? (int)$input['ano'] : null,
        ]);

        $gameId = (int)$pdo->lastInsertId();

        $stmtConq =$pdo->prepare("
            INSERT INTO conquistas (
                game_id, status, minutos_jogados, desbloqueadas, total_conquistas, gamerscore_atual, gamerscore_total
            ) VALUES (
                :game_id, :status, :minutos_jogados, :desbloqueadas, :total_conquistas, :gamerscore_atual, :gamerscore_total
            )
        ");
        $stmtConq->execute([
            ':game_id'          => $gameId,
            ':status'           => $input['status'] ?? 'Pretendo Jogar',
            ':minutos_jogados'  => (int)($input['minutos_jogados'] ?? 0),
            ':desbloqueadas'    => (int)($input['desbloqueadas'] ?? 0), ':total_conquistas' => (int)($input['total_conquistas'] ?? 0),
            ':gamerscore_atual' => (int)($input['gamerscore_atual'] ?? 0), ':gamerscore_total' => (int)($input['gamerscore_total'] ?? 0),
        ]);

        $stmtCapa =$pdo->prepare("
            INSERT INTO capas (game_id, capa_url, cor_aura)
            VALUES (:game_id, :capa_url, :cor_aura)
        ");
        $stmtCapa->execute([
            ':game_id'  => $gameId,
            ':capa_url' => $input['capa_url'] ?? '',
            ':cor_aura' => $input['cor_aura'] ?? '#71717a',
        ]);

        $pdo->commit();
        echo json_encode(['sucesso' => true, 'id' => $gameId]);
        exit;
    }

    if ($method === 'PUT') {
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'erro' => 'ID inválido.']);
            exit;
        }

        $pdo->beginTransaction();

        $stmt =$pdo->prepare("
            UPDATE games
            SET nome = :nome, descricao = :descricao, genero = :genero, empresa = :empresa, ano = :ano
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'        => $id,
            ':nome'      => $input['nome'] ?? '',
            ':descricao' => $input['descricao'] ?? '',
            ':genero'    => $input['genero'] ?? '',
            ':empresa'   => $input['empresa'] ?? '',
            ':ano'       => !empty($input['ano']) ? (int)$input['ano'] : null,
        ]);

        $stmtConq =$pdo->prepare("
            UPDATE conquistas
            SET status = :status,
                minutos_jogados = :minutos_jogados,
                desbloqueadas = :desbloqueadas,
                total_conquistas = :total_conquistas,
                gamerscore_atual = :gamerscore_atual,
                gamerscore_total = :gamerscore_total
            WHERE game_id = :id
        ");
        $stmtConq->execute([
            ':id'               => $id,
            ':status'           => $input['status'] ?? 'Pretendo Jogar',
            ':minutos_jogados'  => (int)($input['minutos_jogados'] ?? 0),
            ':desbloqueadas'    => (int)($input['desbloqueadas'] ?? 0), ':total_conquistas' => (int)($input['total_conquistas'] ?? 0),
            ':gamerscore_atual' => (int)($input['gamerscore_atual'] ?? 0), ':gamerscore_total' => (int)($input['gamerscore_total'] ?? 0),
        ]);

        $stmtCapa =$pdo->prepare("
            UPDATE capas
            SET capa_url = :capa_url, cor_aura = :cor_aura
            WHERE game_id = :id
        ");
        $stmtCapa->execute([
            ':id'       => $id,
            ':capa_url' => $input['capa_url'] ?? '',
            ':cor_aura' => $input['cor_aura'] ?? '#71717a',
        ]);

        $pdo->commit();
        echo json_encode(['sucesso' => true]);
        exit;
    }

    if ($method === 'DELETE') {
        $id = (int)($input['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'erro' => 'ID inválido.']);
            exit;
        }

        $stmt =$pdo->prepare("DELETE FROM games WHERE id = :id");
        $stmt->execute([':id' =>$id]);

        echo json_encode(['sucesso' => true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['sucesso' => false, 'erro' => 'Método não suportado.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {$pdo->rollBack();
    }
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}