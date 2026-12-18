<?php

namespace App\Widgets;

use App\Models\Customer;
use App\Models\UsCustomerInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Widgets\BaseDimmer;
use App\Traits\CustomerLedger;
use Illuminate\Support\Facades\DB;
//use App\Http\Controllers\CustomerLedgerController;
class Sale extends BaseDimmer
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

        $totalsale=UsCustomerInvoice::sum('total');
//        dd($totalsale);


        $sales = UsCustomerInvoice::select(
            DB::raw('year(date) as year'),

            DB::raw('month(date) as month'),
            DB::raw('sum(total) as price'),
        )
            ->whereYear('date',date('Y')) // filter sales by date
            ->groupBy('month')
            ->groupBy('year')
            ->get()->keyBy('month')
            ->toArray();

//dd($sales);
        $data=array();
        $x=1;
        while($x<13){
                if(@$sales[$x]){
                   $y= $sales[$x]['price'];
                    $sales[$x]=$y;


                }
                else{
                    $sales[$x]=0;
                }


            $x++;
        }


//        dd($sales);

        return view('voyager::dimmer', array_merge($this->config, [
            'icon'   => 'fas fa-dollar-sign',
            'text'   => "as",
            'button' => [
                'text' => 'sale',
//                'link' => route('voyager.us-payment-invoice.index'),
            ],
            'image' => voyager_asset('images/widget-backgrounds/02.jpg'),
        ]),compact('sales','totalsale'));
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
