<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('media');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_admin_can_create_update_view_and_delete_blog_posts(): void
    {
        $admin = auth()->user();

        $this->get(route('admin.blogs.index'))
            ->assertOk()
            ->assertSee('Blog posts')
            ->assertSee('data-admin-nav-toggle', false);
        $this->get(route('admin.blogs.create'))
            ->assertOk()
            ->assertSee('Article content (Markdown)')
            ->assertSee('Upload blog banner')
            ->assertSee('Category link (HTTPS)');

        $this->post(route('admin.blogs.store'), [
            'title' => 'Making a strong application',
            'excerpt' => 'Simple ways to improve your application.',
            'body_markdown' => "## Start with the role\n\nExplain your relevant experience.",
            'status' => 'published',
            'banner_file' => UploadedFile::fake()->image('application-banner.png'),
            'category_name' => 'HR Insider',
            'category_url' => 'https://merojob.com/blog/category/hr-insider',
        ])->assertRedirect(route('admin.blogs.index'))
            ->assertSessionHasNoErrors();

        $blogPost = BlogPost::where('slug', 'making-a-strong-application')->firstOrFail();
        $this->assertSame('published', $blogPost->status);
        $this->assertNotNull($blogPost->published_at);
        $this->assertSame('application-banner.png', $blogPost->bannerMedia()?->name);
        $popularPost = BlogPost::create([
            'title' => 'Most-read career tips',
            'slug' => 'most-read-career-tips',
            'body_markdown' => 'Popular article.',
            'status' => 'published',
            'published_at' => now()->subDay(),
            'view_count' => 1878,
        ]);
        $this->get(route('admin.blogs.show', $blogPost))
            ->assertOk()
            ->assertSee($blogPost->title)
            ->assertSee('src="'.route('admin.blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()->id]).'"', false)
            ->assertSee('<h2>Start with the role</h2>', false);
        $this->get(route('admin.blogs.edit', $blogPost))
            ->assertOk()
            ->assertSee(route('admin.blogs.banner', $blogPost));
        $this->get(route('admin.blogs.banner', $blogPost))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        auth()->logout();
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('From the blog')
            ->assertSee($blogPost->title)
            ->assertSee(route('blogs.index'));
        $this->get(route('blogs.index'))
            ->assertOk()
            ->assertSee($blogPost->title);
        $this->get(route('blogs.show', $blogPost))
            ->assertOk()
            ->assertSee('<h2>Start with the role</h2>', false)
            ->assertSee($blogPost->excerpt)
            ->assertSee('Category:')
            ->assertSee('HR Insider')
            ->assertSee('Date:')
            ->assertSee('Total Views: 1')
            ->assertSee('aria-label="Share on Facebook"', false)
            ->assertSee('aria-label="Share on Twitter"', false)
            ->assertSee('aria-label="Share on Instagram"', false)
            ->assertSee('aria-label="Copy link"', false)
            ->assertSee('Popular posts')
            ->assertSee('Recent posts')
            ->assertSee($popularPost->title)
            ->assertSee('1,878 views');
        $this->assertDatabaseHas('blog_posts', ['id' => $blogPost->id, 'view_count' => 1]);
        $this->get(route('blogs.banner', $blogPost))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $this->get(route('sitemap'))
            ->assertOk()
            ->assertSee(route('blogs.show', $blogPost));

        $this->actingAs($admin);
        $this->put(route('admin.blogs.update', $blogPost), [
            'title' => 'Preparing for an interview',
            'excerpt' => 'Plan before interview day.',
            'body_markdown' => '## Research the role',
            'status' => 'draft',
            'published_at' => '',
            'remove_banner' => 1,
            'category_name' => 'HR Insider',
            'category_url' => 'https://merojob.com/blog/category/hr-insider',
        ])->assertRedirect(route('admin.blogs.index'))
            ->assertSessionHasNoErrors();

        $blogPost->refresh();
        $this->assertSame('preparing-for-an-interview', $blogPost->slug);
        $this->assertSame('draft', $blogPost->status);
        $this->assertNull($blogPost->bannerMedia());
        $this->get(route('blogs.show', $blogPost))->assertNotFound();

        $this->delete(route('admin.blogs.destroy', $blogPost))
            ->assertRedirect(route('admin.blogs.index'));
        $this->assertDatabaseMissing('blog_posts', ['id' => $blogPost->id]);
    }

    public function test_draft_and_scheduled_blog_posts_are_not_public(): void
    {
        $draft = BlogPost::create([
            'title' => 'Private draft',
            'slug' => 'private-draft',
            'body_markdown' => 'Not published.',
            'status' => 'draft',
        ]);
        $scheduled = BlogPost::create([
            'title' => 'Future article',
            'slug' => 'future-article',
            'body_markdown' => 'Not published yet.',
            'status' => 'published',
            'published_at' => now()->addDay(),
        ]);

        auth()->logout();
        $this->get(route('blogs.index'))
            ->assertOk()
            ->assertDontSee($draft->title)
            ->assertDontSee($scheduled->title);
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee($draft->title)
            ->assertDontSee($scheduled->title);
        $this->get(route('blogs.show', $draft))->assertNotFound();
        $this->get(route('blogs.show', $scheduled))->assertNotFound();
    }
}
