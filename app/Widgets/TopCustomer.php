<?php

namespace App\Widgets;

use App\Models\UsCustomerInvoice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Widgets\BaseDimmer;

class TopCustomer extends BaseDimmer
{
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
//        $customers=\App\Models\Customer::uscustomer()->with(['invoices_sum' => function ($q) {
//            $q->sum('total');
//        }])->get();
   $customers=\App\Models\Customer::uscustomer()->with('invoices_sum')->get();
   foreach ($customers as $cust){
       $cust->sum=$cust->invoices_sum->sum('total');
   }
   $customers=($customers->sortByDesc('sum')->take(7));
//        rsort($customers2);
//        dd($customers2->take(10));
//        $largest = array_slice($customers2, 0, 5);
//        dd($largest,$customers2);

        $count = UsCustomerInvoice::orderBy('id','desc')->where('inv_type','invoice')->sum('total');
        $string = trans_choice('voyager::dimmer.post', $count);

        return view('voyager::dimmer', array_merge($this->config, [
            'icon'   => 'fas fa-dollar-sign',
            'title'  => $count. ' $',
            'text'   => "as",
            'button' => [
                'text' => 'Top Customer',
//                'link' => route('voyager.us-payment-invoice.index'),
            ],
            'image' => voyager_asset('images/widget-backgrounds/02.jpg'),
        ]),compact('customers'));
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
