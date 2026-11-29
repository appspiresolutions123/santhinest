<script setup lang="ts">
import {
    BedDouble,
    CalendarDays,
    Check,
    ChevronDown,
    Images,
    Minus,
    Plus,
    Sparkles,
    Users,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { formatDateTime, formatShortDate, overlaps } from '@/lib/stayDates';
import type { PropertyPhoto, StorefrontRoom } from '@/types';

const props = defineProps<{
    rooms: StorefrontRoom[];
    checkIn: string | null;
    checkOut: string | null;
    checkInTime: string;
    checkOutTime: string;
    maxGuests: number;
    isAvailable: (room: StorefrontRoom) => boolean;
}>();

const selected = defineModel<number[]>('selected', { required: true });
const guests = defineModel<number>('guests', { required: true });
const emit = defineEmits<{ photo: [photo: PropertyPhoto] }>();

const expandedId = ref<number | null>(null);
const showHeld = ref(false);

const hasDates = computed(
    () => props.checkIn !== null && props.checkOut !== null,
);
const free = computed(() => props.rooms.filter(props.isAvailable));
const held = computed(() =>
    props.rooms.filter((room) => !props.isAvailable(room)),
);
const visible = computed(() =>
    showHeld.value ? [...free.value, ...held.value] : free.value,
);
const chosen = computed(() =>
    props.rooms.filter((room) => selected.value.includes(room.id)),
);
const capacity = computed(() =>
    chosen.value.reduce((total, room) => total + room.maxGuests, 0),
);
const missing = computed(() => Math.max(0, guests.value - capacity.value));
const covered = computed(() =>
    Math.min(100, (capacity.value / Math.max(1, guests.value)) * 100),
);

/** The fewest free apartments that sleep the whole party, or none. */
const suggestion = computed<StorefrontRoom[]>(() => {
    const single = [...free.value]
        .filter((room) => room.maxGuests >= guests.value)
        .sort((a, b) => a.maxGuests - b.maxGuests)[0];

    if (single) {
        return [single];
    }

    const picked: StorefrontRoom[] = [];
    let beds = 0;

    for (const room of [...free.value].sort(
        (a, b) => b.maxGuests - a.maxGuests,
    )) {
        if (beds >= guests.value) {
            break;
        }

        picked.push(room);
        beds += room.maxGuests;
    }

    return beds >= guests.value ? picked : [];
});

function isSelected(room: StorefrontRoom): boolean {
    return selected.value.includes(room.id);
}

function toggle(room: StorefrontRoom): void {
    if (!props.isAvailable(room)) {
        return;
    }

    selected.value = isSelected(room)
        ? selected.value.filter((id) => id !== room.id)
        : [...selected.value, room.id];
}

function heldUntil(room: StorefrontRoom): string {
    const startsAt = `${props.checkIn}T${props.checkInTime}`;
    const endsAt = `${props.checkOut}T${props.checkOutTime}`;
    const last = room.holds
        .filter((hold) => overlaps(hold, startsAt, endsAt))
        .map((hold) => hold.endsAt)
        .sort()
        .at(-1);

    return last ? `Held until ${formatDateTime(last)}` : 'Held for your dates';
}

/** The number guests will see on the door, for units without their own photo. */
function unitMark(room: StorefrontRoom): string | null {
    return room.name.match(/\d+[A-Z]?$/i)?.[0] ?? null;
}

function facts(room: StorefrontRoom): string {
    return [`Sleeps ${room.maxGuests}`, room.bedType]
        .filter(Boolean)
        .join(' · ');
}

function hasDetails(room: StorefrontRoom): boolean {
    return Boolean(
        room.description || room.features.length || room.images.length,
    );
}
</script>

<template>
    <div class="mt-8">
        <div
            v-if="rooms.length === 0"
            class="rounded-3xl border border-dashed border-ink/15 p-10 text-center text-ink-soft"
        >
            Apartments for this home are being prepared.
        </div>

        <template v-else>
            <!-- Party size and whether the choice covers it -->
            <div
                class="rounded-[1.4rem] border border-ink/8 bg-white p-5 sm:p-6"
            >
                <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                        <span
                            class="hidden size-11 shrink-0 place-items-center rounded-2xl bg-linen text-clay sm:grid"
                        >
                            <Users class="size-5" />
                        </span>
                        <div>
                            <p class="font-medium" aria-live="polite">
                                {{ guests }}
                                {{ guests === 1 ? 'guest' : 'guests' }}
                            </p>
                            <p class="text-sm text-ink-soft" aria-live="polite">
                                <template v-if="chosen.length === 0"
                                    >How many of you are coming?</template
                                >
                                <template v-else-if="missing"
                                    >Space for {{ capacity }}. Add room for
                                    {{ missing }} more.</template
                                >
                                <template v-else
                                    >Everyone fits. Space for
                                    {{ capacity }}.</template
                                >
                            </p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <button
                            type="button"
                            class="grid size-11 place-items-center rounded-full border border-ink/15 transition hover:border-ink disabled:opacity-30"
                            :disabled="guests <= 1"
                            aria-label="Fewer guests"
                            @click="guests--"
                        >
                            <Minus class="size-4" />
                        </button>
                        <button
                            type="button"
                            class="grid size-11 place-items-center rounded-full border border-ink/15 transition hover:border-ink disabled:opacity-30"
                            :disabled="guests >= maxGuests"
                            aria-label="More guests"
                            @click="guests++"
                        >
                            <Plus class="size-4" />
                        </button>
                    </div>
                </div>
                <div
                    class="mt-4 h-1.5 overflow-hidden rounded-full bg-linen"
                    aria-hidden="true"
                >
                    <div
                        class="h-full rounded-full transition-all duration-500 motion-reduce:transition-none"
                        :class="missing ? 'bg-honey' : 'bg-sage'"
                        :style="{ width: `${covered}%` }"
                    />
                </div>
            </div>

            <!-- What is free -->
            <div
                class="mt-5 flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-2"
            >
                <p class="text-sm" aria-live="polite">
                    <template v-if="hasDates">
                        <strong class="font-semibold"
                            >{{ free.length }} of {{ rooms.length }}</strong
                        >
                        free for {{ formatShortDate(checkIn!) }} to
                        {{ formatShortDate(checkOut!) }}
                    </template>
                    <a
                        v-else
                        href="#availability"
                        class="inline-flex items-center gap-2 text-ink-soft underline underline-offset-4 hover:text-ink"
                    >
                        <CalendarDays class="size-4" />
                        Add dates to see which of the {{ rooms.length }} are
                        free
                    </a>
                </p>
                <div class="flex items-center gap-4 text-sm">
                    <button
                        v-if="selected.length"
                        type="button"
                        class="min-h-11 text-ink-soft underline underline-offset-4 hover:text-ink"
                        @click="selected = []"
                    >
                        Clear
                    </button>
                    <button
                        v-if="hasDates && suggestion.length && missing"
                        type="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full bg-sage-soft px-4 font-medium text-ink transition hover:bg-sage hover:text-ivory"
                        @click="selected = suggestion.map((room) => room.id)"
                    >
                        <Sparkles class="size-4" />
                        Choose for me
                    </button>
                </div>
            </div>

            <p
                v-if="free.length === 0"
                class="mt-3 rounded-[1.4rem] border border-dashed border-ink/20 p-8 text-center text-ink-soft"
            >
                Every apartment is held for these dates.
                <a
                    href="#availability"
                    class="text-ink underline underline-offset-4"
                    >Try other dates</a
                >
            </p>

            <ul class="mt-3 grid items-start gap-3 sm:grid-cols-2">
                <li
                    v-for="room in visible"
                    :key="room.id"
                    class="overflow-hidden rounded-[1.4rem] border bg-white transition duration-300"
                    :class="
                        isSelected(room)
                            ? 'border-clay ring-1 ring-clay'
                            : isAvailable(room)
                              ? 'border-ink/10 hover:border-ink/30'
                              : 'border-ink/8 bg-linen/60'
                    "
                >
                    <button
                        type="button"
                        class="flex w-full items-center gap-4 p-3 text-left outline-offset-[-4px] disabled:cursor-not-allowed"
                        :disabled="!isAvailable(room)"
                        :aria-pressed="isSelected(room)"
                        @click="toggle(room)"
                    >
                        <span
                            class="relative grid size-20 shrink-0 place-items-center overflow-hidden rounded-2xl transition-colors"
                            :class="
                                isSelected(room)
                                    ? 'bg-clay text-ivory'
                                    : 'bg-linen text-clay-deep'
                            "
                        >
                            <img
                                v-if="room.images[0]"
                                :src="room.images[0].url"
                                alt=""
                                loading="lazy"
                                class="absolute inset-0 size-full object-cover"
                                :class="isAvailable(room) ? '' : 'grayscale'"
                            />
                            <span
                                v-else-if="unitMark(room)"
                                class="font-display text-4xl leading-none font-light"
                                :class="isAvailable(room) ? '' : 'opacity-40'"
                                >{{ unitMark(room) }}</span
                            >
                            <BedDouble v-else class="size-7" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span
                                class="block truncate font-display text-xl leading-tight"
                                :class="
                                    isAvailable(room) ? '' : 'text-ink-soft'
                                "
                                >{{ room.name }}</span
                            >
                            <span class="mt-0.5 block text-sm text-ink-soft">{{
                                facts(room)
                            }}</span>
                            <span
                                v-if="!isAvailable(room)"
                                class="mt-1 block text-sm text-clay-deep"
                                >{{ heldUntil(room) }}</span
                            >
                        </span>
                        <span
                            v-if="isAvailable(room)"
                            class="mr-1 grid size-7 shrink-0 place-items-center rounded-lg border-2 transition"
                            :class="
                                isSelected(room)
                                    ? 'border-clay bg-clay text-ivory'
                                    : 'border-ink/25 text-transparent'
                            "
                            aria-hidden="true"
                        >
                            <Check class="size-4" />
                        </span>
                    </button>

                    <template v-if="hasDetails(room) && isAvailable(room)">
                        <button
                            type="button"
                            class="flex min-h-11 w-full items-center justify-between border-t border-ink/8 px-4 text-sm text-ink-soft transition hover:text-ink"
                            :aria-expanded="expandedId === room.id"
                            :aria-controls="`apartment-${room.id}-details`"
                            :aria-label="`Details of ${room.name}`"
                            @click="
                                expandedId =
                                    expandedId === room.id ? null : room.id
                            "
                        >
                            Details
                            <ChevronDown
                                class="size-4 transition duration-300"
                                :class="
                                    expandedId === room.id ? 'rotate-180' : ''
                                "
                            />
                        </button>
                        <div
                            v-show="expandedId === room.id"
                            :id="`apartment-${room.id}-details`"
                            class="px-4 pb-4"
                        >
                            <p
                                v-if="room.description"
                                class="text-sm leading-relaxed text-ink-soft"
                            >
                                {{ room.description }}
                            </p>
                            <p v-if="room.features.length" class="mt-2 text-sm">
                                {{ room.features.join(', ') }}
                            </p>
                            <button
                                v-if="room.images.length"
                                type="button"
                                class="mt-2 inline-flex min-h-11 items-center gap-2 text-sm font-medium text-clay-deep underline underline-offset-4"
                                @click="emit('photo', room.images[0])"
                            >
                                <Images class="size-4" />
                                See
                                {{
                                    room.images.length === 1
                                        ? 'photo'
                                        : `${room.images.length} photos`
                                }}
                            </button>
                        </div>
                    </template>
                </li>
            </ul>

            <button
                v-if="held.length"
                type="button"
                class="mt-3 inline-flex min-h-11 items-center gap-2 text-sm text-ink-soft underline underline-offset-4 hover:text-ink"
                :aria-expanded="showHeld"
                @click="showHeld = !showHeld"
            >
                {{ showHeld ? 'Hide' : 'Show' }} {{ held.length }} held for
                these dates
            </button>
        </template>
    </div>
</template>
