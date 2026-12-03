# Trabalho PHP - Sistema de Controle de Opções e Posições B3

O sistema é uma aplicação web desenvolvida para a disciplina de Linguagens de Programação Web, originalmente construída em PHP puro e reescrita em **Laravel**. O seu objetivo é permitir a autenticação de usuários, gestão de contratos de opções B3 (`CALL` e `PUT`), controle de posições financeiras ativas e encerradas, histórico de transações, análise de risco (Black-Scholes, gregos, benchmark e Fama-French) e visualização de estatísticas de mercado via Yahoo Finance.

> Tudo o que diz respeito ao *runtime* (`composer`, `artisan`, `.env`, etc.) acontece dentro da pasta `htdocs/`. A pasta `oldhtdocs/` é mantida apenas como referência histórica da aplicação anterior.

## Integrantes e Atividades

- **Ian Carlos (iancfa):**
#### Trabalho 1

Implementação completa do módulo de Contratos/Opções (`ContractController`), abrangendo operações de criação, edição e listagem. Responsável pelo suporte a rotas bilíngues (PT/EN), integração do token CSRF nos formulários de contratos, persistência de dados antigos no formulário em caso de erro de validação (`old input`) e gestão de mensagens temporárias de feedback (`Session::flash`).

#### Trabalho 2

Responsável pela garantia de qualidade (QA), testes de ambiente e documentação técnica. Realizou a auditoria de código, corrigindo erros pontuais.

#### Trabalho 3

Responsável pela auditoria de código, garantia de qualidade (QA), testes de ambiente e atualização da documentação (`README.md`).

- **Geraldo Nascimento (geraldog):**
#### Trabalho 1

Desenvolvimento da infraestrutura, arquitetura de dados e integração financeira avançada. Implementou a biblioteca `php-finance`, a calculadora do modelo Black-Scholes, a renderização de gráficos, a paginação global do sistema e refatorou os controladores, rotas e a gestão do CSRF em diversos formulários.

#### Trabalho 2

Desenvolvimento da infraestrutura, arquitetura de dados e integração financeira avançada. Implementou a biblioteca `php-finance`, a calculadora do modelo Black-Scholes, a renderização de gráficos, a paginação global do sistema e refatorou os controladores, rotas e a gestão do CSRF em diversos formulários.

#### Trabalho 3

Implementou os módulos de Contratos (`ContractController` e templates Blade), Posições (`PositionController`, rotas e ajustes no `Pager`) e Transações (`TransactionController` e rotas). Configurou o cache financeiro padrão, suíte de testes de integração HTTP e a importação do seed histórico em SQL (`database/sql/seed.sql` e comando `app:import-sql`).

- **Mateus Hahn (mateushahndev):**
#### Trabalho 1

Concepção e construção da interface gráfica (UI) e experiência visual do sistema. Criação da folha de estilos CSS (`styles.css`), do template de layout principal (`layout.php`), da página de erro 404 personalizada e de todas as views HTML/PHP (telas de login, registro, formulários e tabelas de exibição de dados).

#### Trabalho 2

Concepção estrutural e construção da interface gráfica (UI/UX). Configurou o ambiente base com Composer (autoload PSR-4), desenvolveu os templates de layout, o menu de navegação, a estilização CSS global e implementou a primeira versão analítica da calculadora de opções e do `AnalysisController`.

#### Trabalho 3

Realizou o bootstrap da migração do projeto para Laravel (`composer.json`, configurações, migrations, assets e `.gitignore`), implementou os Models Eloquent (`User`, `Position`, `Transaction`) e utilitários (`helpers`, `Pager`). Desenvolveu a autenticação, perfil e dashboard com layouts Blade, o módulo de Mercados com integração ao Yahoo Finance e estatísticas (Sharpe, Sortino, VaR) e a página de Análise com gregos, benchmark e modelo Fama-French.

## Particularidades do Sistema

- **Arquitetura Laravel (PHP 8.4+):** Reescrito sobre Laravel com Models Eloquent puros (`app/Models`), controllers dedicados (`app/Http/Controllers`), views Blade (`resources/views`) e persistência no PostgreSQL com constraints `CHECK` definidas nas migrations.
- **Gestão de Dependências e Motor Financeiro:** Integração via Composer da biblioteca `academe/php-finance`, cliente HTTP Guzzle e cache em disco (`storage/finance/cache`) para cotações do Yahoo Finance, modelo Black-Scholes, gregos, beta/alpha e Fama-French.
- **Autenticação, Sessão e Segurança CSRF:** Proteção nativa contra Cross-Site Request Forgery via `@csrf` em todos os formulários POST, senhas em bcrypt (`senha_hash`), sessões em arquivo (`SESSION_DRIVER=file`) com cookies `SameSite=strict` assinados (`APP_KEY`) e rotas protegidas pelos middlewares `auth` e `guest`.
- **Importação de Seed Histórico via Artisan:** Comando customizado `php artisan app:import-sql` para executar o `seed.sql` herdado da aplicação anterior e reajustar automaticamente as *sequences* (`SERIAL`) do PostgreSQL para o `MAX(id)` de cada tabela.

## Estrutura do Projeto (`htdocs/`)

- `app/Models/` — Models Eloquent (`User`, `Contract`, `Position`, `Transaction`) sem escrita automática de timestamps.
- `app/Http/Controllers/` e `routes/web.php` — Controladores e rotas mantidas da aplicação original (incluindo `/preview-bs` como endpoint AJAX do Black-Scholes).
- `app/Support/helpers.php` — Funções globais carregadas via `autoload.files`: `money()`, `br_date()` e `flash()`.
- `app/Support/Finance/` — Motor financeiro (`Online`, `Fetcher`, `YahooChartFetcher`, `MarketData`, `Options`, `Analysis`, `ReferenceRates`).
- `resources/views/` — Views Blade (`layouts/main.blade.php`, `layouts/auth.blade.php` e templates por módulo).
- `public/assets/` — CSS e JavaScript da interface (painel Black-Scholes e gráficos `<canvas class="price-chart">`).
- `tests/integration.php` — Testes de integração HTTP contra o servidor local.

## Instalação e Configuração

### Pré-requisitos

| Requisito | Versão / Detalhe | Observação |
| :--- | :--- | :--- |
| **PHP** | 8.4+ (testado em 8.5.x) | Exigido no `composer.json` |
| **Extensões PHP** | `pdo_pgsql`, `pgsql`, `curl`, `zip`, `mbstring`, `openssl`, `intl`, `fileinfo`, `tokenizer`, `xml` | `ext-pdo`, `ext-curl` e `ext-zip` declaradas no `composer.json` |
| **Composer** | 2.x | Gerenciador de dependências PHP |
| **PostgreSQL** | 14+ (porta padrão `5432`) | Banco de dados padrão do projeto |
| **Git** | Qualquer versão recente | Clonagem do repositório |

### Passo a Passo

1. **Clonar o repositório e instalar dependências:**
```bash
git clone https://github.com/mateushahndev/trabalho-php.git
cd trabalho-php/htdocs
composer update --no-interaction
composer dump-autoload --no-interaction
```

2. **Configurar o Banco de Dados no PostgreSQL:**

Crie o banco de dados e o utilizador de conexão (role) utilizando o terminal ou o pgAdmin:

```sql

CREATE DATABASE opcoes_b3;

CREATE USER opcoes_user WITH PASSWORD 'quie/b7Aevi0UoXioKoo';

GRANT CONNECT ON DATABASE opcoes_b3 TO opcoes_user;

ALTER DATABASE opcoes_b3 OWNER TO opcoes_user;

```

3. **Configurar o arquivo `.env` e gerar a chave da aplicação:**
   Na pasta `htdocs/`:
```bash
cp .env.example .env
php artisan key:generate
```
   Abra o `.env` e preencha `DB_PASSWORD` com a mesma senha definida no Passo 2 (`quie/b7Aevi0UoXioKoo`).

4. **Garantir pastas de escrita em `storage/` e `bootstrap/cache` (Linux/macOS):**
```bash
mkdir -p storage/framework/cache/data \
         storage/framework/views \
         storage/framework/sessions \
         storage/logs \
         bootstrap/cache \
         storage/finance/cache
chmod 775 bootstrap/cache storage storage/framework storage/framework/* storage/finance/cache
```

5. **Executar as Migrations e importar o Seed histórico:**
   As tabelas (`usuarios`, `contratos`, `posicoes`, `transacoes`) são criadas pelas migrations do Laravel:
```bash
php artisan migrate --force
```
   Em seguida, importe os dados de demonstração da aplicação antiga usando o comando Artisan customizado (que também reajusta as *sequences* do PostgreSQL):
```bash
php artisan app:import-sql database/sql/seed.sql --force
```
   *(As credenciais das contas de demonstração estão comentadas no topo do arquivo `htdocs/database/sql/seed.sql`.)*

   Comandos opcionais de verificação do ambiente:
```bash
php artisan about
php artisan route:list --path=login
```

6. **Iniciar o Servidor da Aplicação:**
   A partir de `htdocs/`, suba o servidor embutido na porta `8010`:
```bash
composer serve
# equivalente manual:
php -S 127.0.0.1:8010 -t public
```

7. **Acessar no Navegador:**
   Abra `http://127.0.0.1:8010` para acessar o sistema, fazer login com uma conta de demonstração ou criar um novo usuário.

8. **Executar os Testes de Integração HTTP (opcional):**
   Com o servidor rodando em `http://127.0.0.1:8010` em outro terminal, execute:
```bash
composer test
```
   O script `tests/integration.php` valida fluxos reais (login, logout, CSRF, rotas protegidas e cadastro de contratos), exibindo `OK`/`FAIL` para cada etapa.

### Reset de Dados durante o Desenvolvimento

Para limpar o banco, recriar todas as tabelas do zero e reimportar o seed inicial:

```bash
php artisan migrate:fresh --force
php artisan app:import-sql database/sql/seed.sql --force
```
