<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from 'lucide-vue-next';
import MainLayout from '@/Layouts/MainLayout.vue';
import Button from '@/components/ui/Button.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    user_id: Number,
    housing_profile_answers: { type: Object, default: () => ({}) },
    housing_profile_questions: { type: Object, default: () => ({}) },
});

const initial = {};
Object.values(props.housing_profile_questions).forEach((qs) => qs.forEach((q) => (initial[q.id] = null)));
Object.entries(props.housing_profile_answers ?? {}).forEach(([id, v]) => (initial[Number(id)] = Boolean(v)));

const form = useForm({ housing_questions: initial });

const sections = computed(() => Object.entries(props.housing_profile_questions));
const answered = computed(() => Object.values(form.housing_questions).filter((v) => v !== null).length);
const total = computed(() => Object.keys(form.housing_questions).length);

const backHref = route('redirectUpdateUser', props.user_id);
const submit = () => form.post(route('updateUserHousingProfileAnswers', props.user_id));

const option = (on) =>
    `inline-flex min-h-11 min-w-20 cursor-pointer items-center justify-center rounded-full border-2 px-4 font-semibold has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand ${
        on ? 'border-brand bg-brand text-brand-ink' : 'border-field bg-surface text-ink hover:border-ink'
    }`;
</script>

<template>
    <Head title="Perfil de moradia" />
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <p class="eyebrow">Perfil · moradia</p>
            <h1 class="display text-[clamp(2.4rem,6vw,3.6rem)]">Perfil de moradia</h1>
        </div>
        <p class="text-muted tabular-nums" aria-live="polite">{{ answered }} de {{ total }} respondidas</p>
    </header>

    <form novalidate class="flex flex-col gap-5" @submit.prevent="submit">
        <section
            v-for="([title, questions], i) in sections"
            :key="title"
            :aria-labelledby="`secao-${i}`"
            class="flex flex-col rounded-card border-2 border-line bg-surface p-5 sm:p-7"
        >
            <h2 :id="`secao-${i}`" class="display mb-2 text-2xl">{{ i + 1 }}. {{ title }}</h2>
            <fieldset
                v-for="q in questions"
                :key="q.id"
                class="flex flex-wrap items-center justify-between gap-3 border-line py-4 not-last:border-b-2"
            >
                <legend class="sr-only">{{ q.question }}</legend>
                <span aria-hidden="true" class="min-w-0 flex-1 basis-64">{{ q.question }}</span>
                <div class="flex gap-2">
                    <label :class="option(form.housing_questions[q.id] === true)">
                        <input v-model="form.housing_questions[q.id]" type="radio" :name="`q-${q.id}`" :value="true" class="sr-only" />
                        Sim
                    </label>
                    <label :class="option(form.housing_questions[q.id] === false)">
                        <input v-model="form.housing_questions[q.id]" type="radio" :name="`q-${q.id}`" :value="false" class="sr-only" />
                        Não
                    </label>
                </div>
            </fieldset>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <Link :href="backHref" class="inline-flex items-center gap-2 font-semibold text-ink underline underline-offset-4">
                <ArrowLeft class="size-4" aria-hidden="true" /> Voltar ao perfil
            </Link>
            <Button type="submit" :disabled="form.processing">
                <Save aria-hidden="true" /> {{ form.processing ? 'Salvando…' : 'Salvar respostas' }}
            </Button>
        </div>
    </form>
</template>
