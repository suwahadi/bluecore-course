<section class="section">
    <div class="wrap free-video">
        @unless ($page->is_published)
            <p class="note note--warn course-note">Halaman ini masih draf. Hanya admin yang bisa melihatnya.</p>
        @endunless
        @if ($videoId)
            <div class="player player--embed">
                <div data-player data-video-id="{{ $videoId }}"></div>
            </div>
        @else
            <div class="player" role="img" aria-label="Pratinjau video">
                <span class="player__play"><x-icon name="play" :size="26" :solid="true" /></span>
            </div>
        @endif
        <div class="free-video__copy">
            <h1>{{ $page->title }}</h1>
            @if ($html || $upsellCourse)
                <div @class(['panel panel--prose free-video__panel', 'free-video__panel--buy' => $upsellCourse])>
                    <div class="free-video__text">
                        @if ($html)
                            <article class="prose">{!! $html !!}</article>
                        @endif
                        @if ($upsellCourse)
                            <div class="free-video__pitch prose">
                                @if ($upsellHtml)
                                    {!! $upsellHtml !!}
                                @else
                                    <h2>{{ $upsellCourse->title }}</h2>
                                    @if (filled($upsellCourse->short_description))
                                        <p>{{ $upsellCourse->short_description }}</p>
                                    @endif
                                @endif
                            </div>
                        @endif
                    </div>
                    @if ($upsellCourse)
                        <div class="upsell__cta">
                            @if ($upsellCourse->thumbnail_path)
                                <img class="thumb thumb--rounded" src="{{ Storage::disk('public')->url($upsellCourse->thumbnail_path) }}" alt="Thumbnail {{ $upsellCourse->title }}" width="1200" height="675" loading="lazy">
                            @else
                                <x-thumbnail-placeholder :title="$upsellCourse->title" class="thumb--rounded" />
                            @endif
                            @if ($ownsUpsell)
                                <a class="btn btn--primary btn--block" href="{{ route('learn.index', $upsellCourse) }}">Lanjutkan belajar</a>
                            @else
                                @php($upsellCheckout = '/courses/'.$upsellCourse->slug.'/checkout')
                                <a class="btn btn--primary btn--block" href="{{ auth()->check() ? url($upsellCheckout) : url('/register?next='.urlencode($upsellCheckout)) }}">BELI KURSUS SEKARANG</a>
                                <a class="upsell__link" href="{{ route('courses.show', $upsellCourse) }}#daftar-video">Lihat isi {{ $upsellCourse->segments_count }} bab</a>
                                <p class="upsell__price">{{ \App\Support\Format::rupiah($upsellCourse->price) }} • Bayar sekali, akses selamanya</p>
                                @if (filled($upsellCourse->buy_box_note))
                                    <p class="buybox__urgency">{{ $upsellCourse->buy_box_note }}</p>
                                @endif
                            @endif
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</section>
