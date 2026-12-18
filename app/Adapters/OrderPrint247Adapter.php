<?php

namespace App\Adapters;

class OrderPrint247Adapter
{

    public static function adapt(array $sourceObject)
    {
        return [
            'id' => 1,
            'order_number' => 2,
            'payment_method' => 3,
            'created_at' => 4,
        ];
    }
}
