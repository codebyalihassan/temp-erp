<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class PaymentTerm extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $table = 'payment_terms';

    protected $fillable = [
        'name',
        'customer_display_name',
        'due_days',
        'payment_type',
        'percent_required',
        'before_production_percent',
        'before_production_any',
        'before_shipment_percent',
        'after_ship_credit_days',
        'after_delivered',
        'deliver_days',
        'status',
    ];

    protected $casts = [
        'due_days' => 'integer',
        'percent_required' => 'float',
        'before_production_percent' => 'float',
        'before_production_any' => 'boolean',
        'before_shipment_percent' => 'float',
        'after_ship_credit_days' => 'integer',
        'after_delivered' => 'boolean',
        'deliver_days' => 'integer',
        'status' => 'integer',
    ];

    /** Used for customers.credit_limit bounds (not a payment_terms column). */
    public const CREDIT_LIMIT_FLOOR = 0;
    public const CREDIT_LIMIT_CEILING = 300000;

    public const TYPE_NO_PAYMENT = 'no_payment';
    public const TYPE_PARTIAL = 'partial';
    public const TYPE_HALF = 'half';
    public const TYPE_FULL = 'full';
    public const TYPE_COD = 'cod';
    public const TYPE_CREDIT = 'credit';
    public const TYPE_SPLIT = 'split';
    public const TYPE_DEPOSIT_CREDIT = 'deposit_credit';

    public static function paymentTypes(): array
    {
        return [
            self::TYPE_NO_PAYMENT => 'No Payment',
            self::TYPE_FULL => 'Full Payment',
            self::TYPE_PARTIAL => 'Partial Payment',
            self::TYPE_COD => 'COD',
            self::TYPE_HALF => 'Half Payment (50% prod, 100% ship)',
            self::TYPE_CREDIT => 'Credit / Net days',
            self::TYPE_DEPOSIT_CREDIT => 'Deposit + Credit (e.g. 50% prod, Net 15)',
            self::TYPE_SPLIT => 'Split (e.g. 50 / 50 before ship)',
        ];
    }

    /** Legacy types still evaluated for old customers.terms values. */
    public static function allPaymentTypes(): array
    {
        return [
            self::TYPE_NO_PAYMENT => 'No Payment',
            self::TYPE_PARTIAL => 'Partial Payment',
            self::TYPE_HALF => 'Half Payment',
            self::TYPE_FULL => 'Full Payment',
            self::TYPE_COD => 'COD',
            self::TYPE_CREDIT => 'Credit / Net days',
            self::TYPE_DEPOSIT_CREDIT => 'Deposit + Credit',
            self::TYPE_SPLIT => 'Split',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }

    /**
     * Map legacy payment_terms rows (IDs 1–9 and old type/due_days) onto the schedule columns.
     */
    public static function scheduleFromLegacy($row): array
    {
        $id = (int) ($row->id ?? 0);
        $type = (string) ($row->payment_type ?? '');
        $dueDays = isset($row->due_days) && $row->due_days !== null ? (int) $row->due_days : null;
        $percent = isset($row->percent_required) && $row->percent_required !== null
            ? (float) $row->percent_required
            : null;

        $netDaysById = [
            6 => 15,
            7 => 30,
            8 => 45,
            9 => 60,
        ];

        $empty = [
            'before_production_percent' => 0,
            'before_production_any' => 0,
            'before_shipment_percent' => 0,
            'after_ship_credit_days' => null,
            'after_delivered' => 0,
            'deliver_days' => null,
        ];

        if ($id === 1 || $type === self::TYPE_NO_PAYMENT) {
            return array_merge($empty, [
                'payment_type' => self::TYPE_NO_PAYMENT,
                'percent_required' => null,
                'due_days' => null,
            ]);
        }

        if (isset($netDaysById[$id]) || $type === self::TYPE_CREDIT) {
            $days = $netDaysById[$id] ?? ($dueDays && $dueDays > 0 ? $dueDays : 15);
            return array_merge($empty, [
                'due_days' => $days,
                'after_ship_credit_days' => $days,
                'payment_type' => self::TYPE_CREDIT,
                'percent_required' => null,
            ]);
        }

        if ($dueDays && $dueDays > 0 && in_array($type, [self::TYPE_FULL, ''], true) && $id !== 4) {
            return array_merge($empty, [
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays,
                'payment_type' => self::TYPE_CREDIT,
                'percent_required' => null,
            ]);
        }

        if ($id === 2 || $type === self::TYPE_PARTIAL) {
            return array_merge($empty, [
                'before_production_any' => 1,
                'before_shipment_percent' => 100,
                'payment_type' => self::TYPE_PARTIAL,
                'percent_required' => null,
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays && $dueDays > 0 ? $dueDays : null,
            ]);
        }

        if ($id === 3 || $type === self::TYPE_HALF) {
            $prod = $percent !== null ? $percent : 50.0;
            return array_merge($empty, [
                'before_production_percent' => $prod,
                'before_shipment_percent' => 100,
                'payment_type' => self::TYPE_HALF,
                'percent_required' => $prod,
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays && $dueDays > 0 ? $dueDays : null,
            ]);
        }

        if ($type === self::TYPE_DEPOSIT_CREDIT) {
            $prod = $percent !== null ? $percent : 50.0;
            $days = $dueDays && $dueDays > 0 ? $dueDays : 15;
            return array_merge($empty, [
                'before_production_percent' => $prod,
                'before_shipment_percent' => 0,
                'payment_type' => self::TYPE_DEPOSIT_CREDIT,
                'percent_required' => $prod,
                'due_days' => $days,
                'after_ship_credit_days' => $days,
            ]);
        }

        if ($id === 5 || $type === self::TYPE_COD) {
            return array_merge($empty, [
                'before_shipment_percent' => 100,
                'payment_type' => self::TYPE_COD,
                'percent_required' => null,
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays && $dueDays > 0 ? $dueDays : null,
            ]);
        }

        if ($id === 4 || $type === self::TYPE_FULL) {
            $prod = $percent !== null ? $percent : 100.0;
            return array_merge($empty, [
                'before_production_percent' => $prod,
                'before_shipment_percent' => 0,
                'payment_type' => self::TYPE_FULL,
                'percent_required' => $prod,
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays && $dueDays > 0 ? $dueDays : null,
            ]);
        }

        if ($dueDays && $dueDays > 0) {
            return array_merge($empty, [
                'due_days' => $dueDays,
                'after_ship_credit_days' => $dueDays,
                'payment_type' => $type ?: self::TYPE_CREDIT,
                'percent_required' => $percent,
            ]);
        }

        return array_merge($empty, [
            'payment_type' => $type ?: self::TYPE_FULL,
            'percent_required' => $percent,
            'due_days' => $dueDays,
        ]);
    }

    public static function applyLegacySchedulesToExistingRows(): int
    {
        $updated = 0;
        $rows = static::withTrashed()->orderBy('id')->get();
        foreach ($rows as $row) {
            if (!$row->scheduleColumnsUnset()) {
                continue;
            }
            $data = static::scheduleFromLegacy($row);
            $row->fill($data);
            if ($row->isDirty()) {
                $row->save();
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * True when the newer schedule columns were never filled (typical for legacy IDs 1–5).
     */
    public function scheduleColumnsUnset(): bool
    {
        return $this->before_production_percent === null
            && $this->before_shipment_percent === null
            && $this->after_ship_credit_days === null
            && empty($this->before_production_any)
            && empty($this->after_delivered);
    }

    /**
     * Schedule values for UI: DB columns when set, otherwise legacy type/id mapping.
     */
    public function scheduleForDisplay(): array
    {
        if (!$this->scheduleColumnsUnset()) {
            return [
                'due_days' => $this->due_days,
                'before_production_percent' => $this->before_production_percent,
                'before_production_any' => !empty($this->before_production_any),
                'before_shipment_percent' => $this->before_shipment_percent,
                'after_ship_credit_days' => $this->after_ship_credit_days,
                'after_delivered' => !empty($this->after_delivered),
                'deliver_days' => $this->deliver_days,
            ];
        }

        $legacy = self::scheduleFromLegacy($this);

        return [
            'due_days' => $legacy['due_days'] ?? $this->due_days,
            'before_production_percent' => $legacy['before_production_percent'] ?? null,
            'before_production_any' => !empty($legacy['before_production_any']),
            'before_shipment_percent' => $legacy['before_shipment_percent'] ?? null,
            'after_ship_credit_days' => $legacy['after_ship_credit_days'] ?? null,
            'after_delivered' => !empty($legacy['after_delivered']),
            'deliver_days' => $legacy['deliver_days'] ?? null,
        ];
    }

    public function getPaymentTypeLabelAttribute(): string
    {
        return self::allPaymentTypes()[$this->payment_type]
            ?? ucfirst(str_replace('_', ' ', (string) $this->payment_type));
    }

    public function isNoPayment(): bool
    {
        return $this->payment_type === self::TYPE_NO_PAYMENT;
    }

    /**
     * Legacy partial only (not COD).
     */
    public function isPartialLike(): bool
    {
        return $this->payment_type === self::TYPE_PARTIAL || !empty($this->before_production_any);
    }

    public function isCod(): bool
    {
        return $this->payment_type === self::TYPE_COD;
    }

    public function isFull(): bool
    {
        return $this->payment_type === self::TYPE_FULL;
    }

    public function isCredit(): bool
    {
        return $this->payment_type === self::TYPE_CREDIT;
    }

    /**
     * No amount due before production or shipment tag (Net / no-pay).
     * Driven by type + schedule, not payment_terms.id.
     */
    public function isOpenAccountCredit(): bool
    {
        if ($this->isNoPayment() || $this->isCredit()) {
            return true;
        }

        return $this->afterShipCreditDays() !== null
            && $this->productionPercentRequired() <= 0
            && $this->shipmentPercentRequired() <= 0
            && empty($this->before_production_any);
    }

    public static function typeIsOpenAccount(?string $type): bool
    {
        return in_array((string) $type, [self::TYPE_CREDIT, self::TYPE_NO_PAYMENT], true);
    }

    /**
     * Credit-period terms: packing-list / delivery overdue hold is separate.
     */
    public function hasDueDays(): bool
    {
        return $this->afterShipCreditDays() !== null || $this->deliverDays() !== null;
    }

    public function afterShipCreditDays(): ?int
    {
        if ($this->after_ship_credit_days !== null && (int) $this->after_ship_credit_days > 0) {
            return (int) $this->after_ship_credit_days;
        }
        return null;
    }

    public function usesAfterDeliveredClock(): bool
    {
        return !empty($this->after_delivered) && $this->deliverDays() !== null;
    }

    public function deliverDays(): ?int
    {
        if ($this->deliver_days !== null && (int) $this->deliver_days > 0) {
            return (int) $this->deliver_days;
        }
        return null;
    }

    /**
     * Aging due-date clock for every payment term type (including legacy IDs).
     * After-ship / due_days → ship date. After-delivered → delivery date.
     * 0 after-ship days does not compete with an after-delivery clock.
     * Prepaid / COD / split / full with no credit days → due on ship date (same day).
     *
     * @return array{ship_days: ?int, deliver_days: ?int}
     */
    public function agingClock(): array
    {
        $schedule = $this->scheduleForDisplay();
        $shipDays = null;
        $deliverDays = null;

        if ($schedule['after_ship_credit_days'] !== null && $schedule['after_ship_credit_days'] !== ''
            && (int) $schedule['after_ship_credit_days'] > 0) {
            $shipDays = (int) $schedule['after_ship_credit_days'];
        } elseif (
            empty($schedule['after_delivered'])
            && !empty($schedule['due_days'])
            && (int) $schedule['due_days'] > 0
        ) {
            $shipDays = (int) $schedule['due_days'];
        }

        if (!empty($schedule['after_delivered'])) {
            $deliverDays = $schedule['deliver_days'] !== null && $schedule['deliver_days'] !== ''
                ? (int) $schedule['deliver_days']
                : 0;
        }

        // 0 after-ship days is "no ship credit", not a same-day due date.
        // A same-day ship clock always falls before delivery + N and would mark
        // a 30-days-after-delivery account late on the ship date.
        if ($shipDays === null && $deliverDays === null) {
            $shipDays = 0;
        }

        return [
            'ship_days' => $shipDays,
            'deliver_days' => $deliverDays,
        ];
    }

    /**
     * % required before Send to Production.
     * Configured schedule wins. 0 = credit at this stage.
     */
    public function productionPercentRequired(): float
    {
        if ($this->before_production_percent !== null) {
            return (float) $this->before_production_percent;
        }
        if (!empty($this->before_production_any)) {
            return 0.01;
        }
        if ($this->isCod() || $this->isNoPayment()) {
            return 0.0;
        }
        if ($this->payment_type === self::TYPE_HALF) {
            return $this->percent_required !== null ? (float) $this->percent_required : 50.0;
        }
        if ($this->isFull()) {
            return 100.0;
        }
        if ($this->payment_type === self::TYPE_PARTIAL) {
            return 0.01;
        }
        if ($this->afterShipCreditDays() !== null || $this->usesAfterDeliveredClock()) {
            return 0.0;
        }
        return 0.0;
    }

    /**
     * Extra % required at shipment (in addition to production %), or cumulative if already >= production.
     */
    public function shipmentSlicePercent(): float
    {
        if ($this->before_shipment_percent !== null) {
            return (float) $this->before_shipment_percent;
        }
        return 0.0;
    }

    /**
     * Cumulative % required before Shipment Tag.
     * 50 + 50 => 100. Full 100 + 0 => 100. COD 0 + 100 => 100.
     */
    public function shipmentPercentRequired(): float
    {
        $prod = $this->productionPercentRequired();
        if ($prod < 1 && !empty($this->before_production_any)) {
            $prod = 0.0;
        }

        if ($this->before_shipment_percent !== null) {
            $ship = (float) $this->before_shipment_percent;
            // Deposit + credit: remaining balance is Net days after ship, not due at shipment.
            if ($this->payment_type === self::TYPE_DEPOSIT_CREDIT || ($this->afterShipCreditDays() !== null && $ship <= 0)) {
                return $prod;
            }
            $sum = $prod + $ship;
            if ($sum <= 100.009) {
                return $sum;
            }
            return $ship;
        }

        if ($this->payment_type === self::TYPE_DEPOSIT_CREDIT) {
            return $prod;
        }

        if ($this->isCod() || $this->isFull() || $this->payment_type === self::TYPE_PARTIAL || $this->payment_type === self::TYPE_HALF) {
            return 100.0;
        }
        if ($this->isNoPayment()) {
            return 0.0;
        }
        if ($this->afterShipCreditDays() !== null || $this->usesAfterDeliveredClock()) {
            return $prod;
        }
        return 100.0;
    }

    protected function meetsPercent($total, $amountReceived, float $percent): bool
    {
        $total = (float) $total;
        $amountReceived = (float) $amountReceived;
        if ($total <= 0) {
            return true;
        }
        if ($percent <= 0) {
            return true;
        }
        if (!empty($this->before_production_any) && $percent < 1) {
            return $amountReceived > 0;
        }
        if ($this->payment_type === self::TYPE_PARTIAL && $percent < 1) {
            return $amountReceived > 0;
        }
        $required = ($total / 100) * $percent;
        return $amountReceived + 0.009 >= $required;
    }

    /**
     * Production payment gate.
     */
    public function evaluatePaymentStatus($total, $amountReceived, $verified = null): ?string
    {
        $total = (float) $total;
        $amountReceived = (float) $amountReceived;

        if ($total == 0 || $this->isNoPayment()) {
            return 'Payment Appproved';
        }

        if (!empty($this->before_production_any)) {
            return $amountReceived > 0 ? 'Payment Appproved' : 'Payment Pending';
        }

        $percent = $this->productionPercentRequired();
        if ($percent <= 0) {
            return 'Payment Appproved';
        }

        return $this->meetsPercent($total, $amountReceived, $percent)
            ? 'Payment Appproved'
            : 'Payment Pending';
    }

    /**
     * Shipment tag payment gate.
     */
    public function evaluateShipmentPaymentStatus($total, $amountReceived): ?string
    {
        $total = (float) $total;
        $amountReceived = (float) $amountReceived;

        if ($total == 0 || $this->isNoPayment()) {
            return 'Payment Appproved';
        }

        $percent = $this->shipmentPercentRequired();
        if ($percent <= 0) {
            return 'Payment Appproved';
        }

        return $this->meetsPercent($total, $amountReceived, $percent)
            ? 'Payment Appproved'
            : 'Payment Pending';
    }

    public function productionRequirementLabel(): string
    {
        if (!empty($this->before_production_any)) {
            return 'Any payment before production';
        }
        $pct = $this->productionPercentRequired();
        if ($pct <= 0) {
            return 'No payment required before production';
        }
        return rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') . '% before production';
    }

    public function shipmentRequirementLabel(): string
    {
        $pct = $this->shipmentPercentRequired();
        if ($pct <= 0) {
            return 'No payment required before shipment';
        }
        return rtrim(rtrim(number_format($pct, 2, '.', ''), '0'), '.') . '% before shipment';
    }

    public function scheduleSummary(): string
    {
        $bits = [];
        $bits[] = $this->productionRequirementLabel();
        $shipSlice = $this->shipmentSlicePercent();
        if ($shipSlice > 0) {
            $bits[] = rtrim(rtrim(number_format($shipSlice, 2, '.', ''), '0'), '.') . '% before shipment';
        } elseif ($this->shipmentPercentRequired() > $this->productionPercentRequired()) {
            $bits[] = $this->shipmentRequirementLabel();
        }
        $afterShip = $this->afterShipCreditDays();
        if ($afterShip !== null) {
            $bits[] = $afterShip . ' days after ship';
        }
        if (!empty($this->after_delivered)) {
            $del = $this->deliverDays();
            $bits[] = $del ? ($del . ' days after delivery') : 'After delivered';
        }
        return implode(' · ', $bits);
    }
}
