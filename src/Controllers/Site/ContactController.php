<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\RateLimiter;
use App\Core\Session;
use App\Core\Validator;
use App\Services\InboxService;
use App\Services\SeoService;

final class ContactController extends Controller
{
    public const TOPICS = [
        'A new website',
        'Redesigning my website',
        'An online shop',
        'A booking / rental / POS system',
        'KRA, eTIMS or eCitizen',
        'Business registration',
        'Launch Kit (new business)',
        'Something else',
    ];

    public function show(): void
    {
        $seo = new SeoService();
        $this->view('site/contact.twig', [
            'seo' => $seo->page('/contact', 'Contact AlbaTech Solutions — WhatsApp, Call or Email', 'Talk to AlbaTech Solutions on WhatsApp, request a call back or send an email. Websites, business systems and KRA services across Kenya.', [
                $seo->breadcrumbs(['Home' => '/', 'Contact' => '/contact']),
            ]),
            'topics' => self::TOPICS,
            'sent' => (bool) $this->request->query('sent'),
            'preset' => (string) $this->request->query('topic', ''),
        ]);
    }

    public function submit(): void
    {
        $data = $this->request->all();
        $back = $_SERVER['HTTP_REFERER'] ?? '/contact';
        $back = Controller::isSameHost($back) ? strtok($back, '#') : '/contact';

        // Honeypot + minimum fill time stop most bots without a CAPTCHA
        $tooFast = (time() - (int) ($data['_ts'] ?? 0)) < 3;
        if (!empty($data['company_website']) || $tooFast) {
            $this->redirect('/contact?sent=1');
        }

        $ipKey = 'contact:' . sha1($this->request->ip());
        if (RateLimiter::tooMany($ipKey, 5, 3600)) {
            $this->flash('error', 'Too many messages from your network. Please WhatsApp us instead.');
            $this->redirect($back . '#contact');
        }

        $v = new Validator($data, [
            'name' => 'required|max:120',
            'phone' => 'required|phone_ke',
            'email' => 'email|max:190',
            'topic' => 'required|in:' . implode(',', self::TOPICS),
            'message' => 'max:3000',
        ]);
        if ($v->fails()) {
            Session::withOld($data, $v->errors());
            $this->flash('error', 'Please check the form and try again.');
            $this->redirect($back . '#contact');
        }

        RateLimiter::hit($ipKey, 3600);
        (new InboxService())->webEnquiry(
            (string) $data['name'],
            (string) $data['phone'],
            $data['email'] ?? null,
            (string) $data['topic'],
            (string) ($data['message'] ?? ''),
            ['page' => mb_substr((string) ($data['_page'] ?? ''), 0, 200), 'ip' => $this->request->ip(), 'ua' => $this->request->userAgent()]
        );
        $this->redirect('/contact?sent=1');
    }
}
