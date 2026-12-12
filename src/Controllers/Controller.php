<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;

abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function view(string $template, array $data = []): void
    {
        header('Content-Type: text/html; charset=utf-8');
        echo View::render($template, $data);
    }

    protected function redirect(string $to): never
    {
        Response::redirect($to);
    }

    protected function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        Response::redirect($ref && self::isSameHost($ref) ? $ref : $fallback);
    }

    public static function isSameHost(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        // Compare against the configured host, not the request's Host header
        // which an attacker can poison to make an external URL look "local".
        $appUrl = (string) \App\Core\Env::get('APP_URL', '');
        $current = strtolower((string) (parse_url($appUrl, PHP_URL_HOST)
            ?: explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]));
        return $host !== '' && $host === $current;
    }

    /** Validate POST data; on failure flash errors + old input and go back. */
    protected function validate(array $rules, ?string $redirectTo = null): array
    {
        $data = $this->request->all();
        $v = new Validator($data, $rules);
        if ($v->fails()) {
            Session::withOld($data, $v->errors());
            Session::flash('error', 'Please fix the highlighted fields.');
            $redirectTo ? $this->redirect($redirectTo) : $this->back();
        }
        return $data;
    }

    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            Response::abort(403);
        }
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }
}
