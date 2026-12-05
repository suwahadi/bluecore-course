@php
    use App\Support\Settings;
    $heroEyebrow = Settings::get('hero_eyebrow');
    $staticSeo = \App\Support\StaticSeo::for('home');
    $heroSubtitle = Settings::get('hero_subtitle');
    $ctaTitle = Settings::get('cta_title');
    $ctaText = Settings::get('cta_text');
    $pitchHtml = \App\Support\Markdown::html(Settings::get('home_courses_text'));
@endphp
<x-layouts.app :seo-title="$staticSeo['seoTitle']" :description="$staticSeo['description']" :image="$staticSeo['image']" :keywords="$staticSeo['keywords']">
    <section class="section section--hero">
        <div class="wrap hero">
            <div class="hero__copy">
                @if (filled($heroEyebrow))
                    <p class="hero__eyebrow">{{ $heroEyebrow }}</p>
                @endif
                <h1>{{ Settings::get('hero_title') ?: Settings::get('site_name') }}</h1>
                @if (filled($heroSubtitle))
                    <p class="hero__subtitle">{{ $heroSubtitle }}</p>
                @endif
                @if ($freeVideoUrl && $buyUrl)
                    <div class="btn-pair hero__cta">
                        <a class="btn btn--primary" href="{{ $freeVideoUrl }}">NONTON GRATIS</a>
                        <a class="btn btn--soft" href="{{ $buyUrl }}">BELI KURSUS SEKARANG</a>
                    </div>
                @else
                    <div class="hero__cta">
                        <a class="btn btn--primary" href="{{ $freeVideoUrl ?? $courseUrl }}">{{ $freeVideoUrl ? 'NONTON GRATIS' : 'Lihat kursus' }}</a>
                    </div>
                @endif
                @if ($featured)
                    <x-course-meta :course="$featured" class="hero__facts" />
                @endif
            </div>
            @if ($freeVideo)
                <a class="hero-video" href="{{ $freeVideoUrl }}" aria-label="Tonton video gratis: {{ $freeVideo->title }}">
                    <span class="hero-video__screen">
                        <img src="https://i.ytimg.com/vi/{{ $freeVideo->videoId() }}/hqdefault.jpg" alt="" width="480" height="360">
                        <span class="hero-video__play"><x-icon name="play" :size="30" :solid="true" /></span>
                    </span>
                    <span class="hero-video__body">
                        <span class="hero-video__label">Video gratis</span>
                        <strong class="hero-video__title">{{ $freeVideo->title }}</strong>
                        <span class="hero-video__note">Daftar gratis pakai email. Bisa ditonton ulang kapan saja.</span>
                    </span>
                </a>
            @elseif ($featured)
                <x-hero-player :course="$featured" />
            @endif
        </div>
    </section>

    <section class="section">
        <div class="wrap">
            <div class="page-head">
                <h2>Kursus terbaru</h2>
                <a href="{{ url('/courses') }}">Semua kursus</a>
            </div>
            @if ($latest->isEmpty())
                <x-empty-state message="Belum ada kursus yang terbit. Kursus baru muncul di sini begitu admin menerbitkannya." />
            @else
                <div class="course-grid course-grid--four">
                    @foreach ($latest as $course)
                        <x-course-card :course="$course" :owned="isset($owned[$course->id])" :progress="$owned[$course->id] ?? null" />
                    @endforeach
                </div>
                @if ($pitchHtml && $featured)
                    <div class="upsell home-pitch">
                        <div class="upsell__copy">
                            <div class="prose">{!! $pitchHtml !!}</div>
                        </div>
                        <div class="panel upsell__cta">
                            <a class="btn btn--primary btn--block" href="{{ $buyUrl }}">BELI KURSUS SEKARANG</a>
                            <p class="upsell__price">{{ \App\Support\Format::rupiah($featured->price) }} • Bayar sekali, akses selamanya</p>
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </section>

    <x-testimonials :items="$testimonials" />

    @if ($faqItems)
        <section class="section" id="faq">
            <div class="wrap faq">
                <h2>{{ $faq->title }}</h2>
                <x-faq-list :items="$faqItems" />
            </div>
        </section>
    @endif

    @if (filled($ctaTitle))
        <section class="section cta-band">
            <div class="wrap cta-band__inner">
                <h2>{{ $ctaTitle }}</h2>
                @if (filled($ctaText))
                    <p>{{ $ctaText }}</p>
                @endif
                @if (! auth()->check() && $freeVideoUrl)
                    <a class="btn btn--primary" href="{{ $freeVideoUrl }}">TONTON VIDEO GRATIS</a>
                @elseif ($buyUrl)
                    <a class="btn btn--primary" href="{{ $buyUrl }}">BELI KURSUS SEKARANG</a>
                @else
                    <a class="btn btn--primary" href="{{ $courseUrl }}">Lihat kursus</a>
                @endif
                @guest
                    <p class="cta-band__note">Daftar gratis • Bayar sekali, akses selamanya</p>
                @endguest
            </div>
        </section>
    @endif
</x-layouts.app>
