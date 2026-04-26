<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TodoApiTest extends TestCase
{
    use RefreshDatabase;
    public function test_Todo一覧を取得できる(): void
    {
        $response = $this->getJson('/api/todos');

        $response->assertStatus(200)
                 ->assertJson([]);
    }

    public function test_Todoを作成できる(): void
    {
        $response = $this->postJson('/api/todos', ['title' => '買い物']);

        $response->assertStatus(201)
                 ->assertJsonStructure(['id', 'title', 'completed'])
                 ->assertJsonFragment(['title' => '買い物', 'completed' => false]);
    }

    public function test_タイトルなしで作成すると422エラー(): void
    {
        $response = $this->postJson('/api/todos', []);

        $response->assertStatus(422);
    }

    public function test_Todoのタイトルを更新できる(): void
    {
        $created = $this->postJson('/api/todos', ['title' => '買い物']);
        $id      = $created->json('id');

        $response = $this->putJson("/api/todos/{$id}", ['title' => '掃除']);

        $response->assertStatus(200)
                 ->assertJsonFragment(['title' => '掃除']);
    }

    public function test_Todoを完了にできる(): void
    {
        $created = $this->postJson('/api/todos', ['title' => '買い物']);
        $id      = $created->json('id');

        $response = $this->putJson("/api/todos/{$id}", ['completed' => true]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['completed' => true]);
    }

    public function test_存在しないTodoを更新すると500エラー(): void
    {
        $response = $this->putJson('/api/todos/存在しないID', ['title' => '掃除']);

        $response->assertStatus(500);
    }

    public function test_Todoを削除できる(): void
    {
        $created = $this->postJson('/api/todos', ['title' => '買い物']);
        $id      = $created->json('id');

        $response = $this->deleteJson("/api/todos/{$id}");

        $response->assertStatus(204);
    }

    public function test_削除したTodoは一覧に表示されない(): void
    {
        $created = $this->postJson('/api/todos', ['title' => '買い物']);
        $id      = $created->json('id');
        $this->deleteJson("/api/todos/{$id}");

        $response = $this->getJson('/api/todos');

        $response->assertStatus(200)
                 ->assertJson([]);
    }
}
