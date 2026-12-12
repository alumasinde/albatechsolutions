<?php
declare(strict_types=1);

namespace App\Repositories;

final class GuideRepository extends Repository
{
    protected string $table = 'guides';
    protected array $fillable = ['title', 'slug', 'excerpt', 'body', 'topic', 'service_id', 'image_id', 'focus_keyword', 'meta_title', 'meta_description', 'is_published', 'published_at'];

    public function published(?int $limit = null): array
    {
        return $this->many('SELECT * FROM guides WHERE is_published = 1 AND deleted_at IS NULL AND (published_at IS NULL OR published_at <= NOW()) ORDER BY COALESCE(published_at, created_at) DESC' . ($limit ? ' LIMIT ' . (int) $limit : ''));
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->one('SELECT g.*, s.name AS service_name, s.slug AS service_slug, s.wa_message AS service_wa FROM guides g LEFT JOIN services s ON s.id = g.service_id AND s.deleted_at IS NULL WHERE g.slug = ? AND g.is_published = 1 AND g.deleted_at IS NULL AND (g.published_at IS NULL OR g.published_at <= NOW())', [$slug]);
    }

    public function forService(int $serviceId, int $limit = 3): array
    {
        return $this->many('SELECT id, title, slug, excerpt FROM guides WHERE service_id = ? AND is_published = 1 AND deleted_at IS NULL ORDER BY COALESCE(published_at, created_at) DESC LIMIT ' . (int) $limit, [$serviceId]);
    }

    public function related(array $guide, int $limit = 3): array
    {
        return $this->many('SELECT id, title, slug, excerpt FROM guides WHERE id <> ? AND is_published = 1 AND deleted_at IS NULL ORDER BY (topic <=> ?) DESC, COALESCE(published_at, created_at) DESC LIMIT ' . (int) $limit, [$guide['id'], $guide['topic']]);
    }

    public function adminList(): array
    {
        return $this->many('SELECT g.*, s.name AS service_name FROM guides g LEFT JOIN services s ON s.id = g.service_id WHERE g.deleted_at IS NULL ORDER BY COALESCE(g.published_at, g.created_at) DESC');
    }

    public function sitemapRows(): array
    {
        return $this->many('SELECT slug, title, updated_at FROM guides WHERE is_published = 1 AND deleted_at IS NULL AND (published_at IS NULL OR published_at <= NOW())');
    }
}
