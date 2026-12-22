<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { UserRound } from 'lucide-vue-next';
import LoginLayout from '@/Layouts/LoginLayout.vue';
import PersonalRegister from '@/Pages/Registers/PersonalRegister.vue';
import Button from '@/components/ui/Button.vue';

defineOptions({ layout: LoginLayout });

const form = useForm({
    first_name: '',
    surname: '',
    email: '',
    password: '',
    invite_code: '',
    terms: false,
});

const loginHref = route('redirectLoginUser');
const submit = () => form.post(route('createRegister'), { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Cadastro por convite" />
    <header class="flex flex-col gap-2">
        <p class="eyebrow">Cadastro por convite</p>
        <h1 class="display text-5xl">Entrar na sua comunidade</h1>
    </header>

    <form class="flex flex-col gap-6" novalidate @submit.prevent="submit">
        <PersonalRegister v-model:form="form" />
        <Button type="submit" size="lg" class="w-full sm:w-auto sm:self-start" :disabled="form.processing">
            <UserRound aria-hidden="true" />
            {{ form.processing ? 'Criando conta…' : 'Criar conta' }}
        </Button>
    </form>

    <p class="border-t-2 border-line pt-5 text-muted">
        Já tem conta?
        <Link :href="loginHref" class="font-semibold text-brand underline-offset-4 hover:underline">Entrar</Link>
    </p>
</template>
