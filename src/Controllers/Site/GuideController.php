<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Controllers\Controller;
use App\Core\Response;
use App\Repositories\GuideRepository;
use App\Repositories\MediaRepository;
use App\Services\SeoService;

final class GuideController extends Controller
{
    public function index(): void
    {
        $guides = (new GuideRepository())->published();
        $seo = new SeoService();
        $this->view('site/guides/index.twig', [
            'seo' => $seo->page('/guides', 'Free Guides — KRA, eTIMS, Business Registration & Websites in Kenya', 'Step-by-step guides for Kenyan businesses: filing KRA returns, eTIMS, registering a business, eCitizen services and getting your business online.', [
                $seo->breadcrumbs(['Home' => '/', 'Guides' => '/guides']),
            ]),
            'guides' => $guides,
            'media' => (new MediaRepository())->findMany(array_column($guides, 'image_id')),
        ]);
    }

    public function show(string $slug): void
    {
        $repo = new GuideRepository();
        $guide = $repo->findPublishedBySlug($slug);
        if (!$guide) {
            Response::abort(404); // falls back to the redirects table (old URLs)
        }
        $media = (new MediaRepository())->findMany([$guide['image_id']]);
        $image = $guide['image_id'] && isset($media[$guide['image_id']]) ? $media[$guide['image_id']]['path'] : null;
        $seo = new SeoService();
        $path = '/guides/' . $guide['slug'];
        $this->view('site/guides/show.twig', [
            'seo' => $seo->page($path, $guide['meta_title'] ?: $guide['title'], $guide['meta_description'] ?: $guide['excerpt'], [
                $seo->article($guide, $path, $image),
                $seo->breadcrumbs(['Home' => '/', 'Guides' => '/guides', $guide['title'] => $path]),
            ], $image, 'article'),
            'guide' => $guide,
            'media' => $media,
            'related' => $repo->related($guide),
        ]);
    }
}
