<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Protection against CSRF (cross-site request forgery).
 *
 * The attack: you are logged in to Iris, then visit a bad website. That site
 * makes your browser send a request to Iris, and your browser helpfully adds
 * your login cookie.
 *
 * The defence: every request that changes something must carry a custom header.
 * Our React app adds it. A browser will not let another website add a custom
 * header unless we give permission (called CORS), and we never do. The
 * SameSite=Lax cookie setting is a second layer on top.
 */
class ClientHeaderFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $isReadOnly = in_array($request->getMethod(), ['GET', 'HEAD', 'OPTIONS', 'CLI'], true);

        if (! $isReadOnly && $request->getHeaderLine('X-Requested-With') !== 'iris') {
            return service('response')->setStatusCode(403)->setJSON(['message' => 'Missing X-Requested-With header.']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
