<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

type Tone = 'success' | 'warning' | 'danger' | 'info' | 'muted';

const props = withDefaults(
    defineProps<{
        label: string;
        tone?: Tone;
        class?: string;
    }>(),
    {
        tone: 'muted',
    },
);

const toneClass = computed(
    () =>
        ({
            success: 'border-[#BFE3D1] bg-[#E8F3EC] text-[#1F553C]',
            warning: 'border-[#EFD9AA] bg-[#FBF3DE] text-[#8A5B12]',
            danger: 'border-[#F1C4C4] bg-[#FCEBEB] text-[#A52A2A]',
            info: 'border-[#C9DCF2] bg-[#EDF4FC] text-[#245F9E]',
            muted: 'border-border bg-muted text-muted-foreground',
        })[props.tone],
);
</script>

<template>
    <Badge
        variant="outline"
        :class="cn('rounded-md font-medium', toneClass, props.class)"
    >
        {{ label }}
    </Badge>
</template>
