<script setup>
import { DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger } from 'reka-ui';
import Button from '@/components/ui/Button.vue';

defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Confirmar' },
    variant: { type: String, default: 'danger' },
    hideConfirm: { type: Boolean, default: false },
});
const emit = defineEmits(['confirm']);
const open = defineModel('open', { type: Boolean, default: false });
</script>

<template>
    <DialogRoot v-model:open="open">
        <DialogTrigger as-child><slot name="trigger" /></DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="surge-fundo fixed inset-0 z-50 bg-ink/50" />
            <DialogContent
                class="surge-dialogo fixed top-1/2 left-1/2 z-50 flex max-h-[85vh] w-[min(92vw,520px)] -translate-x-1/2 -translate-y-1/2 flex-col gap-4 overflow-y-auto rounded-card border-2 border-line bg-surface p-6"
            >
                <DialogTitle class="display text-3xl">{{ title }}</DialogTitle>
                <DialogDescription v-if="description" class="text-muted">{{ description }}</DialogDescription>
                <slot />
                <div class="flex flex-wrap justify-end gap-2 pt-1">
                    <DialogClose as-child>
                        <Button variant="outline">{{ hideConfirm ? 'Fechar' : 'Cancelar' }}</Button>
                    </DialogClose>
                    <Button v-if="!hideConfirm" :variant="variant" @click="emit('confirm'); open = false">{{ confirmLabel }}</Button>
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
