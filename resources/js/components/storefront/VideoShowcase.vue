<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Pause, Play, Volume2, VolumeX } from '@lucide/vue';
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { show } from '@/routes/properties';
import type { PropertyCard, PropertyVideo } from '@/types';

const props = defineProps<{
    property: PropertyCard;
    video: PropertyVideo;
}>();

const section = ref<HTMLElement | null>(null);
const player = ref<HTMLVideoElement | null>(null);
const progress = ref(0);
const isPlaying = ref(false);
const isMuted = ref(true);
const hasSource = ref(false);
const prefersReducedMotion = ref(false);
const pausedByVisitor = ref(false);

let frame = 0;
let observer: IntersectionObserver | null = null;

/**
 * How far the visitor has scrolled through the section, from 0 (frame inset)
 * to 1 (frame fills the screen).
 */
function measure(): void {
    frame = 0;

    if (!section.value) {
        return;
    }

    const rect = section.value.getBoundingClientRect();
    const viewport = window.innerHeight;
    const travel = Math.max(rect.height - viewport, 1);
    const scrolled = Math.min(Math.max(-rect.top + viewport * 0.35, 0), travel);

    progress.value = Math.min(scrolled / (travel * 0.6), 1);
}

function onScroll(): void {
    if (!frame) {
        frame = requestAnimationFrame(measure);
    }
}

async function play(): Promise<void> {
    const video = player.value;

    if (!video) {
        return;
    }

    hasSource.value = true;
    await nextTick();

    try {
        await video.play();
    } catch {
        isPlaying.value = false;
    }
}

function togglePlay(): void {
    if (player.value?.paused) {
        pausedByVisitor.value = false;
        void play();
    } else {
        pausedByVisitor.value = true;
        player.value?.pause();
    }
}

function toggleMute(): void {
    if (!player.value) {
        return;
    }

    isMuted.value = !isMuted.value;
    player.value.muted = isMuted.value;

    if (!isMuted.value && player.value.paused) {
        pausedByVisitor.value = false;
        void play();
    }
}

onMounted(() => {
    prefersReducedMotion.value = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    if (prefersReducedMotion.value) {
        progress.value = 1;
    } else {
        measure();
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
    }

    observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) {
                hasSource.value = true;

                if (!prefersReducedMotion.value && !pausedByVisitor.value) {
                    void play();
                }
            } else {
                player.value?.pause();
            }
        },
        { rootMargin: '200px 0px', threshold: 0.15 },
    );

    if (section.value) {
        observer.observe(section.value);
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    window.removeEventListener('resize', onScroll);
    observer?.disconnect();
    cancelAnimationFrame(frame);
});
</script>

<template>
    <section
        ref="section"
        aria-label="Video tour"
        class="relative h-[170svh] bg-ink text-ivory lg:h-[220svh]"
        :style="{ '--p': progress }"
    >
        <div class="sticky top-0 flex h-[100svh] items-center overflow-hidden">
            <!-- Expanding frame -->
            <div
                class="sn-video-frame absolute inset-0 overflow-hidden bg-black will-change-[clip-path]"
            >
                <video
                    ref="player"
                    :src="hasSource ? video.url : undefined"
                    :poster="property.heroImages[0]?.url"
                    class="sn-video-media size-full object-cover"
                    muted
                    loop
                    playsinline
                    preload="none"
                    disablepictureinpicture
                    @play="isPlaying = true"
                    @pause="isPlaying = false"
                />
                <div
                    class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/10 to-ink/40"
                />
            </div>

            <!-- Headline that slides apart as the frame opens -->
            <div
                class="pointer-events-none relative mx-auto w-full max-w-7xl px-5 sm:px-8"
            >
                <p
                    class="sn-video-eyebrow text-[0.7rem] tracking-[0.3em] text-honey uppercase"
                >
                    Take the tour
                </p>
                <h2
                    class="mt-4 font-display text-[clamp(2.75rem,10vw,9.5rem)] leading-[0.9] font-light tracking-tight"
                >
                    <span class="sn-video-line-start block">Stay</span>
                    <em class="sn-video-line-end block text-honey sm:pl-[12vw]"
                        >peacefully.</em
                    >
                </h2>
            </div>

            <!-- Caption and controls -->
            <div
                class="absolute inset-x-0 bottom-0 mx-auto flex w-full max-w-7xl flex-wrap items-end justify-between gap-4 px-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:px-8 sm:pb-10"
            >
                <Link
                    :href="show(property.slug)"
                    class="group flex items-center gap-3 text-sm"
                >
                    <span
                        class="grid size-10 place-items-center rounded-full bg-honey text-ink transition group-hover:bg-ivory"
                    >
                        <ArrowRight class="size-4" />
                    </span>
                    <span>
                        <span class="block font-display text-lg leading-tight">
                            {{ property.name }}
                        </span>
                        <span class="text-ivory/70">See rooms & dates</span>
                    </span>
                </Link>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="grid size-11 place-items-center rounded-full border border-ivory/30 bg-ink/30 backdrop-blur-md transition hover:bg-ivory hover:text-ink"
                        :aria-label="isPlaying ? 'Pause video' : 'Play video'"
                        @click="togglePlay"
                    >
                        <Pause v-if="isPlaying" class="size-4" />
                        <Play v-else class="size-4" />
                    </button>
                    <button
                        type="button"
                        class="grid size-11 place-items-center rounded-full border border-ivory/30 bg-ink/30 backdrop-blur-md transition hover:bg-ivory hover:text-ink"
                        :aria-label="
                            isMuted ? 'Turn sound on' : 'Turn sound off'
                        "
                        @click="toggleMute"
                    >
                        <VolumeX v-if="isMuted" class="size-4" />
                        <Volume2 v-else class="size-4" />
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
/*
 * The frame starts inset with rounded corners and opens to full bleed as
 * --p goes from 0 to 1. Mobile insets less so the video stays large.
 */
.sn-video-frame {
    clip-path: inset(
        calc((1 - var(--p)) * 14%) calc((1 - var(--p)) * 4%) round
            calc((1 - var(--p)) * 1.75rem)
    );
}

.sn-video-media {
    transform: scale(calc(1.15 - 0.15 * var(--p)));
}

.sn-video-eyebrow {
    opacity: calc(var(--p) * 1.4);
}

.sn-video-line-start {
    transform: translateX(calc((1 - var(--p)) * 6vw));
}

.sn-video-line-end {
    transform: translateX(calc((1 - var(--p)) * -5vw));
}

@media (min-width: 1024px) {
    .sn-video-line-start {
        transform: translateX(calc((1 - var(--p)) * 10vw));
    }

    .sn-video-line-end {
        transform: translateX(calc((1 - var(--p)) * -8vw));
    }

    .sn-video-frame {
        clip-path: inset(
            calc((1 - var(--p)) * 16%) calc((1 - var(--p)) * 14%) round
                calc((1 - var(--p)) * 2.5rem)
        );
    }
}
</style>
