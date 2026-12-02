<script setup>
defineProps({ size: { type: String, default: 'md' } });
</script>

<template>
    <span class="inline-flex items-center gap-2 display" :class="size === 'lg' ? 'text-3xl' : 'text-xl'">
        <svg
            viewBox="0 0 24 24"
            :class="size === 'lg' ? 'size-8' : 'size-6'"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linejoin="round"
            aria-hidden="true"
            style="color: var(--color-alert)"
        >
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
            <path d="M12 8v4M12 16h.01" />
        </svg>
        <span>ComunidadeAlerta</span>
    </span>
</template>
