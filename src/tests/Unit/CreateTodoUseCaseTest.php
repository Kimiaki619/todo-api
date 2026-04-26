<?php

namespace Tests\Unit;

use App\Adapters\Persistence\Repositories\FakeTodoRepository;
use App\Application\UseCases\CreateTodoUseCase;
use PHPUnit\Framework\TestCase;

class CreateTodoUseCaseTest extends TestCase
{
    public function test_Todoを作成できる(): void
    {
        $repository = new FakeTodoRepository();
        $useCase    = new CreateTodoUseCase($repository);

        $todo = $useCase->execute('買い物');

        $this->assertSame('買い物', $todo->getTitle());
        $this->assertFalse($todo->isCompleted());
        $this->assertNotEmpty($todo->getId());
    }

    public function test_作成したTodoがRepositoryに保存される(): void
    {
        $repository = new FakeTodoRepository();
        $useCase    = new CreateTodoUseCase($repository);

        $todo = $useCase->execute('買い物');

        $saved = $repository->findById($todo->getId());
        $this->assertNotNull($saved);
        $this->assertSame('買い物', $saved->getTitle());
    }
}
