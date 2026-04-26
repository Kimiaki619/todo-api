<?php

namespace App\Application\UseCases;

use App\Domain\Entities\Todo;
use App\Domain\Repositories\TodoRepositoryInterface;

class UpdateTodoUseCase
{
    public function __construct(
        private TodoRepositoryInterface $repository
    ) {}

    public function execute(string $id, ?string $title, ?bool $completed): Todo
    {
        $todo = $this->repository->findById($id);

        if ($todo === null) {
            throw new \RuntimeException('Todoが見つかりません');
        }

        if ($title !== null) {
            $todo->updateTitle($title);
        }

        if ($completed === true) {
            $todo->complete();
        }

        $this->repository->save($todo);
        return $todo;
    }
}
