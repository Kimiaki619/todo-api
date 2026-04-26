<?php

namespace App\Adapters\Http\Controllers;

use App\Application\UseCases\CreateTodoUseCase;
use App\Application\UseCases\DeleteTodoUseCase;
use App\Application\UseCases\GetTodosUseCase;
use App\Application\UseCases\UpdateTodoUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TodoController
{
    public function __construct(
        private GetTodosUseCase $getTodosUseCase,
        private CreateTodoUseCase $createTodoUseCase,
        private UpdateTodoUseCase $updateTodoUseCase,
        private DeleteTodoUseCase $deleteTodoUseCase,
    ) {}

    public function index(): JsonResponse
    {
        $todos = $this->getTodosUseCase->execute();

        return response()->json(array_map(fn($todo) => [
            'id'        => $todo->getId(),
            'title'     => $todo->getTitle(),
            'completed' => $todo->isCompleted(),
        ], $todos));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate(['title' => 'required|string']);

        $todo = $this->createTodoUseCase->execute($request->title);

        return response()->json([
            'id'        => $todo->getId(),
            'title'     => $todo->getTitle(),
            'completed' => $todo->isCompleted(),
        ], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'title'     => 'sometimes|string',
            'completed' => 'sometimes|boolean',
        ]);

        $todo = $this->updateTodoUseCase->execute(
            $id,
            $request->input('title'),
            $request->input('completed'),
        );

        return response()->json([
            'id'        => $todo->getId(),
            'title'     => $todo->getTitle(),
            'completed' => $todo->isCompleted(),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->deleteTodoUseCase->execute($id);

        return response()->json(null, 204);
    }
}
