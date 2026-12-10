<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $to, int $status = 302): never
    {
        header('Location: ' . $to, true, $status);
        exit;
    }

    public static function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function text(string $body, string $type = 'text/plain', int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: ' . $type . '; charset=utf-8');
        echo $body;
        exit;
    }

    public static function abort(int $status): never
    {
        // Before showing a 404, check the redirects table (old URLs, changed slugs) and 301 if found.
        if ($status === 404) {
            try {
                $target = (new \App\Repositories\RedirectRepository())->findTarget((new Request())->path());
                if ($target) {
                    $qs = $_SERVER['QUERY_STRING'] ?? '';
                    self::redirect($target . ($qs !== '' && !str_contains($target, '?') ? '?' . $qs : ''), 301);
                }
            } catch (\PDOException) {
                // redirects table not migrated yet
            }
        }
        http_response_code($status);
        $isAdmin = str_starts_with((new Request())->path(), '/admin');
        try {
            $template = $status === 404 ? 'site/errors/404.twig' : 'site/errors/error.twig';
            echo View::render($template, ['status' => $status, 'is_admin' => $isAdmin, 'seo' => ['title' => $status === 404 ? 'Page not found' : 'Something went wrong', 'robots' => 'noindex']]);
        } catch (\Throwable) {
            echo $status === 404 ? 'Page not found' : 'Error ' . $status;
        }
        exit;
    }
}
