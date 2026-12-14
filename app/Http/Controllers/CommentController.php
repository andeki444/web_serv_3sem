<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CommentController extends Controller
{
    // Добавление комментария пользователем (ожидает модерации)
    public function store(Request $request, Article $article)
    {
        // HW4: проверяем право и сохраняем автором только вошедшего пользователя.
        Gate::authorize('comments.create', $article);

        $validated = $request->validate([
            'content' => 'required|string|min:2|max:1000',
        ]);

        $article->comments()->create([
            'user_id' => $request->user()->id,
            'content' => $validated['content'],
            'is_approved' => false,
        ]);

        return redirect()->route('articles.show', $article->id)
            ->with('comment_status', 'Ваш комментарий отправлен и ожидает подтверждения модератором.');
    }

    // HW4: форма изменения доступна автору комментария и модератору.
    public function edit(Comment $comment)
    {
        Gate::authorize('comments.update', $comment);

        return view('comments.edit', ['comment' => $comment]);
    }

    // HW4: после правки автором комментарий снова ждёт модерации.
    public function update(Request $request, Comment $comment)
    {
        Gate::authorize('comments.update', $comment);

        $validated = $request->validate([
            'content' => 'required|string|min:2|max:1000',
        ]);

        $comment->update([
            'content' => $validated['content'],
            'is_approved' => Gate::allows('comments.moderate') ? $comment->is_approved : false,
        ]);

        return redirect()->route('articles.show', $comment->article_id)
            ->with('comment_status', Gate::allows('comments.moderate')
                ? 'Комментарий обновлён.'
                : 'Комментарий обновлён и отправлен на модерацию.');
    }

    // HW4: удаление тоже проверяется на сервере, даже если кнопка скрыта.
    public function destroy(Comment $comment)
    {
        Gate::authorize('comments.delete', $comment);

        $articleId = $comment->article_id;
        $comment->delete();

        return redirect()->route('articles.show', $articleId)
            ->with('comment_status', 'Комментарий удалён.');
    }

    // 2. Список комментариев, которые НЕ прошли модерацию (только для модератора)
    public function index()
    {
        // HW4: доступ к модерации теперь проверяется шлюзом.
        Gate::authorize('comments.moderate');

        $comments = Comment::with(['article', 'author'])
            ->where('is_approved', false)
            ->latest()
            ->get();

        return view('comments.moderation', ['comments' => $comments]);
    }

    // Принять комментарий
    public function approve(Comment $comment)
    {
        // HW4: только модератор может опубликовать комментарий.
        Gate::authorize('comments.moderate');

        $comment->update(['is_approved' => true]);

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий успешно опубликован!');
    }

    // Отклонить (удалить) комментарий
    public function reject(Comment $comment)
    {
        // HW4: только модератор может отклонить комментарий.
        Gate::authorize('comments.moderate');

        $comment->delete();

        return redirect()->route('comments.moderation')
            ->with('success', 'Комментарий отклонен и удален.');
    }
}
