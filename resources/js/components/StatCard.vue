<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { Card, CardContent } from '@/components/ui/card';

type Props = {
    label: string;
    value: string | number;
    hint?: string;
    icon?: LucideIcon;
};

defineProps<Props>();
</script>

<template>
    <Card class="gap-0 py-0">
        <CardContent class="flex items-start justify-between gap-4 p-5">
            <div class="space-y-1">
                <p class="text-sm font-medium text-muted-foreground">
                    {{ label }}
                </p>
                <p class="text-2xl font-bold tracking-tight text-foreground">
                    {{ value }}
                </p>
                <p v-if="hint" class="text-xs text-muted-foreground">
                    {{ hint }}
                </p>
            </div>
            <div
                v-if="icon"
                class="rounded-lg border border-border bg-primary-soft p-2 text-primary"
            >
                <component :is="icon" class="size-5" />
            </div>
        </CardContent>
    </Card>
</template>
