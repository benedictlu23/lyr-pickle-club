<?php

declare(strict_types=1);

use App\Models\CarouselSlide;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;

beforeEach(function () {
    Storage::fake('public');
    $this->admin = User::factory()->create([
        'role' => 'admin',
    ]);
    $this->actingAs($this->admin);
});

test('admin can access hero carousel management view', function () {
    Volt::test('admin.carousel.index')
        ->assertStatus(200)
        ->assertSee('Hero Carousel Management');
});

test('admin can upload a new carousel slide', function () {
    $file = UploadedFile::fake()->image('banner_hero.jpg', 2048, 682);

    Volt::test('admin.carousel.index')
        ->set('title', 'Grand Opening Pickleball Arena')
        ->set('description', 'Experience four state-of-the-art acrylic courts.')
        ->set('sortOrder', 2)
        ->set('isActive', true)
        ->set('image', $file)
        ->call('save')
        ->assertHasNoErrors();

    $slide = CarouselSlide::where('title', 'Grand Opening Pickleball Arena')->first();
    expect($slide)->not->toBeNull();
    expect($slide->sort_order)->toBe(2);
    expect($slide->is_active)->toBeTrue();
    expect(Storage::disk('public')->exists($slide->image_path))->toBeTrue();
});

test('image upload validation requires valid image format and max 4MB', function () {
    $txtFile = UploadedFile::fake()->create('document.txt', 500);

    Volt::test('admin.carousel.index')
        ->set('title', 'Invalid Slide')
        ->set('sortOrder', 1)
        ->set('isActive', true)
        ->set('image', $txtFile)
        ->call('save')
        ->assertHasErrors(['image']);
});

test('admin can edit an existing carousel slide', function () {
    $slide = CarouselSlide::create([
        'title'       => 'Old Title',
        'description' => 'Old Description',
        'image_path'  => 'carousel/initial.png',
        'sort_order'  => 1,
        'is_active'   => true,
    ]);

    Volt::test('admin.carousel.index')
        ->call('openEditModal', $slide->id)
        ->set('title', 'Updated Hero Title')
        ->set('description', 'Updated Description Content')
        ->set('sortOrder', 5)
        ->call('save')
        ->assertHasNoErrors();

    $slide->refresh();
    expect($slide->title)->toBe('Updated Hero Title');
    expect($slide->description)->toBe('Updated Description Content');
    expect($slide->sort_order)->toBe(5);
});

test('admin can toggle active status of a slide', function () {
    $slide = CarouselSlide::create([
        'title'       => 'Toggle Test Slide',
        'image_path'  => 'carousel/toggle.png',
        'sort_order'  => 1,
        'is_active'   => true,
    ]);

    Volt::test('admin.carousel.index')
        ->call('toggleActive', $slide->id);

    expect($slide->fresh()->is_active)->toBeFalse();

    Volt::test('admin.carousel.index')
        ->call('toggleActive', $slide->id);

    expect($slide->fresh()->is_active)->toBeTrue();
});

test('admin can reorder slides with moveUp and moveDown', function () {
    $slide1 = CarouselSlide::create([
        'title'       => 'Slide 1',
        'image_path'  => 'carousel/1.png',
        'sort_order'  => 1,
        'is_active'   => true,
    ]);

    $slide2 = CarouselSlide::create([
        'title'       => 'Slide 2',
        'image_path'  => 'carousel/2.png',
        'sort_order'  => 2,
        'is_active'   => true,
    ]);

    Volt::test('admin.carousel.index')
        ->call('moveUp', $slide2->id);

    expect($slide1->fresh()->sort_order)->toBe(2);
    expect($slide2->fresh()->sort_order)->toBe(1);

    Volt::test('admin.carousel.index')
        ->call('moveDown', $slide2->id);

    expect($slide1->fresh()->sort_order)->toBe(1);
    expect($slide2->fresh()->sort_order)->toBe(2);
});

test('admin can delete a carousel slide and its stored file', function () {
    $file = UploadedFile::fake()->image('delete_me.png');
    $path = $file->store('carousel', 'public');

    $slide = CarouselSlide::create([
        'title'       => 'To Be Deleted',
        'image_path'  => $path,
        'sort_order'  => 10,
        'is_active'   => true,
    ]);

    expect(Storage::disk('public')->exists($path))->toBeTrue();

    Volt::test('admin.carousel.index')
        ->call('deleteSlide', $slide->id);

    expect(CarouselSlide::find($slide->id))->toBeNull();
    expect(Storage::disk('public')->exists($path))->toBeFalse();
});

test('public booking grid renders carousel with active slides', function () {
    CarouselSlide::create([
        'title'       => 'Exclusive Evening Pickleball',
        'description' => 'Book illuminated courts under the Tagum night sky.',
        'image_path'  => 'assets/images/carousel/1.png',
        'sort_order'  => 1,
        'is_active'   => true,
    ]);

    $response = $this->get(route('welcome'));
    $response->assertStatus(200);
    $response->assertSee('Exclusive Evening Pickleball');
    $response->assertSee('Book illuminated courts under the Tagum night sky.');
});
