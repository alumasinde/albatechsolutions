<?php
declare(strict_types=1);

namespace App\Repositories;

final class ProjectRepository extends Repository
{
    protected string $table = 'projects';
    protected array $fillable = [
        'title', 'slug', 'client_name', 'industry', 'location', 'summary', 'body', 'highlights', 'live_url',
        'service_id', 'image_id', 'meta_title', 'meta_description', 'sort_order', 'is_featured', 'is_published',
    ];

    public function published(?int $limit = null, bool $featuredOnly = false): array
    {
        $sql = 'SELECT * FROM projects WHERE is_published = 1 AND deleted_at IS NULL';
        if ($featuredOnly) {
            $sql .= ' AND is_featured = 1';
        }
        $sql .= ' ORDER BY sort_order, id DESC';
        if ($limit) {
            $sql .= ' LIMIT ' . (int) $limit;
        }
        return $this->many($sql);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->one('SELECT p.*, s.name AS service_name, s.slug AS service_slug FROM projects p LEFT JOIN services s ON s.id = p.service_id AND s.deleted_at IS NULL WHERE p.slug = ? AND p.is_published = 1 AND p.deleted_at IS NULL', [$slug]);
    }

    public function forService(int $serviceId, int $limit = 3): array
    {
        return $this->many('SELECT * FROM projects WHERE service_id = ? AND is_published = 1 AND deleted_at IS NULL ORDER BY sort_order LIMIT ' . (int) $limit, [$serviceId]);
    }

    public function adminList(): array
    {
        return $this->many('SELECT p.*, s.name AS service_name FROM projects p LEFT JOIN services s ON s.id = p.service_id WHERE p.deleted_at IS NULL ORDER BY p.sort_order, p.id DESC');
    }

    public function sitemapRows(): array
    {
        return $this->many('SELECT slug, updated_at FROM projects WHERE is_published = 1 AND deleted_at IS NULL');
    }
}
