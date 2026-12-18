<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Illuminate\Support\Facades\Session;
use Stripe;


class StripeController extends Controller
{
    public function index(){




//
//        $amount = rand(10,999);
//        \Stripe\Stripe::setApiKey('stripe_secret_key');
//
//        $intent =  \Stripe\PaymentIntent::create([
//            'amount' => ($amount)*100,
//            'currency' => 'USD',
//            'metadata' => ['integration_check'=>'accept_a_payment']
//        ]);
//
//        $data = array(
//            'name'=> 'Waseem',
//            'email'=> 'waseem@gmail.com',
//            'amount'=> $amount,
//            'client_secret'=> $intent->client_secret,
//        );
//     //   dd($data);
//
//        return view('vendor.voyager.stripe.stripe',['data'=>$data]);

    }

    public function success(){
        return view('vendor.voyager.stripe.success');
    }


    // second method for stripe

//    public function index2(){
//        return view('vendor.voyager.stripe.stripe2');
//    }
//
//    public function call(Request $request) {
//        \Stripe\Stripe::setApiKey('stripe_secret_key'); // replace with your actual stripe secret key
//        $customer = \Stripe\Customer::create(array(
//            'name' => 'test',
//            'description' => 'second method description',
//            'email' => 'waseem2@gmail.com',
//            'source' => $request->input('stripeToken'),
//            "address" => ["city" => "San Francisco", "country" => "US", "line1" => "510 Townsend St", "postal_code" => "98140", "state" => "CA"]
//
//        ));
//        try {
//            \Stripe\Charge::create ( array (
//                "amount" => 500 * 100,
//                "currency" => "usd",
//                "customer" =>  $customer["id"],
//                "description" => "Test payment."
//            ) );
//            Session::flash ( 'success-message', 'Payment done successfully !' );
//            return view ( 'vendor.voyager.stripe.stripe2' );
//        } catch ( \Stripe\Error\Card $e ) {
//            Session::flash ( 'fail-message', $e->get_message() );
//            return view ( 'vendor.voyager.stripe.stripe2' );
//        }
//    }



    public function index3(){




        return view('vendor.voyager.stripe.stripe3');
    }

    public function stripePyament(Request $req)
    {
       // print_r($req->all()); die();
        Stripe\Stripe::setApiKey('stripe_secret_key'); // replace with your actual stripe secret key
        $data = Stripe\Charge::create([
            "amount"=>200*100,
            "currency"=>"usd",
            "source"=>$req->stripeToken,
            "description"=>"Test payment "
        ]);
       // echo "<pre>"; print_r($data); die();

        Session::flash("success","Payment successfully!");

        return back();
    }

}
