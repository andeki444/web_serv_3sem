<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Comment;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// HW4: проверяем права гостя, читателя, автора комментария и модератора.
class CommentPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $author;
    private User $otherReader;
    private User $moderator;
    private Article $article;

    protected function setUp(): void
    {
        parent::setUp();

        $readerRole = Role::create(['name' => 'reader']);
        $moderatorRole = Role::create(['name' => 'moderator']);
        $this->author = User::factory()->create(['role_id' => $readerRole->id]);
        $this->otherReader = User::factory()->create(['role_id' => $readerRole->id]);
        $this->moderator = User::factory()->create(['role_id' => $moderatorRole->id]);
        $this->article = Article::factory()->create();
    }

    private function comment(bool $approved = false, string $content = 'Комментарий автора'): Comment
    {
        return $this->article->comments()->create([
            'user_id' => $this->author->id,
            'content' => $content,
            'is_approved' => $approved,
        ]);
    }

    public function test_guest_can_read_articles_but_cannot_add_a_comment(): void
    {
        $this->get(route('articles.index'))->assertOk();
        $this->get(route('articles.show', $this->article))->assertOk();
        $this->post(route('comments.store', $this->article), [
            'content' => 'Текст гостя',
        ])->assertRedirect(route('login'));
    }

    public function test_reader_creates_comment_as_self_and_sees_it_while_pending(): void
    {
        $this->actingAs($this->author)->post(route('comments.store', $this->article), [
            'content' => 'Новый комментарий',
            'user_id' => $this->otherReader->id,
            'is_approved' => true,
        ])->assertRedirect(route('articles.show', $this->article));

        $comment = Comment::firstOrFail();
        $this->assertSame($this->author->id, $comment->user_id);
        $this->assertFalse($comment->is_approved);
        $this->assertSame($this->author->id, $comment->author->id);
        $this->get(route('articles.show', $this->article))
            ->assertSee('Новый комментарий')
            ->assertSee('Ожидает модерации')
            ->assertSee(route('comments.edit', $comment));
    }

    public function test_other_reader_cannot_see_pending_comment_or_modify_an_approved_one(): void
    {
        $pending = $this->comment(false, 'Скрытый комментарий');
        $approved = $this->comment(true);

        $this->actingAs($this->otherReader)->get(route('articles.show', $this->article))
            ->assertSee('Комментарий автора')
            ->assertDontSee('Скрытый комментарий')
            ->assertDontSee(route('comments.edit', $approved))
            ->assertDontSee('Ожидает модерации');
        $this->get(route('comments.edit', $pending))->assertForbidden();
        $this->put(route('comments.update', $approved), ['content' => 'Чужая правка'])->assertForbidden();
        $this->delete(route('comments.destroy', $approved))->assertForbidden();
        $this->assertDatabaseHas('comments', ['id' => $approved->id, 'content' => 'Комментарий автора']);
    }

    public function test_author_can_edit_and_delete_own_comment(): void
    {
        $comment = $this->comment(true);

        $this->actingAs($this->author)->get(route('comments.edit', $comment))->assertOk();
        $this->put(route('comments.update', $comment), [
            'content' => 'Исправленный комментарий',
        ])->assertRedirect(route('articles.show', $this->article));

        $comment->refresh();
        $this->assertSame('Исправленный комментарий', $comment->content);
        $this->assertFalse($comment->is_approved);
        $this->get(route('articles.show', $this->article))->assertSee('Исправленный комментарий');

        $this->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('articles.show', $this->article));
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_moderator_can_manage_other_users_comments(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->moderator)->get(route('articles.show', $this->article))
            ->assertSee('Комментарий автора')
            ->assertSee(route('comments.edit', $comment));
        $this->get(route('comments.edit', $comment))->assertOk();
        $this->put(route('comments.update', $comment), [
            'content' => 'Правка модератора',
        ])->assertRedirect(route('articles.show', $this->article));
        $this->patch(route('comments.approve', $comment))
            ->assertRedirect(route('comments.moderation'));
        $this->assertTrue($comment->fresh()->is_approved);
        $this->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('articles.show', $this->article));
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_moderator_edit_keeps_an_approved_comment_published(): void
    {
        $comment = $this->comment(true);

        $this->actingAs($this->moderator)->put(route('comments.update', $comment), [
            'content' => 'Исправлено модератором',
        ])->assertRedirect(route('articles.show', $this->article));

        $this->assertTrue($comment->fresh()->is_approved);
    }

    public function test_comment_text_is_validated_before_update(): void
    {
        $comment = $this->comment(true);

        $this->actingAs($this->author)->put(route('comments.update', $comment), [
            'content' => '',
        ])->assertSessionHasErrors('content');

        $this->assertSame('Комментарий автора', $comment->fresh()->content);
        $this->assertTrue($comment->is_approved);
    }

    public function test_reader_cannot_use_moderation_routes(): void
    {
        $comment = $this->comment();

        $this->actingAs($this->otherReader)->get(route('comments.moderation'))->assertForbidden();
        $this->patch(route('comments.approve', $comment))->assertForbidden();
        $this->delete(route('comments.reject', $comment))->assertForbidden();
        $this->assertDatabaseHas('comments', ['id' => $comment->id, 'is_approved' => false]);
    }
}
