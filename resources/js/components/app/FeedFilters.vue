<script setup>
defineProps({
    options: { type: Array, required: true }, // [{ key, label, count }]
});
const model = defineModel({ type: String });
</script>

<template>
    <div role="group" aria-label="Filtrar avisos" class="rail -mx-4 flex gap-2 overflow-x-auto px-4 py-1">
        <button
            v-for="o in options"
            :key="o.key"
            type="button"
            :aria-pressed="String(model === o.key)"
            class="min-h-11 shrink-0 rounded-full border-2 px-4 font-medium transition-colors"
            :class="model === o.key ? 'border-ink bg-ink text-surface' : 'border-field bg-surface text-ink hover:border-ink'"
            @click="model = o.key"
        >
            {{ o.label }} <span class="tabular-nums">· {{ o.count }}</span>
        </button>
    </div>
</template>
