<script setup>
import { Link } from '@inertiajs/vue3';
import BrandMark from '@/components/app/BrandMark.vue';
import FlashMessages from '@/components/app/FlashMessages.vue';

const landingHref = route('landing');
</script>

<template>
    <div class="dotted-canvas grid min-h-screen place-items-center px-4 py-8 sm:px-6">
        <div class="grid w-full max-w-[1080px] overflow-hidden rounded-[28px] border-2 border-line bg-surface md:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <aside class="flex flex-col justify-between gap-10 bg-brand p-7 text-brand-ink sm:p-10">
                <Link :href="landingHref" class="text-brand-ink no-underline">
                    <span class="inline-flex items-center gap-2 rounded-full bg-surface px-3 py-1.5 text-ink">
                        <BrandMark />
                    </span>
                </Link>
                <div class="flex flex-col gap-4">
                    <p class="display text-4xl sm:text-5xl">O aviso do condomínio que não some no grupo.</p>
                    <p class="max-w-[38ch] text-brand-ink/90">
                        Publique o que está acontecendo, acompanhe até a resolução e, se preferir, sem se identificar.
                    </p>
                </div>
                <p class="text-sm text-brand-ink/85">Projeto acadêmico, sem fins lucrativos · Emanuel Victor de Melo Brebal</p>
            </aside>
            <main id="conteudo" class="flex flex-col gap-6 p-7 sm:p-10">
                <FlashMessages />
                <slot />
            </main>
        </div>
    </div>
</template>
