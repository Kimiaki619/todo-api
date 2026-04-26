<?php

namespace App\Providers;

use App\Adapters\Persistence\Repositories\EloquentTodoRepository;
use App\Adapters\Persistence\Repositories\FakeTodoRepository;
use App\Domain\Repositories\TodoRepositoryInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Fake（DBなし）← 開発初期はこちら
        // $this->app->singleton(TodoRepositoryInterface::class, FakeTodoRepository::class);

        // Eloquent（DB使用）← DBに繋げるときはこちらに切り替える
        $this->app->singleton(TodoRepositoryInterface::class, EloquentTodoRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
