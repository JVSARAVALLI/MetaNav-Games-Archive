# 🎭 MetaNav — Games Archive

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MYSQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![REST API](https://img.shields.io/badge/REST_API-FF5733?style=for-the-badge&logo=postman&logoColor=white)
![OpenXBL](https://img.shields.io/badge/OPENXBL_API-107C10?style=for-the-badge&logo=xbox&logoColor=white)
![Steam Web API](https://img.shields.io/badge/STEAM_WEB_API-1b2838?style=for-the-badge&logo=steam&logoColor=white)
![RAWG API](https://img.shields.io/badge/RAWG_API-7C3AED?style=for-the-badge&logo=databricks&logoColor=white)
![JavaScript](https://img.shields.io/badge/JAVASCRIPT-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)
![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)

> **Projeto Full-Stack & Modelagem de Banco de Dados Relacional**
> Desenvolvido por **João Vitor do Nascimento Saravalli**
> 🃏 *Inspirado na interface e no conceito do **Metaverse Navigator (MetaNav)** de Persona 5 — Take Your Time.*
> 🔗 **Integrações de API:** [OpenXBL API (xbl.io)](https://xbl.io) • [Steam Web API](https://steamcommunity.com/dev) • [RAWG API](https://rawg.io/apidocs)

---

## 📋 Sobre o Projeto

O **MetaNav — Games Archive** é uma aplicação web full-stack pessoal projetada para catalogar, gerenciar e analisar estatisticamente uma biblioteca de jogos. Inspirado no aplicativo misterioso dos *Phantom Thieves*, o sistema combina uma interface escura de alto contraste (*personal game archive*) com **auras dinâmicas personalizadas por capa**, transformando dados de tempo de jogo, conquistas e Gamerscore em painéis visuais interativos.

A arquitetura integra um banco de dados relacional em **MySQL** (normalizado em 3 tabelas com integridade referencial e `CHECK` constraints), uma **API REST própria em PHP com PDO** e três integrações assíncronas para sincronização automática: **OpenXBL API** (Xbox Live), **Steam Web API** (biblioteca, minutos jogados e conquistas) e **RAWG API** (preenchimento automático de metadados faltantes como ano de lançamento, gênero e capa).

> **⚠️ Nota sobre Segurança e Dados de Exemplo:**
> Os arquivos reais com credenciais do MySQL, chaves das APIs (OpenXBL, Steam e RAWG) e registros pessoais de jogos (pasta `api/`, `database/db.sql`, `database/inserts.db.sql` e `.env`) são protegidos pelo `.gitignore`. O repositório disponibiliza templates públicos em `api_examples/` (`api_jogos.example.php`, `sync_xbox.example.php`, `sync_steam.example.php`, `sync_rawg.example.php`) e `database.example.sql` para fácil reprodução local.

---

## ⚙️ Arquitetura e Módulos do Sistema

A aplicação segue uma arquitetura cliente-servidor desacoplada baseada em **HTML5 / CSS3 / JavaScript Vanilla** no front-end e **API RESTful em PHP (PDO)** no back-end, comunicando-se exclusivamente via JSON.

```text
[ Navegador (HTML5 / CSS3 / JS) ]
        │
        ├── fetch('api/api_jogos.php')        ──►  CRUD (GET / POST / PUT / DELETE)  ──►  [ MySQL: games_statics ]
        │   (ou '../api/api_jogos.php' em /pages)
        │
        ├── fetch('../api/sync_xbox.php')     ──►  cURL + X-Authorization            ──►  [ OpenXBL API (xbl.io) ]
        │                                                └── Atualiza jogos, conquistas e Gamerscore no MySQL
        │
        ├── fetch('../api/sync_steam.php')    ──►  cURL + Steam Web API Key          ──►  [ Steam Web API ]
        │                                                └── Importa biblioteca, tempo jogado e conquistas
        │
        └── fetch('../api/sync_rawg.php')     ──►  cURL + RAWG API Key               ──►  [ RAWG API ]
                                                         └── Preenche ano, gênero e capa faltantes no MySQL
