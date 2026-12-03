<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $userId = session()->get('user_id');
        $isLoggedIn = session()->get('is_logged_in');

        if (empty($userId) || $isLoggedIn !== true && $isLoggedIn !== 1) {
            return redirect()
                ->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $roles = session()->get('roles') ?? [];
        $permissions = session()->get('permissions') ?? [];

        if (!is_array($roles)) {
            $roles = [$roles];
        }

        if (!is_array($permissions)) {
            $permissions = [];
        }

        // Administrator memiliki akses penuh.
        if (in_array('admin', $roles, true)) {
            return null;
        }

        $requiredPermission = $arguments[0] ?? null;

        if (
            !is_string($requiredPermission)
            || $requiredPermission === ''
            || !in_array($requiredPermission, $permissions, true)
        ) {
            return redirect()
                ->to(site_url('dashboard'))
                ->with(
                    'error',
                    'Anda tidak mempunyai hak akses untuk halaman tersebut.'
                );
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ): void {
    }
}
