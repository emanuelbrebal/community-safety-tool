<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { SwitchRoot, SwitchThumb } from 'reka-ui';
import { ArrowLeft, ArrowRight, CircleAlert, ImagePlus, Send, X } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';
import UrgencyBadge from '@/components/app/UrgencyBadge.vue';
import { setBackGuard } from '@/lib/backGuard';
import NavLink from '@/components/app/NavLink.vue';
import PublicationCard from '@/components/app/PublicationCard.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    incidents: { type: Array, default: () => [] },
    urgencies: { type: Array, default: () => [] },
});

const form = useForm({
    title: '',
    message: '',
    incident_id: '',
    urgency_id: '',
    anonymous: false,
    public_place: '',
    number: '',
    complement: '',
    image: null,
    incident_time: '',
    incident_date: '',
});

const steps = [
    { key: 'what', label: 'O quê', title: 'O que aconteceu?', fields: ['title', 'incident_id', 'urgency_id', 'message', 'image'] },
    { key: 'where', label: 'Onde', title: 'Onde aconteceu?', fields: ['public_place', 'number', 'complement'] },
    { key: 'when', label: 'Quando', title: 'Quando aconteceu?', fields: ['incident_date', 'incident_time'] },
    { key: 'who', label: 'Anonimato', title: 'Quem aparece no aviso?', fields: ['anonymous'] },
];

const step = ref(0);
const heading = ref(null);
const local = ref({}); // erros da validação no navegador, por campo
const cancelHref = route('redirectHome');

const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

// A urgência vem do tipo de ocorrência (regra atual do sistema).
const incident = computed(() => props.incidents.find((i) => i.id === Number(form.incident_id)) ?? null);
watch(incident, (i) => (form.urgency_id = i?.urgency?.id ?? ''));

const error = (field) => local.value[field] || form.errors[field] || '';

const rules = {
    title: () => (!form.title.trim() ? 'Dê um título curto ao aviso.' : form.title.length > 255 ? 'Use no máximo 255 caracteres.' : ''),
    incident_id: () => (!form.incident_id ? 'Escolha o tipo de ocorrência.' : ''),
    message: () => (!form.message.trim() ? 'Conte o que aconteceu.' : form.message.length > 5000 ? 'Use no máximo 5000 caracteres.' : ''),
    image: () => {
        const f = form.image;
        if (!f) return '';
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) return 'A imagem deve ser jpg, png ou webp.';
        return f.size > 5 * 1024 * 1024 ? 'A imagem deve ter no máximo 5 MB.' : '';
    },
    public_place: () => (!form.public_place.trim() ? 'Diga onde foi: rua, bloco ou área comum.' : ''),
    incident_date: () => (!form.incident_date ? 'Informe a data.' : form.incident_date > today ? 'A data não pode ser futura.' : ''),
    incident_time: () => (!form.incident_time ? 'Informe a hora aproximada.' : ''),
};

const labels = {
    title: 'Título',
    incident_id: 'Tipo de ocorrência',
    urgency_id: 'Urgência',
    message: 'O que aconteceu',
    image: 'Foto',
    public_place: 'Local',
    number: 'Número',
    complement: 'Ponto de referência',
    incident_date: 'Data',
    incident_time: 'Hora',
    anonymous: 'Anonimato',
};

const stepErrors = computed(() =>
    steps[step.value].fields.filter((f) => error(f)).map((f) => ({ field: f, label: labels[f], message: error(f) })),
);

function validate(index) {
    const next = { ...local.value };
    let ok = true;
    for (const f of steps[index].fields) {
        const msg = rules[f]?.() ?? '';
        next[f] = msg;
        if (msg) ok = false;
    }
    local.value = next;
    return ok;
}

const direction = ref('step-forward');

async function show(index) {
    direction.value = index > step.value ? 'step-forward' : 'step-back';
    step.value = index;
    window.scrollTo(0, 0);
    await nextTick();
    heading.value?.focus({ preventScroll: true });
}

// Cada passo entra no histórico: o voltar do celular retorna um passo em vez de sair e apagar tudo.
// O estado do Inertia é copiado junto; quem trata o evento primeiro é o backGuard.
let jump = null; // salto de mais de um passo, quando um erro manda de volta
const go = (index) => {
    if (index === step.value) return show(index);
    if (index < step.value) {
        jump = index;
        return history.go(index - step.value);
    }
    for (let i = step.value + 1; i <= index; i++) history.pushState({ ...history.state, step: i }, '');
    return show(index);
};
const back = () => history.back();

function onPop(event) {
    // O Inertia regrava o estado ao rolar e pode levar o nosso "step" junto: sem ele, é um passo para trás.
    const target = jump ?? event.state?.step ?? step.value - 1;
    jump = null;
    if (target < 0 || (step.value === 0 && target === 0)) return false; // saindo da tela: é com o Inertia
    if (target <= step.value || validate(step.value)) show(target);
    return true;
}
onMounted(() => setBackGuard(onPop));
onUnmounted(() => setBackGuard(null));

function forward() {
    if (validate(step.value)) go(step.value + 1);
    else nextTick(() => heading.value?.focus());
}

function submit() {
    for (let i = 0; i < steps.length; i++) {
        if (!validate(i)) return go(i);
    }
    form.post(route('createPublication'), {
        forceFormData: true,
        onError: (errors) => {
            const first = steps.findIndex((s) => s.fields.some((f) => errors[f]));
            if (first >= 0) go(first);
        },
    });
}

// Foto
const preview = ref(null);
function onFile(event) {
    const file = event.target.files?.[0] ?? null;
    form.image = file;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = file && file.type.startsWith('image/') ? URL.createObjectURL(file) : null;
    local.value = { ...local.value, image: rules.image() };
}
function clearFile() {
    form.image = null;
    if (preview.value) URL.revokeObjectURL(preview.value);
    preview.value = null;
    local.value = { ...local.value, image: '' };
}

// Prévia: o mesmo card do quadro, montado só com o que está no formulário.
const draft = computed(() => ({
    id: 0,
    title: form.title || 'Título do aviso',
    message: form.message,
    anonymous: form.anonymous,
    solved: false,
    active: true,
    // Visão de um vizinho: anônimo vira máscara; senão, o nome de quem publica.
    is_mine: false,
    can_manage: false,
    author: form.anonymous ? null : { first_name: 'Seu nome' },
    created_at: new Date().toISOString(),
    incident: incident.value ? { incident: incident.value.incident } : null,
    urgency: incident.value?.urgency ?? null,
    address: form.public_place ? { public_place: form.public_place, number: form.number, complement: form.complement } : null,
    incident_date: form.incident_date,
    incident_time: form.incident_time,
    media: preview.value ? [{ id: 'preview', url: preview.value }] : [],
}));
</script>

<template>
    <Head title="Nova publicação" />
    <header class="app-bar sticky top-0 z-40 flex flex-col gap-3 border-b-2 border-line bg-surface/95 px-4 pt-[env(safe-area-inset-top)] pb-3 backdrop-blur">
        <div class="flex min-h-14 items-center justify-between gap-2">
            <button v-if="step > 0" type="button" class="press -ml-2 grid size-11 place-items-center rounded-full hover:bg-ink/5" aria-label="Voltar" @click="back">
                <ArrowLeft class="size-6" aria-hidden="true" />
            </button>
            <NavLink v-else :href="cancelHref" motion="down" class="press -ml-2 grid size-11 place-items-center rounded-full text-ink hover:bg-ink/5" aria-label="Cancelar">
                <X class="size-6" aria-hidden="true" />
            </NavLink>
            <p class="font-semibold whitespace-nowrap" aria-live="polite">{{ steps[step].label }} <span class="font-normal text-muted">· {{ step + 1 }} de {{ steps.length }}</span></p>
            <span class="h-9 w-9 shrink" aria-hidden="true" />
        </div>
        <ol aria-label="Passos da publicação" class="grid grid-cols-4 gap-1.5">
            <li v-for="(s, i) in steps" :key="s.key" :aria-current="i === step ? 'step' : undefined" class="h-1.5 overflow-hidden rounded-full bg-track">
                <span class="step-fill block h-full rounded-full bg-brand" :class="i <= step ? 'scale-x-100' : 'scale-x-0'" />
                <span class="sr-only">{{ s.label }}{{ i < step ? ', feito' : '' }}</span>
            </li>
        </ol>
    </header>

    <form novalidate class="flex flex-1 flex-col" @submit.prevent="step < steps.length - 1 ? forward() : submit()">
        <div class="relative flex-1 overflow-x-clip px-4 pt-6 pb-8">
            <Transition :name="direction">
                <div :key="step" class="flex flex-col gap-5">
                    <h1 ref="heading" tabindex="-1" class="display text-[min(2.5rem,11.5cqi)] focus:outline-none">{{ steps[step].title }}</h1>

                    <div v-if="stepErrors.length" role="alert" class="flex gap-3 rounded-field border-2 border-alert bg-surface px-4 py-3">
                        <CircleAlert class="mt-0.5 size-5 shrink-0 text-alert" aria-hidden="true" />
                        <div>
                            <p class="font-semibold">
                                {{ stepErrors.length === 1 ? 'Falta 1 campo para seguir:' : `Faltam ${stepErrors.length} campos para seguir:` }}
                            </p>
                            <p class="text-muted">{{ stepErrors.map((e) => e.label).join(', ') }}.</p>
                        </div>
                    </div>

                <!-- 1 · O quê -->
                <template v-if="step === 0">
                    <Field v-model="form.title" label="Título" maxlength="255" placeholder="ex.: Portão da garagem não fecha" :error="error('title')" />
                    <Field label="Tipo de ocorrência" :error="error('incident_id')">
                        <template #default="{ id, describedBy, controlClass }">
                            <select
                                :id="id"
                                v-model="form.incident_id"
                                :aria-describedby="describedBy"
                                :aria-invalid="error('incident_id') ? 'true' : undefined"
                                :class="controlClass"
                            >
                                <option disabled value="">Selecione…</option>
                                <option v-for="i in incidents" :key="i.id" :value="i.id">{{ i.incident }}</option>
                            </select>
                        </template>
                    </Field>
                    <p v-if="incident?.urgency" class="flex flex-wrap items-center gap-2 text-sm text-muted">
                        Urgência definida pelo tipo:
                        <UrgencyBadge :urgency="incident.urgency" />
                    </p>
                    <Field
                        v-model="form.message"
                        as="textarea"
                        label="O que aconteceu"
                        maxlength="5000"
                        hint="Fatos que ajudem os vizinhos: o que viu, se ainda está acontecendo."
                        :error="error('message')"
                    />
                    <Field label="Foto" optional hint="jpg, png ou webp, até 5 MB." :error="error('image')">
                        <template #default="{ id, describedBy }">
                            <div class="flex flex-wrap items-center gap-3">
                                <label
                                    :for="id"
                                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-full border-2 border-field px-4 font-semibold hover:border-ink has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-3 has-[:focus-visible]:outline-brand"
                                >
                                    <ImagePlus class="size-5" aria-hidden="true" />
                                    {{ form.image ? 'Trocar foto' : 'Escolher foto' }}
                                    <input :id="id" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" :aria-describedby="describedBy" @change="onFile" />
                                </label>
                                <span v-if="form.image" class="inline-flex items-center gap-2 text-sm">
                                    <img v-if="preview" :src="preview" alt="" class="size-11 rounded-lg border-2 border-line object-cover" />
                                    {{ form.image.name }}
                                    <button type="button" class="grid size-11 place-items-center rounded-full hover:bg-ink/5" aria-label="Remover foto" @click="clearFile">
                                        <X class="size-4" aria-hidden="true" />
                                    </button>
                                </span>
                            </div>
                        </template>
                    </Field>
                </template>

                <!-- 2 · Onde -->
                <template v-else-if="step === 1">
                    <Field v-model="form.public_place" label="Local" placeholder="ex.: Garagem térrea, bloco B" maxlength="255" :error="error('public_place')" />
                    <div class="grid gap-5 @lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
                        <Field v-model="form.number" label="Número" optional maxlength="20" hint="Deixe vazio ou escreva S/N." :error="error('number')" />
                        <Field
                            v-model="form.complement"
                            label="Ponto de referência"
                            optional
                            maxlength="255"
                            hint="Algo que qualquer vizinho reconheça."
                            :error="error('complement')"
                        />
                    </div>
                </template>

                <!-- 3 · Quando -->
                <template v-else-if="step === 2">
                    <div class="grid gap-5 @lg:grid-cols-2">
                        <Field v-model="form.incident_date" label="Data" type="date" :max="today" :error="error('incident_date')" />
                        <Field v-model="form.incident_time" label="Hora aproximada" type="time" :error="error('incident_time')" />
                    </div>
                </template>

                <!-- 4 · Anonimato -->
                <template v-else>
                    <div class="flex items-start justify-between gap-4 rounded-field border-2 border-line p-4">
                        <div class="flex flex-col gap-1">
                            <label id="anon-label" for="anon" class="font-semibold">Publicar como anônimo</label>
                            <p id="anon-desc" class="text-sm text-muted">
                                Os vizinhos veem a máscara no lugar do seu nome. Só o síndico da comunidade sabe quem publicou.
                            </p>
                        </div>
                        <SwitchRoot
                            id="anon"
                            aria-labelledby="anon-label"
                            v-model="form.anonymous"
                            aria-describedby="anon-desc"
                            class="relative inline-flex h-8 w-14 shrink-0 items-center rounded-full border-2 border-field bg-track transition-colors data-[state=checked]:border-brand data-[state=checked]:bg-brand"
                        >
                            <SwitchThumb
                                class="block size-6 translate-x-0.5 rounded-full bg-surface shadow transition-transform data-[state=checked]:translate-x-[1.6rem]"
                            />
                        </SwitchRoot>
                    </div>
                    <p class="text-sm text-muted">
                        {{ form.anonymous ? 'Ligado: seu nome não aparece no quadro.' : 'Desligado: seu nome aparece no aviso.' }}
                    </p>
                </template>

                    <aside v-if="step === steps.length - 1" aria-label="Prévia do aviso" class="flex flex-col gap-3 pt-2">
                        <p class="eyebrow">É assim que os vizinhos vão ver</p>
                        <PublicationCard :publication="draft" heading-level="p" />
                    </aside>
                </div>
            </Transition>
        </div>

        <div class="action-bar sticky bottom-0 z-30 border-t-2 border-line bg-surface/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur">
            <Button v-if="step < steps.length - 1" type="submit" size="lg" class="w-full">
                Continuar para {{ steps[step + 1].label }} <ArrowRight aria-hidden="true" />
            </Button>
            <Button v-else type="submit" size="lg" class="w-full" :disabled="form.processing">
                <Send aria-hidden="true" /> {{ form.processing ? 'Publicando…' : 'Publicar aviso' }}
            </Button>
        </div>
    </form>
</template>
