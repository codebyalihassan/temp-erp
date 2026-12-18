@extends('voyager::master')

@php  $customerset=App\Models\UsCustomerInvoice::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
@endphp
@can('browse',$customerset)
    {{--TODO : show customer products with each custome--}}
    @section('page_header')
        <style>
            .dataTables_filter input{
                width: 200px;
                border-color:rgb(30, 30, 158);
                margin-bottom: -30px;
            }

            .mainth{

            }
            .dot1{
                height: 10px;
                width: 10px;
                background-color: #91bb61;
                border-radius: 50%;
                display: inline-block;
            }  .dot2{
                   height: 10px;
                   width: 10px;
                   background-color: #242424;
                   border-radius: 50%;
                   display: inline-block;
               }

            .contact-card {
                width: 300px;
                border: 1px solid #ccc;
                border-radius: 5px;
                padding: 15px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .contact-card img {
                max-width: 100%;
                border-radius: 50%;
            }

            .contact-card h2 {
                margin-top: 10px;
                font-size: 1.5rem;
            }

            .contact-card p {
                margin: 8px 0;
            }

            .contact-card a {
                color: #007bff;
                text-decoration: none;
            }

            .contact-card a:hover {
                text-decoration: underline;
            }
            hr{
                background-color: black !important;
                color: black !important;
            }
            tr{
                background: none !important;
            }

        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>


        </div>
    @stop

    @section('content')
        <div style="margin-top: 50px"></div>
        {{--    @dd('as');--}}
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row" >
                <div class="col-md-10 col-md-offset-1">

                    {{--                <div class="panel panel-bordered">--}}
                    {{--                    <div class="panel-body">--}}
                    <p>___________________________________________________________________________________________________________________________________________________________________________________________________________________________________________________________________</p>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">Total Leads</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">Exhibition Visitors</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">Customer</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">No. of Sales</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">Revenue</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                   <div class="col-lg-2 col-md-3 col-sm-6" style="margin-top: 5px">
                       <div class="contact-card" style="background-color: #f6fbff;width: 100%;border-radius: 24px;height: 181px">

                       <h4 style="font-weight: 800">Bonus</h4>
                           <div style="display: flex;justify-content: space-between">
                       <h1 style="font-weight: 800">20</h1>
                       <h5 style="font-weight: 400;background-color: #ccefd0;margin-top: 27px;padding: 10px;border-radius: 11px;">+ 20%</h5>
                           </div>
                       <hr style="margin-top: 2px;">
                       <h6 style="font-weight: 800;font-size: 10px">Last updated: Jul 12, 2023</h6>
                       </div>
                   </div>
                    <div class="row" style="display: flex">
                    <p style="width: 367px;height: 25px; /* UI Properties */text-align: left;font: normal normal normal 25px/35px Circular Std Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 4%;margin-left: 2%;font-weight: 800">List of Successful Sales</p>
                    <select style="width: 65px;height: 31px; /* UI Properties */text-align: left;font: normal normal normal 15px/21px Circular Std Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 4%;margin-left: -7%;border-radius: 11px;padding: 5px;font-weight: 500;">
                         <option value="june">June</option>
                        <option value="july">July</option>
                        <option value="august">August</option>
                    </select>
                    </div>
                    <div class="row" style="margin-top: 0px">
                        <div class="col-md-10 col-md-offset-1">

                        <table class="table " id="example">
                            <thead>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Revenue</th>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Date</th>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
                            <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>
                            </thead>
                            <tbody>
                            @php
                            $x=0;
                            @endphp

                            @while($x<10)
                            <tr>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Rs. 1000</td>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>
                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>
                            </tr>
@php
$x++;
@endphp
                            @endwhile
                            </tbody>
                        </table>
                        </div>
                    </div>
                        <div class="row" >
                            <div class="col-md-10 col-md-offset-1"  style="background: white;height: 71px;display: flex;color: black;border-radius: 19px;">
                                <h2>Lead Assigned</h2>
                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px Circular Std Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">
                                    <option value="june">2023</option>
                                    <option value="july">2022</option>
                                    <option value="august">2021</option>
                                </select>
                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px Circular Std Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">
                                    <option value="june">All</option>
                                    <option value="july">2022</option>
                                    <option value="august">2021</option>
                                </select>
                                <select style="width: 98px;height: 31px;text-align: center;font: normal normal normal 15px/21px Circular Std Bold;letter-spacing: 0px;color: #000000;opacity: 1;top: unset;margin-top: 2%;margin-left: 1%;border-radius: 11px;padding: 5px;font-weight: 500;">
                                    <option value="june">All</option>
                                    <option value="july">2022</option>
                                    <option value="august">2021</option>
                                </select>
                                <h3 style="margin-left: 10px;height: 40px;margin-top: 20px;border-radius: 22px !important;color: white;font-weight: 600;" class="btn btn-success">Search</h3>
                            </div>

                        </div>
  <div class="row" >

                            <div class="col-md-10 col-md-offset-1"  style="background: none;height: auto;color: black;border-radius: 19px;">
                                <h2 style="margin-bottom: 20px">Exhibitions leads</h2>
                                @php
                                    $key=0;
                                @endphp

                                @while($key<1)
                                    <div class="row" >
                                        <div class="col-md-12">
                                            <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">
                                                <div class="card-header" id="heading{{@$key}}" style="padding-left: 19px">
                                                    <div class="row">
                                                        <div class="col-md-6">
                                                            <h2 style="font: normal normal normal 20px/28px Circular Std Bold; letter-spacing: 0px; color: #000000; opacity: 1;" >ASD Market (Las Vegas Convention Center)</h2>
                                                        </div>
                                                        <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">
                                                            <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #000000; opacity: 1;margin: 16px">Assign: 30</p>
                                                            <p style="font: normal normal normal 20px/28px Circular Std Medium;; letter-spacing: 0px; color: #00A45F; opacity: 1;margin: 16px">In Process: 30</p>
                                                            <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #E69B08; opacity: 1;margin: 16px">Hold: 30</p>
                                                            <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #FC2222; opacity: 1;margin: 16px">Close: 30</p>
                                                            <button class="btn btn-link " style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapse{{$key}}" aria-expanded="true" aria-controls="collapseOne">
                                                                +</button>
                                                        </div>
                                                    </div>

                                                </div>
                                            </div>

                                            <div id="collapse{{@$key}}" class="collapse " aria-labelledby="heading{{@$key}}" data-parent="#accordion">
                                                <div class="card-body">
                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <div class="row" style="margin-top: 0px">
                                                                <div class="col-md-12" style="margin-top: 10px">

                                                                    <table class="table " id="example">
                                                                        <thead>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign Date</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Last Follow up</th>
                                                                        <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>
                                                                        </thead>
                                                                        <tbody>
                                                                        @php
                                                                            $x=0;
                                                                        @endphp

                                                                        @while($x<10)
                                                                            <tr>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                                <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>
                                                                            </tr>
                                                                            @php
                                                                                $x++;
                                                                            @endphp
                                                                        @endwhile
                                                                        </tbody>
                                                                    </table>

                                                                </div>
                                                            </div>


                                                        </div>
                                                    </div>

                                                </div>

                                            </div>                                    </div>
                                    </div>
                                    @php
                                        $key++;
                                    @endphp
                                @endwhile
                                <h2 style="margin-bottom: 20px">Customers leads</h2>
                                <div class="row" >
                                    <div class="col-md-12">
                                        <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">
                                            <div class="card-header" id="headings1" style="padding-left: 19px">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h2 style="font: normal normal normal 20px/28px Circular Std Bold; letter-spacing: 0px; color: #000000; opacity: 1;" >Email Campaign Leads</h2>
                                                    </div>
                                                    <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #000000; opacity: 1;margin: 16px">Assign: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium;; letter-spacing: 0px; color: #00A45F; opacity: 1;margin: 16px">In Process: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #E69B08; opacity: 1;margin: 16px">Hold: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #FC2222; opacity: 1;margin: 16px">Close: 30</p>
                                                        <button class="btn btn-link " style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapses1" aria-expanded="true" aria-controls="collapseOne">
                                                            +</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>

                                        <div id="collapses1" class="collapse " aria-labelledby="headings1" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <div class="row" style="margin-top: 0px">
                                                            <div class="col-md-12" style="margin-top: 10px">

                                                                <table class="table " id="example">
                                                                    <thead>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign Date</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Last Follow up</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>
                                                                    </thead>
                                                                    <tbody>
                                                                    @php
                                                                        $x=0;
                                                                    @endphp

                                                                    @while($x<10)
                                                                        <tr>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>
                                                                        </tr>
                                                                        @php
                                                                            $x++;
                                                                        @endphp
                                                                    @endwhile
                                                                    </tbody>
                                                                </table>

                                                            </div>
                                                        </div>


                                                    </div>
                                                </div>

                                            </div>

                                        </div>                                    </div>
                                </div>
                                <div class="row" >
                                    <div class="col-md-12">
                                        <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">
                                            <div class="card-header" id="headings2" style="padding-left: 19px">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h2 style="font: normal normal normal 20px/28px Circular Std Bold; letter-spacing: 0px; color: #000000; opacity: 1;" >Website Leads</h2>
                                                    </div>
                                                    <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #000000; opacity: 1;margin: 16px">Assign: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium;; letter-spacing: 0px; color: #00A45F; opacity: 1;margin: 16px">In Process: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #E69B08; opacity: 1;margin: 16px">Hold: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #FC2222; opacity: 1;margin: 16px">Close: 30</p>
                                                        <button class="btn btn-link " style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapses2" aria-expanded="true" aria-controls="collapseOne">
                                                            +</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>

                                        <div id="collapses2" class="collapse " aria-labelledby="headings2" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <div class="row" style="margin-top: 0px">
                                                            <div class="col-md-12" style="margin-top: 10px">

                                                                <table class="table " id="example">
                                                                    <thead>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign Date</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Last Follow up</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>
                                                                    </thead>
                                                                    <tbody>
                                                                    @php
                                                                        $x=0;
                                                                    @endphp

                                                                    @while($x<10)
                                                                        <tr>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>
                                                                        </tr>
                                                                        @php
                                                                            $x++;
                                                                        @endphp
                                                                    @endwhile
                                                                    </tbody>
                                                                </table>

                                                            </div>
                                                        </div>


                                                    </div>
                                                </div>

                                            </div>

                                        </div>                                    </div>
                                </div>
                                <div class="row" >
                                    <div class="col-md-12">
                                        <div class="card" style="height:65px;margin-top: -15px;background: #F5F5FA 0% 0% no-repeat padding-box; opacity: 1;">
                                            <div class="card-header" id="headings3" style="padding-left: 19px">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h2 style="font: normal normal normal 20px/28px Circular Std Bold; letter-spacing: 0px; color: #000000; opacity: 1;" >Walk-in Customer</h2>
                                                    </div>
                                                    <div class="col-md-6" style="display: flex;background: white;height: 64px;border-radius: 15px 0px 0px 15px;">
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #000000; opacity: 1;margin: 16px">Assign: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium;; letter-spacing: 0px; color: #00A45F; opacity: 1;margin: 16px">In Process: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #E69B08; opacity: 1;margin: 16px">Hold: 30</p>
                                                        <p style="font: normal normal normal 20px/28px Circular Std Medium; letter-spacing: 0px; color: #FC2222; opacity: 1;margin: 16px">Close: 30</p>
                                                        <button class="btn btn-link " style="margin-bottom: -10px;float: right;color: black;font-size: 35px;margin-top: -15px;font-weight: 900;" data-toggle="collapse" data-target="#collapses3" aria-expanded="true" aria-controls="collapseOne">
                                                            +</button>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>

                                        <div id="collapses3" class="collapse " aria-labelledby="headings3" data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <div class="row" style="margin-top: 0px">
                                                            <div class="col-md-12" style="margin-top: 10px">

                                                                <table class="table " id="example">
                                                                    <thead>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Customer Name</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Phone No.</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Assign Date</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Status</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Last Follow up</th>
                                                                    <th style="background: none; border-bottom: 2px solid; color: black; font-size: 18px; font-weight: 600;">Comment</th>
                                                                    </thead>
                                                                    <tbody>
                                                                    @php
                                                                        $x=0;
                                                                    @endphp

                                                                    @while($x<10)
                                                                        <tr>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;display: flex" ><div><img class="view_image" src="https://erp.print247.us/storage/users/default.png" width="50px" style=" margin-top: -10px; margin-right: 12px; "></div><div> <p style=" font-weight: 600; ">John Vastola</p> <p style=" margin-top: -12px; ">test@gmail.com</p></div></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">03000000000</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">12-12-2020</td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"><p style="background-color: #88FC22;border-radius: 13px;width: 65px;height: 30px;"><span style=" margin-top: 4px; margin-left: 13px; position: absolute; ">Sale</span></p></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;"></td>
                                                                            <td style=" height: 60px;padding-top: 19px; color: black; font-weight: 500;">Good</td>
                                                                        </tr>
                                                                        @php
                                                                            $x++;
                                                                        @endphp
                                                                    @endwhile
                                                                    </tbody>
                                                                </table>

                                                            </div>
                                                        </div>


                                                    </div>
                                                </div>

                                            </div>

                                        </div>                                    </div>
                                </div>




                            </div>

                        </div>
                </div>











                </div>
            </div>
        </div>
        </div>
        </div>


    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@if(1)
    @section('javascript')
        @else
            @section('javascript1')
                @endif
                <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.9.4/Chart.js"></script>
                <script>
                    var xValues = ["Italy", "France"];
                    var yValues = [55, 65];
                    var barColors = [
                        "#91bb61",
                        "#242424",
                    ];

                    new Chart("myChart", {
                        type: "doughnut",
                        data: {
                            // labels: xValues,
                            datasets: [{
                                backgroundColor: barColors,
                                data: yValues,
                                borderWidth: 0, // Set the border width to 0 to remove the border
                                borderColor: 'black' // Set border color to transparent
                            }]
                        },
                        options: {
                            tooltips: {
                                enabled: false
                            },
                            hover: {
                                mode: null
                            },                cutoutPercentage: 80 // Adjust this value to control the size of the segments

                        }
                    });
                </script>
                </script>
                <script>

                    $(document).ready(function() {

                        $(document).on('click','.view_item',function (){
                            var id = $(this).attr('customer-id');

                            $.ajax({
                                url: public_var+'/admin/customer-products/'+id,
                                type: 'get',
                                success: function (response){
                                    $('#acc_table tr').remove();
                                    var product_count = response.length
                                    if (product_count>0){
                                        for (var j=0; j<product_count; j++){
                                            $('#acc_table').append('<tr><td>' +
                                                response[j].id +
                                                '</td><td>' +
                                                response[j].item_name +
                                                '</td>' +
                                                '<td class="action "> <div> <input type="checkbox" style="float:left;" name="child_item[]" value='+response[j].id +' > <input type="radio" value='+response[j].id +' style="float:right;" name="parent_item"></div>  </td>' +
                                                '</tr>')
                                        }
                                    }else {
                                        $('#acc_table').append('<tr>' +
                                            '<td>' +
                                            '<h1>No Product Found</h1>' +
                                            '</td>' +

                                            '</tr>')
                                    }

                                }
                            })

                            $('#customerItem').modal('show');
                        })

                        $('.deleteCustom').click(function () {
                            var id = $(this).attr('dataid');
                            $('#deleteid').val(id);
                            $('#myModal').modal('show');
                        });})
                </script>
                <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>
                <script>
                    $(document).ready(function() {
                        $('#example').DataTable( {
                            "order": false,
                            "lengthChange": false,
                            "info": false,


                            "pageLength": 3,
                            language: {
                                searchPlaceholder: "Search records",
                                search: "",
                            },

                            // "order": [[ 1, "asc" ]]
                        } );
                    } );
                </script>



            @stop
