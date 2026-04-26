<?php

namespace App\Adapters\Persistence\Repositories;

use App\Domain\Entities\Todo;
use App\Domain\Repositories\TodoRepositoryInterface;

class FakeTodoRepository implements TodoRepositoryInterface
{
    private array $todos = [];

    public function findAll(): array
    {
        return array_values($this->todos);
    }

    public function findById(string $id): ?Todo
    {
        return $this->todos[$id] ?? null;
    }

    public function save(Todo $todo): void
    {
        $this->todos[$todo->getId()] = $todo;
    }

    public function delete(string $id): void
    {
        unset($this->todos[$id]);
    }
}
