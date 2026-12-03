<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\MemberPortalService;
use CodeIgniter\HTTP\RedirectResponse;
use Throwable;

final class MemberPortalController extends BaseController
{
    private readonly MemberPortalService $portalService;

    public function __construct()
    {
        $this->portalService = new MemberPortalService();
    }

    public function index(): string|RedirectResponse
    {
        try {
            $userId = (int) session()->get('user_id');
            $member = $this->portalService->getAuthenticatedMember($userId);
            $summary = $this->portalService->getPortalSummary((int) $member['id']);

            return view('member_portal/index', [
                'title'   => 'Portal Anggota Koperasi',
                'member'  => $member,
                'summary' => $summary,
            ]);
        } catch (Throwable $e) {
            return redirect()->to('/dashboard')->with('error', $e->getMessage());
        }
    }

    public function mutations(): string|RedirectResponse
    {
        try {
            $userId = (int) session()->get('user_id');
            $member = $this->portalService->getAuthenticatedMember($userId);

            $startDate = (string) ($this->request->getGet('start_date') ?? date('Y-m-01'));
            $endDate = (string) ($this->request->getGet('end_date') ?? date('Y-m-t'));

            return view('member_portal/mutations', [
                'title'     => 'Mutasi Simpanan Pribadi',
                'member'    => $member,
                'mutations' => $this->portalService->getAllSavingsMutations((int) $member['id'], $startDate, $endDate),
                'startDate' => $startDate,
                'endDate'   => $endDate,
            ]);
        } catch (Throwable $e) {
            return redirect()->to('/member-portal')->with('error', $e->getMessage());
        }
    }
}
