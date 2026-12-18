@extends('voyager::master')
@php  $jobcardss=new App\Combination(); @endphp
@can('add',$jobcardss)
    @section('css')
        <style>
            .color {
                color: red;
            }

            .mb_7 {
                margin-bottom: 7px;
            }

            .pl_4 {
                padding-left: 4px;
            }

            .pl_0 {
                padding-left: 0px;
            }

            .pr_4 {
                padding-right: 4px;
            }

            .pr_0 {
                padding-right: 0px;
            }

            .p_0 {
                padding: 0px;
            }

            .form-control {
                border: 1px solid #ccc;
            }

            .panel-body .select2-selection {
                border: 1px solid #ccc;
                border-radius: 2px;
            }

            .form-group {
                margin-bottom: 12px;
            }

            input[type=number]::-webkit-inner-spin-button,
            input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .set_input {
                background: none !important;
                border: none;
                font-size: 16px;
                font-weight: bold;
            }

            .form-control {

                border: none !important;
            }

            .table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th {
                padding: 3px;
                line-height: 1.42857143;
                vertical-align: top;
            }

            /*.select2-container--default .select2-selection--single .select2-selection__arrow {*/
            /*    height: 28px;*/
            /*    right: 3px;*/
            /*    display: none;*/
            /*}*/
            /*.panel-body .select2-selection {*/
            /*     border: none;*/
            /* }*/
            th {
                background-color: black !important;
                color: white !important;
                width: 100px;
                border-radius: 7px;
            }

            .form-control[disabled], .form-control[readonly], fieldset[disabled] .form-control {
                background-color: #cbe3ea9e;
                opacity: 1;
            }

            .form-control {
                color: #76838f;
                background-color: #cbe3ea9e !important;
                background-image: none;
                border: 1px solid #e4eaec;
                font-weight: bolder;
            }

            .row {
                margin-right: 0px;
                margin-left: 0px;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
            }

            .dtable {
                width: 94%;
                margin-left: 3%;
                border-radius: 2500px;
            }

        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Combination
        </p>

    @stop

    @section('content')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-lg-1 "></div>
                <div class="col-lg-10 col-md-12">

                    <div class="panel panel-bordered">
                        <form action="{{url("admin/combinations/$combination->id")}}" method="POST"
                              enctype="multipart/form-data" id="combinationForm">
                            @method('PUT')
                            {{ csrf_field() }}
                            @include('vendor.voyager.combinations._field')
                        </form>

                    </div>
                </div>
            </div>
        </div>

        <div id="new-comb-html" style="display: none">
            @include("vendor.voyager.combinations.add-new")
        </div>
        <table style="display: none">
            <tbody id="new-product-html">
            @include("vendor.voyager.combinations.add-new-product")
            </tbody>
        </table>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@include('vendor.voyager.combinations._script')

