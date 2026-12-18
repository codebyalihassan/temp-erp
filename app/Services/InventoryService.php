<?php

namespace App\Services;

use App\Mold;
use App\InventoryStock;
use App\InventoryTransaction;
use App\Models\UsCustomerOrder;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    /**
     * Adjust stock balances manually (Admin only).
     */
    public function adjustStock(int $moldId, int $newOnHand, int $userId, $remarks = '')
    {
        return DB::transaction(function () use ($moldId, $newOnHand, $userId, $remarks) {
            $stock = InventoryStock::where('mold_id', $moldId)->lockForUpdate()->first();
            if (!$stock) {
                $stock = new InventoryStock();
                $stock->mold_id = $moldId;
                $stock->on_hand_quantity = 0;
                $stock->reserved_quantity = 0;
                $stock->available_quantity = 0;
            }

            if ($newOnHand < 0) {
                throw new Exception("On-hand quantity cannot be negative.");
            }

            $newAvailable = $newOnHand - $stock->reserved_quantity;
            if ($newAvailable < 0) {
                throw new Exception("Adjustment would result in negative available stock. Currently reserved: {$stock->reserved_quantity}.");
            }

            $before = $stock->on_hand_quantity;
            $stock->on_hand_quantity = $newOnHand;
            $stock->available_quantity = $newAvailable;
            $stock->save();

            $InventoryTransaction = new InventoryTransaction();
            $InventoryTransaction->transaction_date = now();
            $InventoryTransaction->mold_id = $moldId;
            $InventoryTransaction->transaction_type = 'adjustment';
            $InventoryTransaction->reference_number = 'ADJ-' . time();
            $InventoryTransaction->quantity = $newOnHand - $before;
            $InventoryTransaction->balance_before = $before;
            $InventoryTransaction->balance_after = $newOnHand;
            $InventoryTransaction->user_id = $userId;
            $InventoryTransaction->remarks = $remarks ?: 'Manual stock adjustment.';
            $InventoryTransaction->save();

            return $stock;
        });
    }

    /**
     * Create reservation for an RFQ/Query.
     */
    public function reserveStock(?int $orderId, ?int $customerId, int $moldId, int $quantity, ?int $userId = null)
    {
        if ($orderId && $this->hasReservation($orderId, $moldId)) {
            return InventoryStock::where('mold_id', $moldId)->first();
        }

        return DB::transaction(function () use ($orderId, $customerId, $moldId, $quantity, $userId) {
            $stock = InventoryStock::where('mold_id', $moldId)->lockForUpdate()->first();

            if ($orderId && $this->hasReservation($orderId, $moldId)) {
                return $stock;
            }

            if (!$stock) {
                throw new Exception("Stock profile for this mold does not exist.");
            }

            if ($stock->available_quantity < $quantity) {
                throw new Exception("Insufficient stock available for reservation.");
            }

            $before = $stock->reserved_quantity;
            $stock->reserved_quantity += $quantity;
            $stock->available_quantity = $stock->on_hand_quantity - $stock->reserved_quantity;
            $stock->save();

            $InventoryTransaction = new InventoryTransaction();
            $InventoryTransaction->transaction_date = now();
            $InventoryTransaction->mold_id = $moldId;
            $InventoryTransaction->transaction_type = 'reservation';
            $InventoryTransaction->reference_number = $orderId;
            $InventoryTransaction->customer_id = $customerId;
            // $InventoryTransaction->query_id = $queryId;
            // $InventoryTransaction->query_detail_id = $queryDetailId;
            $InventoryTransaction->order_id = $orderId;
            $InventoryTransaction->quantity = $quantity;
            $InventoryTransaction->balance_before = $before;
            $InventoryTransaction->balance_after = $stock->reserved_quantity;
            $InventoryTransaction->user_id = $userId;
            $InventoryTransaction->remarks = "Reserved stock for Order ID: {$orderId}.";
            $InventoryTransaction->save();

            $mold = Mold::find($moldId);
            $orderRef = UsCustomerOrder::find($orderId)->order_ref;
            $message = "----*Stock Reserved*----\nMold: {$mold->ct_size}CT*\nOrder No: *{$orderRef}*\nQuantity: *{$quantity}*";
            zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
            return $stock;
        });
    }

    private function hasReservation(int $orderId, int $moldId): bool
    {
        $hasReservation = InventoryTransaction::where('order_id', $orderId)
            ->where('mold_id', $moldId)
            ->where('transaction_type', 'reservation')
            ->exists();
        if (!$hasReservation) {
            return false;
        }
        return !$this->reservationReleased($orderId, $moldId);
    }

    private function reservationReleased(int $orderId, int $moldId): bool
    {
        $lastReservation = InventoryTransaction::where('order_id', $orderId)
            ->where('mold_id', $moldId)
            ->where('transaction_type', 'reservation')
            ->orderBy('id', 'desc')
            ->first();

        return InventoryTransaction::where('order_id', $orderId)
            ->where('mold_id', $moldId)
            ->where('transaction_type', 'reservation_release')
            ->where('id', '>', $lastReservation->id)
            ->exists();
    }

    /**
     * Release reservation for a cancelled RFQ/Query.
     */
    public function releaseStock(?int $orderId, ?int $customerId, int $moldId, int $quantity, ?int $userId = null)
    {
        return DB::transaction(function () use ($customerId, $orderId, $moldId, $quantity, $userId) {
            //reservation requirdd for release
            if ($this->hasReservation($orderId, $moldId)) {
                $stock = InventoryStock::where('mold_id', $moldId)->lockForUpdate()->first();
                if (!$stock) {
                    throw new Exception("Stock profile not found.");
                }

                $before = $stock->reserved_quantity;
                $releasedQty = min($before, $quantity);

                $stock->reserved_quantity -= $releasedQty;
                $stock->available_quantity = $stock->on_hand_quantity - $stock->reserved_quantity;
                $stock->save();

                $InventoryTransaction = new InventoryTransaction();
                $InventoryTransaction->transaction_date = now();
                $InventoryTransaction->mold_id = $moldId;
                $InventoryTransaction->transaction_type = 'reservation_release';
                $InventoryTransaction->reference_number = $orderId ? 'ORD-' . $orderId : 'RES-' . time();
                // $InventoryTransaction->query_id = $queryId;
                // $InventoryTransaction->query_detail_id = $queryDetailId;
                $InventoryTransaction->order_id = $orderId;
                $InventoryTransaction->customer_id = $customerId;
                $InventoryTransaction->quantity = -$releasedQty;
                $InventoryTransaction->balance_before = $before;
                $InventoryTransaction->balance_after = $stock->reserved_quantity;
                $InventoryTransaction->user_id = $userId;
                $InventoryTransaction->remarks = $orderId ? "Released reserved stock for Order ID: {$orderId}." : "Released reserved stock.";
                $InventoryTransaction->save();

                $mold = Mold::find($moldId);
                $orderRef = UsCustomerOrder::find($orderId)->order_ref;
                $message = "----*Stock Released*----\nMold: {$mold->ct_size}CT*\nOrder No: *{$orderRef}*\nQuantity: *{$releasedQty}*";

                zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
                return $stock;
            }
        });
    }

    /**
     * Convert RFQ/Query reservation to production consumption.
     */
    public function consumeStockForProduction(?int $orderId, ?int $customerId, int $moldId, int $quantity, ?int $userId = null)
    {
        return DB::transaction(function () use ($orderId, $customerId, $moldId, $quantity, $userId) {
            if ($this->hasReservation($orderId, $moldId)) {

                $stock = InventoryStock::where('mold_id', $moldId)->lockForUpdate()->first();
                if (!$stock) {
                    throw new Exception("Stock profile not found for mold ID: {$moldId}");
                }

                $onHandBefore = $stock->on_hand_quantity;

                // Deduct from reserved and on-hand
                $stock->reserved_quantity = max(0, $stock->reserved_quantity - $quantity);
                $stock->on_hand_quantity = max(0, $stock->on_hand_quantity - $quantity);
                $stock->available_quantity = $stock->on_hand_quantity - $stock->reserved_quantity;
                $stock->save();

                $InventoryTransaction = new InventoryTransaction();
                $InventoryTransaction->transaction_date = now();
                $InventoryTransaction->mold_id = $moldId;
                $InventoryTransaction->transaction_type = 'consumption';
                $InventoryTransaction->reference_number = $orderId ? 'ORD-' . $orderId : 'PROD-' . time();
                // $InventoryTransaction->query_id = $queryId;
                // $InventoryTransaction->query_detail_id = $queryDetailId;
                $InventoryTransaction->order_id = $orderId;
                $InventoryTransaction->customer_id = $customerId;
                $InventoryTransaction->quantity = -$quantity;
                $InventoryTransaction->balance_before = $onHandBefore;
                $InventoryTransaction->balance_after = $stock->on_hand_quantity;
                $InventoryTransaction->user_id = $userId;
                $InventoryTransaction->remarks = "Consumed stock for Production Order/Order ID: {$orderId}.";
                $InventoryTransaction->save();

                $mold = Mold::find($moldId);
                $message = "----*Stock Consumed*----\nMold: {$mold->ct_size}CT*\nQuantity: {$orderId}\nQuantity: *{$quantity}*";
                zohoCliqSendTextMessageInChannel(env("IT_ACKNOWLEDGEMENT_CHANNEL_ID"), $message);
                return $stock;
            }
        });
    }

    function moldStockReservation($orderId)
    {
        $order = UsCustomerOrder::find($orderId);
        $mold = Mold::find($order->mold_id);
        if ($mold && $order->image == 166) {
            $qty = array_sum(json_decode($order->customer_qty));
            $this->reserveStock($order->id, $order->customer_id, $mold->id, $qty);
        }
    }

    public function consumeStockForMoldOrder(UsCustomerOrder $order, ?int $userId = null): void
    {
        if ((int) $order->image !== 166 || empty($order->mold_id)) {
            return;
        }

        $quantity = $this->orderCustomerQty($order);
        if ($quantity <= 0) {
            return;
        }

        $this->consumeStockForProduction(
            (int) $order->id,
            (int) $order->customer_id,
            (int) $order->mold_id,
            $quantity,
            $userId
        );
    }

    protected function orderCustomerQty(UsCustomerOrder $order): int
    {
        $qty = $order->customer_qty;
        if (is_string($qty)) {
            $qty = json_decode($qty, true);
        }

        if (is_array($qty)) {
            return (int) array_sum($qty);
        }

        return (int) $qty;
    }


    function moldStockReleaseReservation($orderId)
    {
        $order = UsCustomerOrder::find($orderId);
        $mold = Mold::find($order->mold_id);
        if ($mold && $order->image == 166) {
            $qty = array_sum(json_decode($order->customer_qty));
            $this->releaseStock($order->id, $order->customer_id, $mold->id, $qty);
        }
    }
}
