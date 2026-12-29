<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { CircleAlert, Check, X } from 'lucide-vue-next';

// Lê flash.success / flash.error quando o servidor compartilhar essas chaves.
const page = usePage();
const dismissed = ref(false);
const success = computed(() => page.props.flash?.success ?? null);
const error = computed(() => page.props.flash?.error ?? null);

watch([success, error], () => (dismissed.value = false));
</script>

<template>
    <div aria-live="polite" class="contents">
        <!-- Gruda abaixo da navegação: a resposta aparece mesmo com a página rolada. -->
        <Transition
            appear
            enter-active-class="transition-[opacity,translate] duration-220 ease-out"
            enter-from-class="opacity-0 -translate-y-3"
            leave-active-class="transition-[opacity,translate] duration-160 ease-out"
            leave-to-class="opacity-0 -translate-y-3"
        >
            <div
                v-if="!dismissed && (success || error)"
                :role="error ? 'alert' : 'status'"
                class="sticky top-(--bar-height) z-30 flex items-start gap-3 rounded-field border-2 bg-surface px-4 py-3"
                :class="error ? 'border-alert' : 'border-urg-low-edge'"
            >
                <CircleAlert v-if="error" class="mt-0.5 size-5 shrink-0 text-alert" aria-hidden="true" />
                <Check v-else class="mt-0.5 size-5 shrink-0 text-urg-low-edge" aria-hidden="true" />
                <p class="flex-1">{{ error || success }}</p>
                <button type="button" class="-m-2 grid size-11 place-items-center rounded-full hover:bg-ink/5" aria-label="Fechar aviso" @click="dismissed = true">
                    <X class="size-4" aria-hidden="true" />
                </button>
            </div>
        </Transition>
    </div>
</template>
