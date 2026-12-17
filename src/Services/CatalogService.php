<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Str;
use App\Repositories\GuideRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\RedirectRepository;
use App\Repositories\ServiceRepository;

/** Prepares and saves services and portfolio projects from admin forms. */
final class CatalogService
{
    public function saveService(array $in, ?array $image, ?int $id = null): int
    {
        $repo = new ServiceRepository();
        $data = [
            'category' => $in['category'] ?? 'website',
            'name' => $in['name'],
            'h1' => trim((string) ($in['h1'] ?? '')) ?: null,
            'slug' => $this->uniqueSlug($repo, ($in['slug'] ?? '') ?: $in['name'], $id),
            'tagline' => ($in['tagline'] ?? '') ?: null,
            'summary' => $in['summary'] ?? '',
            'body' => Str::cleanHtml($in['body'] ?? ''),
            'features' => trim((string) ($in['features'] ?? '')) ?: null,
            'steps' => trim((string) ($in['steps'] ?? '')) ?: null,
            'requirements' => trim((string) ($in['requirements'] ?? '')) ?: null,
            'audience' => ($in['audience'] ?? '') ?: null,
            'price_from' => $this->int($in['price_from'] ?? null),
            'price_compare' => $this->int($in['price_compare'] ?? null),
            'price_suffix' => ($in['price_suffix'] ?? '') ?: null,
            'price_label' => ($in['price_label'] ?? '') ?: null,
            'timeline' => ($in['timeline'] ?? '') ?: null,
            'badge' => ($in['badge'] ?? '') ?: null,
            'cta_label' => ($in['cta_label'] ?? '') ?: null,
            'wa_message' => ($in['wa_message'] ?? '') ?: null,
            'icon' => ($in['icon'] ?? '') ?: null,
            'meta_title' => ($in['meta_title'] ?? '') ?: null,
            'meta_description' => ($in['meta_description'] ?? '') ?: null,
            'focus_keyword' => ($in['focus_keyword'] ?? '') ?: null,
            'sort_order' => (int) ($in['sort_order'] ?? 0),
            'quote_only' => !empty($in['quote_only']) ? 1 : 0,
            'is_featured' => !empty($in['is_featured']) ? 1 : 0,
            'is_published' => !empty($in['is_published']) ? 1 : 0,
        ];
        if ($image) {
            $data['image_id'] = (new ImageService())->store($image, $in['image_alt'] ?? $in['name'], $data['slug']);
        } elseif (!empty($in['remove_image'])) {
            $data['image_id'] = null;
        }
        if ($id) {
            $old = $repo->find($id);
            $repo->update($id, $data);
            if ($old && $old['slug'] !== $data['slug'] && $data['category'] !== 'addon') {
                (new RedirectRepository())->upsert('/services/' . $old['slug'], '/services/' . $data['slug'], 'Slug changed in admin');
            }
            return $id;
        }
        return $repo->insert($data);
    }

    public function saveProject(array $in, ?array $image, ?int $id = null): int
    {
        $repo = new ProjectRepository();
        $data = [
            'title' => $in['title'],
            'slug' => $this->uniqueSlug($repo, ($in['slug'] ?? '') ?: $in['title'], $id),
            'client_name' => ($in['client_name'] ?? '') ?: null,
            'industry' => ($in['industry'] ?? '') ?: null,
            'location' => ($in['location'] ?? '') ?: null,
            'summary' => $in['summary'] ?? '',
            'body' => Str::cleanHtml($in['body'] ?? ''),
            'problem' => trim((string) ($in['problem'] ?? '')) ?: null,
            'solution' => trim((string) ($in['solution'] ?? '')) ?: null,
            'results' => trim((string) ($in['results'] ?? '')) ?: null,
            'highlights' => trim((string) ($in['highlights'] ?? '')) ?: null,
            'live_url' => ($in['live_url'] ?? '') ?: null,
            'service_id' => $this->int($in['service_id'] ?? null),
            'meta_title' => ($in['meta_title'] ?? '') ?: null,
            'meta_description' => ($in['meta_description'] ?? '') ?: null,
            'sort_order' => (int) ($in['sort_order'] ?? 0),
            'is_featured' => !empty($in['is_featured']) ? 1 : 0,
            'is_published' => !empty($in['is_published']) ? 1 : 0,
        ];
        if ($image) {
            $data['image_id'] = (new ImageService())->store($image, $in['image_alt'] ?? $in['title'], $data['slug']);
        } elseif (!empty($in['remove_image'])) {
            $data['image_id'] = null;
        }
        if ($id) {
            $old = $repo->find($id);
            $repo->update($id, $data);
            if ($old && $old['slug'] !== $data['slug']) {
                (new RedirectRepository())->upsert('/work/' . $old['slug'], '/work/' . $data['slug'], 'Slug changed in admin');
            }
            return $id;
        }
        return $repo->insert($data);
    }

    public function saveGuide(array $in, ?array $image, ?int $id = null): int
    {
        $repo = new GuideRepository();
        $data = [
            'title' => $in['title'],
            'slug' => $this->uniqueSlug($repo, ($in['slug'] ?? '') ?: $in['title'], $id),
            'excerpt' => $in['excerpt'] ?? '',
            'body' => Str::cleanHtml($in['body'] ?? ''),
            'topic' => ($in['topic'] ?? '') ?: null,
            'service_id' => $this->int($in['service_id'] ?? null),
            'focus_keyword' => ($in['focus_keyword'] ?? '') ?: null,
            'meta_title' => ($in['meta_title'] ?? '') ?: null,
            'meta_description' => ($in['meta_description'] ?? '') ?: null,
            'is_published' => !empty($in['is_published']) ? 1 : 0,
            'published_at' => !empty($in['published_at']) && strtotime($in['published_at']) ? date('Y-m-d H:i:s', strtotime($in['published_at'])) : date('Y-m-d H:i:s'),
        ];
        if ($image) {
            $data['image_id'] = (new ImageService())->store($image, $in['image_alt'] ?? $in['title'], $data['slug']);
        } elseif (!empty($in['remove_image'])) {
            $data['image_id'] = null;
        }
        if ($id) {
            $old = $repo->find($id);
            $repo->update($id, $data);
            if ($old && $old['slug'] !== $data['slug']) {
                (new RedirectRepository())->upsert('/guides/' . $old['slug'], '/guides/' . $data['slug'], 'Slug changed in admin');
            }
            return $id;
        }
        return $repo->insert($data);
    }

    private function uniqueSlug(ServiceRepository|ProjectRepository|GuideRepository $repo, string $source, ?int $id): string
    {
        $base = Str::slug($source);
        $slug = $base;
        $i = 2;
        while ($repo->slugExists($slug, $id)) {
            $slug = $base . '-' . $i++;
        }
        return $slug;
    }

    private function int(mixed $v): ?int
    {
        $v = is_string($v) ? str_replace([',', ' '], '', $v) : $v;
        return ($v === null || $v === '') ? null : max(0, (int) $v);
    }
}
