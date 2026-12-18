<?php

namespace App\Jobs\StripeWebhooks;

use App\Models\PaymentTransaction;
use App\Models\Teststripe;
use App\Models\UsCustomerInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Spatie\WebhookClient\Models\WebhookCall;

class ChargeSucceededJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    /** @var \Spatie\WebhookClient\Models\WebhookCall */
    public $webhookCall;
    public function __construct(WebhookCall $webhookCall)
    {
        $this->webhookCall = $webhookCall;

    }

    public function handle()
    {
       $state= Teststripe::find(18);
        $state->state = "before function start";
        $state->save();

        $data=$this->webhookCall->payload['data']['object'];

     $payment_link=$data['payment_link'];
        $invoice=UsCustomerInvoice::where('link_id',$payment_link)->first();
//        $customer_id=$data['metadata']['customer_id'];
        $amount=$data['amount_total']/100;
        $data=json_encode($data);
        $test=new Teststripe();
        $test->state=$data;
        $test->save();


        $state= Teststripe::find(18);
        $state->state = "save web hook response";
        $state->save();

        try {
            if ($invoice->attach_proof) {
                $img = $invoice->attach_proof;
            } else {
                $img = 'no_image.jpg';
            }
//dd($request);
            $max=PaymentTransaction::max('xid');

            $state= Teststripe::find(18);
            $state->state = "payment object create";
            $state->save();
            $payment_transaction=new PaymentTransaction();
            $payment_transaction->proof=$img;
            $payment_transaction->xid=$max+1;
            $payment_transaction->transaction_type="payment_in";
            $payment_transaction->amount=$amount;
            $payment_transaction->reference_id=$invoice->customer_id;
            $payment_transaction->reference_type="customer";

            $payment_transaction->reference_number=$payment_link;
            $payment_transaction->account_id=2;
            $payment_transaction->invoice_no=$invoice->id;
            //  $time=date('H:i:s');



            //   $combinedDT = date('Y-m-d H:i:s');
            //  $payment_transaction->date=$combinedDT;

            $payment_transaction->save();


            $state= Teststripe::find(18);
            $state->state = "payment object save";
            $state->save();
        }
        catch (\Exception $e)
        {



            $state= Teststripe::find(18);
            $state->state = $e;
            $state->save();
        }


//








        // do your work here

        // you can access the payload of the webhook call with `$this->webhookCall->payload`
    }
}
