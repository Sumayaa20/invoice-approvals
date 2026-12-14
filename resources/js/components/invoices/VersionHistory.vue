<script setup lang="ts">
import { actionLabels, statusLabels, type Version } from "@/lib/invoice";
import { computed, ref, watch } from "vue";

// Shows the version tabs, the selected version's fields, and its decision history.
const props = defineProps<{ versions: Version[]; initial: number }>();
const emit = defineEmits<{ select: [number: number] }>();

const selected = ref(props.initial);
watch(
    () => props.initial,
    (value) => (selected.value = value),
);

const current = computed(
    () =>
        props.versions.find((v) => v.number === selected.value) ??
        props.versions[props.versions.length - 1],
);

function choose(number: number) {
    selected.value = number;
    emit("select", number);
}
</script>

<template>
    <div class="space-y-6">
        <div role="tablist" aria-label="Versions" class="flex gap-2">
            <button
                v-for="v in versions"
                :key="v.id"
                type="button"
                role="tab"
                :aria-selected="v.number === current.number"
                :data-testid="`version-tab-${v.number}`"
                class="rounded-md border px-3 py-1 text-sm"
                :class="
                    v.number === current.number
                        ? 'bg-foreground text-background'
                        : 'hover:bg-muted'
                "
                @click="choose(v.number)"
            >
                v{{ v.number }}
            </button>
        </div>

        <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-muted-foreground">Status</dt>
            <dd data-testid="status">{{ statusLabels[current.status] }}</dd>
            <dt class="text-muted-foreground">Supplier</dt>
            <dd>{{ current.supplier }}</dd>
            <dt class="text-muted-foreground">Description</dt>
            <dd>{{ current.description }}</dd>
            <dt class="text-muted-foreground">Quantity</dt>
            <dd data-testid="quantity">{{ current.quantity }}</dd>
            <dt class="text-muted-foreground">Unit price</dt>
            <dd>{{ current.unitPrice }}</dd>
            <dt class="text-muted-foreground">Total</dt>
            <dd data-testid="total" class="font-semibold">
                {{ current.total }}
            </dd>
        </dl>

        <section>
            <h2 class="mb-2 font-medium">History of v{{ current.number }}</h2>
            <p
                v-if="current.decisions.length === 0"
                class="text-sm text-muted-foreground"
            >
                No decisions yet.
            </p>
            <ol v-else class="space-y-2 text-sm">
                <li
                    v-for="d in current.decisions"
                    :key="d.id"
                    class="rounded-md border p-3"
                >
                    <div>
                        <span class="font-medium">{{
                            actionLabels[d.action]
                        }}</span>
                        by {{ d.actor }}
                        <span class="text-muted-foreground">· {{ d.at }}</span>
                    </div>
                    <p v-if="d.reason" class="mt-1 italic">"{{ d.reason }}"</p>
                </li>
            </ol>
        </section>
    </div>
</template>
