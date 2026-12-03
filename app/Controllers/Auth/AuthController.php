<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use App\Services\AuthService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

final class AuthController extends BaseController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function index(): ResponseInterface|string|RedirectResponse
    {
        if (
            session()->get('is_logged_in')
            && !empty(session()->get('user_id'))
        ) {
            return redirect()->to(site_url('dashboard'));
        }

        session()->remove([
            'user_id',
            'user_name',
            'user_email',
            'is_logged_in',
            'roles',
            'permissions',
            'auth_user',
        ]);

        return view('auth/login');
    }

    public function authenticate(): ResponseInterface|string|RedirectResponse
    {
        $rules = [
            'identity' => [
                'rules' => 'required|min_length[3]|max_length[150]',
            ],
            'password' => [
                'rules' => 'required|min_length[8]',
            ],
        ];

        if (!$this->validate($rules)) {
            return view('auth/login', [
                'validation' => $this->validator,
            ]);
        }

        $identity = trim((string) $this->request->getPost('identity'));
        $password = (string) $this->request->getPost('password');

        if (!$this->authService->login($identity, $password)) {
            return view('auth/login', [
                'error' => 'Username, email, atau password salah.',
            ]);
        }

        return redirect()->to(site_url('dashboard'));
    }

    public function logout(): RedirectResponse
    {
        $this->authService->logout();

        return redirect()
            ->to(site_url('login'))
            ->with('success', 'Anda berhasil logout.');
    }
    /**
     * Login cepat khusus mode demo / showcase portofolio.
     */
    public function demoLogin(string $roleCode): RedirectResponse
    {
        $isDemoEnabled = filter_var(env('APP_DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN);
        if (!$isDemoEnabled) {
            return redirect()->to(site_url('login'))->with('error', 'Mode demo sedang dinonaktifkan.');
        }

        $allowedRoles = ['admin', 'manager', 'teller', 'member'];
        if (!in_array($roleCode, $allowedRoles, true)) {
            return redirect()->to(site_url('login'))->with('error', 'Role demo tidak valid.');
        }

        $db = \Config\Database::connect();

        // Cari user aktif pertama yang memiliki role tersebut menggunakan r.slug
        $user = $db->table('users u')
            ->select('u.*')
            ->join('user_roles ur', 'ur.user_id = u.id')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('r.slug', $roleCode)
            ->where('u.is_active', 1)
            ->orderBy('u.id', 'ASC')
            ->get()
            ->getRowArray();

        if ($user === null) {
            return redirect()->to(site_url('login'))->with(
                'error',
                'Akun demo untuk role "' . strtoupper($roleCode) . '" tidak ditemukan atau belum dibuat.'
            );
        }

        session()->regenerate(true);

        session()->set([
            'user_id'      => (int) $user['id'],
            'user_name'    => $user['name'],
            'user_email'   => $user['email'],
            'is_logged_in' => true,
        ]);

        $roles = $db->table('user_roles ur')
            ->select('r.slug')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $user['id'])
            ->get()
            ->getResultArray();

        session()->set('roles', array_column($roles, 'slug'));

        $permissions = $db->table('role_permissions rp')
            ->select('p.slug')
            ->distinct()
            ->join('permissions p', 'p.id = rp.permission_id')
            ->join('user_roles ur', 'ur.role_id = rp.role_id')
            ->where('ur.user_id', $user['id'])
            ->get()
            ->getResultArray();

        session()->set('permissions', array_column($permissions, 'slug'));

        $db->table('users')
            ->where('id', $user['id'])
            ->update([
                'last_login_at' => date('Y-m-d H:i:s'),
                'last_login_ip' => $this->request->getIPAddress(),
            ]);

        return redirect()->to($roleCode === 'member' ? site_url('member-portal') : site_url('dashboard'));
    }
}
