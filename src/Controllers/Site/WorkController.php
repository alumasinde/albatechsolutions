<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Response;
use App\Repositories\MediaRepository;
use App\Repositories\ProjectRepository;
use App\Services\SeoService;

final class WorkController extends Controller
{
    public function index(): void
    {
        $projects = (new ProjectRepository())->published();
        $seo = new SeoService();
        $this->view('site/work/index.twig', [
            'seo' => $seo->page('/work', 'Our Work — Websites & Systems Built for Kenyan Businesses', 'See websites, booking systems and business tools AlbaTech Solutions has built for Kenyan businesses — with M-Pesa payments, WhatsApp and admin dashboards.', [
                $seo->breadcrumbs(['Home' => '/', 'Our work' => '/work']),
            ]),
            'projects' => $projects,
            'media' => (new MediaRepository())->findMany(array_column($projects, 'image_id')),
        ]);
    }

    public function show(string $slug): void
    {
        $project = (new ProjectRepository())->findPublishedBySlug($slug);
        if (!$project) {
            Response::abort(404);
        }
        $media = (new MediaRepository())->findMany([$project['image_id']]);
        $image = $project['image_id'] && isset($media[$project['image_id']]) ? $media[$project['image_id']]['path'] : null;
        $seo = new SeoService();
        $this->view('site/work/show.twig', [
            'seo' => $seo->page('/work/' . $project['slug'], $project['meta_title'] ?: $project['title'] . ' — Case Study', $project['meta_description'] ?: $project['summary'], [
                $seo->breadcrumbs(['Home' => '/', 'Our work' => '/work', $project['title'] => '/work/' . $project['slug']]),
            ], $image, 'article'),
            'project' => $project,
            'media' => $media,
        ]);
    }
}
