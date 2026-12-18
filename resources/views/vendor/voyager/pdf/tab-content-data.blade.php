<div id="pak" class="tab-pane fade in active">
    <div class="table-responsive">
        <table id="" class="table table-hover shareapprovetable ">
            <thead>
            @include('vendor.voyager.pdf.header')
            </thead>
            <tbody>
            @if(@$pdfs)
                @foreach($pdfs as $dt)
                    @include('vendor.voyager.pdf.tr')
                @endforeach
            @endif
            </tbody>
        </table>
    </div>
</div>

<script>
    $(document).ready(function () {
        $('.shareapprovetable').DataTable({
            order: [[9, 'desc']]
        });
        
        // Initialize tooltips for spell check logs
        $('[data-toggle="tooltip"]').tooltip();
    });
</script>

<script>
    function changeDesigner(selectElement) {
        console.log(selectElement);
        if (confirm("Are you sure you want to change the designer?")) {
            var row = selectElement.closest('tr');

            var serialElement = row.querySelector('td.serial');

            var serial = serialElement.textContent.trim().replace(/\s+/g, '');


            var selectedValue = selectElement.value;
            console.log(selectedValue, serial)
            fetch(`/admin/pdf/update-designer?serial=${serial}&status=${selectedValue}`, {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                },
            })
                .then(response => response.json())
                .then(data => {
                    if (data.data) {
                        alert(data.message);
                    } else {
                        alert(data.message);
                    }
                })

                .catch((error) => {
                    console.error('Error:', error);
                });
        }
    }

    function handelDownloadFile(button) {
        const downloadButtonsV = document.getElementById("downloadButtonsV")
        const serial = button.closest("tr").getAttribute("data-serial")
        const count = button.getAttribute("data-count")
        let html = '<div class="row">'
        for (let i = 1; i <= count; i++) {
            html += `<div class="col-md-4" style="display: flex;justify-content: center"><form action="${baseURL}/admin/pdfs/downloadFile/${serial}-${i}" method="post"><input type="hidden" name="_token" value="${csrfToken}" ><button type="submit" class="fileVersionBtn" onclick="hideModal(this)">File (V${i})</button></form></div>`
        }
        html += "</div>"
        downloadButtonsV.innerHTML = html
    }


    function handelRevisionModal(button) {
        const revisionModal = document.getElementById("revisionModal")
        const serial = button.getAttribute("data-serial")
        const form = revisionModal.querySelector("form")
        form.action = `${baseURL}/admin/pdfs/${serial}/revision`
    }


</script>

