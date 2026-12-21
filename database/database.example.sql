CREATE DATABASE IF NOT EXISTS games_statics
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE games_statics;

-- 1. Tabela principal de jogos
CREATE TABLE IF NOT EXISTS games (
  id INT NOT NULL AUTO_INCREMENT,
  nome VARCHAR(255) NOT NULL DEFAULT 'PLACEHOLDER',
  descricao VARCHAR(500) NOT NULL DEFAULT 'PLACEHOLDER',
  genero VARCHAR(100) NOT NULL DEFAULT 'PLACEHOLDER',
  empresa VARCHAR(100) NOT NULL DEFAULT 'PLACEHOLDER',
  ano YEAR NULL,
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- 2. Tabela de progresso, conquistas e Gamerscore (Xbox)
CREATE TABLE IF NOT EXISTS conquistas (
  id INT NOT NULL AUTO_INCREMENT,
  game_id INT NOT NULL UNIQUE,
  status ENUM(
    'Zerado',
    'Pretendo Jogar',
    'Escanteado',
    'Jogando',
    'Competitivo'
  ) NOT NULL DEFAULT 'Pretendo Jogar',
  minutos_jogados INT UNSIGNED NOT NULL DEFAULT 0,
  desbloqueadas INT UNSIGNED NOT NULL DEFAULT 0,
  total_conquistas INT UNSIGNED NOT NULL DEFAULT 0,
  gamerscore_atual INT UNSIGNED NOT NULL DEFAULT 0,
  gamerscore_total INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_conquistas_game
    FOREIGN KEY (game_id) REFERENCES games(id)
    ON DELETE CASCADE,
  CONSTRAINT chk_conquistas_validas
    CHECK (desbloqueadas <= total_conquistas OR total_conquistas = 0)
) ENGINE=InnoDB;

-- 3. Tabela de capas e cor da aura
CREATE TABLE IF NOT EXISTS capas (
  id INT NOT NULL AUTO_INCREMENT,
  game_id INT NOT NULL UNIQUE,
  capa_url VARCHAR(500) NOT NULL,
  cor_aura VARCHAR(7) NOT NULL DEFAULT '#71717a',
  PRIMARY KEY (id),
  CONSTRAINT fk_capas_game
    FOREIGN KEY (game_id) REFERENCES games(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================================================
-- DADOS DE EXEMPLO (PLACEHOLDERS) PARA TESTE
-- =========================================================
INSERT INTO games (nome, descricao, genero, empresa, ano) VALUES
('Jogo Exemplo 1', 'Descrição de exemplo para um jogo 100% concluído.', 'Ação / Aventura', 'Estúdio A', 2024),
('Jogo Exemplo 2', 'Descrição de exemplo para um jogo em progresso.', 'RPG / Turnos', 'Estúdio B', 2025),
('Jogo Exemplo 3', 'Descrição de exemplo para um jogo competitivo.', 'FPS / Tático', 'Estúdio C', 2023);

INSERT INTO conquistas (
  game_id, status, minutos_jogados, desbloqueadas, total_conquistas, gamerscore_atual, gamerscore_total
) VALUES
(1, 'Zerado', 1800, 40, 40, 1000, 1000),
(2, 'Jogando', 960, 18, 50, 350, 1000),
(3, 'Competitivo', 4200, 30, 48, 620, 1000);

INSERT INTO capas (game_id, capa_url, cor_aura) VALUES
(1, 'https://via.placeholder.com/300x400/1d4ed8/ffffff?text=Jogo+Exemplo+1', '#3b82f6'),
(2, 'https://via.placeholder.com/300x400/065f46/ffffff?text=Jogo+Exemplo+2', '#10b981'),
(3, 'https://via.placeholder.com/300x400/991b1b/ffffff?text=Jogo+Exemplo+3', '#ef4444');