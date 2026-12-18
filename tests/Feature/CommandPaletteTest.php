<?php

namespace Noquierouser\Compa\Tests\Feature;

use Livewire\Livewire;
use Noquierouser\Compa\Livewire\CommandPalette;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\AuthorResource;
use Noquierouser\Compa\Tests\Fixtures\Filament\Resources\PostResource;
use Noquierouser\Compa\Tests\Fixtures\Models\Author;
use Noquierouser\Compa\Tests\Fixtures\Models\Post;
use Noquierouser\Compa\Tests\TestCase;

class CommandPaletteTest extends TestCase
{
    public function test_is_shown_only_to_signed_in_users(): void
    {
        $this->get('/admin/login')->assertOk()->assertDontSee('compaPalette');
        Livewire::test(CommandPalette::class)->assertForbidden();

        $this->actingAsUser();
        Livewire::test(CommandPalette::class)->assertOk()->assertSee('compaPalette');
        $this->get('/admin/authors')->assertOk()->assertSee('x-data="compaPalette"', false);
    }

    public function test_offers_the_actions_and_pages_of_the_user_before_typing(): void
    {
        $this->actingAsUser();

        $this->assertSame([
            'Actions' => ['Create post', 'Create author'],
            'Go to' => ['Authors', 'Posts'],
        ], $this->results(''));
    }

    public function test_finds_authors_and_their_posts_by_name_or_code(): void
    {
        $this->actingAsUser();
        $author = Author::factory()->create(['name' => 'Zoë Núñez', 'code' => 'AB-1234']);
        Post::factory()->for($author)->create(['number' => 4321, 'published_at' => '2026-01-01']);
        Post::factory()->for($author)->create(['number' => 4322, 'published_at' => '2026-02-01']);
        Post::factory()->for(Author::factory()->state(['name' => 'Other', 'code' => 'ZZ-99']))->create(['number' => 99, 'published_at' => '2026-01-01']);

        $expected = [
            'Authors' => ['Zoë Núñez'],
            'Posts' => ['Post 4322 · Zoë Núñez', 'Post 4321 · Zoë Núñez'],
        ];

        $this->assertSame($expected, $this->results('NUNEZ zoe'));
        $this->assertSame($expected, $this->results('AB-1234'));
        $this->assertSame(['Posts' => ['Post 4321 · Zoë Núñez']], $this->results('4321'));
    }

    public function test_prefix_looks_only_for_actions_and_pages(): void
    {
        $this->actingAsUser();
        Author::factory()->create(['name' => 'Posterity']);

        $this->assertSame(
            ['Actions' => ['Create post'], 'Go to' => ['Posts']],
            $this->results('> post'),
        );
    }

    public function test_records_respect_each_resource_global_search_permission(): void
    {
        $this->actingAsUser();
        Post::factory()->for(Author::factory()->state(['name' => 'Agatha']))->create();

        PostResource::$searchable = false;
        $this->assertSame(['Authors' => ['Agatha']], $this->results('agatha'));

        AuthorResource::$searchable = false;
        $this->assertSame([], $this->results('agatha'));
    }

    public function test_deleted_records_are_not_found(): void
    {
        $this->actingAsUser();
        Author::factory()->create(['name' => 'Agatha'])->delete();

        $this->assertSame([], $this->results('agatha'));
    }

    public function test_register_action_opens_the_form(): void
    {
        $this->actingAsUser();

        $this->assertStringContainsString('action=create', $this->paletteGroups()['Actions'][1]->url);
    }

    public function test_punctuation_alone_does_not_match_every_record(): void
    {
        $this->actingAsUser();
        Post::factory()->for(Author::factory())->create();

        $this->assertSame([], $this->results('...'));
    }

    public function test_exact_number_comes_before_codes_that_start_with_it(): void
    {
        $this->actingAsUser();
        $ann = Author::factory()->create(['name' => 'Ann', 'code' => '15-ANN']);
        foreach (range(1, 8) as $number) {
            Post::factory()->for($ann)->create(['number' => $number, 'published_at' => '2026-03-01']);
        }
        Post::factory()
            ->for(Author::factory()->state(['name' => 'Eve Stone', 'code' => '22-EVE']))
            ->create(['number' => 15, 'published_at' => '2026-01-01']);

        $this->assertSame('Post 15 · Eve Stone', $this->results('15')['Posts'][0]);
    }
}
