<?php

namespace Tests\Feature\Panel;

use App\Models\Post\Posts;

class PostSlugAndPublishTest extends PanelTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Aynı Başlık',
            'slug' => '',
            'content' => '<p>Test</p>',
            'is_published' => 0,
            'user_id' => (string) $this->owner->id,
            'language' => 'tr',
            'published_at' => now()->format('Y-m-d\TH:i'),
        ], $overrides);
    }

    public function test_duplicate_title_gets_numbered_slug(): void
    {
        $this->actingAs($this->owner)->post(route('admin.post.save', 'pages'), $this->payload())
            ->assertSessionHas('success');
        $this->actingAs($this->owner)->post(route('admin.post.save', 'pages'), $this->payload())
            ->assertSessionHas('success');

        $this->assertSame(
            ['ayni-baslik', 'ayni-baslik-2'],
            Posts::query()->orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_explicit_duplicate_slug_also_gets_numbered(): void
    {
        Posts::factory()->create(['slug' => 'ozel-url']);

        $this->actingAs($this->owner)
            ->post(route('admin.post.save', 'pages'), $this->payload(['slug' => 'ozel-url']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('posts', ['slug' => 'ozel-url-2']);
    }

    public function test_trashed_post_slug_is_not_reused(): void
    {
        Posts::factory()->create(['slug' => 'ayni-baslik'])->delete();

        $this->actingAs($this->owner)->post(route('admin.post.save', 'pages'), $this->payload())
            ->assertSessionHas('success');

        $this->assertDatabaseHas('posts', ['slug' => 'ayni-baslik-2', 'deleted_at' => null]);
    }

    public function test_updating_post_keeps_its_slug(): void
    {
        $post = Posts::factory()->create(['slug' => 'ayni-baslik', 'post_type' => 'page', 'user_id' => $this->owner->id]);

        $this->actingAs($this->owner)
            ->post(route('admin.post.update', ['type' => 'pages', 'post' => $post->id]), $this->payload(['slug' => 'ayni-baslik']))
            ->assertSessionHas('success');

        $this->assertSame('ayni-baslik', $post->fresh()->slug);
    }

    public function test_toggle_publish_flips_status(): void
    {
        $post = Posts::factory()->create(['is_published' => false]);

        $this->actingAs($this->owner)
            ->from(route('admin.posts', 'blogs'))
            ->post(route('admin.post.publish.toggle', ['type' => 'blogs', 'post' => $post->id]))
            ->assertRedirect(route('admin.posts', 'blogs'))
            ->assertSessionHas('success', __('post.success_publish'));

        $this->assertTrue((bool) $post->fresh()->is_published);

        $this->actingAs($this->owner)
            ->post(route('admin.post.publish.toggle', ['type' => 'blogs', 'post' => $post->id]))
            ->assertSessionHas('success', __('post.success_unpublish'));

        $this->assertFalse((bool) $post->fresh()->is_published);
    }
}
