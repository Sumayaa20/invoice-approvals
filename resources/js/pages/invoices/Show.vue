<script setup lang="ts">
import VersionHistory from '@/components/invoices/VersionHistory.vue';
import { statusLabels, type Version } from '@/lib/invoice';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Invoices', href: '/invoices' }],
    },
});

const props = defineProps<{
    invoice: { id: number; reference: string };
    versions: Version[];
    selected: number;
}>();

// Which version is being viewed
const selectedNumber = ref(props.selected);
watch(
    () => props.selected,
    (value) => (selectedNumber.value = value),
);
const current = computed(
    () =>
        props.versions.find((v) => v.number === selectedNumber.value) ??
        props.versions[props.versions.length - 1],
);

// Errors from the workflow (e.g. "This version has already moved on")
const page = usePage();
const workflowError = computed(
    () => (page.props.errors as Record<string, string>)?.workflow,
);

// Simple actions: submit, approve, create next version
const busy = ref(false);
function act(action: 'submit' | 'approve' | 'revise') {
    router.post(
        `/versions/${current.value.id}/${action}`,
        {},
        {
            preserveScroll: true,
            onStart: () => (busy.value = true), // disables buttons, so a double click sends once
            onFinish: () => (busy.value = false),
        },
    );
}

// Editing a draft
const editing = ref(false);
const editForm = useForm({
    supplier: '',
    description: '',
    quantity: '' as string | number,
    unit_price: '',
});
function startEdit() {
    editForm.supplier = current.value.supplier;
    editForm.description = current.value.description;
    editForm.quantity = current.value.quantity;
    editForm.unit_price = current.value.unitPriceInput;
    editForm.clearErrors();
    editing.value = true;
}
function saveEdit() {
    editForm.put(`/versions/${current.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (editing.value = false),
    });
}

// Returning with a reason
const returning = ref(false);
const returnForm = useForm({ reason: '' });
function sendReturn() {
    returnForm.post(`/versions/${current.value.id}/return`, {
        preserveScroll: true,
        onSuccess: () => {
            returning.value = false;
            returnForm.reset();
        },
    });
}

// Close any open form when switching versions
watch(selectedNumber, () => {
    editing.value = false;
    returning.value = false;
});
</script>

<template>
    <Head :title="invoice.reference" />

    <div class="max-w-3xl space-y-6 p-4">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-semibold">{{ invoice.reference }}</h1>
            <span class="rounded-md border px-2 py-1 text-sm">{{
                statusLabels[current.status]
            }}</span>
        </div>

        <p
            v-if="workflowError"
            class="rounded-md border border-red-300 bg-red-50 p-3 text-sm text-red-700"
        >
            {{ workflowError }}
        </p>

        <VersionHistory
            :versions="versions"
            :initial="selectedNumber"
            @select="selectedNumber = $event"
        />

        <!-- Actions for the signed-in role -->
        <div class="flex flex-wrap gap-2">
            <button
                v-if="current.can.edit && !editing"
                type="button"
                :disabled="busy"
                class="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                @click="startEdit"
            >
                Edit draft
            </button>
            <button
                v-if="current.can.submit"
                type="button"
                :disabled="busy"
                class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
                @click="act('submit')"
            >
                Submit for approval
            </button>
            <button
                v-if="current.can.approve"
                type="button"
                :disabled="busy"
                class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
                @click="act('approve')"
            >
                Approve
            </button>
            <button
                v-if="current.can.return && !returning"
                type="button"
                :disabled="busy"
                class="rounded-md border px-3 py-2 text-sm disabled:opacity-50"
                @click="returning = true"
            >
                Return…
            </button>
            <button
                v-if="current.can.revise"
                type="button"
                :disabled="busy"
                class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
                @click="act('revise')"
            >
                Create v{{ current.number + 1 }} from this version
            </button>
        </div>

        <!-- Edit draft form -->
        <form
            v-if="editing"
            class="space-y-4 rounded-md border p-4"
            @submit.prevent="saveEdit"
        >
            <div>
                <label for="edit-supplier" class="block text-sm font-medium"
                    >Supplier</label
                >
                <input
                    id="edit-supplier"
                    v-model="editForm.supplier"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="editForm.errors.supplier"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ editForm.errors.supplier }}
                </p>
            </div>
            <div>
                <label for="edit-description" class="block text-sm font-medium"
                    >Description</label
                >
                <input
                    id="edit-description"
                    v-model="editForm.description"
                    class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                />
                <p
                    v-if="editForm.errors.description"
                    class="mt-1 text-sm text-red-600"
                >
                    {{ editForm.errors.description }}
                </p>
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="edit-quantity" class="block text-sm font-medium"
                        >Quantity</label
                    >
                    <input
                        id="edit-quantity"
                        v-model="editForm.quantity"
                        inputmode="numeric"
                        class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    <p
                        v-if="editForm.errors.quantity"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ editForm.errors.quantity }}
                    </p>
                </div>
                <div>
                    <label
                        for="edit-unit-price"
                        class="block text-sm font-medium"
                        >Unit price (RM)</label
                    >
                    <input
                        id="edit-unit-price"
                        v-model="editForm.unit_price"
                        inputmode="decimal"
                        class="mt-1 w-full rounded-md border bg-background px-3 py-2 text-sm"
                    />
                    <p
                        v-if="editForm.errors.unit_price"
                        class="mt-1 text-sm text-red-600"
                    >
                        {{ editForm.errors.unit_price }}
                    </p>
                </div>
            </div>
            <div class="flex gap-2">
                <button
                    type="submit"
                    :disabled="editForm.processing"
                    class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
                >
                    Save draft
                </button>
                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm"
                    @click="editing = false"
                >
                    Cancel
                </button>
            </div>
        </form>

        <!-- Return form -->
        <form
            v-if="returning"
            class="space-y-3 rounded-md border p-4"
            @submit.prevent="sendReturn"
        >
            <label for="reason" class="block text-sm font-medium"
                >Reason for returning</label
            >
            <textarea
                id="reason"
                v-model="returnForm.reason"
                rows="3"
                class="w-full rounded-md border bg-background px-3 py-2 text-sm"
            />
            <p v-if="returnForm.errors.reason" class="text-sm text-red-600">
                {{ returnForm.errors.reason }}
            </p>
            <div class="flex gap-2">
                <button
                    type="submit"
                    :disabled="returnForm.processing"
                    class="rounded-md bg-foreground px-3 py-2 text-sm text-background disabled:opacity-50"
                >
                    Return to author
                </button>
                <button
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm"
                    @click="returning = false"
                >
                    Cancel
                </button>
            </div>
        </form>
    </div>
</template>
