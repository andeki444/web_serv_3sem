<?php

namespace App\Providers;

use App\Models\Article;
use App\Models\Comment;
use App\Models\User;
use App\Policies\ArticlePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // 1. Регистрация политики для статей
        Gate::policy(Article::class, ArticlePolicy::class);

        // HW4: читатель создаёт комментарий; правит и удаляет только автор.
        // Модератору действия разрешает существующий Gate::before ниже.
        Gate::define('comments.create', fn (User $user, Article $article): bool =>
            $user->role?->name === 'reader');
        Gate::define('comments.update', fn (User $user, Comment $comment): bool =>
            $comment->user_id === $user->id);
        Gate::define('comments.delete', fn (User $user, Comment $comment): bool =>
            $comment->user_id === $user->id);
        Gate::define('comments.moderate', fn (User $user): bool =>
            $user->role?->name === 'moderator');

        // 2. Хук шлюза: проверяется прежде остальных проверок
        // Если пользователь модератор — ему сразу разрешены любые действия
        Gate::before(function (User $user, string $ability) {
            if ($user->role && $user->role->name === 'moderator') {
                return true;
            }
        });
    }
}
