@extends('voyager::master')
@php  $outward=new App\Models\UsOrderPackingList(); @endphp
@can('browse',$outward)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="display: flex;align-items: center">
                <div class="col-md-4">
                    <p class="page-title">
                        <i class="voyager-double-left"></i>
                        Packing List Cartons
                    </p>
                </div>
                @php

                    $scannedCartons = json_decode($packing_list->cartons_scanned) ?? [];
                @endphp
                <div class="col-md-4" style="text-align: center">
                    <p class="page-title" style="font-size: 25px;">
                        {{"PL-".sprintf('%04d',$packing_list->ref_no).date('-Y-m', strtotime($packing_list->date))}}
                        <span style="margin-left: 20px">(<span id="cartonCount">{{count($scannedCartons)}}</span>/<span
                                id="totalCount">{{$packing_list->packing_detail_sum_no_of_ctn}}</span>)</span>
                    </p>
                </div>
                <div class="col-md-4"></div>
            </div>
        </div>
    @stop
    @section('content')
        <style>
            /*::selection {*/
            /*    background-color: #EEA47F;*/
            /*    color: #01539D;*/
            /*}*/
        </style>
        <div class="page-content browse container-fluid">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="barcodeInput"></label>
                                <input class="form-control" type="text" id="barcodeInput" placeholder="Scan Carton Label">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h2 style="font-weight: bold">Carton</h2>
                            <table style="width: 100%;">
                                <tr>
                                    <th style="font-weight: bold">ITEM</th>
                                    <th style="font-weight: bold">Quantity</th>
                                </tr>
                                <tbody id="cartonItemsBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <div>
                        <div class="table-responsive">
                            <table id="example" class="table table-hover">
                                <thead>
                                <tr>
                                    <th>Carton No.</th>
                                    <th>Items</th>
                                    <th>Quantity</th>
                                </tr>
                                </thead>
                                <tbody id="tableBody">
                                    <?php
                                    $combinations = [];
                                    if (@$packing_list->packingDetail) {
                                        foreach (@$packing_list->packingDetail as $detail) {
                                            $c = json_decode($detail->commodity);
                                            $q = json_decode($detail->qty);
                                            $items = [];
                                            foreach ($c as $k => $v) {
                                                $items[] = ['item' => $v, 'qty' => $q[$k]];
                                            }
                                            $combinations[$detail->id]['cartons'] = $detail->no_of_ctn;
                                            $combinations[$detail->id]['items'] = $items;
                                        }
                                    }
//                                    dd($combinations,$scannedCartons);
                                    $combination_ids = array_keys($combinations);
                                    ?>
                                @if(count($scannedCartons)>0)
                                    @foreach($scannedCartons as $carton)
                                        @php
                                            $carton = explode("-",$carton);
                                            $detailID = $carton[1];
                                            $carton_no = $carton[2];
                                            $comb = @$combinations[$detailID]["items"][0];
                                        @endphp
                                        <tr>
                                            <td>{{getCartonNo($detailID, $carton_no, $combinations)}}</td>
                                            <td><span>{{$comb["item"]}}</span></td>
                                            <td><span>{{$comb["qty"]}}</span></td>
                                        </tr>
                                    @endforeach
                                @endif
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @foreach($combinations as $key => $val)
                <input type="hidden" id="comb-{{$key}}" value="{{json_encode($val)}}">
            @endforeach
            <input type="hidden" id="packingListId" value="{{$packing_list->id}}">
            <input type="hidden" id="combinationIds" value="{{json_encode($combination_ids)}}">
            <input type="hidden" id="submitURL" value="{{url('/admin/us-order-packing-lists/carton/store-for-gatePass')}}">
            <input type="hidden" id="csrfToken" value="{{csrf_token()}}">
            <input type="hidden" id="ups_label" value="">
            @stop
            @else
                @include('vendor.voyager.errors.authenticate_error')
            @endcan
            @section('javascript')
                <script type="text/javascript">
                    const packingListId = document.getElementById("packingListId").value
                    const barcodeInput = document.getElementById("barcodeInput");
                    const tableBody = document.getElementById("tableBody");
                    const cartonItemsBody = document.getElementById("cartonItemsBody");
                    const totalCount = parseInt(document.getElementById("totalCount").textContent);

                    let combinationIds = document.getElementById("combinationIds").value
                    combinationIds = JSON.parse(combinationIds)

                    const cartonCountSpan = document.getElementById("cartonCount")
                    let cartonCount = parseInt(cartonCountSpan.textContent)

                    window.onload = function () {
                        barcodeInput.focus();
                    }

                    document.onkeydown = function (event) {
                        if (event.keyCode === 13) {
                            let barcodeInputValue = barcodeInput.value;
                            if (barcodeInputValue) {
                                if (barcodeInputValue.includes('-')) {
                                    const barcodeInputValueInArray = barcodeInputValue.split("-");
                                    if (barcodeInputValueInArray.length === 3) {
                                        const getPackingListID = barcodeInputValueInArray[0];
                                        const getDetailID = barcodeInputValueInArray[1];
                                        const getCartonNo = barcodeInputValueInArray[2];
                                        if (parseInt(getPackingListID) === parseInt(packingListId)) {
                                            if (combinationIds.indexOf(parseInt(getDetailID)) !== -1) {
                                                let combination = document.getElementById(`comb-${getDetailID}`).value
                                                combination = JSON.parse(combination)
                                                const totalCartonsInCombination = combination.cartons;
                                                const cartonItems = combination.items;
                                                cartonItemsBody.innerHTML = '';
                                                cartonItems.forEach(function (element) {
                                                    let columns = [element.item, element.qty];
                                                    let tr = document.createElement("tr");
                                                    columns.forEach(function (element) {
                                                        const td = document.createElement("td");
                                                        td.textContent = element;
                                                        tr.appendChild(td);
                                                    })
                                                    cartonItemsBody.appendChild(tr);
                                                });
                                                if (parseInt(getCartonNo) <= parseInt(totalCartonsInCombination)) {
                                                        let csrfToken = document.getElementById("csrfToken").value
                                                        let url = document.getElementById("submitURL").value
                                                        let data = {
                                                            packing_list_id: getPackingListID,
                                                            detail_id: getDetailID,
                                                            carton: getCartonNo,
                                                            _token: csrfToken
                                                        }
                                                        const xhr = new XMLHttpRequest();
                                                        xhr.open("POST", url, true);
                                                        xhr.setRequestHeader("Content-Type", "application/json");
                                                        xhr.onreadystatechange = function () {
                                                            if (xhr.readyState === 4) {
                                                                if (xhr.status === 200) {
                                                                    const response = JSON.parse(xhr.responseText);
                                                                    if (response.status === 'success') {
                                                                        updateCartons(getDetailID, getCartonNo);
                                                                        toastr.success(response.message);
                                                                        barcodeInput.placeholder = 'Scan Carton Label';
                                                                    } else {
                                                                        toastr.error(response.message);
                                                                    }
                                                                } else {
                                                                    console.error("Error:", xhr.status, xhr.statusText);
                                                                }
                                                            }
                                                        };
                                                        xhr.onerror = function (error) {
                                                            console.error("Network error:", error);
                                                        };
                                                        xhr.send(JSON.stringify(data));
                                                } else {
                                                    toastr.error("Carton not found")
                                                }
                                            } else {
                                                toastr.error("Combination not found")
                                            }
                                        } else {
                                            toastr.error("Wrong Packing List")
                                        }
                                    } else {
                                        toastr.error("Not a valid Carton label")
                                    }


                                } else {
                                        toastr.error("Carton Not Found")

                                }
                                barcodeInput.value = '';
                            }
                        }
                    }

                    function updateCartons(detail_id, carton_no) {
                        if (cartonCount < totalCount) {
                            cartonCount++;
                            let combination = document.getElementById(`comb-${detail_id}`).value
                            combination = JSON.parse(combination)
                            let items = combination.items

                            let newCartonNo = getCartonNo(detail_id, carton_no)

                            let tr = document.createElement("tr");
                            let td = document.createElement("td");
                            let span = document.createElement("span");
                            let br = document.createElement("br");

                            let tdCartonNo = td.cloneNode(true);
                            tdCartonNo.textContent = newCartonNo;
                            tr.appendChild(tdCartonNo);

                            let tdItems = td.cloneNode(true);
                            items.forEach(function (item) {
                                let spanItem = span.cloneNode(true)
                                spanItem.textContent = item.item;
                                let brItem = br.cloneNode(true)
                                tdItems.appendChild(spanItem)
                                tdItems.appendChild(brItem)
                            })
                            tr.appendChild(tdItems)

                            let tdQty = td.cloneNode(true);
                            items.forEach(function (item) {
                                let spanQty = span.cloneNode(true)
                                spanQty.textContent = item.qty;
                                let brQty = br.cloneNode(true)
                                tdQty.appendChild(spanQty)
                                tdQty.appendChild(brQty)
                            })
                            tr.appendChild(tdQty)

                            tableBody.insertBefore(tr, tableBody.firstChild);
                            cartonCountSpan.textContent = cartonCount;
                        } else {
                            toastr.error('Cartons are reached to limit')
                        }
                    }

                    function isURL(str) {
                        let urlPattern = /^(https?:\/\/)?([\da-z.-]+)\.([a-z.]{2,6})([/\w.-]*)*\/?$/;
                        return urlPattern.test(str);
                    }

                    function getCurrentDateTime() {
                        let now = new Date();
                        let year = now.getFullYear();
                        let month = ('0' + (now.getMonth() + 1)).slice(-2);
                        let day = ('0' + now.getDate()).slice(-2);
                        let hours = ('0' + now.getHours()).slice(-2);
                        let minutes = ('0' + now.getMinutes()).slice(-2);
                        let seconds = ('0' + now.getSeconds()).slice(-2);
                        let ampm = hours >= 12 ? 'PM' : 'AM';
                        hours = hours % 12;
                        hours = hours ? hours : 12;
                        return year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds + ' ' + ampm;
                    }

                    function getCartonNo(detailID, cartonNo) {
                        let newCombinationIds = combinationIds.filter(function (element) {
                            return element <= detailID;
                        });
                        let count = 0;
                        newCombinationIds.forEach(function (element) {
                            const getCombination = document.getElementById(`comb-${element}`);
                            let val = getCombination.value;
                            let combDetail = JSON.parse(val)
                            let totalCartonsOFCombination = combDetail.cartons;
                            if (parseInt(element) === parseInt(detailID)) {
                                count += parseInt(cartonNo)
                            } else {
                                count += parseInt(totalCartonsOFCombination)
                            }
                        })
                        return count;
                    }
                </script>
    @stop
