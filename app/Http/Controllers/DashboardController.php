<?php

namespace App\Http\Controllers;

use App\Models\InvoiceVersion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /** Summary counts plus the invoices waiting on the signed-in user. */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        // Latest version of each invoice (higher id = newer version)
        $latest = InvoiceVersion::query()
            ->whereIn('id', InvoiceVersion::selectRaw('max(id)')->groupBy('invoice_id'))
            ->with('invoice')
            ->get();

        $needsAction = $latest->filter(fn (InvoiceVersion $v) => match (true) {
            $user->isAuthor() => in_array($v->status, [InvoiceVersion::DRAFT, InvoiceVersion::RETURNED]),
            $user->isTeamLead() => $v->status === InvoiceVersion::AWAITING_TEAM_LEAD,
            $user->isFinance() => $v->status === InvoiceVersion::AWAITING_FINANCE,
            default => false,
        });

        return Inertia::render('Dashboard', [
            'counts' => [
                'total' => $latest->count(),
                'inReview' => $latest->whereIn('status', [
                    InvoiceVersion::AWAITING_TEAM_LEAD,
                    InvoiceVersion::AWAITING_FINANCE,
                ])->count(),
                'returned' => $latest->where('status', InvoiceVersion::RETURNED)->count(),
                'approved' => $latest->where('status', InvoiceVersion::APPROVED)->count(),
            ],
            'needsAction' => $needsAction->values()->map(fn (InvoiceVersion $v) => [
                'id' => $v->invoice_id,
                'reference' => $v->invoice->reference,
                'supplier' => $v->supplier,
                'version' => $v->version_number,
                'status' => $v->status,
            ]),
        ]);
    }
}
