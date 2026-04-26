<?php

namespace Tests\Unit;

use App\Adapters\Persistence\Repositories\FakeTodoRepository;
use App\Application\UseCases\CreateTodoUseCase;
use App\Application\UseCases\UpdateTodoUseCase;
use PHPUnit\Framework\TestCase;

class UpdateTodoUseCaseTest extends TestCase
{
    private FakeTodoRepository $repository;

    protected function setUp(): void
    {
        $this->repository = new FakeTodoRepository();
        $createUseCase    = new CreateTodoUseCase($this->repository);
        $createUseCase->execute('買い物');
    }

    public function test_タイトルを更新できる(): void
    {
        $useCase = new UpdateTodoUseCase($this->repository);
        $todos   = $this->repository->findAll();
        $id      = $todos[0]->getId();

        $updated = $useCase->execute($id, '掃除', null);

        $this->assertSame('掃除', $updated->getTitle());
    }

    public function test_完了状態に更新できる(): void
    {
        $useCase = new UpdateTodoUseCase($this->repository);
        $todos   = $this->repository->findAll();
        $id      = $todos[0]->getId();

        $updated = $useCase->execute($id, null, true);

        $this->assertTrue($updated->isCompleted());
    }

    public function test_存在しないIDで更新すると例外が発生する(): void
    {
        $this->expectException(\RuntimeException::class);

        $useCase = new UpdateTodoUseCase($this->repository);
        $useCase->execute('存在しないID', 'タイトル', null);
    }
}
