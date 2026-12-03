<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\ActivityLogService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use Throwable;

final class CooperativeSettingController extends BaseController
{
    private readonly BaseConnection $db;
    private readonly ActivityLogService $activityLogService;

    public function __construct()
    {
        $this->db = Database::connect();
        $this->activityLogService = new ActivityLogService($this->db);
    }

    public function index(): string
    {
        $settings = $this->db->table('cooperative_settings')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        return view('settings/cooperative', [
            'title'    => 'Pengaturan Sistem & Identitas Koperasi',
            'settings' => $settings,
        ]);
    }

    public function update(): RedirectResponse
    {
        $posted = (array) $this->request->getPost('settings');
        $actorId = (int) session()->get('user_id');

        if (empty($posted)) {
            return redirect()->back()->with('error', 'Tidak ada data pengaturan yang dikirim.');
        }

        try {
            $now = date('Y-m-d H:i:s');

            foreach ($posted as $key => $value) {
                $this->db->table('cooperative_settings')
                    ->where('setting_key', (string) $key)
                    ->update([
                        'setting_value' => trim((string) $value),
                        'updated_at'    => $now,
                    ]);
            }


            $this->activityLogService->record(
                $actorId,
                'settings.updated',
                'system',
                'Memperbarui pengaturan identitas dan konfigurasi sistem koperasi.',
                'COOPERATIVE_SETTINGS',
                null
            );

            return redirect()->to('/settings/cooperative')->with(
                'success',
                'Pengaturan koperasi berhasil disimpan dan diperbarui.'
            );
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menyimpan pengaturan: ' . $e->getMessage());
        }
    }
}
