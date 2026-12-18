<?php


namespace App\Traits;


use App\Models\Customer;
use App\Models\InvoiceDetail;
use App\Models\PaymentTransaction;
use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerOrderImg;
use App\Pdf;
use http\Env\Request;
use DateTime;

trait Checkdata2
{

    use CalculateTimeDuration;

    // Methods
    public function data_finishes($detail)
    {
return getFinishesFromQueryDetail($detail);

    }

    public function data_extra_finishes($detail)
    {
return getFinishesFromQueryDetail($detail);

    }

    public function time_calculate($data)
    {

//    dd($data->created_at,$data->querymain);

        $arr = array(date('Y-m-d H:i:s', strtotime($data->querymain->created_at)), date('Y-m-d H:i:s', strtotime($data->created_at)));
        $interval = $this->calculateTime($arr);

//dd($interval,$arr);
        return $interval;


    }


    public function sinalite_detail($order_detail)
    {
        if ($order_detail->type == 5) {
            $curl = curl_init();
            $url = "https://api.sinaliteuppy.com/product/$order_detail->board_id/en_us";
            //dd($url);
            curl_setopt_array($curl, array(
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_HTTPHEADER => array(
                    'Cookie: AWSALB=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq; AWSALBCORS=kN8j1povMhqQVxQZizN+igv9kAU3erP6ABg9g+I366Ani3CT6KSCEKSTU65gPFCbayQTtbkm6dJtDEWsgVkF6uppbxn5Pjxml5iJKGCInqkSlumNnBTiDGDWz6qq'
                ),
            ));

            $response = curl_exec($curl);

            curl_close($curl);
            $response = json_decode($response);
            $response = $response[0];
            $groupedData = array_reduce($response, function ($result, $item) {
                $group = $item->group; // Assuming the objects are of a custom class or stdClass

                if (!isset($result[$group])) {
                    $result[$group] = [];
                }

                $result[$group][] = $item;
                return $result;
            }, []);
//                                                                                             $groupedData=collect($groupedData);

            $response = $groupedData;
            return $response;
        }
    }

    public function status_order($order)
    {
        $status = [];
        $pdf = Pdf::find($order->pdf_id);
        if (@$pdf) {
            if ($pdf->status == 1) {
//           dd($pdf,$order);

                if ($pdf->ap_status == 2) {
                    $status[0] = "QC Appproved";
                    if ($order->qc_approve == 0) {

                        $order->qc_approve = 1;
                        $order->save();
//                   dd($order);
                    }
                } else {

                    $status[0] = "QC Pending";
                }
            } else {
                $status[0] = "Artwork Pending";
            }
        }
//   dd($pdf);
        $inv_detail = InvoiceDetail::find($order->invoice_detail_id);
        if (@$inv_detail) {
//       dd($inv_detail->invoice_main->customer->terms);
            if (@$inv_detail->invoice_main->customer->terms != null) {

                if ($inv_detail->invoice_main->customer->terms == 1) {
                    $status[1] = "Payment Appproved";
                    if ($inv_detail->invoice_main->total == 0) {
                        $status[1] = "Payment Appproved";
                    }
                }
                if ($inv_detail->invoice_main->customer->terms == 2) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $status[1] = "Payment Appproved";
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }
                if ($inv_detail->invoice_main->customer->terms == 3) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $total = $inv_detail->invoice_main->total;
                        $amount = $inv_detail->invoice_main->customer_payment_status_detail->sum('amount');
                        $total = $total / 100;
                        $total = $total * 48;

                        if ($total <= $amount) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                        $status[1] = "Payment Appproved";
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }

                if ($inv_detail->invoice_main->customer->terms == 4) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $total = $inv_detail->invoice_main->total;
                        $amount = $inv_detail->invoice_main->customer_payment_status_detail->sum('amount');
//            dd($total,$amount);
                        if ($total == $amount) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }
            } else {
                $status[1] = "Payment Terms Not Defined";
            }
        }


        return $status;
//    dd($order);
    }

    public function new_status_order2($order)
    {
        $status = [];
        $pdf = $order->shareApprove;
        if (!@$pdf || $pdf->status != 1) {
            return ['Artwork Pending'];
        }
        if ($pdf->ap_status == 2) {
            $status[] = "QC Appproved";
            if ($order->qc_approve == 0) {
                $order->qc_approve = 1;
                $order->save();
            }
        } else {
            $status[] = "QC Pending";
        }

        $inv_detail = $order->inv_detail;
        if(!@$inv_detail){
            return $status;
        }
        $paymentTermId = $order->customer->terms ?? null;
        if(!$paymentTermId){
            $status[] = "Payment Terms Not Defined";
            return $status;
        }

        if (customerHasAccountHold($order->customer)) {
            $status[] = "Account Hold Pending";
            return $status;
        }
        $verificationStatuses = $inv_detail->invoice_main->customer_payment_status_detail->map(function($payment){
            return @$payment->paymentHead->is_verified ?? false;
        })->unique();
        $verified = $verificationStatuses->count() == 1 && $verificationStatuses->first() == true;

        $total = $inv_detail->invoice_main->total;
        $amountReceived = $inv_detail->invoice_main->customer_payment_status_detail->sum('amount');

        $paymentTerm = $order->customer->paymentTerm ?? \App\PaymentTerm::find($paymentTermId);
        if ($paymentTerm) {
            $result = $paymentTerm->evaluatePaymentStatus($total, $amountReceived,$verified);
            if ($result) {
                $status[] = $result;
            }
            return $status;
        }

        // Legacy fallback
        if($total == 0 || $paymentTermId == 1){
            $status[] = "Payment Appproved";
            return $status;
        }
        if ($amountReceived == 0) {
            $status[] = "Payment Pending";
            return $status;
        }
        if ($paymentTermId == 2) {
            $status[] = "Payment Appproved";
        }
        if ($paymentTermId == 3) {
            $required = ($total / 100) * 48;
            if ($required <= $amountReceived) {
                $status[] = "Payment Appproved";
            } else {
                $status[] = "Payment Pending";
            }
        }

        if ($paymentTermId == 4) {
            if ($total == $amountReceived) {
                $status[] = "Payment Appproved";
            } else {
                $status[] = "Payment Pending";
            }
        }
        return $status;


    }
    public function status_order2($order)
    {
        $status = [];
        $pdf = $order->qc_view;
        if (@$pdf) {
            if ($pdf->status == 1) {
//           dd($pdf,$order);

                if ($pdf->ap_status == 2) {
                    $status[0] = "QC Appproved";
                    if ($order->qc_approve == 0) {

                        $order->qc_approve = 1;
                        $order->save();
//                   dd($order);
                    }
                } else {

                    $status[0] = "QC Pending";
                }
            } else {
                $status[0] = "Artwork Pending";
            }
        }
//   dd($pdf);
        $inv_detail = $order->inv_detail;
        if (@$inv_detail) {
            if (@$inv_detail->invoice_main->customer->terms != null) {
                if ($inv_detail->invoice_main->customer->terms == 1) {
                    $status[1] = "Payment Appproved";
                    if ($inv_detail->invoice_main->total == 0) {
                        $status[1] = "Payment Appproved";
                    }
                }
                if ($inv_detail->invoice_main->customer->terms == 2) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $status[1] = "Payment Appproved";
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }
                if ($inv_detail->invoice_main->customer->terms == 3) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $total = $inv_detail->invoice_main->total;
                        $amount = $inv_detail->invoice_main->customer_payment_status_detail->sum('amount');
                        $total = $total / 100;
                        $total = $total * 48;
                        if ($total <= $amount) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                        $status[1] = "Payment Appproved";
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }

                if ($inv_detail->invoice_main->customer->terms == 4) {
                    if (count($inv_detail->invoice_main->customer_payment_status_detail) > 0) {
                        $total = $inv_detail->invoice_main->total;
                        $amount = $inv_detail->invoice_main->customer_payment_status_detail->sum('amount');
//            dd($total,$amount);
                        if ($total == $amount) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    } else {
                        if ($inv_detail->invoice_main->total == 0) {
                            $status[1] = "Payment Appproved";
                        } else {
                            $status[1] = "Payment Pending";
                        }
                    }
                }
            } else {
                $status[1] = "Payment Terms Not Defined";
            }
        }


        return $status;
//    dd($order);
    }


    public function area_calculate($data)
    {
        $dimension = json_decode($data->dimension);
//     dd($dimension);

        if ($data->type == 1) {
            $gf = 1;
            $tf = 1.20;
            $l = $dimension[0] * 2.54;
            $w = $dimension[1] * 2.54;
            $h = @$dimension[2] * 2.54;
            $base_area = ($h * (($l + $w) * 2)) + ($h * $gf);
//            ret
            $tuck_area = $l * ($w + $tf);
            $side_flap = (($tf + $w) / 2) * ($w - 0.7);
            $area = $base_area + ($tuck_area * 2) + ($side_flap * 4);
            $snap_area = $base_area + $tuck_area + ($side_flap * 2) + (($l * $w * 2) - ($l * $w * 0.2));
            $snap_area_short = $base_area + $tuck_area + ($w * 0.2 * $w * 2) + ($l * $w * 2);


            $arr = [];
            $arr['a'] = round($area, 2);
            $arr['sa'] = round($snap_area, 2);
            $arr['sas'] = round($snap_area_short, 2);
//            $arr['l'] = $l;
//            $arr['w'] = $w;
//            $arr['h'] = $h;
//            $arr['base_area'] = $base_area;
//            $arr['tuck_area'] = $tuck_area;
//            $arr['side_flap'] = $side_flap;

            return $arr;
        }
        if ($data->type == 2) {

            $uscustomerorderimg=UsCustomerOrderImg::find($data->image);
            $dimNames=json_decode($uscustomerorderimg->dimension_name);



            $w=$dimension[0];
            $h=$dimension[1];
            $g=@$dimension[2];


            $area = ((($h * 2) + $g) * $w) * 6.452;



            foreach ($dimNames as $key => $name) {
                $dim[strtoupper(trim($name))] = $dimension[$key] ?? 0;
            }

            $l = $dim['L'] ?? 0;
            $w = $dim['W'] ?? 0;
            $h = $dim['H'] ?? 0;
            $g = $dim['G'] ?? 0;

            /*
            |--------------------------------------------------------------------------
            | Area Calculation
            |--------------------------------------------------------------------------
            |
            | Formula Priority:
            | 1. W,H,G available  => ((H*2)+G)*W
            | 2. L,W,H available  => ((H*2)+L)*W
            | 3. W,H available    => W*H
            | 4. L,W available    => L*W
            |
            */

//            if($data->image==256){
//                $w=$w/$data->no_of_ups_peptide_strip;
//            }
            if ($w > 0 && $h > 0 && $g > 0) {

                $area = ((($h * 2) + $g) * $w) * 6.452;

            } elseif ($l > 0 && $w > 0 && $h > 0) {

                $area = ((($h * 2) + $l) * $w) * 6.452;

            } elseif ($w > 0 && $h > 0) {

                $area = ((($h * 2)) * $w) * 6.452;

            } elseif ($l > 0 && $w > 0) {

                $area = ((($l * 2)) * $w) * 6.452;


            } else {

                dd("Error");

            }


            if($data->image==51){
                $area=($w*$h) * 6.452;
            }


//            dd($area);
            return $area;
        }


    }


}

//                                                                     dd($groupedData);


class NewCheck
{
    use Checkdata2;

//    use CalculateTimeDuration;


}
