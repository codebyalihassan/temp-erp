<?php

namespace App\Widgets;

use App\Models\Customer;
use App\Models\UsCustomerInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Widgets\BaseDimmer;
use App\Traits\CustomerLedger;
//use App\Http\Controllers\CustomerLedgerController;
class TopBalances extends BaseDimmer
{
    use CustomerLedger;

    /**
     * The configuration array.
     *
     * @var array
     */
    protected $config = [];

    /**
     * Treat this method as a controller action.
     * Return view() or other content to display.
     */
    public function run()
    {
$from=date('Y-m-d',strtotime('2019-07-01'));
$to=date('Y-m-d');
        $customers=Customer::uscustomer()->get();
        $g_customer_ledger=$this->ledger($customers,$from,$to);
        $this->array_sort_by_column($g_customer_ledger, 'temp', SORT_DESC);


//dd(array_slice($g_customer_ledger,0,5));
        $data=$g_customer_ledger;
        $balance_as=0;
foreach ($data as $dt){
    if($dt['temp']>0) {
        $balance_as = $balance_as + $dt['temp'];
    }
}
//dd($data);
//dd($balance_as);

        $g_customer_ledger=array_slice($g_customer_ledger,0,5);
        return view('voyager::dimmer', array_merge($this->config, [
            'icon'   => 'fas fa-dollar-sign',
            'text'   => "as",
            'button' => [
                'text' => 'asd',
//                'link' => route('voyager.us-payment-invoice.index'),
            ],
            'image' => voyager_asset('images/widget-backgrounds/02.jpg'),
        ]),compact('g_customer_ledger','balance_as'));
    }
    function array_sort_by_column(&$result, $col, $dir  ) {
        $sort_col = array();
        foreach ($result as $key=> $row) {
            $sort_col[$key] = $row[$col];
        }

        array_multisort($sort_col, $dir, $result);
    }

    /**
     * Determine if the widget should be displayed.
     *
     * @return bool
     */
    public function shouldBeDisplayed()
    {
        return Auth::user()->can('browse', Voyager::model('Post'));
    }
}
