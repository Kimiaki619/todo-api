<?php

namespace Tests\Unit;

use App\Adapters\Persistence\Repositories\FakeTodoRepository;
use App\Application\UseCases\CreateTodoUseCase;
use App\Application\UseCases\DeleteTodoUseCase;
use PHPUnit\Framework\TestCase;

class DeleteTodoUseCaseTest extends TestCase
{
    private FakeTodoRepository $repository;
    private string $todoId;

    protected function setUp(): void
    {
        $this->repository = new FakeTodoRepository();
        $createUseCase    = new CreateTodoUseCase($this->repository);
        $todo             = $createUseCase->execute('買い物');
        $this->todoId     = $todo->getId();
    }

    public function test_Todoを削除できる(): void
    {
        $useCase = new DeleteTodoUseCase($this->repository);
        $useCase->execute($this->todoId);

        $this->assertNull($this->repository->findById($this->todoId));
    }

    public function test_存在しないIDで削除すると例外が発生する(): void
    {
        $this->expectException(\RuntimeException::class);

        $useCase = new DeleteTodoUseCase($this->repository);
        $useCase->execute('存在しないID');
    }
}
