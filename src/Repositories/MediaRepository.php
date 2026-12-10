<?php
declare(strict_types=1);

namespace App\Repositories;

final class MediaRepository extends Repository
{
    protected string $table = 'media';
    protected array $fillable = ['path', 'variants', 'original_name', 'mime', 'width', 'height', 'size_bytes', 'alt'];

    /** @return array<int,array> keyed by id */
    public function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $rows = $this->many('SELECT * FROM media WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        return array_column($rows, null, 'id');
    }
}
