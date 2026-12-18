<script setup>
import { Link } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import Pagination from '../../Components/Pagination.vue';
import { fmtDateTime } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Assumed: notifications = paginator {data[{id,title|message,body?,url?,read_at,created_at}],links[]}
const props = defineProps({ notifications: { type: [Object, Array], required: true } });
const rows = () => props.notifications.data ?? props.notifications;
</script>

<template>
    <PageHeader title="Notifications" crumb="Portal" />
    <div class="p-8">
        <ul class="card divide-y divide-line p-0">
            <li v-for="n in rows()" :key="n.id" class="flex items-start gap-3 p-5" :class="n.read_at ? '' : 'bg-brand-50'">
                <span class="mt-2 h-2 w-2 shrink-0 rounded-full" :class="n.read_at ? 'bg-transparent' : 'bg-brand-600'" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold"><span v-if="!n.read_at" class="sr-only">Unread: </span><Link v-if="n.url" :href="n.url" class="hover:text-brand-600">{{ n.title ?? n.message }}</Link><template v-else>{{ n.title ?? n.message }}</template></p>
                    <p v-if="n.body" class="mt-1 text-sm text-muted">{{ n.body }}</p>
                </div>
                <time class="shrink-0 text-xs text-muted">{{ fmtDateTime(n.created_at) }}</time>
            </li>
            <li v-if="!rows().length" class="p-10 text-center text-muted">You're all caught up.</li>
        </ul>
        <Pagination :links="notifications.links ?? []" />
    </div>
</template>
