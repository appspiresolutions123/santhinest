<?php

use App\Models\Media;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('contact details saved in admin appear on the landing page for published properties', function () {
    Gate::define('update properties', fn (User $user): bool => true);
    $admin = User::factory()->create();
    $property = Property::factory()->create(['city' => 'Hyderabad', 'state' => 'Telangana']);
    Property::factory()->unpublished()->create(['contact_email' => 'private@example.test']);

    $this->actingAs($admin)
        ->put(route('admin.properties.update', $property), [
            ...$property->getAttributes(),
            'amenities' => $property->amenities,
            'house_rules' => $property->house_rules,
            'address' => '12 Example Street',
            'latitude' => 17.4926324,
            'longitude' => 78.3698192,
            'contact_phone' => '+919742370900, +919742370700',
            'contact_email' => 'host@example.test',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.properties.edit', $property));

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->component('Welcome')
        ->has('properties', 1)
        ->where('properties.0.address', '12 Example Street')
        ->where('properties.0.location', 'Hyderabad, Telangana, India')
        ->where('properties.0.latitude', 17.4926324)
        ->where('properties.0.longitude', 78.3698192)
        ->where('properties.0.contactPhone', '+919742370900, +919742370700')
        ->where('properties.0.contactEmail', 'host@example.test')
    );
});

test('the landing page hero shows three photos, preferring the cover, a room and the kitchen', function (array $gallery, array $expected) {
    Storage::fake('public');
    $room = Room::factory()->create(['property_id' => Property::factory()]);

    foreach ($gallery as $sortOrder => $caption) {
        $room->property->images()->create([
            'media_id' => Media::factory()->create(['disk' => 'public'])->id,
            'room_id' => str_starts_with($caption, 'Bedroom') ? $room->id : null,
            'caption' => $caption,
            'sort_order' => $sortOrder,
        ]);
    }

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page
        ->has('properties.0.heroImages', count($expected))
        ->where('properties.0.heroImages', fn ($images): bool => collect($images)->pluck('caption')->all() === $expected)
    );
})->with([
    'room and kitchen later in the gallery' => [['Living room', 'Lounge', 'Bathroom', 'Laundry', 'Corridor', 'Kitchen', 'Bedroom 1'], ['Living room', 'Bedroom 1', 'Kitchen']],
    'no room or kitchen photo' => [['Living room', 'Lounge', 'Bathroom', 'Laundry'], ['Living room', 'Lounge', 'Bathroom']],
    'fewer than three photos' => [['Kitchen'], ['Kitchen']],
    'no photos' => [[], []],
]);

test('nearby places are managed in admin and shown on the storefront', function () {
    Gate::define('update properties', fn (User $user): bool => true);
    Gate::define('view properties', fn (User $user): bool => true);
    $property = Property::factory()->create();
    $details = [...$property->getAttributes(), 'amenities' => [], 'house_rules' => []];
    $url = route('admin.properties.update', $property);
    $places = [['name' => 'Calvary Church', 'distance' => '200 m'], ['name' => 'Shopping Mall', 'distance' => null]];

    $this->actingAs(User::factory()->create())
        ->put($url, [...$details, 'nearby_places' => [$places[0], ['name' => '', 'distance' => ''], $places[1]]])
        ->assertSessionHasNoErrors();

    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('properties.0.nearbyPlaces', $places));
    $this->get(route('properties.show', $property))->assertInertia(fn (Assert $page) => $page->where('property.nearbyPlaces', $places));
    $this->get(route('admin.properties.edit', $property))->assertInertia(fn (Assert $page) => $page->where('property.nearbyPlaces', $places));

    $this->put($url, [...$details, 'nearby_places' => [['name' => '', 'distance' => '1 km']]])
        ->assertSessionHasErrors('nearby_places.0.name');

    $this->put($url, $details)->assertSessionHasNoErrors();
    expect($property->refresh()->nearby_places)->toBe([]);
});
