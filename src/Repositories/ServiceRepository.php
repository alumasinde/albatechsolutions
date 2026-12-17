<?php
declare(strict_types=1);

namespace App\Repositories;

final class ServiceRepository extends Repository
{
    protected string $table = 'services';
    protected array $fillable = [
        'category', 'name', 'h1', 'slug', 'tagline', 'summary', 'body', 'features', 'steps', 'requirements', 'audience', 'price_from', 'price_compare',
        'price_suffix', 'price_label', 'quote_only', 'timeline', 'badge', 'cta_label', 'wa_message', 'icon', 'image_id',
        'meta_title', 'meta_description', 'focus_keyword', 'sort_order', 'is_featured', 'is_published',
    ];

    public function published(?string $category = null): array
    {
        $sql = 'SELECT * FROM services WHERE is_published = 1 AND deleted_at IS NULL';
        $params = [];
        if ($category) {
            $sql .= ' AND category = ?';
            $params[] = $category;
        }
        return $this->many($sql . ' ORDER BY sort_order, id', $params);
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        return $this->one("SELECT * FROM services WHERE slug = ? AND is_published = 1 AND category <> 'addon' AND deleted_at IS NULL", [$slug]);
    }

    /** Published, page-bearing services for the given slugs, in the order the slugs are listed. */
    public function publishedBySlugs(array $slugs): array
    {
        if (!$slugs) {
            return [];
        }
        $rows = $this->many(
            "SELECT * FROM services WHERE is_published = 1 AND category <> 'addon' AND deleted_at IS NULL AND slug IN (" . implode(',', array_fill(0, count($slugs), '?')) . ')',
            array_values($slugs)
        );
        $bySlug = array_column($rows, null, 'slug');
        return array_values(array_filter(array_map(static fn($s) => $bySlug[$s] ?? null, $slugs)));
    }

    public function related(array $service, int $limit = 3): array
    {
        $stmt = $this->db->prepare("SELECT * FROM services WHERE category = ? AND id <> ? AND is_published = 1 AND category <> 'addon' AND deleted_at IS NULL ORDER BY sort_order LIMIT ?");
        $stmt->bindValue(1, $service['category']);
        $stmt->bindValue(2, (int) $service['id'], \PDO::PARAM_INT);
        $stmt->bindValue(3, $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function adminList(?string $category = null, string $q = ''): array
    {
        $sql = 'SELECT s.* FROM services s LEFT JOIN service_categories c ON c.code = s.category WHERE s.deleted_at IS NULL';
        $params = [];
        if ($category) {
            $sql .= ' AND s.category = ?';
            $params[] = $category;
        }
        if ($q !== '') {
            $sql .= ' AND (s.name LIKE ? OR s.focus_keyword LIKE ?)';
            $params[] = "%$q%";
            $params[] = "%$q%";
        }
        return $this->many($sql . ' ORDER BY c.sort_order, s.sort_order, s.id', $params);
    }

    public function forSelect(): array
    {
        return $this->many("SELECT id, name, category FROM services WHERE deleted_at IS NULL AND category <> 'addon' ORDER BY category, sort_order");
    }

    public function sitemapRows(): array
    {
        return $this->many("SELECT slug, name AS title, updated_at FROM services WHERE is_published = 1 AND category <> 'addon' AND deleted_at IS NULL ORDER BY sort_order");
    }

    /**
     * Newest updated_at of the published services in each category, keyed by
     * category. The sitemap uses it as the lastmod of the hub pages that list them.
     */
    public function lastModifiedByCategory(): array
    {
        $out = [];
        foreach ($this->many('SELECT category, MAX(updated_at) AS updated_at FROM services WHERE is_published = 1 AND deleted_at IS NULL GROUP BY category') as $r) {
            $out[$r['category']] = $r['updated_at'];
        }
        return $out;
    }

    public function countPublished(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM services WHERE is_published = 1 AND deleted_at IS NULL');
    }
}
