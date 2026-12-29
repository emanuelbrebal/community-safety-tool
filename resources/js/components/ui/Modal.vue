<script setup>
import {
    DialogClose, DialogContent, DialogDescription, DialogOverlay, DialogPortal, DialogRoot, DialogTitle, DialogTrigger,
    DrawerClose, DrawerContent, DrawerDescription, DrawerOverlay, DrawerPortal, DrawerRoot, DrawerTitle, DrawerTrigger,
} from 'reka-ui';
import { useFormat } from '@/components/app/useFormat';

// Mesmo conteúdo, dois recipientes: folha que sobe e se arrasta no formato app, diálogo central na web larga.
defineProps({
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
const open = defineModel('open', { type: Boolean, default: false });
const app = useFormat();
</script>

<template>
    <DrawerRoot v-if="app" v-model:open="open">
        <DrawerTrigger v-if="$slots.trigger" as-child><slot name="trigger" /></DrawerTrigger>
        <DrawerPortal>
            <DrawerOverlay class="sheet-backdrop fixed inset-0 z-50 bg-ink/50" />
            <DrawerContent
                class="sheet fixed inset-x-0 bottom-0 z-50 mx-auto flex max-h-[88dvh] w-full max-w-(--app-width) flex-col gap-4 rounded-t-[28px] bg-surface px-5 pt-3 outline-none"
            >
                <span class="mx-auto h-1.5 w-11 shrink-0 rounded-full bg-track" aria-hidden="true" />
                <DrawerTitle class="display text-[1.75rem]">{{ title }}</DrawerTitle>
                <DrawerDescription v-if="description" class="text-muted">{{ description }}</DrawerDescription>
                <div class="-mx-5 flex min-h-0 flex-col gap-4 overflow-y-auto overscroll-contain px-5"><slot /></div>
                <div v-if="$slots.actions" class="flex flex-col-reverse gap-2 [&_button]:min-h-13 [&_button]:w-full">
                    <DrawerClose as-child><slot name="close" /></DrawerClose>
                    <slot name="actions" />
                </div>
            </DrawerContent>
        </DrawerPortal>
    </DrawerRoot>

    <DialogRoot v-else v-model:open="open">
        <DialogTrigger v-if="$slots.trigger" as-child><slot name="trigger" /></DialogTrigger>
        <DialogPortal>
            <DialogOverlay class="surge-fundo fixed inset-0 z-50 bg-ink/50" />
            <DialogContent
                class="surge-dialogo fixed top-1/2 left-1/2 z-50 flex max-h-[85vh] w-[min(92vw,520px)] -translate-x-1/2 -translate-y-1/2 flex-col gap-4 overflow-y-auto rounded-card border-2 border-line bg-surface p-6"
            >
                <DialogTitle class="display text-3xl">{{ title }}</DialogTitle>
                <DialogDescription v-if="description" class="text-muted">{{ description }}</DialogDescription>
                <slot />
                <div v-if="$slots.actions" class="flex flex-wrap justify-end gap-2 pt-1">
                    <DialogClose as-child><slot name="close" /></DialogClose>
                    <slot name="actions" />
                </div>
            </DialogContent>
        </DialogPortal>
    </DialogRoot>
</template>
