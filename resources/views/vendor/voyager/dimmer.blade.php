


{{--<div class="panel widget center bgimage" style="margin-bottom:0;overflow:hidden;background-image:url('{{ $image }}');">--}}
{{--    <div class="dimmer"></div>--}}
{{--    <div class="panel-content">--}}
{{--        @if (isset($icon))<i class='{{ $icon }}'></i>@endif--}}
{{--        <h4>{!! $title !!}</h4>--}}
{{--        <p>{!! $text !!}</p>--}}
{{--        <a href="{{ $button['link'] }}" class="btn btn-primary">{!! $button['text'] !!}</a>--}}
{{--    </div>--}}
{{--</div>--}}
<style>
/*ol{*/
/*    background-color: white;*/
/*}*/
</style>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="keywords"
          content="wrappixel, admin dashboard, html css dashboard, web dashboard, bootstrap 5 admin, bootstrap 5, css3 dashboard, bootstrap 5 dashboard, Xtreme lite admin bootstrap 5 dashboard, frontend, responsive bootstrap 5 admin template, Xtreme admin lite design, Xtreme admin lite dashboard bootstrap 5 dashboard template">
    <meta name="description"
          content="Xtreme Admin Lite is powerful and clean admin dashboard template, inpired from Bootstrap Framework">
    <meta name="robots" content="noindex,nofollow">
    <link rel="canonical" href="https://www.wrappixel.com/templates/xtreme-admin-lite/" />
    <link rel="icon" type="image/png" sizes="16x16" href="../../assets/images/favicon.png">
    <link href="../../assets/libs/chartist/dist/chartist.min.css" rel="stylesheet">
    <link href="../../dist/css/style.min.css" rel="stylesheet">
    <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
</head>



{{--    <div class="container-fluid" >--}}



{{--        <div class="row">--}}
            @if(@$button['text'] == 'asd')
                <div class="col-8" style="margin-top: 0px">
                    <div class="card" style="border-radius:34px;border: 1px solid whitesmoke">
                        <div class="card-body">
                            <!-- title -->
                            <div class="d-md-flex">
                                <div class="col-md-12"  style="margin-top: 23px">
                                    <h4 class="card-title" style=" background-image: linear-gradient(to left,  green,red ,orange, darkblue);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">Customer Outstanding Balances
                                    <span class="card-title" style="font-size: 15px;float:right;font-weight: bold;color: black">Total Outstanding Balances={{$balance_as}}</span>
                                    </h4>
                                </div>
                            </div>
                            <!-- title -->
                        </div>
                        <div class="table-responsive">
                            <table class="table v-middle">
                                <thead>
                                <tr class="bg-light">
                                    <th class="border-top-0">Customer</th>
                                    <th class="border-top-0">Invoices</th>
                                    <th class="border-top-0">Payment</th>
                                    <th class="border-top-0">Balance</th>
                                </tr>
                                </thead>
                                <tbody>
                                @php
                                    $a=array('btn-info','btn-orange','btn-success','btn-purple','btn-danger');
    $x=0;
                                @endphp
                                @foreach($g_customer_ledger as $dt)

                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="m-r-10"><a
                                                        class="btn btn-circle d-flex {{$a[$x]}} text-white"><i style="margin:2px" class="far fa-user"></i></a>
                                                </div>
                                                <div class="">
                                                    <h4 class="m-b-0 font-16">{{@$dt['name']['company_name']}}</h4>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="color: black !important;">{{$dt['x']}}$</td>
                                        <td style="color: black !important;">{{$dt['y']}}$</td>

                                        <td style="color: black !important;">{{$dt['temp']}}$</td>

                                    </tr>
                                    @php
                                        $x++;
                                    @endphp
                                @endforeach
                                    <a href="{{url('admin/customer_outstanding_balance')}}" target="_blank" class="btn btn-success">View All</a>
                                </tbody>

                            </table>
                        </div>
                    </div>
                </div>


                @elseif(@$button['text'] == 'Top Customer')
            <div class="col-md-4" >
                <div class="card" style="border-radius:34px;border: 1px solid whitesmoke">
                    <div class="card-body">
                        <h4 class="card-title" style=" background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">Top Customer Sale Wise</h4>
                        <div class="feed-widget">
                            <ul class="list-style-none feed-body m-0 p-b-20" >
                                @php
                                    $a=array('btn-info','btn-orange','btn-success','btn-purple','btn-danger','btn-orange','btn-purple');
$x=0;
                                @endphp

                        @foreach($customers as $key=>$customer)

                                <li class="feed-item" style="font-weight: bold;font-size: 13px;margin-bottom: -15px">
                                    <div class="feed-icon {{$a[$x]}}"><i class="far fa-user"></i></div>
                                    {{$customer->company_name}}<span class="ms-auto font-12 text-muted" style="font-weight: bold;font-size: 13px;color: black !important;">{{$customer->sum}}$</span>
                                </li>
                            @php
                            $x++;
                            @endphp
                                @endforeach
                                       <center style="margin-bottom: -22px;margin-top: 28px"><a href="{{asset('admin/customer-ledgers')}}" class="btn btn-primary">View Customer Balances</a></center>

                            </ul>
                        </div>
                    </div>
                </div>
            </div>

{{--        </div>--}}
    @endif

    @if(@$button['text'] == 'sale')

        <div class="col-md-12" style="margin-top: -30px">
            <div class="card" style="border-radius:34px;border: 1px solid whitesmoke">
                <div class="card-body">
                    <div class="d-md-flex align-items-center">
                        <div>
                            <h4 class="card-title" style=" background-image: linear-gradient(to left,  green,red ,orange, darkblue);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 23px;font-weight: bold;">Sale Summary</h4>
                            <h5 class="card-subtitle" style="font-weight: bold;color: black">Total Sale ${{$totalsale}}</h5>
                        </div>

                    </div>
                    <div class="row">
                        <!-- column -->
                        <div class="col-lg-12" >
                            <canvas id="myChart" width="400" height="100px"></canvas>
                        </div>
                        <!-- column -->
                    </div>
                </div>
            </div>
        </div>
{{--        @dd($sales);--}}
        <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
        <script>
            const ctx = document.getElementById('myChart').getContext('2d');
             var as= [{{$sales[1]}}, {{$sales[2]}}, {{$sales[3]}}, {{$sales[4]}}, {{$sales[5]}}, {{$sales[6]}},{{$sales[7]}},{{$sales[8]}},{{$sales[9]}},{{$sales[10]}},{{$sales[11]}},{{$sales[12]}}];
            {{--var as= '{{$sales}}';--}}
            // alert(as);
            const myChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'June','July','Aug','Sept','Oct','Nov','Dec'],
                    datasets: [{
                        label: 'Sale Report',
                        data:as,
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.2)',
                            'rgba(54, 162, 235, 0.2)',
                            'rgba(255, 206, 86, 0.2)',
                            'rgba(75, 192, 192, 0.2)',
                            'rgba(153, 102, 255, 0.2)',
                            'rgba(255, 159, 64, 0.2)'
                        ],
                        borderColor: [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 206, 86, 1)',
                            'rgba(75, 192, 192, 1)',
                            'rgba(153, 102, 255, 1)',
                            'rgba(255, 159, 64, 1)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        </script>
            <!-- column -->
        @endif
{{--    </div>--}}

<script src="../../assets/libs/jquery/dist/jquery.min.js"></script>
<script src="../../assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
<script src="../../dist/js/app-style-switcher.js"></script>
<script src="../../dist/js/waves.js"></script>
<script src="../../dist/js/sidebarmenu.js"></script>
<script src="../../dist/js/custom.js"></script>

<script src="../../assets/libs/chartist/dist/chartist.min.js"></script>
<script src="../../assets/libs/chartist-plugin-tooltips/dist/chartist-plugin-tooltip.min.js"></script>
<script src="../../dist/js/pages/dashboards/dashboard1.js"></script>




</body>

</html>
