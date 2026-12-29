<script setup>
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { urgencyLevel } from './urgency';

const props = defineProps({
    urgency: { type: Object, default: null },
    compact: { type: Boolean, default: false },
});

const level = computed(() => urgencyLevel(props.urgency));
</script>

<template>
    <span
        v-if="level"
        :class="
            cn(
                'inline-flex shrink-0 items-center gap-1.5 rounded-full border-2 font-bold text-ink',
                compact ? 'px-2.5 py-0.5 text-xs' : 'px-3 py-1 text-sm',
                level.classes,
            )
        "
    >
        <component :is="level.icon" class="size-4" stroke-width="2.5" aria-hidden="true" />
        <span v-if="compact">{{ level.label }}</span>
        <template v-else>
            <span class="@lg:hidden"><span class="sr-only">Urgência </span>{{ level.label }}</span>
            <span class="hidden @lg:inline">Urgência {{ level.label.toLowerCase() }}</span>
        </template>
    </span>
</template>
