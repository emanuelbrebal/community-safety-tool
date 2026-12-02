<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, CircleAlert, Save } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user: Object,
    address: Object,
    communities: [Array, Object],
});

const a = props.address ?? {};
const form = useForm({
    community_id: a.community_id ?? null,
    zip_code: a.zip_code ?? '',
    public_place: a.public_place ?? '',
    number: a.number ?? '',
    complement: a.complement ?? '',
    district: a.district ?? '',
    municipality: a.municipality ?? '',
    state: a.state ?? '',
});

const backHref = route('redirectUpdateUser', props.user.id);
const submit = () => form.post(route('updateUserAddress', props.user.id));
</script>

<template>
    <Head title="Endereço" />
    <header class="flex flex-col gap-1.5">
        <p class="eyebrow">Perfil · endereço</p>
        <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Onde você mora</h1>
    </header>

    <form novalidate class="flex flex-col gap-5 rounded-card border-2 border-line bg-surface p-5 sm:p-7" @submit.prevent="submit">
        <p v-if="!address" role="status" class="flex gap-3 rounded-field border-2 border-urg-mid-edge px-4 py-3">
            <CircleAlert class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            Ainda não há endereço vinculado à sua conta. Peça ao síndico para cadastrá-lo; depois você pode ajustar os dados aqui.
        </p>
        <p v-if="address?.community?.community" class="text-muted">
            Comunidade: <strong class="text-ink">{{ address.community.community }}</strong>
        </p>
        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <Field v-model="form.zip_code" label="CEP" inputmode="numeric" autocomplete="postal-code" placeholder="00000-000" :error="form.errors.zip_code" />
            <Field v-model="form.public_place" label="Rua" autocomplete="address-line1" :error="form.errors.public_place" />
        </div>
        <div class="grid gap-5 sm:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <Field v-model="form.number" label="Número" :error="form.errors.number" />
            <Field v-model="form.complement" label="Complemento" optional hint="Bloco, apartamento ou ponto de referência." :error="form.errors.complement" />
        </div>
        <div class="grid gap-5 sm:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,1fr)]">
            <Field v-model="form.district" label="Bairro" :error="form.errors.district" />
            <Field v-model="form.municipality" label="Município" autocomplete="address-level2" :error="form.errors.municipality" />
            <Field v-model="form.state" label="UF" maxlength="2" autocomplete="address-level1" class="[&_input]:uppercase" :error="form.errors.state" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t-2 border-line pt-5">
            <Link :href="backHref" class="inline-flex items-center gap-2 font-semibold text-ink underline underline-offset-4">
                <ArrowLeft class="size-4" aria-hidden="true" /> Voltar ao perfil
            </Link>
            <Button type="submit" :disabled="form.processing || !address">
                <Save aria-hidden="true" /> {{ form.processing ? 'Salvando…' : 'Salvar endereço' }}
            </Button>
        </div>
    </form>
</template>
