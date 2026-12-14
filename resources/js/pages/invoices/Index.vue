<script setup lang="ts">
import { statusLabels } from "@/lib/invoice";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

defineOptions({
    layout: {
        breadcrumbs: [{ title: "Invoices", href: "/invoices" }],
    },
});

type Row = {
    id: number;
    reference: string;
    supplier: string;
    version: number;
    status: string;
    total: string;
};

defineProps<{ invoices: Row[]; canCreate: boolean }>();

const showForm = ref(false);
const form = useForm({
    supplier: "",
    description: "",
    quantity: "",
    unit_price: "",
});

function create() {
    form.post("/invoices", { onSuccess: () => form.reset() });
}
</script>

<template>
    <Head title="Invoices" />

    <div class="space-y-6 p-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">Invoices</h1>
            <button
                v-if="canCreate"
                type="button"
                class="rounded-md bg-foreground px-3 py-2 text-sm text-background"
                @click="showForm = !showForm"
            >
                {{ showForm ? "Cancel" : "New invoice" }}
            </button>
        </div>

        <!-- Create form (Author only) -->
        <form
            v-if="showForm"
            class="max-w-lg space-y-4 rounded-md border p-4"
            @submit.prevent="create"
        >
            <div>
                <label for="supplier" class="block text-sm font-medium"
                    >Supplier</label
                >
                <input
                    id="supplier"
                    v-model="form.supplier"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="form.errors.supplier"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ form.errors.supplier }}
                </p>
            </div>
            <div>
                <label for="description" class="block text-sm font-medium"
                    >Description</label
                >
                <input
                    id="description"
                    v-model="form.description"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="form.errors.description"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ form.errors.description }}
                </p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-sm font-medium"
                        >Quantity</label
                    >
                    <input
                        id="quantity"
                        v-model="form.quantity"
                        inputmode="numeric"
                        class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    <p
                        v-if="form.errors.quantity"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.quantity }}
                    </p>
                </div>
                <div>
                    <label for="unit_price" class="block text-sm font-medium"
                        >Unit price (RM)</label
                    >
                    <input
                        id="unit_price"
                        v-model="form.unit_price"
                        inputmode="decimal"
                        placeholder="12.50"
                        class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    <p
                        v-if="form.errors.unit_price"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ form.errors.unit_price }}
                    </p>
                </div>
            </div>
            <button
                type="submit"
                :disabled="form.processing"
                class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
            >
                Create draft
            </button>
        </form>

        <!-- List -->
        <p v-if="invoices.length === 0" class="text-sm text-muted-foreground">
            No invoices yet.
        </p>
        <table v-else class="w-full text-sm">
            <thead class="text-left text-muted-foreground">
                <tr>
                    <th class="py-2">Reference</th>
                    <th>Supplier</th>
                    <th>Latest</th>
                    <th>Status</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="invoice in invoices"
                    :key="invoice.id"
                    class="border-t"
                >
                    <td class="py-2">
                        <Link
                            :href="`/invoices/${invoice.id}`"
                            class="font-medium underline"
                            >{{ invoice.reference }}</Link
                        >
                    </td>
                    <td>{{ invoice.supplier }}</td>
                    <td>v{{ invoice.version }}</td>
                    <td>{{ statusLabels[invoice.status] }}</td>
                    <td class="text-right">{{ invoice.total }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
