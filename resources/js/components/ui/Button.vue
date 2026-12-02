<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { cn } from '@/lib/utils';
import { buttonVariants } from './button';

const props = defineProps({
    variant: { type: String, default: 'primary' },
    size: { type: String, default: 'md' },
    href: { type: String, default: null },
    method: { type: String, default: null },
    type: { type: String, default: 'button' },
    class: { type: [String, Array, Object], default: '' },
});

const classes = computed(() => cn(buttonVariants({ variant: props.variant, size: props.size }), props.class));
</script>

<template>
    <Link v-if="href" :href="href" :method="method ?? undefined" :as="method && method !== 'get' ? 'button' : 'a'" :class="classes">
        <slot />
    </Link>
    <button v-else :type="type" :class="classes">
        <slot />
    </button>
</template>
