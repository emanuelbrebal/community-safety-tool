<script setup>
import { computed, ref } from 'vue';
import { ImagePlus, Save } from 'lucide-vue-next';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import Avatar from './Avatar.vue';

// Formulário de dados pessoais, usado pelo morador e pelo síndico.
const props = defineProps({
    person: { type: Object, required: true },
    action: { type: String, required: true }, // URL do POST
});

const form = defineModel('form', { type: Object, required: true });
const preview = ref(null);

const current = computed(() => ({
    first_name: form.value.first_name || props.person.first_name,
    profile_picture_url: preview.value ?? (props.person.profile_picture ? `/storage/${props.person.profile_picture}` : null),
}));

function onFile(event) {
    const file = event.target.files?.[0] ?? null;
    if (!file || !file.type.startsWith('image/')) return;
    form.value.profile_picture = file;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = URL.createObjectURL(file);
}

const submit = () => form.value.post(props.action, { forceFormData: true, onFinish: () => form.value.reset('password') });
</script>

<template>
    <form novalidate class="flex flex-col gap-6 rounded-card border-2 border-line bg-surface p-5 @lg:p-7" @submit.prevent="submit">
        <div class="flex flex-wrap items-center gap-4">
            <div class="[&>*]:size-20! [&>*]:text-3xl">
                <Avatar :person="current" />
            </div>
            <label
                for="profile_picture"
                class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-field px-4 font-semibold hover:border-ink has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-3 has-[:focus-visible]:outline-brand"
            >
                <ImagePlus class="size-5" aria-hidden="true" />
                {{ preview ? 'Trocar foto' : 'Escolher foto de perfil' }}
                <input id="profile_picture" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" @change="onFile" />
            </label>
        </div>

        <div class="grid gap-5 @lg:grid-cols-2">
            <Field v-model="form.first_name" label="Nome" autocomplete="given-name" :error="form.errors.first_name" />
            <Field v-model="form.surname" label="Sobrenome" autocomplete="family-name" :error="form.errors.surname" />
        </div>
        <div class="grid gap-5 @lg:grid-cols-2">
            <Field v-model="form.email" label="E-mail" type="email" autocomplete="email" :error="form.errors.email" />
            <Field v-model="form.mobile_number" label="Celular" type="tel" autocomplete="tel" optional :error="form.errors.mobile_number" />
        </div>
        <Field
            v-model="form.password"
            label="Nova senha"
            type="password"
            autocomplete="new-password"
            optional
            hint="Deixe em branco para manter a senha atual."
            :error="form.errors.password"
        />

        <div class="flex flex-wrap items-center justify-between gap-3 border-t-2 border-line pt-5">
            <slot name="back" />
            <Button type="submit" :disabled="form.processing">
                <Save aria-hidden="true" /> {{ form.processing ? 'Salvando…' : 'Salvar alterações' }}
            </Button>
        </div>
    </form>
</template>
