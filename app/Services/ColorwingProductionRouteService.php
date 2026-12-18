<?php

namespace App\Services;

use App\Http\Controllers\ColorWingController;
use App\Http\Controllers\CombinationController;
use App\Models\Facility;
use App\Models\UsCustomerOrder;
use App\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ColorwingProductionRouteService
{
    public const CLIQ_CHANNEL_ID = 'P5692462000007661030';

    public function ensureColumns(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }

        $columns = [
            'colorwing_route' => function (Blueprint $table) {
                $table->unsignedTinyInteger('colorwing_route')->nullable();
            },
            'colorwing_route_by' => function (Blueprint $table) {
                $table->unsignedInteger('colorwing_route_by')->nullable();
            },
            'colorwing_route_at' => function (Blueprint $table) {
                $table->dateTime('colorwing_route_at')->nullable();
            },
            'colorwing_dev_pending' => function (Blueprint $table) {
                $table->unsignedTinyInteger('colorwing_dev_pending')->nullable();
            },
            'colorwing_dev_cleared_at' => function (Blueprint $table) {
                $table->dateTime('colorwing_dev_cleared_at')->nullable();
            },
            'colorwing_dev_cleared_by' => function (Blueprint $table) {
                $table->unsignedInteger('colorwing_dev_cleared_by')->nullable();
            },
            'colorwing_auto_status' => function (Blueprint $table) {
                $table->string('colorwing_auto_status', 32)->nullable();
            },
            'colorwing_auto_message' => function (Blueprint $table) {
                $table->text('colorwing_auto_message')->nullable();
            },
        ];

        $missing = [];
        foreach ($columns as $name => $adder) {
            if (!Schema::hasColumn('us_customer_order', $name)) {
                $missing[$name] = $adder;
            }
        }

        if ($missing !== []) {
            Schema::table('us_customer_order', function (Blueprint $table) use ($missing) {
                foreach ($missing as $adder) {
                    $adder($table);
                }
            });
        }

        $ready = true;
    }

    public function canMarkRoute(): bool
    {
        return checkUserRoles('design-manager', 'admin', 'qac');
    }

    public function mark(Pdf $pdf, bool $go): array
    {
        $this->ensureColumns();

        if (!$this->canMarkRoute()) {
            return ['code' => 403, 'status' => 'error', 'message' => 'Only QAC can mark Colorwing.'];
        }

        if ((int) $pdf->ap_status !== 2) {
            return ['code' => 422, 'status' => 'error', 'message' => 'QC is not complete on this order yet.'];
        }

        $order = $pdf->usCustomerOrder;
        if (!$order) {
            return ['code' => 404, 'status' => 'error', 'message' => 'Order not found.'];
        }

        if ((int) $order->new_status === 3) {
            return ['code' => 422, 'status' => 'error', 'message' => 'This order is already in production.'];
        }

        if ($order->colorwing_route !== null && $order->colorwing_route !== '') {
            return ['code' => 422, 'status' => 'error', 'message' => 'Colorwing decision is already saved.'];
        }

        $order->colorwing_route = $go ? 1 : 0;
        $order->colorwing_route_by = Auth::id();
        $order->colorwing_route_at = now();
        $order->save();

        if ($go) {
            $pdf->loadMissing('customer');
            $this->notifyColorwingYes($order, $pdf);
        }

        return [
            'code' => 200,
            'status' => 'success',
            'message' => $go
                ? 'Marked for Colorwing. Message sent to the group.'
                : 'Saved. This order will not go to Colorwing.',
        ];
    }

    public function applyUsaAndFacility(UsCustomerOrder $order): void
    {
        $this->ensureColumns();
        if ((int) $order->colorwing_route !== 1) {
            return;
        }

        $order->country = 3;
        try {
            $order->facility_id = $this->colorwingFacilityId();
        } catch (\Throwable $e) {
            Log::error('Colorwing facility lookup failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
            $order->facility_id = 3;
        }
    }

    public function sendMarkedOrder(UsCustomerOrder $order): ?string
    {
        $this->ensureColumns();
        $order->refresh();

        if ((int) $order->colorwing_route !== 1) {
            return null;
        }

        if (!empty($order->color_wing_order_id)) {
            $status = 'sent';
            $message = 'Already sent to Colorwing.';
        } else {
            $result = $this->sendToColorwing($order);
            $status = ($result['status'] ?? '') === 'success' ? 'sent' : 'failed';
            $message = (string) ($result['message'] ?? 'Colorwing send failed.');
            $order->refresh();
        }

        $order->colorwing_dev_pending = 1;
        $order->colorwing_dev_cleared_at = null;
        $order->colorwing_dev_cleared_by = null;
        $order->colorwing_auto_status = $status;
        $order->colorwing_auto_message = mb_substr($message, 0, 2000);
        $order->save();

        if ($status === 'sent') {
            return 'USA flag and Colorwing facility were set, and the order was sent to Colorwing.';
        }

        return 'USA flag and Colorwing facility were set. Colorwing send needs a developer check: ' . $message;
    }

    public function clear(Pdf $pdf): array
    {
        $this->ensureColumns();

        if (!checkUserRoles('admin', 'developer')) {
            return ['code' => 403, 'status' => 'error', 'message' => 'Only admin or a developer can clear this.'];
        }

        $order = $pdf->usCustomerOrder;
        if (!$order || (int) $order->colorwing_dev_pending !== 1 || !empty($order->colorwing_dev_cleared_at)) {
            return ['code' => 404, 'status' => 'error', 'message' => 'This order is not in the Colorwing pending list.'];
        }

        $order->colorwing_dev_pending = 0;
        $order->colorwing_dev_cleared_at = now();
        $order->colorwing_dev_cleared_by = Auth::id();
        $order->save();

        return ['code' => 200, 'status' => 'success', 'message' => 'Cleared from Colorwing pending.'];
    }

    private function notifyColorwingYes(UsCustomerOrder $order, Pdf $pdf): void
    {
        $user = Auth::user();
        $customer = optional($pdf->customer)->company_name ?: optional($order->customer)->company_name;
        $message = "*Colorwing*\n"
            . 'Order: ' . $order->order_ref . "\n"
            . 'Job: ' . $pdf->name . "\n"
            . 'Customer: ' . ($customer ?: '-') . "\n"
            . "This order will go to Colorwing.\n"
            . 'Marked by: ' . ($user->name ?? 'QAC');

        try {
            zohoCliqSendTextMessageInChannel(self::CLIQ_CHANNEL_ID, $message);
        } catch (\Throwable $e) {
            Log::error('Colorwing route Cliq failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
        }
    }

    private function colorwingFacilityId(): int
    {
        $facility = Facility::query()
            ->where('is_active', 1)
            ->where(function ($query) {
                $query->where('code', 'colorwing')
                    ->orWhere('name', 'like', '%colorwing%')
                    ->orWhere('name', 'like', '%color wing%');
            })
            ->orderByRaw("CASE WHEN region = 'usa' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        return $facility ? (int) $facility->id : 3;
    }

    private function sendToColorwing(UsCustomerOrder $order): array
    {
        $order->loadMissing('queryDetail');
        if ((int) optional($order->queryDetail)->type === 1) {
            return $this->sendFoldingToColorwing($order);
        }

        try {
            $result = app(ColorWingController::class)->sendOrderColorWing($order->id, true);
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            if (!is_array($result)) {
                return ['status' => 'error', 'message' => 'Colorwing send failed.'];
            }

            return [
                'status' => $result['status'] ?? 'error',
                'message' => $result['message'] ?? 'Colorwing send failed.',
            ];
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Auto Colorwing send failed: ' . $e->getMessage(), ['order_id' => $order->id]);

            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    private function sendFoldingToColorwing(UsCustomerOrder $order): array
    {
        try {
            $request = Request::create('/', 'POST');
            $request->attributes->set('colorwing_internal', true);
            $response = app(CombinationController::class)->sendOrderToColorwing($order->id, $request);
            $data = json_decode($response->getContent(), true);
            if (!is_array($data)) {
                return ['status' => 'error', 'message' => 'Colorwing folding send failed.'];
            }

            return [
                'status' => $data['status'] ?? 'error',
                'message' => $data['message'] ?? 'Colorwing folding send failed.',
            ];
        } catch (\Throwable $e) {
            Log::error('Auto Colorwing folding send failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);

            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }
}
