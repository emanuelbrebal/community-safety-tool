<script setup>
import { cn } from '@/lib/utils';

defineProps({
    as: { type: String, default: 'div' },
    class: { type: [String, Array, Object], default: '' },
});
</script>

<template>
    <component :is="as" :class="cn('rounded-card border-2 border-line bg-surface p-5 @lg:p-6', $props.class)">
        <slot />
    </component>
</template>
