# 🎮 Games Statics — Catálogo e Painel Estatístico de Jogos

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![REST API](https://img.shields.io/badge/REST_API-FF5733?style=for-the-badge&logo=fastapi&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)
![Xbox](https://img.shields.io/badge/OpenXBL_API-107C10?style=for-the-badge&logo=xbox&logoColor=white)

> **Projeto Full-Stack & Modelagem de Banco de Dados Relacional**  
> Desenvolvido por **João Vitor do Nascimento Saravalli**  
> 🔗 Integração de Conquistas e Gamerscore: [OpenXBL API (xbl.io)](https://xbl.io/)

---

## 📋 Sobre o Projeto

O **Games Statics** é uma aplicação web *full-stack* pessoal projetada para catalogar, gerenciar e analisar estatisticamente uma biblioteca de jogos. Combinando uma interface escura de alto contraste (*personal game archive*) com **auras dinâmicas personalizadas por capa**, a plataforma transforma dados de tempo de jogo, conquistas e *Gamerscore* em painéis visuais interativos.

A arquitetura integra um banco de dados relacional em **MySQL** (normalizado em 3 tabelas com integridade referencial e `CHECK` constraints), uma **API REST própria em PHP com PDO** e uma integração assíncrona com a **OpenXBL API** para sincronização automática de progresso do ecossistema Xbox.

> ⚠️ **Nota sobre Segurança e Dados de Exemplo:**  
> Os arquivos reais com credenciais do MySQL, chave da API OpenXBL e registros pessoais de jogos (`api/api_jogos.php`, `api/sync_xbox.php`, `database/db.sql`, `database/inserts.db.sql` e `.env`) são protegidos pelo `.gitignore`. O repositório disponibiliza templates públicos (`.example.php` e `database.example.sql`) para fácil reprodução local.

---

## ⚙️ Arquitetura e Módulos do Sistema

A aplicação segue uma arquitetura cliente-servidor desacoplada baseada em **HTML5 / CSS3 / JavaScript Vanilla** no front-end e **API RESTful em PHP (PDO)** no back-end, comunicando-se exclusivamente via **JSON**.

```text
[ Navegador (HTML5 / CSS3 / JS) ]
        │
        ├── fetch('api/api_jogos.php')        ──►  CRUD (GET / POST / PUT / DELETE)  ──►  [ MySQL: games_statics ]
        │   (ou '../api/api_jogos.php' em /pages)
        │
        └── fetch('../api/sync_xbox.php')     ──►  cURL + X-Authorization            ──►  [ OpenXBL API (xbl.io) ]
                                                        │
                                                        ▼
                                              Atualiza `conquistas` no MySQL
```

| Módulo / Página | Caminho | Escopo Operacional e Principais Regras |
| :--- | :--- | :--- |
| 🏠 **Catálogo Principal** | `index.html` | Grade de cards com aura dinâmica (`--aura-color`), filtros em memória (`TODOS`, `Zerado`, `Jogando`, `Competitivo`, `Pretendo Jogar`, `Escanteado`), carrossel **Hall of Fame // 100%** e modais nativos `<dialog>` para visualização detalhada e edição/cadastro (CRUD). |
| 📊 **Estatísticas** | `pages/estatisticas.html` | Dashboard analítico calculado no cliente: KPIs globais (total de jogos, horas totais, média por jogo, jogos 100%, soma de conquistas e taxa geral), barras de distribuição por status, ranking **Top 5 Mais Jogados** e tempo acumulado por gênero (Top 8). |
| 🏷️ **Classificações** | `pages/classificacoes.html` | Guia visual estático que documenta as regras de negócio de cada badge (`Zerado 100%`, `Zerado`, `Jogando`, `Competitivo`, `Pretendo Jogar` e `Escanteado`) utilizando os mesmos componentes visuais do catálogo. |
| ⚙️ **Configurações** | `pages/configuracoes.html` | Painel de integração com gatilho assíncrono para `../api/sync_xbox.php`, com trava anti-duplo clique (`.is-loading`) e feedback visual dinâmico em `#xboxSyncStatus`. |

### Princípio de Navegação e Caminhos Relativos
- A página principal (`index.html`) reside na **raiz** do projeto, referenciando recursos diretamente (`assets/css/style.css` e `api/api_jogos.php`).
- As páginas secundárias residem em `pages/`, utilizando `../` para retornar à raiz ao carregar o CSS (`../assets/css/style.css`) e consumir as APIs (`../api/api_jogos.php` e `../api/sync_xbox.php`).

---

## 🗄️ Modelagem do Banco de Dados (`games_statics`)

O banco utiliza `utf8mb4` com collation `utf8mb4_unicode_ci` e é normalizado em **3 tabelas** com relacionamento **1:1** a partir da entidade principal `games`, garantindo integridade referencial com **`ON DELETE CASCADE`**:

| Tabela | Tipo | Principais Colunas e Regras |
| :--- | :--- | :--- |
| **`games`** | Entidade Principal | `id` (`INT`, `AUTO_INCREMENT`, `PK`), `nome`, `descricao`, `genero`, `empresa` (default `'PLACEHOLDER'`), `ano` (`YEAR NULL`) e `criado_em` (`TIMESTAMP`). |
| **`conquistas`** | Progresso e Métricas | `game_id` (`INT`, `UNIQUE`, `FK → games.id`), `status` (`ENUM`: `'Zerado'`, `'Pretendo Jogar'`, `'Escanteado'`, `'Jogando'`, `'Competitivo'`), `minutos_jogados` (`INT UNSIGNED`), `desbloqueadas`, `total_conquistas`, `gamerscore_atual` e `gamerscore_total`. |
| **`capas`** | Identidade Visual | `game_id` (`INT`, `UNIQUE`, `FK → games.id`), `capa_url` (`VARCHAR(500)`) e `cor_aura` (`VARCHAR(7)`, default `'#71717a'`). |

> **Regra de Integridade no SGBD:** o tempo é armazenado em **minutos** (`INT UNSIGNED`) para evitar perda de precisão decimal em somas e permitir conversão exata para `Xh YYm` no front-end. Além disso, a tabela `conquistas` impõe uma validação direta no MySQL:
> ```sql
> CONSTRAINT chk_conquistas_validas
>   CHECK (desbloqueadas <= total_conquistas OR total_conquistas = 0)
> ```

---

## 🔌 Lógica do Back-end (APIs PHP)

### 1. CRUD Transacional de Jogos (`api/api_jogos.php`)
Toda a comunicação utiliza **PDO** com *Prepared Statements* (`ATTR_EMULATE_PREPARES => false`) para proteção contra SQL Injection:

| Método | Comportamento e Regra |
| :--- | :--- |
| **`GET`** | Executa um `LEFT JOIN` entre `games`, `conquistas` e `capas` ordenado por `g.id DESC`. Itera sobre o resultado no próprio PHP para devolver o array `jogos` e o objeto agregado `estatisticas` (`total`, `zerados` e `horas` inteiras). |
| **`POST`** | Abre uma transação (`beginTransaction()`), insere em `games`, captura o `lastInsertId()` e insere nas tabelas filhas `conquistas` e `capas`. Em caso de falha, executa `rollBack()` para impedir registros órfãos. |
| **`PUT`** | Recebe o `id` no payload JSON e atualiza de forma atômica as três tabelas dentro de uma única transação. |
| **`DELETE`** | Remove apenas a linha correspondente em `games`. As linhas relacionadas em `conquistas` e `capas` são eliminadas automaticamente pelo `ON DELETE CASCADE`. |

### 2. Sincronização Automática Xbox (`api/sync_xbox.php`)
1. Valida se a `$apiKey` foi configurada (impedindo chamadas inválidas com o placeholder).
2. Dispara uma requisição **cURL** (`GET`) para `https://xbl.io/api/v2/achievements` com os cabeçalhos `X-Authorization: <chave>`, `Accept: application/json` e `Accept-Language: pt-BR`.
3. Carrega os jogos locais (`SELECT id, nome FROM games`) e faz o cruzamento (*matching*) normalizando os nomes com `mb_strtolower(trim(...))`.
4. Para cada título correspondente encontrado, executa um `UPDATE` em `conquistas` atualizando `desbloqueadas`, `gamerscore_atual` e `gamerscore_total`.
5. Retorna um JSON com o resumo da operação: `atualizados` e `total_xbox`.

---

## ✨ Principais Funcionalidades & Regras Visuais

### 🏆 Efeito Prismático (`getStatusClass`) & Hall of Fame // 100%
- **Classificação dinâmica:** a função avalia se o título atingiu **100% das conquistas** (`total_conquistas > 0 && desbloqueadas >= total_conquistas`).
  - `Zerado` ou `Competitivo` com **100%** → classe `.status-zerado` (efeito *rainbow* / prismático).
  - `Zerado` **abaixo de 100%** → classe `.status-zerado-normal` (visual neutro).
  - Demais status recebem suas cores base individuais.
- **Carrossel `renderCompletedMarquee()`:** filtra apenas jogos `Zerado` ou `Competitivo` com 100% e renderiza as miniaturas em rolagem horizontal contínua em `.marquee-track`. Se não houver jogos, desativa a animação e exibe *"Nenhum jogo 100% ainda"*.

### 🎨 Aura Dinâmica e Modais Nativos (`<dialog>`)
- **Aura Individual:** cada `<article class="game-card">` recebe `style="--aura-color: <hex>"`, permitindo que o CSS aplique brilho personalizado sem classes estáticas para cada cor.
- **Modal de Detalhes (`#detailsModal`):** acionado ao clicar no card. Calcula a porcentagem de conquistas, a dedicação usando **100 horas (`6000` minutos)** como referência máxima para o anel circular e exibe/oculta automaticamente a barra de **Gamerscore (Xbox)** quando `gamerscore_total > 0`.
- **Modal de Edição/Cadastro (`#gameModal`):** unifica criação (`POST`), edição (`PUT`) e exclusão (`DELETE` com confirmação). Valida `desbloqueadas <= total_conquistas` no cliente e atualiza a **prévia da capa e a cor da aura em tempo real**, tratando URLs inválidas via evento `error` na `<img>`.

---

## 📂 Estrutura de Diretórios

```text
games_statics/
├── index.html                    # Página principal (catálogo, filtros, modais e marquee 100%)
├── pages/
│   ├── estatisticas.html         # Dashboard analítico (KPIs, status, Top 5 e gêneros)
│   ├── classificacoes.html       # Documentação visual das regras de status e destaque 100%
│   └── configuracoes.html        # Painel de integrações e gatilho de sincronização Xbox
├── assets/
│   └── css/
│       └── style.css             # Estilização global, temas, auras dinâmicas e responsividade
├── api/
│   ├── api_jogos.php             # [Local / Ignorado] API real com credenciais do MySQL
│   ├── api_jogos.example.php     # Template público da API de CRUD
│   ├── sync_xbox.php             # [Local / Ignorado] Sincronização real com a chave OpenXBL
│   └── sync_xbox.example.php     # Template público da integração Xbox
├── database/
│   ├── db.sql                    # [Local / Ignorado] Script pessoal do banco
│   ├── inserts.db.sql            # [Local / Ignorado] Inserts pessoais dos jogos
│   └── database.example.sql      # Schema completo + 3 jogos de exemplo (placeholders)
├── .gitignore                    # Bloqueia envio de credenciais e dados pessoais
└── README.md                     # Documentação do projeto
```

---

## 🔒 Segurança e Proteção de Credenciais

O arquivo `.gitignore` bloqueia automaticamente o envio de chaves de API, senhas do banco e dados pessoais para o repositório público:

```gitignore
api/sync_xbox.php
api/api_jogos.php
database/db.sql
database/inserts.db.sql
.env
```

Apenas os templates `.example.php` e `database.example.sql` são versionados.

---

## 🚀 Como Executar Localmente

1. **Importe o banco de dados:**  
   Execute o script `database/database.example.sql` no seu servidor MySQL (phpMyAdmin, Workbench ou CLI) para criar o banco `games_statics`, as 3 tabelas e os 3 jogos de exemplo.

2. **Configure as APIs:**  
   Na pasta `api/`, copie os templates removendo o sufixo `.example`:
   - `api/api_jogos.example.php` → `api/api_jogos.php`
   - `api/sync_xbox.example.php` → `api/sync_xbox.php`

   Preencha `$user` e `$pass` do seu MySQL em ambos os arquivos. Para habilitar a sincronização com o Xbox, gere uma chave gratuita em [xbl.io](https://xbl.io/) e preencha `$apiKey` em `api/sync_xbox.php`.

3. **Inicie o servidor PHP:**  
   Na raiz do projeto (`games_statics/`), execute:
   ```bash
   php -S localhost:8000
   ```
   Acesse `http://localhost:8000/index.html` no navegador.