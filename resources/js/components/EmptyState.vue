<script setup lang="ts">
import { Inbox } from '@lucide/vue';

type Props = {
    title?: string;
    description?: string;
};

withDefaults(defineProps<Props>(), {
    title: 'Belum ada data',
    description: 'Data akan tampil di sini setelah ditambahkan.',
});
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-2 px-6 py-14 text-center"
    >
        <div class="rounded-full border border-border bg-muted/60 p-3">
            <Inbox class="size-6 text-muted-foreground" />
        </div>
        <p class="text-sm font-semibold text-foreground">{{ title }}</p>
        <p class="max-w-sm text-sm text-muted-foreground">{{ description }}</p>
        <slot />
    </div>
</template>
