<?php
declare(strict_types=1);

namespace App\Repositories;

final class FaqRepository extends Repository
{
    protected string $table = 'faqs';
    protected array $fillable = ['service_id', 'question', 'answer', 'sort_order', 'is_published'];

    /** Published FAQs for a service, or general FAQs when $serviceId is null. */
    public function published(?int $serviceId = null): array
    {
        if ($serviceId === null) {
            return $this->many('SELECT * FROM faqs WHERE service_id IS NULL AND is_published = 1 AND deleted_at IS NULL ORDER BY sort_order, id');
        }
        return $this->many('SELECT * FROM faqs WHERE service_id = ? AND is_published = 1 AND deleted_at IS NULL ORDER BY sort_order, id', [$serviceId]);
    }

    public function adminList(): array
    {
        return $this->many('SELECT f.*, s.name AS service_name FROM faqs f LEFT JOIN services s ON s.id = f.service_id WHERE f.deleted_at IS NULL ORDER BY s.sort_order IS NULL DESC, s.category, s.sort_order, f.sort_order, f.id');
    }
}
