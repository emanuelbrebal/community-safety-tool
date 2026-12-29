<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { ImagePlus, Save, X } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import NavLink from '@/components/app/NavLink.vue';
import UrgencyBadge from '@/components/app/UrgencyBadge.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    incidents: Array,
    urgencies: Array,
    publication: Object,
    publication_address: Object,
    publication_media: [Array, Object],
});

const addr = props.publication_address ?? {};
const form = useForm({
    title: props.publication.title ?? '',
    message: props.publication.message ?? '',
    anonymous: Boolean(props.publication.anonymous),
    public_place: addr.public_place ?? '',
    number: addr.number ?? '',
    complement: addr.complement ?? '',
    image: null,
    incident_date: String(props.publication.incident_date ?? '').slice(0, 10),
    incident_time: String(props.publication.incident_time ?? '').slice(0, 5),
});

const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
const media = computed(() => (Array.isArray(props.publication_media) ? props.publication_media : []));
const preview = ref(null);
const currentImage = computed(() => preview.value ?? (media.value[0]?.path ? `/storage/${media.value[0].path}` : null));

function onFile(event) {
    const file = event.target.files?.[0] ?? null;
    if (!file || !file.type.startsWith('image/')) return;
    form.image = file;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = URL.createObjectURL(file);
}

const backHref = route('redirectHome');
const submit = () => form.post(route('updatePublication', props.publication.id), { forceFormData: true, preserveScroll: true });
</script>

<template>
    <Head title="Editar aviso" />
    <header class="app-bar sticky top-0 z-40 flex min-h-14 items-center gap-1 border-b-2 border-line bg-surface/95 px-2 pt-[env(safe-area-inset-top)] backdrop-blur">
        <NavLink :href="backHref" motion="down" class="press grid size-11 shrink-0 place-items-center rounded-full text-ink hover:bg-ink/5" aria-label="Voltar ao quadro">
            <X class="size-6" aria-hidden="true" />
        </NavLink>
        <h1 class="truncate font-semibold">Editar aviso</h1>
    </header>

    <form novalidate class="flex flex-1 flex-col gap-5 px-4 pt-6" @submit.prevent="submit">
        <section aria-labelledby="sec-oque" class="flex flex-col gap-5 rounded-card border-2 border-line bg-surface p-5 @lg:p-7">
            <h2 id="sec-oque" class="display text-2xl">O quê</h2>
            <div class="flex flex-wrap items-center gap-3 text-sm text-muted">
                <span>Tipo: <strong class="text-ink">{{ publication.incident?.incident }}</strong></span>
                <UrgencyBadge :urgency="publication.urgency" />
                <span>O tipo não muda depois de publicado.</span>
            </div>
            <Field v-model="form.title" label="Título" maxlength="255" :error="form.errors.title" />
            <Field v-model="form.message" as="textarea" label="O que aconteceu" maxlength="5000" :error="form.errors.message" />
            <div class="flex flex-wrap items-center gap-4">
                <img v-if="currentImage" :src="currentImage" alt="Foto atual do aviso" class="h-24 w-36 rounded-2xl border-2 border-line object-cover" />
                <label
                    for="image"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-field px-4 font-semibold hover:border-ink has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-3 has-[:focus-visible]:outline-brand"
                >
                    <ImagePlus class="size-5" aria-hidden="true" />
                    {{ currentImage ? 'Trocar foto' : 'Adicionar foto' }}
                    <input id="image" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" aria-describedby="image-hint" @change="onFile" />
                </label>
                <span id="image-hint" class="text-sm text-muted">jpg, png ou webp, até 5 MB.</span>
            </div>
            <p v-if="form.errors.image" class="text-sm font-medium text-alert">{{ form.errors.image }}</p>
        </section>

        <section aria-labelledby="sec-onde" class="flex flex-col gap-5 rounded-card border-2 border-line bg-surface p-5 @lg:p-7">
            <h2 id="sec-onde" class="display text-2xl">Onde</h2>
            <Field v-model="form.public_place" label="Local" maxlength="255" :error="form.errors.public_place" />
            <div class="grid gap-5 @lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                <Field v-model="form.number" label="Número" optional maxlength="20" :error="form.errors.number" />
                <Field v-model="form.complement" label="Ponto de referência" optional maxlength="255" :error="form.errors.complement" />
            </div>
        </section>

        <section aria-labelledby="sec-quando" class="flex flex-col gap-5 rounded-card border-2 border-line bg-surface p-5 @lg:p-7">
            <h2 id="sec-quando" class="display text-2xl">Quando e quem aparece</h2>
            <div class="grid gap-5 @lg:grid-cols-2">
                <Field v-model="form.incident_date" label="Data" type="date" :max="today" :error="form.errors.incident_date" />
                <Field v-model="form.incident_time" label="Hora aproximada" type="time" :error="form.errors.incident_time" />
            </div>
            <div class="flex items-start justify-between gap-4 rounded-field border-2 border-line p-4">
                <div class="flex flex-col gap-1">
                    <label id="anon-label" for="anon" class="font-semibold">Publicar como anônimo</label>
                    <p id="anon-desc" class="text-sm text-muted">Os vizinhos veem a máscara no lugar do nome. Só o síndico sabe quem publicou.</p>
                </div>
                <SwitchRoot
                    id="anon"
                    v-model="form.anonymous"
                    aria-labelledby="anon-label"
                    aria-describedby="anon-desc"
                    class="relative inline-flex h-8 w-14 shrink-0 items-center rounded-full border-2 border-field bg-track transition-colors data-[state=checked]:border-brand data-[state=checked]:bg-brand"
                >
                    <SwitchThumb class="block size-6 translate-x-0.5 rounded-full bg-surface shadow transition-transform data-[state=checked]:translate-x-[1.6rem]" />
                </SwitchRoot>
            </div>
        </section>

        <div class="action-bar sticky bottom-0 z-30 -mx-4 mt-auto border-t-2 border-line bg-surface/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur">
            <Button type="submit" size="lg" class="w-full" :disabled="form.processing">
                <Save aria-hidden="true" /> {{ form.processing ? 'Salvando…' : 'Salvar alterações' }}
            </Button>
        </div>
    </form>
</template>
