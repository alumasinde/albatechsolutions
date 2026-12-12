<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\WaTemplateRepository;
use App\Services\WhatsAppService;

/** Lists the templates approved in WhatsApp Manager. Templates are created and approved in Meta, then synced here. */
final class WhatsAppTemplateController extends Controller
{
    public function index(): void
    {
        $this->authorize('inbox.reply');
        $wa = new WhatsAppService();
        $this->view('admin/whatsapp-templates.twig', [
            'rows' => (new WaTemplateRepository())->all(),
            'wa_ready' => $wa->isConfigured(),
            'can_sync' => $wa->canSyncTemplates(),
            'waba_id' => \App\Services\SettingsService::instance()->get('wa_business_account_id'),
        ]);
    }

    public function sync(): void
    {
        $this->authorize('inbox.reply');
        try {
            $templates = (new WhatsAppService())->fetchTemplates();
            (new WaTemplateRepository())->replaceAll($templates);
            $usable = count(array_filter($templates, static fn($t) => $t['status'] === 'APPROVED' && !$t['unsupported_reason']));
            $this->flash('success', sprintf('Synced %d template%s from Meta. %d can be sent from the inbox.', count($templates), count($templates) === 1 ? '' : 's', $usable));
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/admin/whatsapp-templates');
    }
}
