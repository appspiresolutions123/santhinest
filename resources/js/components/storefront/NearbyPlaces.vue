<script setup lang="ts">
import { MapPin } from '@lucide/vue';
import type { NearbyPlace } from '@/types';

defineProps<{
    places: NearbyPlace[];
}>();
</script>

<template>
    <ul
        v-if="places.length"
        aria-label="Nearby places"
        class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink-soft"
    >
        <li
            v-for="(place, index) in places"
            :key="index"
            class="flex items-center gap-2"
        >
            <MapPin class="size-3.5 shrink-0 text-sage" />
            <span>
                {{ place.name }}
                <template v-if="place.distance">
                    · {{ place.distance }}
                </template>
            </span>
        </li>
    </ul>
</template>
