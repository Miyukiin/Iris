<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Guards every /api/admin route: 401 when logged out, 403 when not an admin. */
class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = service('auth')->resolve();

        if ($user === null) {
            return service('response')->setStatusCode(401)->setJSON(['message' => 'Please log in.']);
        }

        if ($user['role'] !== 'admin') {
            return service('response')->setStatusCode(403)->setJSON(['message' => 'Only administrators can do this.']);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
