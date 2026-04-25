<?php

namespace Tests\Feature\Posts;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsApiUsers;
use Tests\TestCase;

class PostCrudTest extends TestCase
{
    use BuildsApiUsers;
    use RefreshDatabase;

    public function test_viewer_lists_only_published_posts(): void
    {
        $viewer = $this->createUserWithRole('viewer');
        $editor = $this->createUserWithRole('editor');

        $published = $this->createPost($editor, Post::STATUS_PUBLISHED);
        $this->createPost($editor, Post::STATUS_DRAFT);

        $response = $this->withHeaders($this->apiHeadersFor($viewer))
            ->getJson('/api/v1/posts');

        $response
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.id', $published->id);
    }

    public function test_editor_lists_published_posts_and_owned_drafts(): void
    {
        $editor = $this->createUserWithRole('editor');
        $otherEditor = $this->createUserWithRole('editor');

        $published = $this->createPost($otherEditor, Post::STATUS_PUBLISHED);
        $ownDraft = $this->createPost($editor, Post::STATUS_DRAFT);
        $this->createPost($otherEditor, Post::STATUS_DRAFT);

        $response = $this->withHeaders($this->apiHeadersFor($editor))
            ->getJson('/api/v1/posts');

        $response
            ->assertOk()
            ->assertJsonCount(2, 'data.items');

        $this->assertEqualsCanonicalizing(
            [$published->id, $ownDraft->id],
            collect($response->json('data.items'))->pluck('id')->all()
        );
    }

    public function test_editor_can_create_a_post(): void
    {
        $editor = $this->createUserWithRole('editor');

        $response = $this->withHeaders($this->apiHeadersFor($editor))
            ->postJson('/api/v1/posts', [
                'title' => 'Production-ready release notes strategy',
                'body' => str_repeat('This body explains the rollout details clearly. ', 3),
                'status' => Post::STATUS_DRAFT,
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.author_id', $editor->id);

        $this->assertDatabaseHas('posts', [
            'title' => 'Production-ready release notes strategy',
            'author_id' => $editor->id,
        ]);
    }

    public function test_viewer_cannot_create_a_post(): void
    {
        $viewer = $this->createUserWithRole('viewer');

        $this->withHeaders($this->apiHeadersFor($viewer))
            ->postJson('/api/v1/posts', [
                'title' => 'Unauthorized post',
                'body' => str_repeat('Viewer should not be able to create this post. ', 2),
                'status' => Post::STATUS_DRAFT,
            ])
            ->assertForbidden();
    }

    public function test_editor_cannot_update_another_editors_post(): void
    {
        $editor = $this->createUserWithRole('editor');
        $otherEditor = $this->createUserWithRole('editor');
        $post = $this->createPost($otherEditor, Post::STATUS_DRAFT);

        $this->withHeaders($this->apiHeadersFor($editor))
            ->putJson('/api/v1/posts/'.$post->id, [
                'title' => 'Attempted cross-editor update',
            ])
            ->assertForbidden();
    }

    public function test_editor_can_update_their_own_post(): void
    {
        $editor = $this->createUserWithRole('editor');
        $post = $this->createPost($editor, Post::STATUS_DRAFT);

        $this->withHeaders($this->apiHeadersFor($editor))
            ->putJson('/api/v1/posts/'.$post->id, [
                'title' => 'Updated owned post title',
                'body' => str_repeat('Updated body content for editorial workflow validation. ', 2),
                'status' => Post::STATUS_PUBLISHED,
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated owned post title');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated owned post title',
            'status' => Post::STATUS_PUBLISHED,
        ]);
    }

    public function test_admin_can_delete_any_post(): void
    {
        $admin = $this->createUserWithRole('admin');
        $editor = $this->createUserWithRole('editor');
        $post = $this->createPost($editor, Post::STATUS_PUBLISHED);

        $this->withHeaders($this->apiHeadersFor($admin))
            ->deleteJson('/api/v1/posts/'.$post->id)
            ->assertOk();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_viewer_cannot_view_another_users_draft(): void
    {
        $viewer = $this->createUserWithRole('viewer');
        $editor = $this->createUserWithRole('editor');
        $post = $this->createPost($editor, Post::STATUS_DRAFT);

        $this->withHeaders($this->apiHeadersFor($viewer))
            ->getJson('/api/v1/posts/'.$post->id)
            ->assertForbidden();
    }
}
