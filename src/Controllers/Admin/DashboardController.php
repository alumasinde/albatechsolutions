<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Repositories\ConversationRepository;
use App\Repositories\MailboxRepository;
use App\Repositories\MessageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ServiceRepository;
use App\Services\SeoService;
use App\Services\SettingsService;
use App\Services\WhatsAppService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $conv = new ConversationRepository();
        $days = 14;
        $daily = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $daily[$d] = ['label' => date('j M', strtotime($d)), 'web' => 0, 'email' => 0, 'whatsapp' => 0, 'total' => 0];
        }
        foreach ($conv->dailyInbound($days) as $r) {
            if (isset($daily[$r['d']])) {
                $daily[$r['d']][$r['channel']] = (int) $r['n'];
                $daily[$r['d']]['total'] += (int) $r['n'];
            }
        }
        $max = max(1, ...array_column($daily, 'total'));

        // SEO health across published services
        $services = (new ServiceRepository())->adminList();
        $seoIssues = [];
        foreach ($services as $s) {
            if ($s['category'] === 'addon' || !$s['is_published']) {
                continue;
            }
            $audit = SeoService::audit($s);
            $passed = count(array_filter($audit, static fn($a) => $a['ok']));
            if ($passed < count($audit) - 1) {
                $seoIssues[] = ['id' => $s['id'], 'name' => $s['name'], 'score' => (int) round($passed / count($audit) * 100)];
            }
        }
        usort($seoIssues, static fn($a, $b) => $a['score'] <=> $b['score']);

        $mailboxes = (new MailboxRepository())->all();
        $settings = SettingsService::instance();

        $this->view('admin/dashboard.twig', [
            'stats' => $conv->stats(),
            'unread' => $conv->unreadTotal(),
            'by_channel' => $conv->byChannelSince(30),
            'by_topic' => $conv->byTopicSince(30),
            'response_minutes' => $conv->avgFirstResponseMinutes(),
            'daily' => array_values($daily),
            'max' => $max,
            'recent' => (new MessageRepository())->recent(8),
            'service_count' => (new ServiceRepository())->countPublished(),
            'project_count' => count((new ProjectRepository())->published()),
            'seo_issues' => array_slice($seoIssues, 0, 5),
            'setup' => [
                ['done' => (bool) $mailboxes, 'label' => 'Connect a mailbox (Gmail or business email)', 'href' => '/admin/mailboxes/create'],
                ['done' => (new WhatsAppService())->isConfigured(), 'label' => 'Connect WhatsApp Cloud API', 'href' => '/admin/settings#whatsapp'],
                ['done' => (bool) $settings->get('notify_email'), 'label' => 'Set an email for new-enquiry alerts', 'href' => '/admin/settings#notifications'],
                ['done' => (bool) $settings->get('ga4_id'), 'label' => 'Add Google Analytics (GA4) ID', 'href' => '/admin/settings#seo'],
                ['done' => (bool) $settings->get('google_site_verification'), 'label' => 'Verify the site in Google Search Console', 'href' => '/admin/settings#seo'],
            ],
            'mailbox_errors' => array_values(array_filter($mailboxes, static fn($m) => $m['last_error'])),
        ]);
    }
}
