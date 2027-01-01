<?php
declare(strict_types=1);

namespace Yaniel\Core;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $path, callable $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, callable $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, callable $handler): void
    {
        $path = $this->normalize($path);
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(): void
    {
        $method = Http::method();
        $path = $this->normalize((string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/'));
        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            View::render('errors/404', ['pageTitle' => 'Página no encontrada']);
            return;
        }
        // The forum still needs its route-level retry. The armory already retries
        // its own database operations, so replaying the whole controller duplicates work.
        // Never replay other GET routes or POST handlers: some may have side effects.
        $retryableRead = $method === 'GET' && str_starts_with($path, '/foro');
        if (!$retryableRead) {
            $handler();
            return;
        }

        try {
            $handler();
        } catch (\Throwable $exception) {
            if (!Database::isConnectionFailure($exception)) {
                throw $exception;
            }

            error_log('[router:db-retry] Conexión temporal perdida en ' . $path . '; se reinician las conexiones y se repite la lectura. ' . $exception->getMessage());
            Database::closeAll();
            $handler();
        }
    }

    private function normalize(string $path): string
    {
        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }
}
