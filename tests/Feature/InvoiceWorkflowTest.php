<?php

use App\Models\Decision;
use App\Models\InvoiceVersion;
use App\Models\User;
use App\Services\InvoiceWorkflow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function () {
    $this->workflow = app(InvoiceWorkflow::class);
    $this->author = User::factory()->create(['role' => User::ROLE_AUTHOR]);
    $this->teamLead = User::factory()->create(['role' => User::ROLE_TEAM_LEAD]);
    $this->finance = User::factory()->create(['role' => User::ROLE_FINANCE]);
});

// Paper Finch v1: 10 notebooks at RM12.50 = RM125.00
function paperFinch(InvoiceWorkflow $workflow, User $author): InvoiceVersion
{
    return $workflow->createInvoice($author, [
        'supplier' => 'Paper Finch',
        'description' => 'Notebooks',
        'quantity' => 10,
        'unit_price_sen' => 1250,
    ]);
}

// v1 submitted, approved by the Team Lead, then returned by Finance
function returnedV1(InvoiceWorkflow $workflow, User $author, User $teamLead, User $finance): InvoiceVersion
{
    $v1 = paperFinch($workflow, $author);
    $workflow->submit($author, $v1);
    $workflow->approve($teamLead, $v1);
    $workflow->returnVersion($finance, $v1, 'Delivery note confirms eight notebooks.');

    return $v1->fresh();
}

function eightNotebooks(): array
{
    return [
        'supplier' => 'Paper Finch',
        'description' => 'Notebooks',
        'quantity' => 8,
        'unit_price_sen' => 1250,
    ];
}

// ---------------------------------------------------------------
// A. Submitted versions are locked, and v2 preserves v1
// ---------------------------------------------------------------

test('A: a submitted version rejects edits', function () {
    $v1 = paperFinch($this->workflow, $this->author);
    $this->workflow->submit($this->author, $v1);

    expect(fn () => $this->workflow->updateDraft($this->author, $v1, eightNotebooks()))
        ->toThrow(ValidationException::class);

    $v1 = $v1->fresh();
    expect($v1->quantity)->toBe(10)
        ->and($v1->total_sen)->toBe(12500);
});

test('A: creating v2 preserves v1 fields, total, decisions and return reason', function () {
    $v1 = returnedV1($this->workflow, $this->author, $this->teamLead, $this->finance);

    $v2 = $this->workflow->createNextVersion($this->author, $v1);
    $this->workflow->updateDraft($this->author, $v2, eightNotebooks());

    $v1 = $v1->fresh();
    expect($v1->quantity)->toBe(10)
        ->and($v1->total_sen)->toBe(12500)
        ->and($v1->status)->toBe(InvoiceVersion::RETURNED)
        ->and($v1->decisions->pluck('action')->all())->toBe([
            Decision::SUBMITTED,
            Decision::TEAM_LEAD_APPROVED,
            Decision::RETURNED,
        ])
        ->and($v1->decisions->last()->reason)->toBe('Delivery note confirms eight notebooks.');

    $v2 = $v2->fresh();
    expect($v2->version_number)->toBe(2)
        ->and($v2->invoice_id)->toBe($v1->invoice_id)
        ->and($v2->total_sen)->toBe(10000);
});

// ---------------------------------------------------------------
// B. Approval order and roles
// ---------------------------------------------------------------

test('B: Finance cannot approve before the Team Lead', function () {
    $v1 = paperFinch($this->workflow, $this->author);
    $this->workflow->submit($this->author, $v1);

    expect(fn () => $this->workflow->approve($this->finance, $v1))
        ->toThrow(ValidationException::class);

    // Status and history unchanged, only the submission is recorded
    expect($v1->fresh()->status)->toBe(InvoiceVersion::AWAITING_TEAM_LEAD)
        ->and($v1->decisions()->count())->toBe(1);
});

test('B: the Author cannot approve their own submission', function () {
    $v1 = paperFinch($this->workflow, $this->author);
    $this->workflow->submit($this->author, $v1);

    expect(fn () => $this->workflow->approve($this->author, $v1))
        ->toThrow(HttpException::class);

    expect($v1->fresh()->status)->toBe(InvoiceVersion::AWAITING_TEAM_LEAD)
        ->and($v1->decisions()->count())->toBe(1);
});

// ---------------------------------------------------------------
// C. Returns need a reason, and only one draft at a time
// ---------------------------------------------------------------

test('C: returning a version with a blank reason fails', function () {
    $v1 = paperFinch($this->workflow, $this->author);
    $this->workflow->submit($this->author, $v1);

    expect(fn () => $this->workflow->returnVersion($this->teamLead, $v1, '   '))
        ->toThrow(ValidationException::class);

    expect($v1->fresh()->status)->toBe(InvoiceVersion::AWAITING_TEAM_LEAD)
        ->and($v1->decisions()->where('action', Decision::RETURNED)->exists())->toBeFalse();
});

test('C: a valid return allows the next draft, and repeating it cannot make two drafts', function () {
    $v1 = returnedV1($this->workflow, $this->author, $this->teamLead, $this->finance);

    $this->workflow->createNextVersion($this->author, $v1);

    // A second click on "create v2"
    expect(fn () => $this->workflow->createNextVersion($this->author, $v1))
        ->toThrow(ValidationException::class);

    expect(InvoiceVersion::where('invoice_id', $v1->invoice_id)
        ->where('status', InvoiceVersion::DRAFT)
        ->count())->toBe(1);
});

test('C: the database itself blocks a second open version', function () {
    $v1 = paperFinch($this->workflow, $this->author); // v1 is an open draft

    // the database refuses a second open version
    expect(fn () => InvoiceVersion::create([
        'invoice_id' => $v1->invoice_id,
        'version_number' => 2,
        'supplier' => 'Paper Finch',
        'description' => 'Notebooks',
        'quantity' => 8,
        'unit_price_sen' => 1250,
        'total_sen' => 10000,
        'status' => InvoiceVersion::DRAFT,
        'created_by' => $this->author->id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

// ---------------------------------------------------------------
// D. Full approval of v2, with no duplicate or stale decisions
// ---------------------------------------------------------------

test('D: v2 needs its own Team Lead approval, then both reviews lead to final approval', function () {
    $v1 = returnedV1($this->workflow, $this->author, $this->teamLead, $this->finance);
    $v2 = $this->workflow->createNextVersion($this->author, $v1);
    $this->workflow->updateDraft($this->author, $v2, eightNotebooks());
    $this->workflow->submit($this->author, $v2);

    // Finance cannot skip the Team Lead on v2
    expect(fn () => $this->workflow->approve($this->finance, $v2))
        ->toThrow(ValidationException::class);

    $this->workflow->approve($this->teamLead, $v2);
    $this->workflow->approve($this->finance, $v2);

    $v2 = $v2->fresh();
    expect($v2->status)->toBe(InvoiceVersion::APPROVED)
        ->and($v2->total_sen)->toBe(10000)
        ->and($v2->decisions->pluck('action')->all())->toBe([
            Decision::SUBMITTED,
            Decision::TEAM_LEAD_APPROVED,
            Decision::FINANCE_APPROVED,
        ]);
});

test('D: repeating a decision does not add a duplicate approval', function () {
    $v1 = paperFinch($this->workflow, $this->author);
    $this->workflow->submit($this->author, $v1);
    $this->workflow->approve($this->teamLead, $v1);


    expect(fn () => $this->workflow->approve($this->teamLead, $v1))
        ->toThrow(ValidationException::class);

    expect($v1->decisions()->where('action', Decision::TEAM_LEAD_APPROVED)->count())->toBe(1);
});

test('D: a decision on old v1 (stale tab) cannot change v2', function () {
    $v1 = returnedV1($this->workflow, $this->author, $this->teamLead, $this->finance);
    $v2 = $this->workflow->createNextVersion($this->author, $v1);
    $this->workflow->submit($this->author, $v2);

    // Team Lead clicks approve on a tab still showing v1
    expect(fn () => $this->workflow->approve($this->teamLead, $v1))
        ->toThrow(ValidationException::class);

    expect($v1->fresh()->status)->toBe(InvoiceVersion::RETURNED)
        ->and($v1->decisions()->count())->toBe(3)
        ->and($v2->fresh()->status)->toBe(InvoiceVersion::AWAITING_TEAM_LEAD)
        ->and($v2->decisions()->count())->toBe(1);
});
