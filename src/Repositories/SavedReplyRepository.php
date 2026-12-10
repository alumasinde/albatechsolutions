<?php
declare(strict_types=1);

namespace App\Repositories;

final class SavedReplyRepository extends Repository
{
    protected string $table = 'saved_replies';
    protected array $fillable = ['title', 'body', 'sort_order'];

    public function all(): array
    {
        return $this->many('SELECT * FROM saved_replies WHERE deleted_at IS NULL ORDER BY sort_order, title');
    }

    public function count(): int
    {
        return (int) $this->scalar('SELECT COUNT(*) FROM saved_replies');
    }
}
