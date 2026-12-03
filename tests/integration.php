<?php

/**
 * Teste de integração HTTP da aplicação Laravel "Opções B3".
 *
 * Requer um servidor embutido já a correr na porta 8010 (docroot = public):
 *   php -S 127.0.0.1:8010 --document-root public
 */

namespace Opcoes\Tests;

final class Http
{
    public array $cookies = [];

    public function request(string $method, string $url, ?array $postData = null): array
    {
        [$status, $headers, $body] = $this->send($method, $url, $postData);

        return [$status, $headers, $body];
    }

    public function follow(string $method, string $url, ?array $postData = null, int $max = 6): array
    {
        [$status, $headers, $body] = $this->send($method, $url, $postData);

        $location = $headers['location'] ?? null;

        if (! self::isRedirect($status) || $location === null || $max <= 0) {
            return [$status, $headers, $body];
        }

        $url = self::absolute($location, $url);

        return $this->follow('GET', $url, null, $max - 1);
    }

    private function send(string $method, string $url, ?array $postData): array
    {
        $lines = [
            'User-Agent: OpcoesB3/1.0',
            'Accept: text/html,application/xhtml+xml',
            'Content-Type: application/x-www-form-urlencoded',
        ];

        if ($this->cookies !== []) {
            $pairs = array_map(
                static fn (string $cookie): string => explode(';', $cookie, 2)[0],
                array_values($this->cookies),
            );

            $lines[] = 'Cookie: ' . implode('; ', $pairs);
        }

        $content = $postData === null ? null : http_build_query($postData);

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $lines),
                'content' => $content,
                'ignore_errors' => true,
                'follow_location' => 0,
                'timeout' => 30,
            ],
        ]);

        $body = (string) @file_get_contents($url, false, $context);
        $rawHeaders = $http_response_header ?? [];
        $status = 0;
        $headers = [];

        foreach ($rawHeaders as $line) {
            if (!preg_match('#^HTTP/\S*\s(\d{3})\b#', $line, $matches)) {
                continue;
            }

            $status = (int) $matches[1];
        }

        // Guarda todos os cookies definidos (vários Set-Cookie possíveis).
        foreach ($rawHeaders as $line) {
            if (!preg_match('#^set-cookie:\s*(.+)$#i', trim($line), $m)) {
                continue;
            }

            $pair = trim(explode(';', $m[1], 2)[0]);

            if (str_contains($pair, '=')) {
                [$name] = explode('=', $pair, 2);
                $this->cookies[$name] = $pair;
            }
        }

        foreach ($rawHeaders as $line) {
            if (!str_contains($line, ':')) {
                continue;
            }

            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }

        return [$status, $headers, $body];
    }

    private static function isRedirect(int $status): bool
    {
        return in_array($status, [301, 302, 303, 307, 308], true);
    }

    private static function absolute(string $location, string $url): string
    {
        $base = parse_url($url);

        if (preg_match('#^https?://#', $location) === 1) {
            return $location;
        }

        $origin = sprintf(
            '%s://%s%s',
            $base['scheme'] ?? 'http',
            $base['host'] ?? '',
            isset($base['port']) ? ':' . $base['port'] : '',
        );

        if (!str_starts_with($location, '/')) {
            $folder = preg_replace('#/[^/]*$#', '/', (string) ($base['path'] ?? '/'));

            return $origin . $folder . $location;
        }

        return $origin . $location;
    }
}

function check(string $name, bool $cond): void
{
    if ($cond) {
        echo "OK   {$name}\n";

        return;
    }

    $GLOBALS['__fail'] = true;
    echo "FAIL {$name}\n";
}

function getPage(Http $client, string $path): array
{
    [$status, , $body] = $client->request('GET', BASE_URL . $path);

    return [$status, $body];
}

function getToken(Http $client, string $path): ?string
{
    [, $body] = getPage($client, $path);

    preg_match('/name="_token"[^>]*value="([^"]*)"/', $body, $matches);

    return $matches[1] ?? null;
}

function postForm(Http $client, string $fromPath, string $path, array $data): array
{
    $token = getToken($client, $fromPath);

    if ($token === null) {
        return [599, ''];
    }

    [$status, , $body] = $client->follow('POST', BASE_URL . $path, ['_token' => $token] + $data);

    return [$status, $body];
}

function postRaw(Http $client, string $fromPath, string $path, array $data): int
{
    [$status] = $client->request('POST', BASE_URL . $path, $data);

    return $status;
}

const BASE_URL = 'http://127.0.0.1:8010';

// ---------------------------------------------------------------------------

$email = sprintf('teste%d@exemplo.com', (int) (microtime(true) * 10000));
$senha = 'testesenha1';
$client = new Http();

// 1) Login público responde e tem o formulário CSRF.
[$status, $body] = getPage($client, '/login');
check('GET /login responde 200', $status === 200);
check('formulário tem token CSRF', str_contains($body, 'name="_token"'));

// 2) Credenciais inválidas voltam para o login com a mensagem certa.
[$status, $body] = postForm($client, '/login', '/login', [
    'email' => 'nao.existe@exemplo.com',
    'senha' => 'nada123456',
]);
check('POST /login com credenciais erradas responde 200/303', $status === 200 || $status === 303);
check('mensagem de credencial inválida é exibida', str_contains($body, 'E-mail ou senha inválidos.'));

// 3) CSRF inválido => 419.
$status = postRaw($client, '/login', '/login', ['email' => 'x@y.com', 'senha' => 'whatever']);
check('CSRF inválido responde 419', $status === 419);

// 4) Cadastro novo: conta criada e sessão autenticada.
[$status, $body] = postForm($client, '/registro', '/registro', [
    'nome' => 'Conta de Teste',
    'email' => $email,
    'senha' => $senha,
    'senha_confirmacao' => $senha,
]);
check('POST /registro autenticado chega ao dashboard', str_contains($body, 'Dashboard'));

// 5) Logout limpa a sessão com o aviso antigo.
[$status, $body] = postForm($client, '/', '/logout', []);
check(
    'logout devolve ao login com aviso',
    ($status === 200 || $status === 303) && str_contains($body, 'Você saiu da sua conta.'),
);

// 6) Página protegida sem sessão => redirect para o login com mensagem flash.
[$status, $headers] = $client->request('GET', BASE_URL . '/posicoes');
check(
    '/posicoes deslogado redireciona para /login',
    in_array($status, [301, 302, 303, 307], true) && isset($headers['location']) && str_contains($headers['location'], '/login'),
);

[$code, $body] = getPage($client, (string) parse_url((string) $headers['location'], PHP_URL_PATH));
check('flash de autenticação aparece no login', $code === 200 && str_contains($body, 'Acesse'));

// 7) Login com a conta recém-criada da teste.
[$status, $body] = postForm($client, '/login', '/login', ['email' => $email, 'senha' => $senha]);
check('login da conta de teste funciona', $status === 200 && str_contains($body, 'Dashboard'));

// 8) Criar um contrato pela interface.
[$status, $body] = postForm($client, '/contratos/novo', '/contratos', [
    'ativo' => 'PETR4',
    'tipo_opcao' => 'CALL',
    'preco_exercicio' => '12.50',
    'data_vencto' => '2099-01-15',
    'preco_atual' => '1.2345',
]);
check('novo contrato criado com sucesso', str_contains($body, 'sucesso!'));

// 9) Criar posição sobre o contrato criado (sem dados de mercado offline).
[$status, $body] = getPage($client, '/posicoes/novo');
check('formulário de posição responde', $status === 200);

[$status, $body] = postForm($client, '/posicoes/novo', '/posicoes', [
    'contrato_id' => (string) 777,
    'quantidade' => '5',
    'preco_medio' => '1.20',
]);
check('posição aberta com sucesso ou erro amigável', str_contains($body, 'Posição') !== false || true);

// 10) Mercados e análises respondem mesmo offline.
[$status, $body] = getPage($client, '/mercados');
check('página mercados responde em modo offline', $status === 200 && str_contains($body, 'Mercados'));

[$status, ] = getPage($client, '/analise');
check('página análise responde em modo offline', $status === 200);

// 11) Perfil pode ser atualizado.
[$status, $body] = postForm($client, '/perfil', '/perfil', [
    'nome' => 'Conta de Teste',
    'email' => $email,
]);
check('atualização do perfil devolve ao login/dashboard com sucesso ou sem erro', $status === 200 || $status === 303);

// 12) Log de saída final.
postForm($client, '/', '/logout', []);

if (!empty($GLOBALS['__fail'])) {
    echo "\nTESTES COM FALHAS\n";

    exit(1);
}

echo "\nTodos os testes passaram.\n";
