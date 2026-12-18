<div id="pak" class="tab-pane fade in active">
    <div class="table-responsive">
        <table id="" class="table table-hover shareapprovetable ">
            <thead>
            @include('vendor.voyager.dieline.maintable')
            </thead>
            <tbody>
            @if(@$pdfs)
                @foreach($pdfs as $pdf)
                @foreach($pdf as $dt)
                    @include('vendor.voyager.dieline.main1')
                @endforeach
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>

<script>
    $(document).ready(function () {
        $('.shareapprovetable').DataTable({
            order: [[1, 'desc']]
        });
    });
</script>

<script>
    function changeDesigner(selectElement) {
        console.log(selectElement);
        if (confirm("Are you sure you want to change the designer?")) {
            // Find the closest <tr> for the selected dropdown
            var row = selectElement.closest('tr');

            // Find the <td> with class 'serial' within that <tr>
            var serialElement = row.querySelector('td.serial');

            // Get the content of the serialElement, remove any spaces
            var serial = serialElement.textContent.trim().replace(/\s+/g, '');


            // Get the selected value from the dropdown
            var selectedValue = selectElement.value;
            console.log(selectedValue, serial)
            // Sending a GET request with the serial number as the ID
            fetch(`/admin/pdf/update-designer?serial=${serial}&status=${selectedValue}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    if (data.data) {
                        alert(data.message);  // Will show 'Boom! Designer switched successfully!'
                        window.location.reload();

                    } else {
                        alert(data.message);  // Will show one of the error messages
                    }
                })

                .catch((error) => {
                    console.error('Error:', error);
                });
        }
    }
</script>

