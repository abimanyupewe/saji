<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type { Paginator } from '@/types';

type Props = {
    paginator: Paginator<unknown>;
};

defineProps<Props>();
</script>

<template>
    <div
        v-if="paginator.last_page > 1"
        class="flex flex-col gap-3 border-t border-border px-4 py-3 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
    >
        <p>
            Menampilkan {{ paginator.from ?? 0 }}–{{ paginator.to ?? 0 }} dari
            {{ paginator.total }} data
        </p>
        <div class="flex items-center gap-2">
            <Button
                variant="outline"
                size="sm"
                as-child
                :disabled="!paginator.prev_page_url"
            >
                <Link
                    v-if="paginator.prev_page_url"
                    :href="paginator.prev_page_url"
                    preserve-scroll
                >
                    <ChevronLeft class="size-4" />
                    Sebelumnya
                </Link>
                <span v-else class="inline-flex items-center gap-1">
                    <ChevronLeft class="size-4" />
                    Sebelumnya
                </span>
            </Button>
            <span class="px-1 text-xs font-medium text-foreground">
                {{ paginator.current_page }} / {{ paginator.last_page }}
            </span>
            <Button
                variant="outline"
                size="sm"
                as-child
                :disabled="!paginator.next_page_url"
            >
                <Link
                    v-if="paginator.next_page_url"
                    :href="paginator.next_page_url"
                    preserve-scroll
                >
                    Berikutnya
                    <ChevronRight class="size-4" />
                </Link>
                <span v-else class="inline-flex items-center gap-1">
                    Berikutnya
                    <ChevronRight class="size-4" />
                </span>
            </Button>
        </div>
    </div>
</template>
