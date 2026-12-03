<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class AuthFilter implements FilterInterface
{
    public function before(
        RequestInterface $request,
        $arguments = null
    ) {
        $userId = session()->get('user_id');
        $isLoggedIn = session()->get('is_logged_in');

        if (
            empty($userId)
            || ($isLoggedIn !== true && $isLoggedIn !== 1)
        ) {
            session()->remove([
                'user_id',
                'user_name',
                'user_email',
                'is_logged_in',
                'roles',
                'permissions',
                'auth_user',
            ]);

            return redirect()
                ->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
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
