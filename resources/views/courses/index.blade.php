@php
    $staticSeo = \App\Support\StaticSeo::for('courses');
@endphp
<x-layouts.app title="Kursus" :seo-title="$staticSeo['seoTitle']" :description="$staticSeo['description']" :image="$staticSeo['image']" :keywords="$staticSeo['keywords']">
    <section class="section">
        <div class="wrap">
            <livewire:course-catalog />
        </div>
    </section>
</x-layouts.app>
