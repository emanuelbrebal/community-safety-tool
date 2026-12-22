<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { LogOut, Menu, X } from 'lucide-vue-next';
import FlashMessages from './FlashMessages.vue';
import BrandMark from './BrandMark.vue';

const props = defineProps({
    role: { type: String, default: 'morador' }, // 'morador' | 'sindico'
});

const page = usePage();
const viewer = computed(() => page.props.admin ?? page.props.user ?? null);
const isSindico = computed(() => props.role === 'sindico' || !!page.props.admin);
const open = ref(false);
const homeHref = route('redirectHome');
const logoutHref = route('logout');

const current = computed(() => page.component);
const links = computed(() => {
    const items = [{ label: isSindico.value ? 'Painel' : 'Quadro', href: route('redirectHome'), active: ['Home', 'AdminHome'].includes(current.value) }];
    if (isSindico.value) items.push({ label: 'Membros', href: route('redirectListUsers'), active: current.value === 'Admin/ListUsers' });
    if (viewer.value?.id) {
        items.push({
            label: 'Meu perfil',
            href: isSindico.value ? route('redirectUpdateAdmin', viewer.value.id) : route('redirectUpdateUser', viewer.value.id),
            active: current.value.startsWith('User/') || current.value === 'Admin/UpdateAdmin',
        });
    }
    return items;
});

const linkClass = (active) =>
    active
        ? 'rounded-full bg-brand px-4 py-2.5 font-semibold text-brand-ink no-underline'
        : 'rounded-full px-4 py-2.5 text-ink no-underline hover:bg-ink/5';
</script>

<template>
    <a
        href="#conteudo"
        class="absolute left-4 -top-20 z-50 rounded-full bg-brand px-4 py-2 font-semibold text-brand-ink no-underline focus:top-4"
    >
        Pular para o conteúdo
    </a>
    <div class="dotted-canvas flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 px-3 pt-3 sm:px-[5%]">
            <nav
                aria-label="Principal"
                class="flex flex-wrap items-center justify-between gap-2 rounded-[28px] border-2 border-line bg-surface/95 py-2 pr-2 pl-4 backdrop-blur"
            >
                <Link :href="homeHref" class="flex items-center gap-2 text-ink no-underline">
                    <BrandMark />
                    <span
                        v-if="isSindico"
                        class="rounded-full bg-brand px-2.5 py-0.5 text-xs font-bold text-brand-ink"
                    >Síndico</span>
                </Link>
                <button
                    type="button"
                    class="grid size-11 place-items-center rounded-full border-2 border-field md:hidden"
                    :aria-expanded="String(open)"
                    aria-controls="nav-links"
                    @click="open = !open"
                >
                    <component :is="open ? X : Menu" class="size-5" aria-hidden="true" />
                    <span class="sr-only">{{ open ? 'Fechar menu' : 'Abrir menu' }}</span>
                </button>
                <div
                    id="nav-links"
                    :class="open ? 'flex' : 'hidden'"
                    class="w-full flex-col gap-1 pb-1 md:flex md:w-auto md:flex-row md:items-center md:pb-0"
                >
                    <Link
                        v-for="item in links"
                        :key="item.label"
                        :href="item.href"
                        :aria-current="item.active ? 'page' : undefined"
                        :class="linkClass(item.active)"
                    >
                        {{ item.label }}
                    </Link>
                    <Link
                        :href="logoutHref"
                        method="post"
                        as="button"
                        class="inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-field px-4 text-ink hover:border-ink"
                    >
                        <LogOut class="size-4" aria-hidden="true" />
                        Sair
                    </Link>
                </div>
            </nav>
        </header>

        <main id="conteudo" tabindex="-1" class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col gap-7 px-4 pt-8 pb-14 sm:px-[5%] focus:outline-none">
            <FlashMessages />
            <slot />
        </main>

        <footer class="px-4 py-6 text-center text-sm text-muted">
            ComunidadeAlerta · projeto acadêmico de Emanuel Brebal
        </footer>
    </div>
</template>
