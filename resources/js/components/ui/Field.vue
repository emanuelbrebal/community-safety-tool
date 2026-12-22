<script setup>
import { computed, useId } from 'vue';
import { CircleAlert } from 'lucide-vue-next';
import { cn } from '@/lib/utils';

defineOptions({ inheritAttrs: false });

// Campo com rótulo, dica e erro ligados por aria-describedby.
const props = defineProps({
    label: { type: String, required: true },
    hint: { type: String, default: '' },
    error: { type: String, default: '' },
    optional: { type: Boolean, default: false },
    as: { type: String, default: 'input' },
    class: { type: [String, Array, Object], default: '' },
});

const model = defineModel();
const id = useId();
const hintId = `${id}-hint`;
const errorId = `${id}-error`;
const describedBy = computed(() => [props.hint && hintId, props.error && errorId].filter(Boolean).join(' ') || undefined);

const control =
    'w-full rounded-field border-2 bg-surface px-3.5 py-3 text-base text-ink placeholder:text-muted/80 focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-brand';
</script>

<template>
    <div :class="cn('flex flex-col gap-1.5', props.class)">
        <label :for="id" class="font-semibold">
            {{ label }}
            <span v-if="optional" class="font-normal text-muted">(opcional)</span>
        </label>
        <slot :id="id" :described-by="describedBy" :invalid="!!error" :control-class="cn(control, error ? 'border-alert' : 'border-field')">
            <component
                :is="as"
                :id="id"
                :value="model"
                v-bind="$attrs"
                @input="model = $event.target.value"
                :aria-invalid="error ? 'true' : undefined"
                :aria-describedby="describedBy"
                :class="cn(control, error ? 'border-alert' : 'border-field', as === 'textarea' && 'min-h-32 resize-y')"
            />
        </slot>
        <p v-if="hint" :id="hintId" class="text-sm text-muted">{{ hint }}</p>
        <p v-if="error" :id="errorId" class="flex items-center gap-1.5 text-sm font-medium text-alert">
            <CircleAlert class="size-4 shrink-0" aria-hidden="true" />
            {{ error }}
        </p>
    </div>
</template>
