<?php
declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\Site;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

/** @var App\Core\Router $router */

// ---------- Public site ----------
$router->get('/', [Site\HomeController::class, 'index']);
$router->get('/services', [Site\ServiceController::class, 'index']);
$router->get('/services/{slug}', [Site\ServiceController::class, 'show']);
$router->get('/it-support', [Site\ServiceController::class, 'itSupport']);
$router->get('/website-design', [Site\ServiceController::class, 'websites']);
$router->get('/business-systems', [Site\ServiceController::class, 'systems']);
$router->get('/kra-services', [Site\ServiceController::class, 'compliance']);
$router->get('/industries', [Site\IndustryController::class, 'index']);
$router->get('/industries/{slug}', [Site\IndustryController::class, 'show']);
$router->get('/work', [Site\WorkController::class, 'index']);
$router->get('/work/{slug}', [Site\WorkController::class, 'show']);
$router->get('/about', [Site\PageController::class, 'about']);
$router->get('/privacy', [Site\PageController::class, 'privacy']);
$router->get('/terms', [Site\PageController::class, 'terms']);
$router->get('/data-deletion', [Site\PageController::class, 'dataDeletion']);
$router->get('/guides', [Site\GuideController::class, 'index']);
$router->get('/guides/{slug}', [Site\GuideController::class, 'show']);
$router->get('/contact', [Site\ContactController::class, 'show']);
$router->post('/contact', [Site\ContactController::class, 'submit']);
$router->get('/tools', [Site\ToolController::class, 'index']);
$router->get('/tools/paye-calculator', [Site\ToolController::class, 'paye']);
$router->get('/tools/mpesa-charges', [Site\ToolController::class, 'mpesa']);
$router->get('/tools/website-cost-calculator', [Site\ToolController::class, 'websiteCost']);
$router->get('/tools/whatsapp-link-generator', [Site\ToolController::class, 'whatsappLink']);
$router->get('/tools/zero-paye-calculator', [Site\ToolController::class, 'zeroPaye']);
$router->get('/tools/kra-penalty-calculator', [Site\ToolController::class, 'kraPenalty']);
$router->get('/tools/vat-calculator', [Site\ToolController::class, 'vat']);
$router->get('/tools/fuliza-calculator', [Site\ToolController::class, 'fuliza']);
$router->get('/tools/kuccps-cluster-points-calculator', [Site\ToolController::class, 'kuccps']);
$router->get('/tools/ev-vs-petrol-calculator', [Site\ToolController::class, 'evVsPetrol']);
$router->get('/sitemap.xml', [Site\SeoController::class, 'sitemap']);
$router->get('/robots.txt', [Site\SeoController::class, 'robots']);
$router->get('/' . \App\Services\IndexNow::key() . '.txt', [Site\SeoController::class, 'indexNowKey']);
$router->get('/llms.txt', [Site\SeoController::class, 'llms']);

// WhatsApp Cloud API webhook (no CSRF; verified by signature)
$router->get('/webhooks/whatsapp', [Site\WhatsAppWebhookController::class, 'verify']);
$router->post('/webhooks/whatsapp', [Site\WhatsAppWebhookController::class, 'receive']);

// ---------- Admin ----------
$guest = [GuestMiddleware::class];
$auth = [AuthMiddleware::class];

$loginPath = AuthMiddleware::loginPath(); // set LOGIN_PATH in .env to hide it (e.g. /portal-access)
$router->get($loginPath, [Admin\AuthController::class, 'showLogin'], $guest);
$router->post($loginPath, [Admin\AuthController::class, 'login'], $guest);
$router->get('/admin/2fa', [Admin\AuthController::class, 'showChallenge'], $guest);
$router->post('/admin/2fa', [Admin\AuthController::class, 'verifyChallenge'], $guest);
$router->post('/admin/logout', [Admin\AuthController::class, 'logout'], $auth);

$router->get('/admin', [Admin\DashboardController::class, 'index'], $auth);

$router->get('/admin/inbox', [Admin\InboxController::class, 'index'], $auth);
$router->get('/admin/inbox/{id}', [Admin\InboxController::class, 'show'], $auth);
$router->post('/admin/inbox/{id}/reply', [Admin\InboxController::class, 'reply'], $auth);
$router->post('/admin/inbox/{id}/template', [Admin\InboxController::class, 'template'], $auth);
$router->post('/admin/messages/{id}/retry', [Admin\InboxController::class, 'retryMessage'], $auth);
$router->post('/admin/inbox/{id}/merge-contact', [Admin\InboxController::class, 'mergeContact'], $auth);
$router->post('/admin/inbox/{id}/status', [Admin\InboxController::class, 'status'], $auth);
$router->post('/admin/inbox/{id}/delete', [Admin\InboxController::class, 'destroy'], $auth);
$router->post('/admin/inbox/fetch-mail', [Admin\InboxController::class, 'fetchMail'], $auth);
$router->post('/admin/inbox/whatsapp-check', [Admin\InboxController::class, 'checkWhatsApp'], $auth);
$router->get('/admin/media/{id}', [Admin\InboxController::class, 'media'], $auth);
$router->get('/admin/inbox/unread.json', [Admin\InboxController::class, 'unreadCount'], $auth);
$router->post('/admin/inbox/{id}/tail.json', [Admin\InboxController::class, 'tail'], $auth);

$router->get('/admin/contacts', [Admin\ContactController::class, 'index'], $auth);
$router->post('/admin/contacts', [Admin\ContactController::class, 'store'], $auth);
$router->post('/admin/contacts/chat', [Admin\ContactController::class, 'chat'], $auth);
$router->post('/admin/contacts/{id}/whatsapp', [Admin\ContactController::class, 'whatsapp'], $auth);

$router->get('/admin/saved-replies', [Admin\SavedReplyController::class, 'index'], $auth);
$router->post('/admin/saved-replies', [Admin\SavedReplyController::class, 'store'], $auth);
$router->post('/admin/saved-replies/{id}', [Admin\SavedReplyController::class, 'update'], $auth);
$router->post('/admin/saved-replies/{id}/delete', [Admin\SavedReplyController::class, 'destroy'], $auth);
$router->get('/admin/whatsapp-templates', [Admin\WhatsAppTemplateController::class, 'index'], $auth);
$router->post('/admin/whatsapp-templates/sync', [Admin\WhatsAppTemplateController::class, 'sync'], $auth);

foreach (['services' => Admin\ServiceAdminController::class, 'work' => Admin\WorkAdminController::class, 'guides' => Admin\GuideAdminController::class, 'users' => Admin\UserController::class, 'mailboxes' => Admin\MailboxController::class] as $seg => $ctrl) {
    $router->get("/admin/$seg", [$ctrl, 'index'], $auth);
    $router->get("/admin/$seg/create", [$ctrl, 'create'], $auth);
    $router->post("/admin/$seg", [$ctrl, 'store'], $auth);
    $router->get("/admin/$seg/{id}/edit", [$ctrl, 'edit'], $auth);
    $router->post("/admin/$seg/{id}", [$ctrl, 'update'], $auth);
    $router->post("/admin/$seg/{id}/delete", [$ctrl, 'destroy'], $auth);
}
$router->post('/admin/mailboxes/{id}/test', [Admin\MailboxController::class, 'test'], $auth);

$router->get('/admin/faqs', [Admin\FaqAdminController::class, 'index'], $auth);
$router->post('/admin/faqs', [Admin\FaqAdminController::class, 'store'], $auth);
$router->post('/admin/faqs/{id}', [Admin\FaqAdminController::class, 'update'], $auth);
$router->post('/admin/faqs/{id}/delete', [Admin\FaqAdminController::class, 'destroy'], $auth);

$router->get('/admin/tools', [Admin\ToolDataController::class, 'index'], $auth);
$router->post('/admin/tools/paye-rates/add', [Admin\ToolDataController::class, 'addRuleset'], $auth);
$router->get('/admin/tools/{key}', [Admin\ToolDataController::class, 'edit'], $auth);
$router->post('/admin/tools/{key}', [Admin\ToolDataController::class, 'update'], $auth);
$router->post('/admin/tools/{key}/reset', [Admin\ToolDataController::class, 'reset'], $auth);

$router->get('/admin/redirects', [Admin\RedirectController::class, 'index'], $auth);
$router->post('/admin/redirects', [Admin\RedirectController::class, 'store'], $auth);
$router->post('/admin/redirects/{id}/delete', [Admin\RedirectController::class, 'destroy'], $auth);

$router->get('/admin/settings', [Admin\SettingsController::class, 'edit'], $auth);
$router->post('/admin/settings', [Admin\SettingsController::class, 'update'], $auth);
$router->post('/admin/settings/whatsapp-test', [Admin\SettingsController::class, 'testWhatsApp'], $auth);

$router->get('/admin/account', [Admin\AccountController::class, 'edit'], $auth);
$router->post('/admin/account', [Admin\AccountController::class, 'update'], $auth);
$router->post('/admin/account/2fa/setup', [Admin\AccountController::class, 'totpSetup'], $auth);
$router->post('/admin/account/2fa/enable', [Admin\AccountController::class, 'totpEnable'], $auth);
$router->post('/admin/account/2fa/cancel', [Admin\AccountController::class, 'totpCancel'], $auth);
$router->post('/admin/account/2fa/disable', [Admin\AccountController::class, 'totpDisable'], $auth);

$router->get('/admin/audit-log', [Admin\AuditLogController::class, 'index'], $auth);
