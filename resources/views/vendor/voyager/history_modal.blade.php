

<!-- Modal -->

<div class="modal fade nestedTableModal" id="nestedTableModal" tabindex="-1" aria-labelledby="nestedTableModalLabel" aria-hidden="true" style="width: auto;right: 2%;top: 7%;height: fit-content;">
    <div class="modal-dialog modal-dialog-centered modal-md" style="position:static;margin: 0%">
        <div class="modal-content" style="margin-top: 14%">
            <div class="modal-header py-2" style="display: flex">
                <h6 class="modal-title" style="font-size: 14px;width: 90%">
                    Query Pricing
                    <a href="" target="_blank" class="calculatepricemodel" style="text-decoration: none" ><span style=" color: green; font-weight: 700; " class="query_number_history"></span></a>
                </h6>
                <div>
                    <button type="button" class="btn btn-sm"  data-dismiss="modal" aria-label="Close" style="font-size: 12px;border: none;background: grey;margin-top: -21px;margin-bottom: -13px;margin-left: 39px;">
                        x
                    </button>
                </div>
            </div>
            <div class="modal-body p-2" style="height: auto">
                <table id="dynamicTableContent" style="width: 100%;font-size: 11px;border-collapse: collapse;margin-top: -20px;" border="1">
                    <tr>
                        <td>Loading...</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

    <script>
        function openModalWithID(id) {
            console.log("ok it is working", id);

             // alert(`Opening modal for ID: ${id}`);
            const url = `/admin/queryfind/${id}`;
            const table = document.getElementById("dynamicTableContent");

            console.log("table", table);

            table.innerHTML = '<tr><td>Loading...</td></tr>';

            $('#nestedTableModal').modal({
                backdrop: false,
                keyboard: true,
                focus: false,
                show: true
            });

            document.querySelectorAll('.modal-open').forEach(function(el) {
                console.log("el", el);
                el.style.setProperty('overflow', 'scroll', 'important');
            });

            // Don't trap focus in modal - allow interaction with background
            $('#nestedTableModal').off('shown.bs.modal hidden.bs.modal');

            // Remove modal-open class and backdrop to allow background interaction
            setTimeout(function() {
                
                $('body').removeClass('modal-open');
                
                // $('.modal-backdrop').remove();
                
                // Ensure the modal doesn't interfere with focus events
                $('#nestedTableModal').css('pointer-events', 'none');
                $('#nestedTableModal .modal-content').css('pointer-events', 'auto');
                
                // Remove any focus trapping attributes
                $('#nestedTableModal').removeAttr('tabindex');
                $('#nestedTableModal').attr('aria-hidden', 'false');
                
                // Re-enable focus on background elements
                $('input, textarea, select, button').not('#nestedTableModal *').each(function() {
                    $(this).removeAttr('tabindex');
                    $(this).css('pointer-events', 'auto');
                });
                
                // Force click events to work on background inputs
                $(document).off('click.modalFix').on('click.modalFix', 'input, textarea, select', function(e) {
                    if (!$(this).closest('#nestedTableModal').length) {
                        // This is a background element, ensure it gets focus
                        var $this = $(this);
                        setTimeout(function() {
                            $this[0].focus();
                            if ($this[0].select && ($this.is('input[type="text"]') || $this.is('textarea'))) {
                                $this[0].select();
                            }
                        }, 10);
                    }
                });
            }, 100);

            
            
            // Add cleanup when modal is closed
            $('#nestedTableModal').on('hidden.bs.modal', function() {
                $(document).off('click.modalFix');
            });
            
            fetch(url)
                .then(res => res.json())
                .then(response => {

                    console.log("response", response);

                    $('.query_number_history').text(`(${response.query_ref})`);
                    const button = document.querySelector('.calculatepricemodel');
                    const orderId =response.query_id;
                    const baseUrl = window.location.origin;
                    const dynamicLink = `${baseUrl}/admin/us-customer-order-latests/calculate_price/web/${orderId}/edit`;

                    button.setAttribute('href', dynamicLink);
                    const data = response.data;
                    if (!data || Object.keys(data).length === 0) {
                        console.log("no data found");
                        table.innerHTML = '<tr><td>No data found</td></tr>';
                        return;
                    }

                    let html = '';
                    Object.entries(data).forEach(([key, item]) => {
                        const totals = item.suggested_price.map((price, index) => {
                            const numericPrice = Number(String(price ?? '').replace(/[$,]/g, ''));
                            const numericQuantity = Number(String(item.quantity[index] ?? '').replace(/,/g, ''));
                            const total = numericPrice * numericQuantity;

                            return Number.isFinite(total) ? total.toFixed(2) : '-';
                        });

                        html += `
                      <tr>
<td style="width: 60%;"><p style="line-height: normal;text-align:left;font-size: 14px">${item.description.replace(/\n/g, '<br>')}</p></td>
                        <td>
                          <table class="nested" style="width: 100%; font-size: 12px;" border="1">
                            <tr>
                             <td><center>Qty</center></td> ${item.quantity.map(q => `<td style="line-height: 0.7"><center>${q}</center></td>`).join('')}
                            </tr>
                            <tr>
                             <td><center>SC</center></td> ${item.shipment_cost.map((val, index) => `<td style="line-height: 0.7"><center>${val}</center></td>`).join('')}
                            </tr>
                             <tr>
                             <td><center>PC</center></td> ${item.product_cost.map((val, index) => `<td style="line-height: 0.7"><center>${val}</center></td>`).join('')}
                            </tr>
                            <tr>
                             <td><center>UC</center></td> ${item.total_unit_cost.map((val, index) => `<td style="line-height: 0.7"><center>${val}</center></td>`).join('')}
                            </tr>
                               <tr>
                              <td><center>CP</center></td>${item.calculated_price.map((val, index) => `<td style="line-height: 0.7"><center>${val}</center></td>`).join('')}
                            </tr>
                            <tr>
                              <td><center>SP</center></td>${item.suggested_price.map(c => `<td style="line-height: 0.7;color:green;font: bold"><center>${c}</center></td>`).join('')}
                            </tr>
                            <tr>
                              <td><center>T</center></td>${totals.map(total => `<td style="line-height: 0.7;color:green;font-weight:bold"><center>${total}</center></td>`).join('')}
                            </tr>
                          </table>
                        </td>
                      </tr>
                    `;
                    });

                    table.innerHTML = html;
                })
                .catch(err => {
                    table.innerHTML = `<tr><td>Error loading data</td></tr>`;
                    console.error(err);
                });
        }
    </script>
{{--<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>--}}
