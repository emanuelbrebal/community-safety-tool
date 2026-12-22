<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LogIn } from 'lucide-vue-next';
import LoginLayout from '@/Layouts/LoginLayout.vue';
import Button from '@/components/ui/Button.vue';
import Field from '@/components/ui/Field.vue';

defineOptions({ layout: LoginLayout });

const form = useForm({
    email: '',
    password: '',
});

const registerHref = route('redirectRegister');
const submit = () => form.post(route('userLogin'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Entrar" />
    <header class="flex flex-col gap-2">
        <p class="eyebrow">Área do morador e do síndico</p>
        <h1 class="display text-5xl">Entrar</h1>
    </header>

    <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
        <Field v-model="form.email" label="E-mail" type="email" autocomplete="email" required :error="form.errors.email" />
        <Field v-model="form.password" label="Senha" type="password" autocomplete="current-password" required :error="form.errors.password" />

        <Button type="submit" size="lg" class="w-full sm:w-auto sm:self-start" :disabled="form.processing">
            <LogIn aria-hidden="true" />
            {{ form.processing ? 'Entrando…' : 'Entrar' }}
        </Button>
    </form>

    <p class="border-t-2 border-line pt-5 text-muted">
        Ainda não tem conta?
        <Link :href="registerHref" class="font-semibold text-brand underline-offset-4 hover:underline">Cadastre-se com o código de convite</Link>
    </p>
</template>
