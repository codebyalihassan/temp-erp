@extends('voyager::master')
@php  @$UsShipmentTracking=App\PackingListsCarton::first(); @endphp
@can('read',$UsShipmentTracking)

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Tracking Detail
        </p>

        <a href="{{url('admin/packing-lists-cartons')}}" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>

    @stop

    @section('content')

        <div class="modal-dialog  modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    </button>
                    <h3 class="modal-title alert alert-info" style="margin-bottom: 0;font-weight: bold">Shipment Reference <span style="margin-left: 20px">{{$carton->tracking_id}}</span></h3>
                </div>
                <div class="modal-body" style="padding-top: 0">
                <div class="btn-group-sm">
                    @foreach($siblings as $s)
                        <button class="btn btn-primary tracking-number">{{$s}}</button>
                    @endforeach
                </div>
                </div>
                <div id="modal-content">
                    @include("vendor.voyager.packing-lists-cartons.carton-detail")
                </div>

            </div>
        </div>
        <input type="hidden" id="carton-detail-url" value="{{url("/admin/packing-list-cartons/carton-detail")}}">

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        const trackingNumber = document.getElementsByClassName("tracking-number")
        const modalContent = document.getElementById("modal-content")
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");
        const url = document.getElementById("carton-detail-url").value
        trackingNumber.forEach(function (element){
            element.addEventListener("click",function (){
                const number = (element.textContent || '').replace(/[^A-Za-z0-9]/g, '').toUpperCase()
                const isUps = /^1Z[A-Z0-9]{16}$/.test(number)
                if (number.length === 10 || isUps) {
                    getCartonDetail(number);
                } else {
                    toastr.error("In-Valid Tracking Number");
                }
            })
        })
        function getCartonDetail(number){
            const xhr = new XMLHttpRequest();
            xhr.open("GET", `${url}/${number}`, true);
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.onreadystatechange = function () {
                if (xhr.readyState === 4) {
                    if (xhr.status === 200) {
                        const response = xhr.response;
                        if (response.includes("</div>")) {
                            modalContent.innerHTML = response
                        } else {
                            toastr.success(response);
                        }
                    } else {
                        toastr.success(`Error: ${xhr.status} ${xhr.statusText}`);
                        console.error("Error:", xhr.status, xhr.statusText);
                    }
                }
            };
            xhr.onerror = function (error) {
                console.error("Network error:", error);
            };
            xhr.send();
        }
    </script>
@stop
