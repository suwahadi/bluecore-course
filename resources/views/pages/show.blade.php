<x-layouts.app :title="$page->title" :seo-title="$page->seo_title" :description="$page->meta_description" :image="$page->ogImageUrl()" :keywords="$page->meta_keywords" :noindex="! $page->is_published || $page->noindex">
    <section class="section">
        <div class="wrap prose page-layout">
            @unless ($page->is_published)
                <p class="note note--warn course-note">Halaman ini masih draf. Hanya admin yang bisa melihatnya.</p>
            @endunless
            <h1>{{ $page->title }}</h1>
            @if ($faqItems)
                @if ($faqIntro)
                    <div class="faq__intro">{!! $faqIntro !!}</div>
                @endif
                <x-faq-list :items="$faqItems" />
            @else
                <article class="panel panel--prose">
                    @if ($html)
                        {!! $html !!}
                    @else
                        <p class="muted">Konten belum diisi.</p>
                    @endif
                </article>
            @endif
        </div>
    </section>
</x-layouts.app>
