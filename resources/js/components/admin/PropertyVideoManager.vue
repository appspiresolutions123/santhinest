<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Film, Trash2, Upload } from '@lucide/vue';
import { ref } from 'vue';
import PropertyVideoController from '@/actions/App/Http/Controllers/Admin/PropertyVideoController';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';
import type { AdminVideo } from '@/types';

const props = defineProps<{
    propertySlug: string;
    video: AdminVideo | null;
    maxKilobytes: number;
    canManage: boolean;
}>();

const isDragging = ref(false);
const fileInput = ref<HTMLInputElement | null>(null);
const sizeError = ref<string | null>(null);
const upload = useForm({ video: null as File | null });

function megabytes(bytes: number): string {
    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

function send(files: FileList | File[] | null | undefined): void {
    const video = Array.from(files ?? []).find((file) =>
        file.type.startsWith('video/'),
    );

    sizeError.value = null;

    if (!video) {
        return;
    }

    if (video.size > props.maxKilobytes * 1024) {
        sizeError.value = `This video is ${megabytes(video.size)}. The limit is ${Math.floor(props.maxKilobytes / 1024)} MB — please compress it and try again.`;

        return;
    }

    upload.video = video;
    upload.submit(PropertyVideoController.store(props.propertySlug), {
        forceFormData: true,
        preserveScroll: true,
        onFinish: () => {
            upload.reset();

            if (fileInput.value) {
                fileInput.value.value = '';
            }
        },
    });
}

function drop(event: DragEvent): void {
    isDragging.value = false;
    send(event.dataTransfer?.files);
}

function remove(): void {
    if (confirm('Remove this video? The file is deleted.')) {
        router.visit(PropertyVideoController.destroy(props.propertySlug), {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <section class="grid gap-5 rounded-2xl border bg-card p-5 md:p-6">
        <div>
            <h2 class="font-medium">Video</h2>
            <p class="text-sm text-muted-foreground">
                Plays silently on a loop on the landing page. A short (10–40
                second) landscape MP4 works best.
            </p>
        </div>

        <div
            v-if="video"
            class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]"
        >
            <div class="overflow-hidden rounded-xl border bg-black">
                <video
                    v-if="video.url"
                    :src="video.url"
                    class="aspect-video w-full object-contain"
                    controls
                    muted
                    playsinline
                    preload="metadata"
                />
                <p
                    v-else
                    class="grid aspect-video place-items-center text-sm text-white/70"
                >
                    Video unavailable
                </p>
            </div>
            <div class="flex flex-col justify-between gap-4 text-sm">
                <dl class="grid gap-2">
                    <div>
                        <dt class="text-muted-foreground">File</dt>
                        <dd class="break-all">{{ video.fileName }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground">Size</dt>
                        <dd>{{ megabytes(video.size) }}</dd>
                    </div>
                </dl>
                <button
                    v-if="canManage"
                    type="button"
                    class="inline-flex w-fit items-center gap-2 rounded-full border px-4 py-2 text-destructive transition hover:bg-destructive/10"
                    @click="remove"
                >
                    <Trash2 class="size-4" /> Remove video
                </button>
            </div>
        </div>

        <label
            v-if="canManage"
            class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed p-8 text-center transition"
            :class="[
                isDragging
                    ? 'border-clay bg-clay/5'
                    : 'hover:border-foreground/30 hover:bg-muted/40',
                upload.processing && 'pointer-events-none',
            ]"
            @dragover.prevent="isDragging = true"
            @dragleave.prevent="isDragging = false"
            @drop.prevent="drop"
        >
            <Spinner v-if="upload.processing" class="size-6" />
            <component
                :is="video ? Upload : Film"
                v-else
                class="size-7 text-muted-foreground"
            />
            <span class="text-sm font-medium">
                <template v-if="upload.processing">
                    Uploading…
                    <template v-if="upload.progress?.percentage"
                        >{{ upload.progress.percentage }}%</template
                    >
                </template>
                <template v-else>
                    {{
                        video
                            ? 'Drop a new video to replace it'
                            : 'Drop a video here or click to choose'
                    }}
                </template>
            </span>
            <span class="text-xs text-muted-foreground">
                MP4, WebM or MOV · up to
                {{ Math.floor(maxKilobytes / 1024) }} MB
            </span>
            <input
                ref="fileInput"
                type="file"
                class="sr-only"
                accept="video/mp4,video/webm,video/quicktime"
                :disabled="upload.processing"
                @change="send(($event.target as HTMLInputElement).files)"
            />
        </label>
        <InputError
            :message="
                sizeError ??
                upload.errors.video ??
                Object.values(upload.errors)[0]
            "
        />
        <p
            v-if="!video && !canManage"
            class="py-8 text-center text-sm text-muted-foreground"
        >
            No video yet.
        </p>
    </section>
</template>
