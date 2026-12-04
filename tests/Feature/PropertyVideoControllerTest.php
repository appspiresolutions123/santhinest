<?php

use App\Models\Property;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('public');
    config(['filesystems.images_disk' => 'public']);
});

test('an uploaded video replaces the previous one and plays on the landing page', function () {
    Gate::define('manage property images', fn (User $user): bool => true);
    $admin = User::factory()->create();
    $property = Property::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.property-video.store', $property), [
            'video' => UploadedFile::fake()->create('first.mp4', 2048, 'video/mp4'),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();
    $first = $property->refresh()->video;

    $this->post(route('admin.property-video.store', $property), [
        'video' => UploadedFile::fake()->create('tour.mp4', 2048, 'video/mp4'),
    ])->assertSessionHasNoErrors();
    $video = $property->refresh()->video;

    Storage::disk('public')->assertMissing($first->path);
    Storage::disk('public')->assertExists($video->path);
    $this->assertModelMissing($first);
    expect($video->original_name)->toBe('tour.mp4');

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('properties.0.video.url', $video->url)
        ->where('properties.0.video.mimeType', 'video/mp4')
    );
});

test('video uploads reject files that are not videos', function () {
    Gate::define('manage property images', fn (User $user): bool => true);
    $property = Property::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.property-video.store', $property), [
            'video' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
        ])
        ->assertSessionHasErrors('video');

    expect($property->refresh()->video_media_id)->toBeNull();
});

test('admins without photo permissions cannot change the video', function () {
    $property = Property::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.property-video.store', $property), [
            'video' => UploadedFile::fake()->create('tour.mp4', 100, 'video/mp4'),
        ])
        ->assertForbidden();
});

test('removing the video deletes its file and hides it from the landing page', function () {
    Gate::define('manage property images', fn (User $user): bool => true);
    $admin = User::factory()->create();
    $property = Property::factory()->create();
    $this->actingAs($admin)->post(route('admin.property-video.store', $property), [
        'video' => UploadedFile::fake()->create('tour.mp4', 100, 'video/mp4'),
    ]);
    $video = $property->refresh()->video;

    $this->delete(route('admin.property-video.destroy', $property))->assertRedirect();

    Storage::disk('public')->assertMissing($video->path);
    $this->assertModelMissing($video);
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->where('properties.0.video', null)
    );
});
