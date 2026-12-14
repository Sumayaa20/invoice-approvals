import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { Version } from "@/lib/invoice";
import VersionHistory from "./VersionHistory.vue";

const noActions = {
    edit: false,
    submit: false,
    approve: false,
    return: false,
    revise: false,
};

// The paper Finch example: v1 returned by Finance, v2 corrected and resubmitted
const versions: Version[] = [
    {
        id: 1,
        number: 1,
        supplier: "Paper Finch ",
        description: "Notebooks",
        quantity: 10,
        unitPrice: "RM12.50",
        unitPriceInput: "12.50",
        total: "RM125.00",
        status: "returned",
        decisions: [
            {
                id: 1,
                action: "submitted",
                actor: "Aina Author",
                reason: null,
                at: "14 Dec 2026, 09:00",
            },
            {
                id: 2,
                action: "team_lead_approved",
                actor: "Tariq Team Lead",
                reason: null,
                at: "14 Dec 2026, 09:05",
            },
            {
                id: 3,
                action: "returned",
                actor: "Farah Finance",
                reason: "Delivery note confirms eight notebooks.",
                at: "14 Dec 2026, 09:10",
            },
        ],
        can: noActions,
    },
    {
        id: 2,
        number: 2,
        supplier: "Paper Finch ",
        description: "Notebooks",
        quantity: 8,
        unitPrice: "RM12.50",
        unitPriceInput: "12.50",
        total: "RM100.00",
        status: "awaiting_team_lead",
        decisions: [
            {
                id: 4,
                action: "submitted",
                actor: "Aina Author",
                reason: null,
                at: "14 Dec 2026, 09:20",
            },
        ],
        can: noActions,
    },
];

describe("VersionHistory", () => {
    it("shows v2 first, then switches to v1 with its own total and history", async () => {
        const wrapper = mount(VersionHistory, {
            props: { versions, initial: 2 },
        });

        // v2 is shown first
        expect(wrapper.get('[data-testid="total"]').text()).toBe("RM100.00");
        expect(wrapper.text()).not.toContain(
            "Delivery note confirms eight notebooks.",
        );

        // Click the v1 tab
        await wrapper.get('[data-testid="version-tab-1"]').trigger("click");

        // v1's original values and return reason are shown
        expect(wrapper.get('[data-testid="total"]').text()).toBe("RM125.00");
        expect(wrapper.get('[data-testid="quantity"]').text()).toBe("10");
        expect(wrapper.text()).toContain(
            "Delivery note confirms eight notebooks.",
        );

        // The parent page is told which version was picked
        expect(wrapper.emitted("select")).toEqual([[1]]);
    });
});
