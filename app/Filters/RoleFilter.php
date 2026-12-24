<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $role    = (string) $session->get('role');

        if (! empty($arguments) && ! in_array($role, $arguments, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['success' => false, 'message' => 'Akses ditolak. Anda tidak memiliki izin untuk aksi ini.']);
            }

            helper(['url', 'form', 'kasir']);

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/forbidden', [
                    'title'   => 'Akses Ditolak',
                    'message' => 'Maaf, peran akun Anda (' . ucfirst($role) . ') tidak memiliki hak akses ke halaman ini.',
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
