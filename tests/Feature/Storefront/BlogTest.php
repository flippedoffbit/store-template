<?php

use App\Enums\PublishStatus;
use App\Models\Category;
use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makePost(array $attributes = []): Post
{
    return Post::create([
        'title' => 'Monsoon care guide',
        'slug' => 'monsoon-care-guide',
        'excerpt' => 'Keep your gear dry.',
        'content' => '<p>Rain happens. <strong>Be ready.</strong></p>',
        'status' => PublishStatus::Published,
        'published_at' => now()->subDay(),
        ...$attributes,
    ]);
}

test('the blog index lists published posts and hides drafts and scheduled posts', function () {
    makePost();
    makePost(['title' => 'Draft post', 'slug' => 'draft-post', 'status' => PublishStatus::Draft]);
    makePost(['title' => 'Scheduled post', 'slug' => 'scheduled-post', 'published_at' => now()->addWeek()]);

    $response = $this->get('/blog')->assertOk();
    $response->assertSee('Monsoon care guide');
    $response->assertDontSee('Draft post');
    $response->assertDontSee('Scheduled post');
});

test('the blog index filters by category', function () {
    $guides = Category::create(['name' => 'Guides', 'slug' => 'guides']);
    makePost()->categories()->attach($guides);
    makePost(['title' => 'Unrelated news', 'slug' => 'unrelated-news']);

    $response = $this->get('/blog?category=guides')->assertOk();
    $response->assertSee('Monsoon care guide');
    $response->assertDontSee('Unrelated news');
});

test('a published post renders its content, and drafts 404', function () {
    makePost();

    $response = $this->get('/blog/monsoon-care-guide')->assertOk();
    $response->assertSee('Monsoon care guide');
    $response->assertSee('Be ready.');

    makePost(['title' => 'Secret', 'slug' => 'secret', 'status' => PublishStatus::Draft]);
    $this->get('/blog/secret')->assertNotFound();
});

test('related posts share a category', function () {
    $guides = Category::create(['name' => 'Guides', 'slug' => 'guides']);
    makePost()->categories()->attach($guides);
    makePost(['title' => 'Second guide', 'slug' => 'second-guide'])->categories()->attach($guides);

    $response = $this->get('/blog/monsoon-care-guide')->assertOk();
    $response->assertSee('Keep reading');
    $response->assertSee('Second guide');
});

test('published posts appear in the sitemap', function () {
    makePost();

    $response = $this->get('/sitemap.xml')->assertOk();
    $response->assertSee(route('blog.show', 'monsoon-care-guide'), escape: false);
    $response->assertSee(route('blog.index'), escape: false);
});
