<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_post_with_a_valid_uuid_and_konten(): void
    {
        $post = Post::create([
            'konten' => 'Belajar unit testing di Laravel',
        ]);

        $this->assertTrue(Str::isUuid($post->id));
        $this->assertSame('Belajar unit testing di Laravel', $post->konten);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'konten' => 'Belajar unit testing di Laravel',
            'deleted_at' => null,
        ]);
    }

    public function test_it_reads_a_post_by_id(): void
    {
        $created = Post::factory()->create([
            'konten' => 'Konten awal',
        ]);

        $found = Post::find($created->id);

        $this->assertNotNull($found);
        $this->assertSame($created->id, $found->id);
        $this->assertSame('Konten awal', $found->konten);
    }

    public function test_it_updates_a_post_konten(): void
    {
        $post = Post::factory()->create([
            'konten' => 'Konten lama',
        ]);

        $post->update([
            'konten' => 'Konten baru',
        ]);

        $this->assertSame('Konten baru', $post->fresh()->konten);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'konten' => 'Konten baru',
        ]);
    }

    public function test_it_soft_deletes_a_post_and_sets_deleted_at(): void
    {
        $post = Post::factory()->create([
            'konten' => 'Postingan sementara',
        ]);

        $post->delete();

        $this->assertSoftDeleted('posts', [
            'id' => $post->id,
        ]);

        $this->assertNull(Post::find($post->id));
        $this->assertNotNull(Post::withTrashed()->find($post->id));
    }
}
