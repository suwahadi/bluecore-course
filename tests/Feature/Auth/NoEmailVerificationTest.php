<?php

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseSegment;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\User;
use App\Notifications\AdminOrderPaidNotification;
use App\Services\Orders\OrderService;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

it('lets an unverified user reach checkout, learning, materials and my courses', function () {
    Storage::fake('local');
    $user = User::factory()->unverified()->create();
    $course = Course::factory()->published()->create(['slug' => 'lele-galon']);
    $owned = Course::factory()->published()->create(['slug' => 'nila-galon']);
    $segment = CourseSegment::factory()->for($owned)->create(['sort_order' => 1]);
    $material = CourseMaterial::factory()->for($owned)->create();
    Storage::disk('local')->put($material->file_path, '%PDF-1.4');
    Enrollment::factory()->for($user)->for($owned)->create();

    $this->actingAs($user)->get('/my-courses')->assertOk();
    $this->actingAs($user)->get('/courses/lele-galon/checkout')->assertOk();
    $this->actingAs($user)->get('/learn/nila-galon/'.$segment->id)->assertOk();
    $this->actingAs($user)->get('/courses/nila-galon/materials/'.$material->id)->assertOk();
});

it('lets an unverified admin open the admin panel', function () {
    $this->actingAs(User::factory()->admin()->unverified()->create())->get('/admin')->assertOk();
});

it('has no email verification routes', function () {
    expect(Route::has('verification.notice'))->toBeFalse()
        ->and(Route::has('verification.verify'))->toBeFalse()
        ->and(Route::has('verification.send'))->toBeFalse();
});

it('sends no email after registering', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Sari Lestari', 'phone' => '08123456789', 'email' => 'sari@contoh.id',
        'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
    ])->assertRedirect('/');

    Notification::assertNothingSent();
});

it('sends the paid order email to unverified admins too', function () {
    Notification::fake();
    $admin = User::factory()->admin()->unverified()->create();
    $order = Order::factory()->for(User::factory()->create())->for(Course::factory()->published()->create())->create();

    app(OrderService::class)->markPaid($order, 'SP', 'DS1');

    Notification::assertSentTo($admin, AdminOrderPaidNotification::class);
});
