<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { LayoutList, Plus, Users } from 'lucide-vue-next';
import Avatar from './Avatar.vue';
import NavLink from './NavLink.vue';

const props = defineProps({
    tabs: { type: Array, required: true }, // [{ key, label, href, active }]
    viewer: { type: Object, default: null },
});

const page = usePage();
const createHref = route('redirectCreatePublication');
const icons = { home: LayoutList, members: Users };
const half = computed(() => Math.ceil(props.tabs.length / 2));
const person = computed(() => ({
    first_name: props.viewer?.first_name,
    profile_picture_url: props.viewer?.profile_picture ? `/storage/${props.viewer.profile_picture}` : null,
}));

// Tocar na aba em que já se está sobe a lista, como em app nativo.
const press = (event, tab) => {
    if (tab.href !== new URL(page.url, location.origin).href) return;
    event.preventDefault();
    const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    window.scrollTo({ top: 0, behavior: calm ? 'auto' : 'smooth' });
};
</script>

<template>
    <nav aria-label="Principal" class="tab-bar sticky bottom-0 z-40 px-3 pt-2 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
        <ul class="flex items-center rounded-[26px] border-2 border-line bg-surface px-1.5 py-1 shadow-[0_6px_24px_rgb(0_0_0/0.10)]">
            <template v-for="(tab, i) in tabs" :key="tab.key">
                <li v-if="i === half" class="shrink-0 px-1 sm:px-2">
                    <NavLink
                        :href="createHref"
                        motion="up"
                        aria-label="Nova publicação"
                        class="press grid size-13 place-items-center rounded-full bg-brand text-brand-ink hover:bg-brand-hover"
                    >
                        <Plus class="size-7" stroke-width="2.5" aria-hidden="true" />
                    </NavLink>
                </li>
                <li class="min-w-0 flex-1">
                    <NavLink
                        :href="tab.href"
                        :aria-current="tab.active ? 'page' : undefined"
                        class="press flex min-h-13 flex-col items-center justify-center gap-0.5 rounded-[20px] text-[0.8125rem] no-underline"
                        :class="tab.active ? 'font-bold text-brand' : 'text-muted hover:text-ink'"
                        @click.capture="press($event, tab)"
                    >
                        <span v-if="tab.key === 'profile'" class="rounded-full" :class="tab.active && 'outline-2 outline-offset-1 outline-brand'">
                            <span class="block [&>*]:size-6! [&>*]:text-xs!"><Avatar :person="person" /></span>
                        </span>
                        <component :is="icons[tab.key]" v-else class="size-6" :stroke-width="tab.active ? 2.5 : 2" aria-hidden="true" />
                        <span class="max-w-full truncate px-1">{{ tab.label }}</span>
                    </NavLink>
                </li>
            </template>
        </ul>
    </nav>
</template>
