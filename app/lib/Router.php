<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $p, callable $h): void { $this->routes[] = ['GET', $p, $h]; }
    public function post(string $p, callable $h): void { $this->routes[] = ['POST', $p, $h]; }
    /** POST route authenticated by its own token (e.g. one-click unsubscribe), so no session CSRF check. */
    public function postToken(string $p, callable $h): void { $this->routes[] = ['POST', $p, $h, true]; }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim(rawurldecode($path), '/');
        foreach ($this->routes as $r) {
            [$m, $pattern, $h] = $r;
            if ($m !== $method && !($m === 'GET' && $method === 'HEAD')) { continue; }
            $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern === '/' ? '/' : rtrim($pattern, '/')) . '$#';
            if (preg_match($re, $path, $mm)) {
                if ($method === 'POST' && empty($r[3])) { csrf_check(); }
                $args = array_filter($mm, 'is_string', ARRAY_FILTER_USE_KEY);
                $h(...array_values($args));
                return;
            }
        }
        abort(404);
    }
}
