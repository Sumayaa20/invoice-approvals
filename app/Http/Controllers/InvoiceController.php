<?php

namespace App\Http\Controllers;

use App\Models\Decision;
use App\Models\Invoice;
use App\Models\InvoiceVersion;
use App\Models\User;
use App\Services\InvoiceWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceWorkflow $workflow) {}

    /** List of all invoices with their latest version. */
    public function index(Request $request): Response
    {
        $invoices = Invoice::with('versions')->latest('id')->get()
            ->map(function (Invoice $invoice) {
                $latest = $invoice->versions->last();

                return [
                    'id' => $invoice->id,
                    'reference' => $invoice->reference,
                    'supplier' => $latest->supplier,
                    'version' => $latest->version_number,
                    'status' => $latest->status,
                    'total' => self::money($latest->total_sen),
                ];
            });

        return Inertia::render('invoices/Index', [
            'invoices' => $invoices,
            'canCreate' => $request->user()->isAuthor(),
        ]);
    }

    /** Detail page: every version, its history, and what this user can do. */
    public function show(Request $request, Invoice $invoice): Response
    {
        $user = $request->user();
        $invoice->load('versions.decisions.user');
        $latestNumber = $invoice->versions->max('version_number');

        $versions = $invoice->versions->map(fn (InvoiceVersion $v) => [
            'id' => $v->id,
            'number' => $v->version_number,
            'supplier' => $v->supplier,
            'description' => $v->description,
            'quantity' => $v->quantity,
            'unitPrice' => self::money($v->unit_price_sen),
            'unitPriceInput' => self::plain($v->unit_price_sen),
            'total' => self::money($v->total_sen),
            'status' => $v->status,
            'decisions' => $v->decisions->map(fn (Decision $d) => [
                'id' => $d->id,
                'action' => $d->action,
                'actor' => $d->user->name,
                'reason' => $d->reason,
                'at' => $d->created_at->timezone('Asia/Kuala_Lumpur')->format('d M Y, H:i'),
            ]),
            'can' => $this->actionsFor($user, $v, $v->version_number === $latestNumber),
        ]);

        return Inertia::render('invoices/Show', [
            'invoice' => ['id' => $invoice->id, 'reference' => $invoice->reference],
            'versions' => $versions,
            'selected' => (int) $request->query('version', $latestNumber),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $version = $this->workflow->createInvoice($request->user(), $this->validated($request));

        return $this->backTo($version);
    }

    public function update(Request $request, InvoiceVersion $version): RedirectResponse
    {
        $this->workflow->updateDraft($request->user(), $version, $this->validated($request));

        return $this->backTo($version);
    }

    public function submit(Request $request, InvoiceVersion $version): RedirectResponse
    {
        $this->workflow->submit($request->user(), $version);

        return $this->backTo($version);
    }

    public function approve(Request $request, InvoiceVersion $version): RedirectResponse
    {
        $this->workflow->approve($request->user(), $version);

        return $this->backTo($version);
    }

    public function returnVersion(Request $request, InvoiceVersion $version): RedirectResponse
    {
        $this->workflow->returnVersion($request->user(), $version, $request->input('reason'));

        return $this->backTo($version);
    }

    public function revise(Request $request, InvoiceVersion $version): RedirectResponse
    {
        $next = $this->workflow->createNextVersion($request->user(), $version);

        return $this->backTo($next);
    }

   

    /** Validate the form. Quantity must be a whole number >= 1, price > 0 with up to 2 decimals. */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'supplier' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'unit_price' => ['required', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
        ], [
            'unit_price.regex' => 'Enter a price like 12.50 (up to 2 decimal places).',
            'unit_price.not_regex' => 'The unit price must be more than zero.',
        ]);

        return [
            'supplier' => $data['supplier'],
            'description' => $data['description'],
            'quantity' => (int) $data['quantity'],
            'unit_price_sen' => self::toSen($data['unit_price']),
        ];
    }

    /** Which buttons this user may see for this version (Laravel still re-checks on every action). */
    private function actionsFor(User $user, InvoiceVersion $v, bool $isLatest): array
    {
        $canReview = ($user->isTeamLead() && $v->status === InvoiceVersion::AWAITING_TEAM_LEAD)
            || ($user->isFinance() && $v->status === InvoiceVersion::AWAITING_FINANCE);

        return [
            'edit' => $user->isAuthor() && $v->isDraft(),
            'submit' => $user->isAuthor() && $v->isDraft(),
            'approve' => $canReview,
            'return' => $canReview,
            'revise' => $user->isAuthor() && $v->status === InvoiceVersion::RETURNED && $isLatest,
        ];
    }

    private function backTo(InvoiceVersion $version): RedirectResponse
    {
        return to_route('invoices.show', [
            'invoice' => $version->invoice_id,
            'version' => $version->version_number,
        ]);
    }

    private static function toSen(string $amount): int
    {
        [$ringgit, $sen] = array_pad(explode('.', $amount), 2, '0');

        return (int) $ringgit * 100 + (int) str_pad($sen, 2, '0');
    }

    private static function money(int $sen): string
    {
        return 'RM'.number_format(intdiv($sen, 100)).'.'.str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function plain(int $sen): string
    {
        return intdiv($sen, 100).'.'.str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }
}