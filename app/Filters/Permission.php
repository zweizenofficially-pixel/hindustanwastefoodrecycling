<?php

namespace App\Filters;

use App\Libraries\Access;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Route filter "can:leads.view[,leads.update]": the admin needs every listed permission. Runs after adminauth. */
class Permission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        foreach ((array) $arguments as $permission) {
            if (! Access::can((string) $permission)) {
                if ($request->isAJAX()) {
                    return service('response')->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'You do not have permission for this action.']);
                }

                return service('response')->setStatusCode(403)->setBody(view('admin/forbidden'));
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
