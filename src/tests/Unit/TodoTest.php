<?php

namespace Tests\Unit;

use App\Domain\Entities\Todo;
use PHPUnit\Framework\TestCase;

class TodoTest extends TestCase
{
    public function test_タイトルを指定して作成できる(): void
    {
        $todo = new Todo('1', '買い物');

        $this->assertSame('1', $todo->getId());
        $this->assertSame('買い物', $todo->getTitle());
        $this->assertFalse($todo->isCompleted());
    }

    public function test_作成時のデフォルトは未完了(): void
    {
        $todo = new Todo('1', '買い物');

        $this->assertFalse($todo->isCompleted());
    }

    public function test_completeで完了にできる(): void
    {
        $todo = new Todo('1', '買い物');
        $todo->complete();

        $this->assertTrue($todo->isCompleted());
    }

    public function test_updateTitleでタイトルを変更できる(): void
    {
        $todo = new Todo('1', '買い物');
        $todo->updateTitle('掃除');

        $this->assertSame('掃除', $todo->getTitle());
    }

    public function test_空タイトルで作成すると例外が発生する(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Todo('1', '');
    }

    public function test_空タイトルに更新すると例外が発生する(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $todo = new Todo('1', '買い物');
        $todo->updateTitle('');
    }
}
