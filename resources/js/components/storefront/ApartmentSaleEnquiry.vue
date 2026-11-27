<script setup lang="ts">
import { computed, ref } from 'vue';

const props = defineProps<{
    propertyName: string;
    contactPhone: string | null;
}>();

const contacts = computed(() =>
    (props.contactPhone ?? '')
        .split(',')
        .map((phone) => ({
            label: phone.trim(),
            number: phone.replace(/[\s+().-]/g, ''),
        }))
        .filter(({ number }) => /^[1-9]\d{9,14}$/.test(number)),
);

const selectedNumber = ref('');
const name = ref('');
const message = ref('');

const recipient = computed(
    () =>
        contacts.value.find(({ number }) => number === selectedNumber.value)
            ?.number ?? contacts.value[0]?.number,
);

function openWhatsApp(): void {
    if (!recipient.value || !name.value.trim()) {
        return;
    }

    const enquiry = [
        `Hello, I’m interested in buying a 2 BHK apartment at ${props.propertyName} in Hafeezpet.`,
        `Name: ${name.value.trim()}`,
        message.value.trim(),
    ]
        .filter(Boolean)
        .join('\n');

    window.location.assign(
        `https://wa.me/${recipient.value}?text=${encodeURIComponent(enquiry)}`,
    );
}
</script>

<template>
    <section
        id="apartment-enquiry"
        aria-labelledby="apartment-sale-title"
        class="mx-auto max-w-7xl scroll-mt-24 px-5 py-12 sm:px-8"
    >
        <div
            class="grid gap-8 rounded-3xl bg-ink p-6 text-ivory sm:p-10 lg:grid-cols-2"
        >
            <div>
                <h2 id="apartment-sale-title" class="font-display text-4xl sm:text-5xl">
                    2 BHK apartments for sale
                </h2>
                <p class="mt-4 max-w-md leading-relaxed text-ivory/85">
                    Eight apartments across four floors in Hafeezpet, Hyderabad.
                    Each floor has two apartments, and every apartment is a 2 BHK.
                </p>
            </div>
            <form
                v-if="recipient"
                class="grid gap-4"
                @submit.prevent="openWhatsApp"
            >
                <label class="grid gap-1.5 text-sm">
                    Your name
                    <input
                        v-model.trim="name"
                        type="text"
                        autocomplete="name"
                        required
                        pattern=".*\S.*"
                        maxlength="100"
                        class="rounded-xl border border-ivory/30 bg-ivory px-3 py-2 text-ink"
                    />
                </label>
                <label class="grid gap-1.5 text-sm">
                    Message (optional)
                    <textarea
                        v-model="message"
                        rows="3"
                        maxlength="500"
                        class="rounded-xl border border-ivory/30 bg-ivory px-3 py-2 text-ink"
                    />
                </label>
                <label v-if="contacts.length > 1" class="grid gap-1.5 text-sm">
                    WhatsApp contact
                    <select
                        :value="recipient"
                        @change="selectedNumber = ($event.target as HTMLSelectElement).value"
                        class="rounded-xl border border-ivory/30 bg-ivory px-3 py-2 text-ink"
                    >
                        <option v-for="contact in contacts" :key="contact.number" :value="contact.number">
                            {{ contact.label }}
                        </option>
                    </select>
                </label>
                <button
                    type="submit"
                    class="justify-self-start rounded-full bg-honey px-5 py-3 text-sm font-medium text-ink hover:bg-ivory"
                >
                    Continue to WhatsApp
                </button>
                <p class="text-sm text-ivory/80">
                    Your enquiry opens in WhatsApp, ready for you to send.
                </p>
            </form>
        </div>
    </section>
</template>
