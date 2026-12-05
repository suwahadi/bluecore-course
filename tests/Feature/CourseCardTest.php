<?php

use App\Models\Category;
use App\Models\Course;
use App\Models\CourseSegment;
use App\Services\Courses\CourseQuery;

function cardCourse(): Course
{
    $course = Course::factory()->published()->for(Category::factory()->create(['name' => 'Lele']))->create([
        'title' => 'Lele Galon', 'price' => 125000, 'compare_at_price' => 175000,
    ]);
    CourseSegment::factory()->for($course)->create(['duration_seconds' => 1500]);
    CourseSegment::factory()->for($course)->create(['duration_seconds' => 2400]);

    return app(CourseQuery::class)->cards()->firstOrFail();
}

it('shows category, title, counts, price and discount to visitors', function () {
    $course = cardCourse();

    $html = (string) $this->blade('<x-course-card :course="$course" :owned="false" />', ['course' => $course]);

    expect($html)->toContain('href="'.route('courses.show', $course).'"')
        ->toContain('Lele')
        ->toContain('Lele Galon')
        ->toContain('2 video')
        ->toContain('1 jam 5 menit')
        ->toContain('Rp 125.000')
        ->toContain('Rp 175.000')
        ->toContain('−29%')
        ->not->toContain('Dimiliki');
});

it('shows Dimiliki instead of the price to owners', function () {
    $course = cardCourse();

    $html = (string) $this->blade('<x-course-card :course="$course" :owned="true" />', ['course' => $course]);

    expect($html)->toContain('Dimiliki')->not->toContain('−29%')->not->toContain('Rp 125.000');
});

it('renders the price block with a savings badge', function () {
    $course = new Course(['price' => 125000, 'compare_at_price' => 175000]);

    expect((string) $this->blade('<x-price :course="$course" />', ['course' => $course]))->toContain('Hemat 29%')
        ->and((string) $this->blade('<x-price :course="$course" :badge="false" />', ['course' => $course]))->not->toContain('Hemat');
});

it('lists course facts and hides participants when there are none', function () {
    $course = cardCourse();
    $course->setAttribute('materials_count', 2)->setAttribute('enrollments_count', 0);

    $html = (string) $this->blade('<x-course-meta :course="$course" :participants="true" />', ['course' => $course]);
    expect($html)->toContain('2 video')->toContain('2 materi PDF')->toContain('Akses selamanya')->not->toContain('Sudah diikuti');

    $course->setAttribute('enrollments_count', 120);
    expect((string) $this->blade('<x-course-meta :course="$course" :participants="true" />', ['course' => $course]))->toContain('Sudah diikuti 120 orang');
});

it('puts the category on top, the brief labels under the title and invites a look inside', function () {
    $course = Course::factory()->published()->for(Category::factory()->create(['name' => 'Budidaya Ikan Dalam Galon']))->create([
        'level' => 'Pemula', 'badge' => 'Terlaris', 'rating' => 4.8, 'fish_type' => 'Ikan Lele',
        'short_description' => 'Dari galon bekas sampai panen pertama, cukup di teras rumah.',
    ]);
    CourseSegment::factory()->for($course)->create(['duration_seconds' => 900]);
    App\Models\CourseMaterial::factory()->for($course)->create(['title' => 'Handbook Bluecore']);
    $card = app(CourseQuery::class)->cards()->firstOrFail();

    $html = (string) $this->blade('<x-course-card :course="$course" />', ['course' => $card]);

    expect($html)->toContain('<span class="course-card__cat">Budidaya Ikan Dalam Galon</span>')
        ->toMatch('#<span class="course-card__labels">\s*<span class="badge badge--hot">Terlaris</span>\s*<span class="course-card__rating"><svg.*?</svg>\s*<span class="sr-only">Rating</span> 4,8</span>\s*<span>Ikan Lele</span>\s*</span>#s')
        ->toContain('<span class="course-card__desc">Dari galon bekas sampai panen pertama, cukup di teras rumah.</span>')
        ->toContain('Handbook Bluecore')
        ->not->toContain('1 materi PDF')
        ->toContain('Akses selamanya')
        ->toContain('<span class="btn btn--primary btn--block course-card__buy">BELI KURSUS</span>')->not->toContain('Lihat isi kursus');
});

it('prefers the card text over the short description', function () {
    $course = cardCourse();
    $course->short_description = 'Dari galon bekas sampai panen pertama, cukup di teras rumah.';
    $course->card_text = 'Mulai ternak lele di rumah dari galon bekas sampai panen pertama, cukup di teras rumah!';

    $html = (string) $this->blade('<x-course-card :course="$course" />', ['course' => $course]);

    expect($html)->toContain('<span class="course-card__desc">Mulai ternak lele di rumah dari galon bekas sampai panen pertama, cukup di teras rumah!</span>')
        ->not->toContain('Dari galon bekas sampai panen pertama, cukup di teras rumah.');
});

it('falls back to the short description without a card text', function () {
    $course = Course::factory()->published()->create(['short_description' => 'Mulai dari satu galon.', 'card_text' => null]);
    $card = app(CourseQuery::class)->cards()->firstOrFail();

    expect((string) $this->blade('<x-course-card :course="$course" />', ['course' => $card]))
        ->toContain('<span class="course-card__desc">Mulai dari satu galon.</span>');
});

it('leaves out the label row when a course has no brief labels', function () {
    $course = cardCourse();

    expect((string) $this->blade('<x-course-card :course="$course" />', ['course' => $course]))->not->toContain('course-card__labels');
});

it('shows only the category without a level and no invite for owners', function () {
    $course = cardCourse();
    $course->short_description = null;

    $html = (string) $this->blade('<x-course-card :course="$course" :owned="true" />', ['course' => $course]);

    expect($html)->toContain('<span class="course-card__cat">Lele</span>')
        ->not->toContain('course-card__desc')
        ->not->toContain('course-card__buy');
});

it('names the only PDF and counts several', function () {
    $course = cardCourse();
    $course->setAttribute('materials_count', 1)->setRelation('materials', collect([new App\Models\CourseMaterial(['title' => 'Handbook Bluecore'])]));
    expect((string) $this->blade('<x-course-meta :course="$course" />', ['course' => $course]))->toContain('Handbook Bluecore')->not->toContain('materi PDF');

    $course->setAttribute('materials_count', 2);
    expect((string) $this->blade('<x-course-meta :course="$course" />', ['course' => $course]))->toContain('2 materi PDF')->not->toContain('Handbook Bluecore');
});
