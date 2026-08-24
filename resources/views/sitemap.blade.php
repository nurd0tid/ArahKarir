{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ([route('home'), route('public.about'), route('public.consumer-service'), route('public.terms'), route('public.privacy'), route('blog.index')] as $url)
    <url><loc>{{ $url }}</loc></url>
@endforeach
@foreach ($posts as $post)
    <url><loc>{{ route('blog.show', $post->slug) }}</loc><lastmod>{{ $post->updated_at?->toAtomString() }}</lastmod></url>
@endforeach
</urlset>
