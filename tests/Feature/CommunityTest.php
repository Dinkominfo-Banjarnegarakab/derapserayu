<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Community;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_writer_can_link_sanitized_article_to_an_approved_community(): void
    {
        $writer = User::factory()->create(['role' => 'writer']);
        $editor = User::factory()->create(['role' => 'editor']);

        $this->actingAs($writer)->post(route('penulis.komunitas.store'), [
            'name' => 'Komunitas Baca Dieng',
            'category' => 'Literasi & Pendidikan',
            'short_description' => 'Klub baca mingguan.',
            'description' => 'Pertemuan terbuka untuk warga Dieng.',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $community = Community::sole();
        $this->assertSame('pending', $community->status);
        $this->get(route('komunitas.show', $community->slug))->assertNotFound();
        $this->get(route('komunitas'))->assertOk()->assertDontSee($community->name);

        $articleInput = [
            'title' => 'Pertemuan Baca Perdana',
            'summary' => 'Ringkasan pertemuan.',
            'category' => 'Komunitas',
            'kecamatan' => 'Batur',
            'community_id' => $community->id,
            'status' => 'review',
            'document_method' => 'write',
            'content' => '<p>Catatan pertemuan.</p><script>discardMe()</script>',
        ];
        $this->post(route('penulis.artikel.store'), $articleInput)
            ->assertSessionHasErrors('community_id');
        $this->patch(route('editor.komunitas.approve', $community))->assertForbidden();

        $this->actingAs($editor)->get(route('editor.komunitas.index'))
            ->assertOk()->assertSee($community->name);
        $this->patch(route('editor.komunitas.approve', $community))->assertSessionHas('success');
        $this->actingAs($writer)->get(route('komunitas.show', $community->slug))
            ->assertOk()->assertSee(route('penulis.artikel.create', [
                'community_id' => $community->id,
                'category' => 'Komunitas',
            ]));
        $this->get(route('penulis.artikel.create', [
            'community_id' => $community->id,
            'category' => 'Komunitas',
        ]))->assertOk()->assertSee('value="'.$community->id.'" selected', false);

        $this->post(route('penulis.artikel.store'), $articleInput)
            ->assertSessionHasNoErrors()->assertRedirect(route('penulis.articles.index'));
        $article = Article::sole();
        $this->assertSame($community->id, $article->community->id);
        $this->assertSame('<p>Catatan pertemuan.</p>', $article->content);

        unset($articleInput['community_id']);
        $this->put(route('penulis.articles.update', $article), $articleInput)
            ->assertSessionHasNoErrors()->assertRedirect(route('penulis.articles.index'));
        $this->assertSame($community->id, $article->fresh()->community_id);

        $this->get(route('komunitas.show', $community->slug))
            ->assertOk()->assertDontSee($article->title);
        $this->actingAs($editor)->patch(route('editor.articles.publish', $article))
            ->assertSessionHasNoErrors();
        $this->get(route('komunitas.show', $community->slug))
            ->assertOk()->assertSee($article->title);
        $this->get(route('articles.show', $article->slug))
            ->assertOk()->assertSee('<p>Catatan pertemuan.</p>', false);
    }
}
