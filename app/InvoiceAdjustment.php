<?php

namespace App;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Contracts\Auditable;

class InvoiceAdjustment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const TYPE_DISCOUNT = 1;
    public const TYPE_EXPEDITE_SHIPMENT = 2;
    public const TYPE_BOTH = 3;

    /** Same codes as invoice_discounts: 0 pending, 1 rejected, 2 approved; 3 = removed after request/apply */
    public const STATUS_PENDING = 0;
    public const STATUS_REJECTED = 1;
    public const STATUS_APPROVED = 2;
    public const STATUS_REMOVED = 3;

    /** Default: Manager → IT → Accounts Manager (final) */
    public const DEFAULT_SEQUENCE = ['supervisor', 'it_manager', 'accounts-manager'];

    /** When invoice sale rep has e_com_user: Ecom Manager → IT → Accounts Manager */
    public const ECOM_SEQUENCE = ['ecom-sales-supervisor', 'it_manager', 'accounts-manager'];

    /** Manager roles that can be skipped when invoice is unpaid and not in Odoo */
    public const MANAGER_ROLES = ['supervisor', 'ecom-sales-supervisor'];

    protected $fillable = [
        'invoice_id',
        'adjustment_type',
        'line_items',
        'amount',
        'total',
        'remaining',
        'attachment',
        'comments',
        'created_by',
        'approved_by',
        'status',
        'approval_sequence',
        'current_step',
        'approval_log',
    ];

    protected $casts = [
        'amount' => 'float',
        'total' => 'float',
        'remaining' => 'float',
        'adjustment_type' => 'integer',
        'status' => 'integer',
        'current_step' => 'integer',
    ];

    public static function typeLabels(): array
    {
        return [
            self::TYPE_DISCOUNT => 'Discount',
            self::TYPE_EXPEDITE_SHIPMENT => 'Expedite / Shipment Charges',
            self::TYPE_BOTH => 'Discount + Expedite / Shipment',
        ];
    }

    public static function roleLabels(): array
    {
        return [
            'supervisor' => 'Manager',
            'ecom-sales-supervisor' => 'Manager',
            'it_manager' => 'IT Manager',
            'accounts-manager' => 'Accounts Manager',
        ];
    }

    /**
     * Approval chain based on invoice sale representative (not the requesting user).
     * e_com_user sale reps use ECOM_SEQUENCE; everyone else uses DEFAULT_SEQUENCE.
     * When invoice is unpaid and not in Odoo: skip Manager + Accounts → IT only.
     */
    public static function sequenceForInvoice(?Invoice $invoice): array
    {
        $saleRepId = (int) optional(optional($invoice)->customer)->sale_representative ?? (int) optional($invoice)->sale_rep;
        $sequence = self::DEFAULT_SEQUENCE;
        if ($saleRepId > 0) {
            $isEcomSaleRep = User::withoutGlobalScopes()
                ->where('id', $saleRepId)
                ->whereHas('roles', function ($q) {
                    $q->where('name', 'e_com_user');
                })
                ->exists();

            if ($isEcomSaleRep) {
                $sequence = self::ECOM_SEQUENCE;
            }
        }

        if (!self::invoiceRequiresManagerAndAccounts($invoice)) {
            $skip = array_merge(self::MANAGER_ROLES, ['accounts-manager']);
            $sequence = array_values(array_filter($sequence, function ($role) use ($skip) {
                return !in_array($role, $skip, true);
            }));
        }

        return $sequence;
    }

    /** All roles that can appear in any adjustment approval sequence. */
    public static function allApproverRoles(): array
    {
        return array_values(array_unique(array_merge(self::DEFAULT_SEQUENCE, self::ECOM_SEQUENCE)));
    }

    public function typeLabel(): string
    {
        return self::typeLabels()[$this->adjustment_type] ?? 'Unknown';
    }

    /**
     * Line items for this single approval request.
     * Legacy rows (no line_items) are normalized from adjustment_type + amount.
     *
     * @return list<array{adjustment_type:int,amount:float,comments:?string,attachment:?string}>
     */
    public function lineItems(): array
    {
        $decoded = json_decode($this->line_items ?? '[]', true);
        if (is_array($decoded) && !empty($decoded)) {
            $items = [];
            foreach ($decoded as $row) {
                $type = (int) ($row['adjustment_type'] ?? 0);
                if (!in_array($type, [self::TYPE_DISCOUNT, self::TYPE_EXPEDITE_SHIPMENT], true)) {
                    continue;
                }
                $items[] = [
                    'adjustment_type' => $type,
                    'amount' => abs((float) ($row['amount'] ?? 0)),
                    'comments' => isset($row['comments']) ? (string) $row['comments'] : null,
                    'attachment' => !empty($row['attachment']) ? (string) $row['attachment'] : null,
                ];
            }

            return $items;
        }

        $legacyType = (int) $this->adjustment_type;
        if (in_array($legacyType, [self::TYPE_DISCOUNT, self::TYPE_EXPEDITE_SHIPMENT], true)) {
            return [[
                'adjustment_type' => $legacyType,
                'amount' => abs((float) $this->amount),
                'comments' => $this->comments,
                'attachment' => $this->attachment,
            ]];
        }

        return [];
    }

    public function discountAmount(): ?float
    {
        foreach ($this->lineItems() as $item) {
            if ((int) $item['adjustment_type'] === self::TYPE_DISCOUNT) {
                return abs((float) $item['amount']);
            }
        }

        return null;
    }

    public function shipmentAmount(): ?float
    {
        foreach ($this->lineItems() as $item) {
            if ((int) $item['adjustment_type'] === self::TYPE_EXPEDITE_SHIPMENT) {
                return abs((float) $item['amount']);
            }
        }

        return null;
    }

    public function includedTypes(): array
    {
        return array_values(array_unique(array_map(function ($item) {
            return (int) $item['adjustment_type'];
        }, $this->lineItems())));
    }

    public function includesDiscount(): bool
    {
        return in_array(self::TYPE_DISCOUNT, $this->includedTypes(), true);
    }

    public function includesShipment(): bool
    {
        return in_array(self::TYPE_EXPEDITE_SHIPMENT, $this->includedTypes(), true);
    }

    /**
     * Project invoice total after applying requested adjustment lines.
     * Requested discount/shipping are ADDITIVE on top of amounts already on the invoice.
     * Types not in the request leave existing invoice discount/shipping unchanged.
     *
     * $existingDiscount / $existingShipping are kept for call-site compatibility;
     * $invoiceTotal is assumed to already reflect those existing amounts.
     */
    public static function projectInvoiceTotal(
        float $invoiceTotal,
        float $existingDiscount,
        float $existingShipping,
        float $requestedDiscount,
        float $requestedShipping,
        bool $applyDiscount,
        bool $applyShipping
    ): float {
        $result = $invoiceTotal;
        if ($applyDiscount) {
            $result -= abs($requestedDiscount);
        }
        if ($applyShipping) {
            $result += abs($requestedShipping);
        }

        return max(0, $result);
    }

    public static function computeRemaining(float $invoiceTotal, float $discountAmount, float $shipmentAmount): float
    {
        return max(0, $invoiceTotal - abs($discountAmount) + abs($shipmentAmount));
    }

    /**
     * Remaining/total after this adjustment, preserving invoice columns not in the request.
     */
    public function projectedTotalForInvoice(?Invoice $invoice = null): float
    {
        $invoice = $invoice ?: $this->invoice;
        $invoiceTotal = (float) ($this->total ?? optional($invoice)->total ?? 0);
        $existingDiscount = (float) (optional($invoice)->discount_amount ?? 0);
        $existingShipping = (float) (optional($invoice)->shipping ?? 0);

        return self::projectInvoiceTotal(
            $invoiceTotal,
            $existingDiscount,
            $existingShipping,
            (float) ($this->discountAmount() ?? 0),
            (float) ($this->shipmentAmount() ?? 0),
            $this->includesDiscount(),
            $this->includesShipment()
        );
    }

    public static function resolveTypeFromItems(array $types): int
    {
        $types = array_values(array_unique(array_map('intval', $types)));
        $hasDiscount = in_array(self::TYPE_DISCOUNT, $types, true);
        $hasShipment = in_array(self::TYPE_EXPEDITE_SHIPMENT, $types, true);

        if ($hasDiscount && $hasShipment) {
            return self::TYPE_BOTH;
        }
        if ($hasShipment) {
            return self::TYPE_EXPEDITE_SHIPMENT;
        }

        return self::TYPE_DISCOUNT;
    }

    public function sequence(): array
    {
        $seq = json_decode($this->approval_sequence ?? '[]', true);
        if (!is_array($seq) || empty($seq)) {
            return self::DEFAULT_SEQUENCE;
        }

        return array_values($seq);
    }

    /**
     * Sequence for UI timeline — hides Manager/Accounts when not required
     * (unless that step was already acted on).
     */
    public function displaySequence(): array
    {
        $seq = $this->sequence();

        if (!$this->managerStepShouldDisplay()) {
            $seq = array_values(array_filter($seq, function ($role) {
                return !in_array($role, self::MANAGER_ROLES, true);
            }));
        }
        if (!$this->accountsStepShouldDisplay()) {
            $seq = array_values(array_filter($seq, function ($role) {
                return $role !== 'accounts-manager';
            }));
        }

        return $seq;
    }

    /**
     * Show Manager in the timeline only if required now, or already logged.
     */
    public function managerStepShouldDisplay(): bool
    {
        foreach ($this->approvalLog() as $entry) {
            if (in_array($entry['role'] ?? '', self::MANAGER_ROLES, true)) {
                return true;
            }
        }

        return self::invoiceRequiresManagerAndAccounts($this->invoice);
    }

    /**
     * Show Accounts in the timeline only if required now, or already logged.
     */
    public function accountsStepShouldDisplay(): bool
    {
        foreach ($this->approvalLog() as $entry) {
            if (($entry['role'] ?? '') === 'accounts-manager') {
                return true;
            }
        }

        return self::invoiceRequiresManagerAndAccounts($this->invoice);
    }

    public function currentRole(): ?string
    {
        if ((int) $this->status !== self::STATUS_PENDING) {
            return null;
        }
        $seq = $this->sequence();
        $step = (int) $this->current_step;

        return $seq[$step] ?? null;
    }

    public function currentRoleLabel(): string
    {
        $role = $this->currentRole();
        if (!$role) {
            return '—';
        }

        return self::roleLabels()[$role] ?? ucwords(str_replace(['-', '_'], ' ', $role));
    }

    public function isFinalStep(): bool
    {
        $seq = $this->sequence();
        $step = (int) $this->current_step;

        return $step >= (count($seq) - 1);
    }

    /**
     * Manager + Accounts are required when the invoice is paid (partial/full)
     * OR already sent to Odoo (odoo_id set). Otherwise only IT Manager is needed.
     */
    public static function invoiceRequiresManagerAndAccounts(?Invoice $invoice): bool
    {
        if (!$invoice) {
            return true;
        }

        $paymentStatus = (int) ($invoice->payment_status ?? 0);
        if (in_array($paymentStatus, [1, 2], true)) {
            return true;
        }

        try {
            $paidAmount = (float) $invoice->customer_payment_status_detail()
                ->where('amount', '>', 0)
                ->sum('amount');
            if ($paidAmount > 0) {
                return true;
            }
        } catch (\Throwable $e) {
            // Relation may be unavailable in some contexts; fall through.
        }

        return !empty($invoice->odoo_id);
    }

    /** @deprecated Use invoiceRequiresManagerAndAccounts() */
    public static function invoiceRequiresAccountsManager(?Invoice $invoice): bool
    {
        return self::invoiceRequiresManagerAndAccounts($invoice);
    }

    /**
     * Whether approving the current step should fully apply the adjustment.
     * IT Manager is final when Manager/Accounts are not required.
     */
    public function shouldFinalizeAfterCurrentApproval(?Invoice $invoice = null): bool
    {
        if ($this->isFinalStep()) {
            return true;
        }

        if ($this->currentRole() === 'it_manager') {
            return !self::invoiceRequiresManagerAndAccounts($invoice ?: $this->invoice);
        }

        return false;
    }

    /**
     * Raw stored sequence step (ignores display filtering).
     */
    public function rawCurrentRole(): ?string
    {
        if ((int) $this->status !== self::STATUS_PENDING) {
            return null;
        }

        $seq = json_decode($this->approval_sequence ?? '[]', true);
        if (!is_array($seq) || empty($seq)) {
            $seq = self::DEFAULT_SEQUENCE;
        }

        return $seq[(int) $this->current_step] ?? null;
    }

    public function canUserAct(?User $user = null): bool
    {
        if ((int) $this->status !== self::STATUS_PENDING) {
            return false;
        }

        $role = $this->currentRole();
        if (!$role) {
            return false;
        }

        // Strict: only the role for the current step (no admin bypass)
        return checkUserRoles($role);
    }

    /**
     * Visible to: creator, invoice sales person, current-step approver role, or admin (view only).
     */
    public function canUserView(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if (checkUserRoles('admin')) {
            return true;
        }

        if ((int) $this->created_by === (int) $user->id) {
            return true;
        }

        $saleRepId = (int) optional($this->invoice)->sale_rep;
        if ($saleRepId && $saleRepId === (int) $user->id) {
            return true;
        }

        // Current-step approvers must see the request to act
        return $this->canUserAct($user);
    }

    public function scopeVisibleToCurrentUser($query)
    {
        $user = Auth::user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        // if (checkUserRoles('admin')) {
        //     return $query;
        // }

        $userId = (int) $user->id;
        $roles = getUserRoles();
        $approverRoles = array_values(array_intersect($roles, self::allApproverRoles()));

        return $query->where(function ($q) use ($userId, $approverRoles) {
            $q->where('created_by', $userId)
                ->orWhereHas('invoice', function ($iq) use ($userId) {
                    $iq->where('sale_rep', $userId);
                });

            // Pending rows waiting on one of this user's approval roles (match stored sequence)
            if (!empty($approverRoles)) {
                foreach ($approverRoles as $role) {
                    $q->orWhere(function ($pq) use ($role) {
                        $pq->where('status', self::STATUS_PENDING)
                            ->whereRaw(
                                "JSON_UNQUOTE(JSON_EXTRACT(approval_sequence, CONCAT('$[', IFNULL(current_step, 0), ']'))) = ?",
                                [$role]
                            );
                    });
                }
            }
        });
    }

    public function approvalLog(): array
    {
        $log = json_decode($this->approval_log ?? '[]', true);

        return is_array($log) ? $log : [];
    }

    public function appendApprovalLog(array $entry): void
    {
        $log = $this->approvalLog();
        $log[] = $entry;
        $this->approval_log = json_encode($log);
    }

    /** Net signed impact: shipment adds, discount subtracts. */
    public function signedAmount(): float
    {
        return abs($this->shipmentAmount()) - abs($this->discountAmount());
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }
}
