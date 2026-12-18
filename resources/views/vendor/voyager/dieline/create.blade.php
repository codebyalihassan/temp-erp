@extends('voyager::master')
@php $customerset = new App\Pdf(); @endphp

@can('add', $customerset)
    @section('css')
        <style>
            .color {
                color: red;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Dieline
        </p>
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{ url('admin/pending-dielines') }}" method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <div class="panel-body">
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="customer_id">Customer Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" name="customer_id" required>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $user)
                                                <option value="{{ $user->id }}">{{ $user->company_name }}
                                                    - {{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <table style="width: 100%;">
                                    <tbody class="append">
                                    <tr class="maintr">
                                        <td>
                                            @include("vendor.voyager.dieline.single-detail")

                                        </td>

                                    </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="addRowData" style="display: none">
            @include("vendor.voyager.dieline.single-detail")
        </div>
    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        let addRowData = $('.addRowData').html();
        addRowData = `<tr class="maintr"><td>${addRowData}</td></tr>`;
        $("tr.maintr select.form-control").select2()
        $(document).ready(function () {
            $(document).on('change', '.product-type', function () {
                var productData = $(this).find('option:selected').data('product');

                var productSelect = $(this).closest('tr').find('select[name="product[]"]');
                productSelect.empty().append('<option value="">Please Select Product</option>');
                console.log('Product Data:', productData);
                for (let id in productData) {
                    if (productData.hasOwnProperty(id)) {
                        const name = productData[id];
                        productSelect.append(`<option value="${id}">${name}</option>`);

                    }
                }
            })
        });

        function deleteRow(button) {
            button.closest("tr").remove()
        }

        $(document).on("click", '.addRowBtn', function (e) {
            $('.append').append(addRowData)
            $('.append .maintr:last select.form-control').select2()
            updateRow();

        })

        $(document).on("click", '.deleteRowBtn', function (e) {
            e.target.closest("tr").remove()
            updateRow();

        })

        function updateRow() {
            $('.append .maintr').each(function (index) {
                var count = index + 1;
                const TR = $(this);
                const button = TR.find('.custom-btn');
                if (button.length) {
                    if (index === 0) {
                        button.addClass("addRowBtn btn btn-success")
                        button.removeClass("deleteRowBtn")
                        button.text("+")
                    } else {
                        button.addClass("deleteRowBtn btn btn-danger")
                        button.removeClass("addRowBtn")
                        button.text("-")
                    }
                }
                TR.find('.detailno').text("Detail " + count);
            })
        }


    </script>
@stop
