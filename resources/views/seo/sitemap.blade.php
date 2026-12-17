{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
{{-- The live server has PHP short tags on, so a literal "<" + "?" here would be read as PHP. --}}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach($urls as [$loc, $freq, $priority])
    <url>
        <loc>{{ $loc }}</loc>
        <changefreq>{{ $freq }}</changefreq>
        <priority>{{ $priority }}</priority>
    </url>
@endforeach
</urlset>
