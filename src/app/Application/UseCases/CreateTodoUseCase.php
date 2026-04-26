<?php

namespace App\Application\UseCases;

use App\Domain\Entities\Todo;
use App\Domain\Repositories\TodoRepositoryInterface;
use Ramsey\Uuid\Uuid;

class CreateTodoUseCase
{
    public function __construct(
        private TodoRepositoryInterface $repository
    ) {}

    public function execute(string $title): Todo
    {
        $todo = new Todo(Uuid::uuid4()->toString(), $title);
        $this->repository->save($todo);
        return $todo;
    }
}
