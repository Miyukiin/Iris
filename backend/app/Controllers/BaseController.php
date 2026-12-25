<?php

namespace App\Controllers;

use App\Libraries\VisionRecords;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\Exceptions\HTTPException;
use CodeIgniter\HTTP\ResponseInterface;

/** Small helpers shared by all API controllers. */
abstract class BaseController extends Controller
{
    /** The JSON body of the request as an array. Anything unreadable becomes []. */
    protected function input(): array
    {
        try {
            $body = $this->request->getJSON(true);
        } catch (HTTPException) {
            return [];
        }

        return is_array($body) ? $body : [];
    }

    /** One value from the body, but only if it really is a string. */
    protected function inputString(string $key): string
    {
        $value = $this->input()[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    /** The logged-in user's records, and nobody else's. */
    protected function records(): VisionRecords
    {
        return new VisionRecords(service('auth')->id());
    }

    protected function json(mixed $data, int $status = 200): ResponseInterface
    {
        // no-store: browsers and proxies must not keep copies of health data.
        return $this->response->setStatusCode($status)->setHeader('Cache-Control', 'no-store')->setJSON($data);
    }

    protected function fail(string $message, int $status, array $errors = []): ResponseInterface
    {
        return $this->json(['message' => $message, 'errors' => (object) $errors], $status);
    }

    protected function notFound(): ResponseInterface
    {
        return $this->fail('Not found.', 404);
    }

    /**
     * Rate limiting: each key may be used $max times per quarter of an hour.
     * Returns a ready "slow down" response, or null when it is fine to go on.
     */
    protected function tooMany(string $key, int $max): ?ResponseInterface
    {
        // Cache keys may not contain characters such as ":" or "@", so hash it.
        if (service('throttler')->check(hash('sha256', $key), $max, 15 * MINUTE)) {
            return null;
        }

        return $this->fail('Too many attempts. Wait a few minutes and try again.', 429);
    }
}
