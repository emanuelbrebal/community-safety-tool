<script setup>
import Button from '@/components/ui/Button.vue';
import Modal from '@/components/ui/Modal.vue';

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
    <Modal v-model:open="open" :title="title" :description="description">
        <template v-if="$slots.trigger" #trigger><slot name="trigger" /></template>
        <slot />
        <template #close>
            <Button variant="outline">{{ hideConfirm ? 'Fechar' : 'Cancelar' }}</Button>
        </template>
        <template #actions>
            <Button v-if="!hideConfirm" :variant="variant" @click="emit('confirm'); open = false">{{ confirmLabel }}</Button>
        </template>
    </Modal>
</template>
