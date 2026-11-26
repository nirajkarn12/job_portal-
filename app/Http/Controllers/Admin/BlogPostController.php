<?php

namespace App\Http\Controllers\Admin;

use App\Grids\BlogPostGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogPostRequest;
use App\Models\BlogPost;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BlogPostController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            BlogPost::query(),
            ['title', 'slug', 'excerpt'],
            [
                'status' => [
                    'label' => 'Status',
                    'options' => array_combine(BlogPost::STATUSES, array_map(
                        static fn (string $status): string => Str::headline($status),
                        BlogPost::STATUSES,
                    )),
                ],
            ],
            ['title' => 'Title', 'status' => 'Status', 'published_at' => 'Publish date', 'updated_at' => 'Updated'],
            'updated_at',
        );

        return view('admin.blog-posts.index', [
            ...$tableData,
            'headers' => BlogPostGrid::headers(),
            'routeName' => 'admin.blogs',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.blog-posts.form', [
            'blogPost' => new BlogPost([
                'category_name' => 'HR Insider',
                'category_url' => 'https://merojob.com/blog/category/hr-insider',
            ]),
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function store(BlogPostRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['banner_file', 'banner_media_id', 'remove_banner']);
        $blogPost = BlogPost::create($this->publicationData($data));
        $this->saveBanner($request, $blogPost, $media);

        return redirect()->route('admin.blogs.index')->with('status', 'Blog post created.');
    }

    public function show(BlogPost $blog): View
    {
        return view('admin.blog-posts.show', ['blogPost' => $blog]);
    }

    public function edit(BlogPost $blog, MediaLibraryStorage $media): View
    {
        return view('admin.blog-posts.form', [
            'blogPost' => $blog,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function update(BlogPostRequest $request, BlogPost $blog, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['banner_file', 'banner_media_id', 'remove_banner']);
        $blog->update($this->publicationData($data));
        $this->saveBanner($request, $blog, $media);

        return redirect()->route('admin.blogs.index')->with('status', 'Blog post updated.');
    }

    public function destroy(BlogPost $blog): RedirectResponse
    {
        $blog->delete();

        return redirect()->route('admin.blogs.index')->with('status', 'Blog post deleted.');
    }

    public function banner(BlogPost $blog, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $banner = $blog->bannerMedia();
        abort_unless($banner, 404);

        return $mediaStorage->preview($banner);
    }

    private function publicationData(array $data): array
    {
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        return $data;
    }

    private function saveBanner(BlogPostRequest $request, BlogPost $blogPost, MediaLibraryStorage $media): void
    {
        if ($file = $request->file('banner_file')) {
            $media->store($blogPost, $file, 'blog_banner', 'public');
            $blogPost->forceFill(['banner_url' => null])->save();
        } elseif ($request->filled('banner_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('banner_media_id')), $blogPost, 'blog_banner');
            $blogPost->forceFill(['banner_url' => null])->save();
        } elseif ($request->boolean('remove_banner')) {
            $media->clear($blogPost, 'blog_banner');
            $blogPost->forceFill(['banner_url' => null])->save();
        } elseif ($request->filled('banner_url')) {
            $media->clear($blogPost, 'blog_banner');
        }
    }
}
