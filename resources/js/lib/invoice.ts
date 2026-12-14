// Shared labels and types for the invoice pages

export const statusLabels: Record<string, string> = {
    draft: "Draft",
    awaiting_team_lead: "Awaiting Team Lead",
    awaiting_finance: "Awaiting Finance",
    approved: "Approved",
    returned: "Returned",
};

export const actionLabels: Record<string, string> = {
    submitted: "Submitted",
    team_lead_approved: "Approved by Team Lead",
    finance_approved: "Final approval by Finance",
    returned: "Returned",
};

export type Decision = {
    id: number;
    action: string;
    actor: string;
    reason: string | null;
    at: string;
};

export type Version = {
    id: number;
    number: number;
    supplier: string;
    description: string;
    quantity: number;
    unitPrice: string;
    unitPriceInput: string;
    total: string;
    status: string;
    decisions: Decision[];
    can: {
        edit: boolean;
        submit: boolean;
        approve: boolean;
        return: boolean;
        revise: boolean;
    };
};
