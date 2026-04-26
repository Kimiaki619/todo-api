<?php

namespace App\Application\UseCases;

use App\Domain\Repositories\TodoRepositoryInterface;

class DeleteTodoUseCase
{
    public function __construct(
        private TodoRepositoryInterface $repository
    ) {}

    public function execute(string $id): void
    {
        if ($this->repository->findById($id) === null) {
            throw new \RuntimeException('Todoが見つかりません');
        }

        $this->repository->delete($id);
    }
}
