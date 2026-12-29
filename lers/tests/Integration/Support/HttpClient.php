<?php
declare(strict_types=1);

namespace Tests\Integration\Support;

use DOMDocument;
use DOMXPath;

/**
 * A small "browser" for the integration tests.
 * - keeps its own session cookie, like one browser tab;
 * - sends the CSRF token from the last page it loaded with every form;
 * - does NOT follow redirects, so a test can check where the app sends the user.
 */
final class HttpClient
{
    private array $cookies = [];
    private string $csrf = '';

    public int $status = 0;
    public ?string $location = null;
    public string $body = '';

    public function get(string $path): self
    {
        return $this->request('GET', $path);
    }

    /** POST a form. The CSRF token is added unless the test sends its own `_csrf`. */
    public function post(string $path, array $fields = []): self
    {
        if ($this->csrf === '') {
            $this->get($path === '/login' || $path === '/signup' ? $path : '/dashboard');
        }
        return $this->request('POST', $path, $fields + ['_csrf' => $this->csrf]);
    }

    /**
     * Start a POST and leave it running, for the tests with two users at the same moment.
     * Waits one second, which is long enough for the request to reach a database lock.
     * $waiting is true if the app has not answered by then. The returned function waits
     * for the answer and loads it into this client, as post() does.
     */
    public function postInBackground(string $path, array $fields, ?bool &$waiting = null): \Closure
    {
        $headers = [];
        $ch    = $this->prepare('POST', $path, $fields + ['_csrf' => $this->csrf], $headers);
        $multi = curl_multi_init();
        curl_multi_add_handle($multi, $ch);
        $until = microtime(true) + 1;
        do {
            curl_multi_exec($multi, $running);
            usleep(10_000);
        } while ($running && microtime(true) < $until);
        $waiting = $running > 0;

        return function () use ($multi, $ch, &$headers): self {
            do {
                curl_multi_exec($multi, $running);
                usleep(10_000);
            } while ($running);
            return $this->load($ch, (string) curl_multi_getcontent($ch), $headers);
        };
    }

    /**
     * Open the page a redirect points to. If the response was NOT a redirect
     * (e.g. the form came back with an error), stay on it, so the test reads
     * the message that page shows instead of loading a different page.
     */
    public function follow(): self
    {
        return $this->location === null ? $this : $this->get($this->location);
    }

    /** Sign in through the real login form (all seeded accounts use Lers@2026). */
    public function login(string $email, string $password = 'Lers@2026'): self
    {
        $this->get('/login');
        return $this->post('/login', ['email' => $email, 'password' => $password]);
    }

    /** The messages the user sees on the page: alerts and the red text under form fields. */
    public function messages(): array
    {
        if ($this->body === '') {
            return [];
        }
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . $this->body);
        $xp  = new DOMXPath($dom);
        $out = [];
        foreach ($xp->query('//*[@role="alert"] | //*[contains(concat(" ", @class, " "), " invalid-feedback ")]') as $node) {
            $out[] = trim(preg_replace('/\s+/u', ' ', $node->textContent));
        }
        return $out;
    }

    /** The one message (of those shown) that the test expects, or all of them if it isn't there. */
    public function message(string $expected): string
    {
        $all = $this->messages();
        foreach ($all as $m) {
            if ($m === $expected || str_ends_with($m, ' ' . $expected)) {   // e.g. "Slot not available. <reason>"
                return $expected;
            }
        }
        return $all === [] ? '(no message)' : implode(' / ', $all);
    }

    private function request(string $method, string $path, array $fields = []): self
    {
        $headers = [];
        $ch = $this->prepare($method, $path, $fields, $headers);
        return $this->load($ch, (string) curl_exec($ch), $headers);
    }

    private function prepare(string $method, string $path, array $fields, array &$headers): \CurlHandle
    {
        $ch = curl_init(TestApp::baseUrl() . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => $this->cookies ? ['Cookie: ' . http_build_query($this->cookies, '', '; ')] : [],
            CURLOPT_HEADERFUNCTION => function ($ch, string $line) use (&$headers): int {
                $headers[] = $line;
                return strlen($line);
            },
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($fields));
        }
        return $ch;
    }

    /** Keep what a test needs from a response: status, redirect, cookies and the next CSRF token. */
    private function load(\CurlHandle $ch, string $body, array $headers): self
    {
        $this->body     = $body;
        $this->status   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $this->location = null;

        foreach ($headers as $h) {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) {
                $this->cookies[$m[1]] = urldecode($m[2]);
            }
            if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) {
                $this->location = $m[1];
            }
        }
        if (preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->body, $m)) {
            $this->csrf = $m[1];
        }
        return $this;
    }
}
