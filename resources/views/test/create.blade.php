@extends('voyager::master')
@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('read',$UsShipmentTracking)

    @section('css')
        <style>

            .container {
                max-width: 700px;
                border: 1px solid;
                margin: auto;
            }

            .query_customer {
                width: 100%;
                display: flex;
                justify-content: space-between;
            }

            .query {
                width: 25%;
            }


            .query_detail {
                width: 100%;
                display: flex;
                justify-content: center;
            }

            .sub_detail {
                width: 17%;
            }

            .product {
                width: 100%;
                display: flex;
                justify-content: space-between;
            }

            .product_name {
                width: 15%;
            }


            .sku_detail {
                width: 100%;
                display: flex;
                justify-content: space-between;
            }

            .sku_name {
                width: 15%;
            }

            .tiers {
                width: 40%;
                display: flex;
            }

            .tier {
                width: 33%;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Shipment Detail
        </p>

        <a href="" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>

    @stop

    @section('content')
        <div class="page-content container view">
            <div class="row">
                <div class="col-lg-6">
                    <a href="https://print247.us/"><img
                            src="https://print247.us/wp-content/uploads/2023/01/Print247-Logo.png"
                            alt=""></a>
                </div>
            </div>
            <div class="query_customer">
                <div class="query">
                    <h3>Estimate Quote Camby Smock Shop</h3>
                    <p>8411 Windfall Ln STE 70</p>
                </div>
                <div class="customer">
                    <h5>Phone:9377768488</h5>
                    <h5>Email: cambyvape@gmail.com</h5>
                    <h5>Website:</h5>
                </div>
            </div>
            <div class="query_detail">
                <div class="sub_detail">
                    <h5>Date:</h5>
                    <h5>2023-05-17</h5>
                </div>
                <div class="sub_detail">
                    <h5>Order No:</h5>
                    <h5>0356-2023-05</h5>
                </div>
                <div class="sub_detail">
                    <h5>Delivery Date:</h5>
                </div>
            </div>
            <h3>Product No 1:</h3>
            <div class="product">
                <div class="product_name">
                    <h4>Product Name</h4>
                </div>
                <div class="detail">
                    <h4>Abd</h4>
                </div>
            </div>
            <div class="product">
                <div class="product_name">
                    <h4>Product Type</h4>
                </div>
                <div class="detail">
                    <h4>3</h4>
                </div>
            </div>
            <div class="product">
                <div class="product_name">
                    <h4>Weight</h4>
                </div>
                <div class="detail">
                    <h4></h4>
                </div>
            </div>
            <div class="product">
                <div class="product_name">
                    <h4>Total Number of Sku</h4>
                </div>
                <div class="detail">
                    <h4></h4>
                </div>
            </div>
            <div class="product">
                <div class="product_name">
                    <h4>Is Bench Mark</h4>
                </div>
                <div class="detail">
                    <h4></h4>
                </div>
            </div>
            <div class="sku_detail">
                <div class="sku_name">
                    <h4>Sku Name</h4>
                </div>
                <div class="tiers">
                    <div class="tier">
                        <h4>Tier 1</h4>
                    </div>
                    <div class="tier">
                        <h4>Tier 2</h4>
                    </div>
                    <div class="tier">
                        <h4>Tier 3</h4>
                    </div>
                </div>
            </div>
            <div class="sku_detail">
                <div class="sku_name">
                    <h4>Abd 1</h4>
                </div>

                <div class="tiers">
                    <div class="tier">
                        <h4>123</h4>
                    </div>
                    <div class="tier">
                        <h4>456</h4>
                    </div>
                    <div class="tier">
                        <h4>789</h4>
                    </div>
                </div>
            </div>
            <h3>Product Material Details</h3>
            <div class="product_materials">
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="White">White</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="Panton">Panton</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="Embossing">Embossing</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="Die Cutting">Die Cutting</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="Drip off">Drip off</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="No Pasting">No Pasting</label>
                </div>
                <div class="prod_mater">
                    <label><input class="circle-extra-finish " type="checkbox" value="Snap Lock Bottom">Snap Lock Bottom</label>
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
@stop
