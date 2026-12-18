<?php

namespace App\Console\Commands;


use App\EmployeProfile;
use App\Exhibition;
use App\ExhibitionDetail;
use App\Models\HrmAttendance;
use App\Models\OrderPrint247;
use App\Models\UsCustomerOrderLatestDetails;
use App\RateLog;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Console\Command;
use Swift_SmtpTransport;
use Swift_Mailer;
use Swift_Message;

use Carbon\Carbon;
class Query extends Command
{
    use Whatsapp;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
//    use Whatsapp;

    protected $signature = 'command:query';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description HeadOfficeAbsentReport';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $details = UsCustomerOrderLatestDetails::query()
            ->with([
                'main:id,customer_id',
                'material:id,gram',
            ])
            ->where('process', 0)
            ->where('unit_cost1', '>', 0)
            ->orderBy('id')
            ->limit(100)
            ->get();

        $now = now();

        foreach ($details as $item) {
            $item->setAppends([]);

            UsCustomerOrderLatestDetails::whereKey($item->id)->update([
                'process' => 1,
                'updated_at' => $now,
            ]);

            try {
                $this->weight_calculate($item);
                $main = $item->main;
                if (!$main) {
                    \Log::warning('command:query skipped detail without parent', ['detail_id' => $item->id]);
                    continue;
                }

                $wps = is_array($item->wps) ? $item->wps : [0, 0, 0];
                $quantities = [
                    $this->qtySum($item->sku_qty1),
                    $this->qtySum($item->sku_qty2),
                    $this->qtySum($item->sku_qty3),
                ];
                $rates = [$item->unit_cost1, $item->unit_cost2, $item->unit_cost3];
                $rows = [];

                for ($skuType = 1; $skuType <= 3; $skuType++) {
                    $rows[] = [
                        'type' => $item->type,
                        'img' => $item->image,
                        'area' => $item->area,
                        'quantity' => $quantities[$skuType - 1],
                        'rate' => $rates[$skuType - 1],
                        'sku_type' => $skuType,
                        'dimension' => $item->dimension,
                        'customer_id' => $main->customer_id,
                        'query_id' => $main->id,
                        'detail' => $item->id,
                        'wps' => $wps[$skuType - 1] ?? 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                RateLog::insert($rows);
            } catch (\Throwable $e) {
                \Log::error('command:query failed for detail ' . $item->id . ': ' . $e->getMessage());
            }
        }

        return 0;
    }

    private function qtySum($json)
    {
        $decoded = json_decode((string) $json);

        return is_array($decoded) ? array_sum($decoded) : 0;
    }

    public function weight_calculate($dt){
        if ($dt->type == 1) {
            $quantity=array();
            $quantity[0] = $this->qtySum($dt->sku_qty1);
            $quantity[1] = $this->qtySum($dt->sku_qty2);
            $quantity[2] = $this->qtySum($dt->sku_qty3);
//dd($quantity);
            $gram = (float) (optional($dt->material)->gram ?? 0);
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 4) {
            $quantity=array();
            $quantity[0] = $this->qtySum($dt->sku_qty1);
            $quantity[1] = $this->qtySum($dt->sku_qty2);
            $quantity[2] = $this->qtySum($dt->sku_qty3);

            $vol_weight=(((($dt->lenght/10)*($dt->width/10)*($dt->height/10))/5000)*1.10)*1000;
//                dd($newarea,$dt);
//dd($dt->area);
            $area=$dt->area;

            $gram = (float) (optional($dt->material)->gram ?? 0);
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($area / 10000) * ($gramage);
//                if($weight<)
            if($weight>$vol_weight){
                $new_weight=$weight;
            }else{
                $new_weight=$vol_weight;

            }
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($new_weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->vol_weight = $vol_weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 3) {
            $quantity=array();
            $quantity[0] = $this->qtySum($dt->sku_qty1);
            $quantity[1] = $this->qtySum($dt->sku_qty2);
            $quantity[2] = $this->qtySum($dt->sku_qty3);
//dd($quantity);
            $gram = (float) (optional($dt->material)->gram ?? 0);
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);



//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 2) {
            $quantity=array();
            $quantity[0] = $this->qtySum($dt->sku_qty1);
            $quantity[1] = $this->qtySum($dt->sku_qty2);
            $quantity[2] = $this->qtySum($dt->sku_qty3);
//dd($quantity);
            $gram = $dt->thickness_micro;
//                dd($gram);
            $gramage = $gram + ($gram * 0.05);
//          dd($dt);
            $weight = ($dt->area / 10000) * ($gramage);
//                dd($weight,$dt->area);
            $wps = [];
            $x = 0;
            while ($x < 3) {
                $wps[$x] = ($weight * $quantity[$x]) / 1000;
                $x++;
            }
            $dt->weight = $weight;
            $dt->wps = $wps;
            $dt->qty = $quantity;
        }
        if ($dt->type == 5) {
            $dt->weight = 0;
            $dt->wps = [0, 0, 0];
            $dt->shipment_cost = [0, 0, 0];
            $dt->qty = [
                $this->qtySum($dt->sku_qty1),
                $this->qtySum($dt->sku_qty2),
                $this->qtySum($dt->sku_qty3),
            ];
        }

    }
}
