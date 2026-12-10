<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Services\SeoService;

final class PageController extends Controller
{
    public function about(): void
    {
        $seo = new SeoService();
        $this->view('site/pages/about.twig', [
            'seo' => $seo->page('/about', 'About AlbaTech Solutions — Nairobi Web & Systems Team', 'AlbaTech Solutions is a Nairobi-based team building websites, business systems and handling KRA compliance for Kenyan SMEs and landlords.', [
                $seo->breadcrumbs(['Home' => '/', 'About' => '/about']),
            ]),
        ]);
    }

    public function privacy(): void
    {
        $this->view('site/pages/privacy.twig', ['seo' => (new SeoService())->page('/privacy', 'Privacy Policy', 'How AlbaTech Solutions collects, uses and protects your personal data under the Kenya Data Protection Act, 2019.')]);
    }

    public function dataDeletion(): void
    {
        $this->view('site/pages/data-deletion.twig', ['seo' => (new SeoService())->page('/data-deletion', 'Data Deletion Instructions', 'How to ask AlbaTech Solutions to delete the personal data you shared with us, including WhatsApp conversations.')]);
    }

    public function terms(): void
    {
        $this->view('site/pages/terms.twig', ['seo' => (new SeoService())->page('/terms', 'Terms of Service', 'Terms for AlbaTech Solutions website, systems and compliance services.')]);
    }
}
