<script setup>
import { computed } from 'vue';
import { Check, Clock, MapPin } from 'lucide-vue-next';
import { cn } from '@/lib/utils';
import Avatar from './Avatar.vue';
import UrgencyBadge from './UrgencyBadge.vue';
import PublicationMenu from './PublicationMenu.vue';
import { incidentWhen, placeLabel, timeAgo } from './format';

const props = defineProps({
    publication: { type: Object, required: true },
    moderator: { type: Boolean, default: false },
    headingLevel: { type: String, default: 'h2' },
});

const p = computed(() => props.publication);

// O morador nunca recebe o autor de um aviso anônimo (PublicationResource).
const authorName = computed(() => {
    const a = p.value.author;
    if (p.value.is_mine) return p.value.anonymous ? 'Você, como anônimo' : a?.first_name ? `${a.first_name} · você` : 'Você';
    if (!a) return 'Morador anônimo';
    return [a.first_name, a.surname].filter(Boolean).join(' ');
});
const avatarPerson = computed(() => (p.value.anonymous && !props.moderator ? null : p.value.author));
const place = computed(() => placeLabel(p.value.address));
const when = computed(() => incidentWhen(p.value.incident_date, p.value.incident_time));
</script>

<template>
    <article
        :class="
            cn(
                'flex flex-col gap-3.5 rounded-card border-2 bg-surface p-5 @lg:p-6',
                p.solved ? 'border-dashed border-field/60' : 'border-line',
            )
        "
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-[11rem] flex-1 items-center gap-2.5">
                <Avatar :person="avatarPerson" />
                <div class="flex min-w-0 flex-col leading-tight">
                    <span class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span class="truncate font-semibold">{{ authorName }}</span>
                        <span
                            v-if="moderator && p.anonymous"
                            class="rounded-full border border-brand px-2 py-px text-xs font-semibold whitespace-nowrap text-brand"
                        >Anônimo para moradores</span>
                    </span>
                    <time class="text-sm text-muted" :datetime="p.created_at">{{ timeAgo(p.created_at) }}</time>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span
                    v-if="p.solved"
                    class="inline-flex items-center gap-1.5 rounded-full border-2 border-urg-low-edge px-3 py-1 text-sm font-bold"
                >
                    <Check class="size-4" stroke-width="2.5" aria-hidden="true" /> Resolvido
                </span>
                <UrgencyBadge v-else :urgency="p.urgency" />
                <PublicationMenu v-if="p.can_manage || p.can_report" :publication="p" :moderator="moderator" />
            </div>
        </div>

        <component :is="headingLevel" :class="cn('display text-2xl @lg:text-[1.7rem]', p.solved && 'text-muted')">
            {{ p.title }}
        </component>

        <ul class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-muted">
            <li v-if="p.incident" class="rounded-full border border-field px-2.5 py-0.5 text-ink">{{ p.incident.incident }}</li>
            <li v-if="place" class="inline-flex items-center gap-1.5">
                <MapPin class="size-4" aria-hidden="true" /><span class="sr-only">Local:</span>{{ place }}
            </li>
            <li v-if="when" class="inline-flex items-center gap-1.5">
                <Clock class="size-4" aria-hidden="true" /><span class="sr-only">Quando aconteceu:</span>{{ when }}
            </li>
        </ul>

        <p v-if="p.message && !p.solved" class="whitespace-pre-line">{{ p.message }}</p>

        <div v-if="p.media?.length && !p.solved" class="grid gap-2" :class="p.media.length > 1 ? 'grid-cols-2' : 'grid-cols-1'">
            <img
                v-for="m in p.media"
                :key="m.id"
                :src="m.url"
                alt="Foto enviada junto com o aviso"
                loading="lazy"
                class="aspect-video w-full rounded-2xl border-2 border-line object-cover"
            />
        </div>

        <p v-if="moderator && p.reports" class="text-sm font-semibold text-alert">
            {{ p.reports }} {{ p.reports === 1 ? 'denúncia' : 'denúncias' }}
        </p>

        <slot name="footer" />
    </article>
</template>
