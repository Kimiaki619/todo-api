<?php

namespace App\Adapters\Persistence\Repositories;

use App\Adapters\Persistence\Models\TodoModel;
use App\Domain\Entities\Todo;
use App\Domain\Repositories\TodoRepositoryInterface;

class EloquentTodoRepository implements TodoRepositoryInterface
{
    public function findAll(): array
    {
        // Before: throw new \LogicException('未実装');
        return TodoModel::all()
            ->map(fn($model) => $this->toEntity($model))
            ->all();
    }

    public function findById(string $id): ?Todo
    {
        // Before: throw new \LogicException('未実装');
        $model = TodoModel::find($id);
        return $model ? $this->toEntity($model) : null;
    }

    public function save(Todo $todo): void
    {
        // Before: throw new \LogicException('未実装');
        TodoModel::updateOrCreate(
            ['id' => $todo->getId()],
            [
                'title'     => $todo->getTitle(),
                'completed' => $todo->isCompleted(),
            ]
        );
    }

    public function delete(string $id): void
    {
        // Before: throw new \LogicException('未実装');
        TodoModel::destroy($id);
    }

    private function toEntity(TodoModel $model): Todo
    {
        return new Todo($model->id, $model->title, $model->completed);
    }
}
