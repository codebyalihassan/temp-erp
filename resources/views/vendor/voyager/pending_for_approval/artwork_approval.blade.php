<table class="table table-hover tablemain"
       style="width: 100% !important;">
    <thead>
    <tr style="background-color: #f2f2f2;">
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            ID
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Invoice ID
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Order No
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Customer Name
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Sale Representative
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Job Name
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Designer Name
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Design Type
        </th>
        <th style="border: 1px solid #ccc; padding: 12px; font-weight: bold; text-align: left; background-color: #333; color: #fff; font-family: Arial, sans-serif; ">
            Created At
        </th>
        <th class="actions text-right"
            style="border: 1px solid #ccc; padding: 12px; color: #fff; background-color: #333; font-weight: bold; ">{{ __('voyager::generic.actions') }} </th>
    </tr>
    </thead>
    <tbody>
    @php
    $pdfs=$singleoption['data'];
    $designers=$singleoption['designers'];
    @endphp
    @foreach($pdfs as $pdf)
        <tr>
            <td>
                {{$pdf->serial}}
            </td>
            <td>
                {{$pdf->invoice_id}}
            </td>
            <td>{{@$pdf->ref_order_id}}</td>
            <td>
                {{@$pdf->company_name}}
            </td>
            <td>
                {{@$pdf->sale_rep_name}}
            </td>
            <td>
                {{@$pdf->job_name}}
            </td>
            <td>
                {{@$pdf->designer_name}}
            </td>
            <td>
                @if($pdf->design_type=="Design")
                    <span
                        style="color: green; font-weight: bold; font-style: italic;">   Artwork</span>
                @else
                    <span
                        style="color: red; font-weight: bold; font-style: italic;">    {{@$pdf->design_type}}</span>
                @endif
            </td>
            <td class="us_date">
                {{@$pdf->created_at}}
            </td>

            <td class="no-sort no-click text-right" id="bread-actions">
                <div class="btn-toolbar">
                    <button type="button" data-serial="{{$pdf->serial}}"
                            data-designer="{{$pdf->designer_id}}"
                            class="btn btn-primary pull-right change-designer"
                            data-toggle="modal" data-target="#changeDesignerModal"
                            style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-edit"></i><span>Change Designer</span>
                    </button>
                    <button type="button" data-serial="{{$pdf->serial}}"
                            data-toggle="modal" data-target="#approveArtworkModal"
                            class="btn btn-warning pull-right approve-artwork"
                            style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                        <i class="voyager-edit"></i><span>Approve</span>
                    </button>
                </div>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
<div class="modal fade" id="approveArtworkModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true"></span></button>
                <h4 class="modal-title alert alert-warning"
                    style="text-align: center;margin-bottom: 0px">

                    <strong style="font-weight: bold">Note!</strong> Are you sure to
                    want to Approve this Artwork?.
                </h4>
            </div>
            <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">
                <form id="approveArtworkForm"   method="post">
                    @csrf
                    @method("PUT")
                    <input type="submit" value="Approve" class="btn btn-warning">
                </form>
                <button type="button" class="btn btn-default pull-left"
                        data-dismiss="modal">Close
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="changeDesignerModal">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"
                        aria-label="Close">
                    <span aria-hidden="true"></span></button>
                <h4 class="modal-title">Change Designer</h4>
            </div>

            <form id="changeDesignerForm"  method="post">
                @csrf
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-12">
                            <label>Designer</label>
                            <select class="form-control" name="designer_id" id="designer">
                                <option value="">Please Select</option>
                                @foreach($designers as $designer)
                                    <option value="{{$designer->id}}">{{$designer->name}}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="display:flex;justify-content: end;gap:10px">

                    <input type="submit" value="Approve" class="btn btn-primary">

                    <button type="button" class="btn btn-default pull-left"
                            data-dismiss="modal">Close
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

