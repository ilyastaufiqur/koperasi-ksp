<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditLogService;

final class AuditLogController extends BaseController
{
    private readonly AuditLogService $auditService;

    public function __construct()
    {
        $this->auditService = new AuditLogService();
    }

    public function index(): string
    {
        $module = (string) ($this->request->getGet('module') ?? '');
        $startDate = (string) ($this->request->getGet('start_date') ?? '');
        $endDate = (string) ($this->request->getGet('end_date') ?? '');
        $keyword = (string) ($this->request->getGet('q') ?? '');

        return view('audit_logs/index', [
            'title'     => 'Audit Trail & Activity Log',
            'logs'      => $this->auditService->getLogs($module, $startDate, $endDate, $keyword, 200),
            'modules'   => $this->auditService->getDistinctModules(),
            'module'    => $module,
            'startDate' => $startDate,
            'endDate'   => $endDate,
            'keyword'   => $keyword,
        ]);
    }
}
