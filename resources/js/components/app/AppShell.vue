<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, LogOut } from 'lucide-vue-next';
import FlashMessages from './FlashMessages.vue';
import BrandMark from './BrandMark.vue';
import NavLink from './NavLink.vue';
import TabBar from './TabBar.vue';
import { provideFormat } from './useFormat';

const page = usePage();
const current = computed(() => page.component);
const viewer = computed(() => page.props.viewer ?? null);
const isSindico = computed(() => !!viewer.value?.admin);

const homeHref = route('redirectHome');
const logoutHref = route('logout');

// Publicar é uma tarefa só: ocupa a tela, sem abas e com barra própria.
const focused = computed(() => current.value.startsWith('Publications/'));
const app = provideFormat(computed(() => isSindico.value && !focused.value));

const tabs = computed(() => {
    const id = viewer.value?.id;
    const items = [{ key: 'home', label: isSindico.value ? 'Painel' : 'Quadro', href: homeHref, active: ['Home', 'AdminHome'].includes(current.value) }];
    if (isSindico.value) items.push({ key: 'members', label: 'Membros', href: route('redirectListUsers'), active: current.value === 'Admin/ListUsers' || current.value.startsWith('User/') });
    if (id) {
        items.push({
            key: 'profile',
            label: app.value ? 'Perfil' : 'Meu perfil',
            href: route(isSindico.value ? 'redirectUpdateAdmin' : 'redirectUpdateUser', id),
            active: isSindico.value ? current.value === 'Admin/UpdateAdmin' : current.value.startsWith('User/'),
        });
    }
    return items;
});

// Tela de dentro do perfil: seta para voltar no lugar das abas.
const inner = computed(() => current.value.startsWith('User/') && current.value !== 'User/UpdateUser');
const profileHref = computed(() => route('redirectUpdateUser', page.props.user?.id ?? page.props.user_id));
</script>

<template>
    <a
        href="#conteudo"
        class="absolute left-4 -top-20 z-50 rounded-full bg-brand px-4 py-2 font-semibold text-brand-ink no-underline focus:top-4"
    >
        Pular para o conteúdo
    </a>
    <div class="dotted-canvas">
        <div class="mx-auto flex min-h-dvh flex-col" :class="app ? '[--bar-height:4.5rem] max-w-(--app-width) bg-canvas/60 sm:border-x-2 sm:border-line' : '[--bar-height:6.5rem]'">
            <!-- Web: só o painel do síndico em tela larga -->
            <header v-if="!app" class="app-bar sticky top-0 z-40 px-[5%] pt-3">
                <nav
                    aria-label="Principal"
                    class="flex items-center justify-between gap-2 rounded-[28px] border-2 border-line bg-surface/95 py-2 pr-2 pl-4 backdrop-blur"
                >
                    <Link :href="homeHref" class="flex items-center gap-2 text-ink no-underline">
                        <BrandMark />
                        <span class="rounded-full bg-brand px-2.5 py-0.5 text-xs font-bold text-brand-ink">Síndico</span>
                    </Link>
                    <div class="flex items-center gap-1">
                        <Link
                            v-for="tab in tabs"
                            :key="tab.key"
                            :href="tab.href"
                            :aria-current="tab.active ? 'page' : undefined"
                            class="rounded-full px-4 py-2.5 no-underline"
                            :class="tab.active ? 'bg-brand font-semibold text-brand-ink' : 'text-ink hover:bg-ink/5'"
                        >
                            {{ tab.label }}
                        </Link>
                        <Link
                            :href="logoutHref"
                            method="post"
                            as="button"
                            class="inline-flex min-h-11 items-center gap-2 rounded-full border-2 border-field px-4 text-ink hover:border-ink"
                        >
                            <LogOut class="size-4" aria-hidden="true" /> Sair
                        </Link>
                    </div>
                </nav>
            </header>

            <!-- App -->
            <header
                v-else-if="!focused"
                class="app-bar sticky top-0 z-40 flex min-h-14 items-center gap-2 border-b-2 border-line bg-surface/95 px-4 pt-[env(safe-area-inset-top)] backdrop-blur"
            >
                <NavLink v-if="inner" :href="profileHref" motion="back" class="press -ml-2 inline-flex min-h-11 items-center gap-1.5 rounded-full pr-3 pl-2 font-semibold text-ink no-underline">
                    <ArrowLeft class="size-5" aria-hidden="true" /> Perfil
                </NavLink>
                <template v-else>
                    <BrandMark />
                    <span v-if="isSindico" class="rounded-full bg-brand px-2.5 py-0.5 text-xs font-bold text-brand-ink">Síndico</span>
                </template>
            </header>

            <main
                id="conteudo"
                tabindex="-1"
                class="@container flex w-full flex-1 flex-col gap-7 focus:outline-none"
                :class="[app ? 'px-4 pt-6 pb-6' : 'mx-auto max-w-[1200px] px-[5%] pt-8 pb-14', focused && 'gap-0! p-0!']"
            >
                <FlashMessages v-if="!focused" />
                <slot />
            </main>

            <TabBar v-if="app && !focused && !inner" :tabs="tabs" :viewer="viewer" />
            <footer v-if="!app" class="px-4 py-6 text-center text-sm text-muted">Avisa Aí · projeto acadêmico de Emanuel Brebal</footer>
        </div>
    </div>
</template>
