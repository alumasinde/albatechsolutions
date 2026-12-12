<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\AuditLogRepository;

final class AuditLogController extends Controller
{
    public function index(): void
    {
        $this->authorize('settings.manage');
        $this->view('admin/audit.twig', [
            'rows' => (new AuditLogRepository())->latest(),
        ]);
    }
}
