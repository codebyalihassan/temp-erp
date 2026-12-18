<a class="not-redirect"><h3>Activity</h3></a>
<div class="invoice_details">
    <ul>
        @foreach($audits as $audit)
                <?php
                $old_values = json_decode($audit->old_values);
                $new_values = json_decode($audit->new_values);
                $avatar = $audit->avatar ? $audit->avatar : 'users/default.png';
                $name = $audit->user_name;
                $text = null;
                if ($audit->auditable_type == 'App\Models\UsCustomerOrderLastest') {
                    if ($audit->event == 'updated') {
                        $status = [1 => 'Query send to Pending Dieline', 2 => 'Add Dieline & send query to Pending Ceo', 3 => 'Pending Supervisor', 4 => 'Calculate price & send to Qoute Created', 5 => 'Create Estimate Invoice', 6 => 'Cancel the Query'];
                        $status1 = [1 => 'Pending Dieline', 2 => 'Pending Supervisor', 3 => 'Pending Supervisor', 4 => 'Qoute Created', 5 => 'Estimate Created', 6 => 'Cancel'];
                        if (@$old_values->status_order || @$new_values->status_order) {
                            if ($new_values->status_order == 0) {
                                $text = 'Query is return to Sale Rep.';
                            } else {
                                if (@$old_values->status_order < @$new_values->status_order) {
                                    $text = $status[$new_values->status_order];
                                } else {
                                    $text = 'Query is reverse to ' . $status1[$new_values->status_order];
                                }
                            }
                        }
                    } else {
                        $text = 'create the Query';
                    }
                } elseif ($audit->auditable_type == 'App\Pdf') {
                    if ($audit->event == 'updated') {
                        if (@$new_values->file) {
                            $text = 'Upload';
                            if (@$old_values->file) {
                                $text = 'Changed/Update';
                            }
                            $text = $text . ' the file';
                        } elseif (@$old_values->status || @$new_values->status) {
                            if (@$new_values->status == 0) {
                                $text = 'File is Pending';
                            } elseif (@$new_values->status == 1) {
                                $text = 'File is Approved';
                            } elseif (@$new_values->status == 3) {
                                $text = 'File is on Revision';
                            } else {
                                $text = 'File just updated';
                            }
                            if (!$name) {
                                $text = $text . ' By Customer';
                            }
                        } elseif (@$new_values->ap_status || @$old_values->ap_status) {
                            if (@$new_values->ap_status == 1) {
                                $text = 'QC Approved';
                            } elseif (@$new_values->ap_status == 2) {
                                $text = 'Artwork Task Completed By Customer';
                            } else {
                                $text = 'Artwork is in Pending';
                            }
                        } elseif (@$new_values->server_source_file || @$old_values->server_source_file) {
                            $text = 'Upload';
                            if (@$old_values->server_source_file) {
                                $text = 'Changed/Update';
                            }
                            $text = $text . ' the Source file';
                        }
                    } else {
                        $text = 'create the artwork';
                    }
                } elseif ($audit->auditable_type == 'App\Models\UsCustomerOrder') {
                    if ($audit->event == 'updated') {
                        if (@$old_values->new_status || @$new_values->new_status) {
                            $text = 'Pending';
                            if (@$new_values->new_status == 3) {
                                $text = 'Order send in Production';
                            }
                        } elseif (@$old_values->shipping_id || @$new_values->shipping_id) {
                            $text = 'update Shipment Address';
                        } elseif (@$old_values->new_status || @$new_values->sku_name) {
                            $text = 'change SKU Name';
                        }
                    } else {
                        $text = 'create the Order';
                    }

                } elseif ($audit->auditable_type == 'App\Models\UsOrderPackingList') {
                    $text1 = 'the Packing List is in ';
                    if ($audit->event == 'updated') {
                        if (@$new_values->inv_status) {
                            if (@$new_values->inv_status == 1) {
                                $text = 'Approval status';
                            } elseif (@$new_values->inv_status == 2) {
                                $text = 'Rejected status';
                            } else {
                                $text = 'Pending status';
                            }
                            $text = $text1 . $text;
                        }
                    }
                } elseif ($audit->auditable_type == 'App\Models\UsCustomerAccountPaymentStatusDetail') {
//                    dd($audit);
                    $text1 = 'the Packing List is in ';
                    if ($audit->event == 'created') {
                        $payment_status = '';
                        if (@$new_values->payment_status) {
                            if ($new_values->payment_status == 1) {
                                $payment_status = 'Partially Paid';
                            } elseif ($new_values->payment_status == 2) {
                                $payment_status = 'Fully Paid';
                            } else {
                                $payment_status = 'Not Paid';
                            }
                        }
                        $text = 'Add Payment ' . number_format($new_values->amount) . ' (' . $payment_status . ')';
                    } elseif ($audit->event == 'deleted') {
                        $text = 'Delete Payment ' . number_format($new_values->amount) . ' (' . $payment_status . ')';
                    }
                } elseif ($audit->auditable_type == 'App\Models\UsEstimateInvoice') {
                    if ($audit->event == 'updated') {
                        if (@$new_values->status || @$old_values->status) {
                            $text = 'Estimate Invoice Cancel';
                            if (@$new_values->status == 2) {
                                $text = 'Invoice create & Approve';
                            }
                        }
                    }
                }
                ?>
            @if($text)
                <li>
                    <div style="display: flex">
                        <img src="/storage/{{$avatar}}"
                             style="width: 45px; height: 45px; margin-right: 8px; border-radius: 50%"/>
                        <div style="display: flex; flex-direction: column">
                                <span
                                    style="font-size: 15px; font-weight: 600">{{$name}} - {{$text}} </span>
                            <small
                                style="font-size: 13px; color: #35979c; font-weight: 500">{{date('l - j M, Y H:i:s', strtotime($audit->created_at))}}</small>
                        </div>
                    </div>
                </li>
            @endif
        @endforeach
    </ul>
</div>
