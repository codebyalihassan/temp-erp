@if(count($saleReps) > 0)
    <div class="grid-boxes">
    @foreach($saleReps as $key => $user)
        <div class="" style="margin-top: 10px">
            <a>
                <div class="contact-card">
                    <div class="user-quote">
                        <div class="user-image">
                            <center><img src="https://erp.print247.us/storage/{{$user[0]->avatar}}"
                                         style="width: 75px;height: 75px;border: 1px solid grey;"
                                         alt="Contact Image"></center>
                            <center><h2>{{$user[0]->user_name}}</h2></center>
                        </div>
                        <div class="quote">
                            <div class="circle">
                                <div class="text">

                                    {{count($user)}} <h5 style="margin-top: 0;">Quotes</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="background-color: #f6d78b;border-radius: 10px;width: 100%;padding: 10px;">
                        <table class="custom-table">
                            <tr>
                                <th>Quote</th>
                                <th>Customer</th>
                                <th>Status</th>
                            </tr>
                            @foreach($user as $quote)
                                <tr>
                                    <td>
                                        <a style="text-decoration: none" href="{{url("/admin/us-customer-order-latests/{$quote->id}/quote")}}?type=report" target="_blank">{{$quote->ref_order_id."-".date('Y-m',strtotime($quote->job_date))}}</a>
                                    </td>
                                    <td>{{$quote->company_name}}</td>
                                    <td>{{@$statusArr[$quote->status_order]}}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
    </div>
@else
    <?php $date = array_key_exists("date",$_REQUEST); $month = array_key_exists("month",$_REQUEST); ?>
    <div style="width: 100%;text-align: center">
        <h1>No Quotes {{$date ? "on" : ($month ? "in" : "")}} this {{$date ? "Day" : ($month ? "Month" : "")}}</h1>
    </div>
@endif
