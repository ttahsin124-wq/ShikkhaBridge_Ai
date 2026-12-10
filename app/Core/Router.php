<?php
class Router
{
    private array $routes = [];

    public function add(string $method, string $pattern, array $handler): void
    {
        // one pass, so the {64} inside a replacement is not itself turned into a number placeholder
        $regex = preg_replace_callback('#\{([a-z0-9]+)\}#i', fn($m) => match ($m[1]) {
            'token' => '([a-f0-9]{64})',
            'mcpkey' => '(sbmcp_[a-f0-9]{48})',
            default => '(\d+)',
        }, $pattern);
        $this->routes[] = [$method, '#^' . $regex . '$#', $handler];
    }

    public function get(string $p, array $h): void { $this->add('GET', $p, $h); }
    public function post(string $p, array $h): void { $this->add('POST', $p, $h); }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
        $base = base_path();
        if ($base !== '' && str_starts_with($path, $base)) $path = substr($path, strlen($base));
        $path = '/' . trim($path, '/');

        foreach ($this->routes as [$m, $regex, $handler]) {
            if ($m === $method && preg_match($regex, $path, $matches)) {
                // /mcp is called by AI clients with a bearer token (or a key in the URL) and no cookies, so CSRF does not apply
                $isMcp = $path === '/mcp' || str_starts_with($path, '/mcp/k/');
                if ($method === 'POST' && !$isMcp && !Csrf::verify()) {
                    (new ErrorController())->show(419);
                    return;
                }
                array_shift($matches);
                [$class, $action] = $handler;
                $args = array_map(fn($x) => strlen($x) < 64 && ctype_digit($x) ? (int)$x : $x, $matches);
                (new $class())->$action(...$args);
                return;
            }
        }
        (new ErrorController())->show(404);
    }
}
