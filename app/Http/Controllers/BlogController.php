<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Services\MediaLibraryStorage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('blogs.index', [
            'blogPosts' => BlogPost::published()
                ->with('media')
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->paginate(9),
        ]);
    }

    public function show(BlogPost $blog): View
    {
        abort_unless($blog->isPubliclyVisible(), 404);
        $blog->increment('view_count');
        $blog->refresh();
        $blog->load('media');

        $metaDescription = $blog->excerpt ?: Str::limit(trim(strip_tags(Str::markdown(
            $blog->body_markdown,
            ['html_input' => 'strip', 'allow_unsafe_links' => false],
        ))), 300);

        return view('blogs.show', [
            'blogPost' => $blog,
            'metaDescription' => $metaDescription,
            'popularBlogPosts' => BlogPost::published()
                ->where('id', '!=', $blog->id)
                ->orderByDesc('view_count')
                ->orderByDesc('published_at')
                ->limit(5)
                ->get(),
            'recentBlogPosts' => BlogPost::published()
                ->where('id', '!=', $blog->id)
                ->orderByDesc('published_at')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
        ]);
    }

    public function banner(BlogPost $blog, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        abort_unless($blog->isPubliclyVisible(), 404);
        $banner = $blog->bannerMedia();
        abort_unless($banner, 404);

        return $mediaStorage->preview($banner, true);
    }
}
