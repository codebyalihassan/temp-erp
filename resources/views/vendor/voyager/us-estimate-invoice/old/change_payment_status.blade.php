@push('style')
  <style>
      .payment-table {
          margin: 20px;
          max-height: 300px; /* Adjust the height as needed */
          overflow-y: auto;
      }
      .payment-table table {
          width: 100%;
      }
      .payment-table th,
      .payment-table td {
          padding: 8px;
          text-align: left;
      }
  </style>
@endpush
<div class="container">
    <h2>Payment Details</h2>
    <h4 class="" style="background: #dbdbdc">Total Amount Remaining:  <b>USD {{$invoice->total}}</b></h4>
    @if($invoice->total>0)
    <form id="post_payment_status" >

        <input type="hidden"  id="invoice_modal_id" name="invoice_id" value="{{$invoice->id}}">
        <div class=" col-md-12">
            <div class="form-group">
                <label for="paymentStatus">Payment Status:</label>

                <select class="form-control" id="paymentStatus" name="paymentStatus" required>
                    <option>Select Status</option>
                    <option value="0" @if(@$payment_detail[0]->payment_status==0) selected @endif>Not Paid</option>
                    <option value="1"  @if(@$payment_detail[0]->payment_status==1) selected @endif>Partially Paid</option>
                    <option value="2"  @if(@$payment_detail[0]->payment_status==2) selected @endif>Fully Paid</option>

                </select>
            </div>
        </div>
        <div class=" col-md-12">
            <div class="form-group">
                <label for="paymentStatus">Amount:</label>

               <input type="number"  required min="0" max="{{$invoice->total}}" value="{{$invoice->total}}" @if($invoice->total==0) disabled @endif class="form-control" name="amount">
            </div>
        </div>

        <div class="col-md-12" id="fire">
            <label class="font-weight-bold col-md-5">File: </label>
            <div class="progress  col-md-6 prog_set" id="">
                <div class="progress-bar" role="progressbar"
                     aria-valuemin="0" aria-valuemax="100" id="progress0">
                </div>
            </div>
            <input id="po_attachment" type="file" onclick="fget(this, ok)" max="1"
                   class="form-control"  name="file" required >
            <input type="hidden" name="file"  id="upic0" class="upic" required>

        </div>
        <div class="col-md-12" style="display: flex;      justify-content: center;      align-items: center;" id="">
        <button type="submit"  class="btn btn-primary " onclick="disableButton(this)">Submit</button>
        </div>
    </form>
    @endif
    @if(count($payment_detail)>0)
        <div class="row" style="margin-top: 5px">
<h4>Payment History</h4>
            <div class="payment-table">
                <table class="table table-striped">
                    <thead>
                    <tr>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($payment_detail as $rec)

                        <tr>
                            <td>USD {{@$rec->amount}}</td>
                            <td>{{@$rec->formatted_created_at}}</td>

                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @endif
</div>
@section('javascript')

<script>
    function disableButton(button) {
        button.disabled = true;  // Disable the button
        setTimeout(function() {
            button.disabled = false;  // Enable the button after 4 seconds
        }, 4000);  // 4000 milliseconds = 4 seconds
    }
</script>

    {{--   <script>--}}
    {{--       var fileInput = $('#po_attachment');--}}

    {{--       fileInput.addEventListener('change', function(e) {--}}
    {{--           var files = e.target.files; // Get the selected files--}}

    {{--           // Loop through the files and upload each one--}}
    {{--           for (var i = 0; i < files.length; i++) {--}}
    {{--               var file = files[i];--}}
    {{--               uploadFile(file);--}}
    {{--           }--}}
    {{--       });--}}
    {{--       --}}
    {{--       function uploadFile(file) {--}}
    {{--           var storageRef = firebase.storage().ref();--}}
    {{--           var fileName = file.name;--}}
    {{--           var fileRef = storageRef.child(fileName);--}}

    {{--           // Upload the file to Firebase Storage--}}
    {{--           var uploadTask = fileRef.put(file);--}}

    {{--           // Track the upload progress--}}
    {{--           uploadTask.on(--}}
    {{--               'state_changed',--}}
    {{--               function(snapshot) {--}}
    {{--                   // You can track the upload progress here if needed--}}
    {{--               },--}}
    {{--               function(error) {--}}
    {{--                   // Handle errors that occur during the upload--}}
    {{--                   console.error('Error uploading file:', error);--}}
    {{--               },--}}
    {{--               function() {--}}
    {{--                   // Handle successful upload--}}
    {{--                   console.log('File uploaded successfully');--}}
    {{--               }--}}
    {{--           );--}}
    {{--       }--}}
    {{--   </script>--}}


@endsection
