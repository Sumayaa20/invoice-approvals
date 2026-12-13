<?php

namespace App\Services;

use App\Models\Decision;
use App\Models\Invoice;
use App\Models\InvoiceVersion;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * All the approval rules live here, so controllers stay thin
 * and every rule can be tested in one place.
 */
class InvoiceWorkflow
{
    // ---------------------------------------------------------------
    // Author actions
    // ---------------------------------------------------------------

    /** Start a new invoice with its first draft (v1). */
    public function createInvoice(User $author, array $fields): InvoiceVersion
    {
        $this->ensureRole($author, User::ROLE_AUTHOR);

        return DB::transaction(function () use ($author, $fields) {
            $invoice = Invoice::create([
                'reference' => $this->nextReference(),
                'created_by' => $author->id,
            ]);

            return $invoice->versions()->create([
                ...$this->fieldsWithTotal($fields),
                'version_number' => 1,
                'status' => InvoiceVersion::DRAFT,
                'created_by' => $author->id,
            ]);
        });
    }

    /** Edit a draft. Only works while the version is still a draft. */
    public function updateDraft(User $author, InvoiceVersion $version, array $fields): InvoiceVersion
    {
        $this->ensureRole($author, User::ROLE_AUTHOR);

        $updated = InvoiceVersion::whereKey($version->id)
            ->where('status', InvoiceVersion::DRAFT)
            ->update($this->fieldsWithTotal($fields) + ['updated_at' => now()]);

        if ($updated === 0) {
            $this->reject('Only a draft can be edited. Submitted versions are locked.');
        }

        return $version->refresh();
    }

    // Draft -> Awaiting Team Lead.
    public function submit(User $author, InvoiceVersion $version): InvoiceVersion
    {
        $this->ensureRole($author, User::ROLE_AUTHOR);

        return $this->transition(
            $version,
            $author,
            from: InvoiceVersion::DRAFT,
            to: InvoiceVersion::AWAITING_TEAM_LEAD,
            action: Decision::SUBMITTED,
            extra: ['submitted_at' => now()],
        );
    }

    /** Revise a returned version as a new draft. */
    public function createNextVersion(User $author, InvoiceVersion $returned): InvoiceVersion
    {
        $this->ensureRole($author, User::ROLE_AUTHOR);

        if ($returned->status !== InvoiceVersion::RETURNED) {
            $this->reject('Only a returned version can be revised.');
        }

        $invoice = $returned->invoice;
        $latestNumber = (int) $invoice->versions()->max('version_number');

        if ($returned->version_number !== $latestNumber) {
            $this->reject('A newer version already exists.');
        }

        try {
            return $invoice->versions()->create([
                'version_number' => $latestNumber + 1,
                'supplier' => $returned->supplier,
                'description' => $returned->description,
                'quantity' => $returned->quantity,
                'unit_price_sen' => $returned->unit_price_sen,
                'total_sen' => $returned->total_sen,
                'status' => InvoiceVersion::DRAFT,
                'created_by' => $author->id,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Database stops a duplicate draft (e.g. double click).
            $this->reject('A draft for this invoice already exists.');
        }
    }

    // ---------------------------------------------------------------
    // Reviewer actions
    // ---------------------------------------------------------------

    /** Team Lead: Awaiting Team Lead -> Awaiting Finance. Finance: Awaiting Finance -> Approved. */
    public function approve(User $reviewer, InvoiceVersion $version): InvoiceVersion
    {
        $this->ensureNotOwnSubmission($reviewer, $version);

        if ($reviewer->isTeamLead()) {
            return $this->transition(
                $version,
                $reviewer,
                from: InvoiceVersion::AWAITING_TEAM_LEAD,
                to: InvoiceVersion::AWAITING_FINANCE,
                action: Decision::TEAM_LEAD_APPROVED,
            );
        }

        if ($reviewer->isFinance()) {
            return $this->transition(
                $version,
                $reviewer,
                from: InvoiceVersion::AWAITING_FINANCE,
                to: InvoiceVersion::APPROVED,
                action: Decision::FINANCE_APPROVED,
            );
        }

        abort(403, 'Only reviewers can approve invoices.');
    }

   /** Return a version at the reviewer's stage, with a reason. */
    public function returnVersion(User $reviewer, InvoiceVersion $version, ?string $reason): InvoiceVersion
    {
        $this->ensureNotOwnSubmission($reviewer, $version);

        $reason = trim((string) $reason);
        if ($reason === '') {
            $this->reject('A reason is required when returning an invoice.', 'reason');
        }

        $from = match (true) {
            $reviewer->isTeamLead() => InvoiceVersion::AWAITING_TEAM_LEAD,
            $reviewer->isFinance() => InvoiceVersion::AWAITING_FINANCE,
            default => abort(403, 'Only reviewers can return invoices.'),
        };

        return $this->transition(
            $version,
            $reviewer,
            from: $from,
            to: InvoiceVersion::RETURNED,
            action: Decision::RETURNED,
            reason: $reason,
        );
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

     /**
     * Updates the version status and records the decision
     * within a single transaction.
     *
     * Uses a conditional update to prevent stale or duplicate decisions.
     */
    private function transition(
        InvoiceVersion $version,
        User $actor,
        string $from,
        string $to,
        string $action,
        ?string $reason = null,
        array $extra = [],
    ): InvoiceVersion {
        try {
            DB::transaction(function () use ($version, $actor, $from, $to, $action, $reason, $extra) {
                $updated = InvoiceVersion::whereKey($version->id)
                    ->where('status', $from)
                    ->update(['status' => $to, 'updated_at' => now()] + $extra);

                if ($updated === 0) {
                    $this->reject('This version has already moved on. Refresh the page and try again.');
                }

                Decision::create([
                    'invoice_version_id' => $version->id,
                    'user_id' => $actor->id,
                    'action' => $action,
                    'reason' => $reason,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            // an action can't be saved twice on the same version.
            $this->reject('This decision has already been recorded.');
        }

        return $version->refresh();
    }

   /** Total calculated on the server in sen, so it's always exact. */
    private function fieldsWithTotal(array $fields): array
    {
        $quantity = (int) $fields['quantity'];
        $unitPrice = (int) $fields['unit_price_sen'];

        return [
            'supplier' => $fields['supplier'],
            'description' => $fields['description'],
            'quantity' => $quantity,
            'unit_price_sen' => $unitPrice,
            'total_sen' => $quantity * $unitPrice,
        ];
    }

    private function nextReference(): string
    {
        return 'INV-' . (1000 + (int) Invoice::max('id') + 1); // INV-1001, INV-1002...
    }

    private function ensureRole(User $user, string $role): void
    {
        if ($user->role !== $role) {
            abort(403, 'You are not allowed to do this.');
        }
    }

    private function ensureNotOwnSubmission(User $reviewer, InvoiceVersion $version): void
    {
        if ($reviewer->id === $version->created_by) {
            abort(403, 'You cannot review your own submission.');
        }
    }

    private function reject(string $message, string $field = 'workflow'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}