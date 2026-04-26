<?php

namespace App\Application\UseCases;

use App\Domain\Repositories\TodoRepositoryInterface;

class GetTodosUseCase
{
    public function __construct(
        private TodoRepositoryInterface $repository
    ) {}

    public function execute(): array
    {
        return $this->repository->findAll();
    }
}
