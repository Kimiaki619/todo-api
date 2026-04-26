<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Todo;

interface TodoRepositoryInterface
{
    public function findAll(): array;
    public function findById(string $id): ?Todo;
    public function save(Todo $todo): void;
    public function delete(string $id): void;
}
