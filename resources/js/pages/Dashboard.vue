<script setup lang="ts">
import { statusLabels } from '@/lib/invoice';
import { dashboard } from '@/routes';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

defineProps<{
    counts: {
        total: number;
        inReview: number;
        returned: number;
        approved: number;
    };
    needsAction: {
        id: number;
        reference: string;
        supplier: string;
        version: number;
        status: string;
    }[];
}>();
</script>

<template>
    <Head title="Dashboard" />

    <div class="space-y-6 p-4">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Total invoices</p>
                <p class="mt-1 text-2xl font-semibold">{{ counts.total }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">In review</p>
                <p class="mt-1 text-2xl font-semibold">{{ counts.inReview }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Returned</p>
                <p class="mt-1 text-2xl font-semibold">{{ counts.returned }}</p>
            </div>
            <div class="rounded-xl border p-4">
                <p class="text-sm text-muted-foreground">Approved</p>
                <p class="mt-1 text-2xl font-semibold">{{ counts.approved }}</p>
            </div>
        </div>

        <section class="rounded-xl border p-4">
            <h2 class="mb-3 font-medium">Needs your action</h2>
            <p
                v-if="needsAction.length === 0"
                class="text-sm text-muted-foreground"
            >
                Nothing waiting for you.
            </p>
            <ul v-else class="divide-y text-sm">
                <li
                    v-for="item in needsAction"
                    :key="item.id"
                    class="flex items-center justify-between py-2"
                >
                    <Link
                        :href="`/invoices/${item.id}`"
                        class="font-medium underline"
                    >
                        {{ item.reference }} · {{ item.supplier }} · v{{
                            item.version
                        }}
                    </Link>
                    <span class="text-muted-foreground">{{
                        statusLabels[item.status]
                    }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
