<table class="table table-striped fulltable" id="myTable">
    <thead>

    </thead>
    <tbody id="acc_table">
        {{-- @dd($order_taking->order_Detail[2]); --}}
        @php
            $wpsAll = [];
            $machine29PlanMethods = [];
            foreach ($order_taking->plans as $m29DropdownPlan) {
                if ((int) $m29DropdownPlan->machine_id !== 29) {
                    continue;
                }
                $m29DropdownMethod = (string) $m29DropdownPlan->plan_method;
                $machine29PlanMethods[$m29DropdownMethod] = true;
                $machine29PlanMethods[str_replace('_individual', '', $m29DropdownMethod)] = true;
            }
        @endphp
        @foreach ($order_taking->order_Detail as $key11 => $order_detail)
            @php
                $wpsAll[$order_detail->order_no] = $order_detail->wps;
            @endphp

            <tr class="count " id="{{ $order_detail->order_no }}" data="{{ $key11 }}"
                data-id="{{ $order_detail->id }}" data-linked-child="{{ $order_detail->linked_query_detail_id ? 1 : 0 }}">
                <td>
                    <div class="MuiBox-root css-1opm0co"
                        style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                        <div class="MuiBox-root css-70qvj9"
                            style="height: 50px;width: 100%;display: flex;justify-content: space-between">
                            <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                Projects {{ $key11 + 1 }}
                                @include(
                                    'vendor.voyager.us_customer_order_leatest.include.share-project-pricing-dropdown',
                                    ['projectNumber' => $key11 + 1]
                                )
                                @include('vendor.voyager.us_customer_order_leatest.include.chatmodule')
                                @if (@$order_detail->old_detail_id != null)
                                    @include('vendor.voyager.us_customer_order_leatest.include.oldquotebutton')
                                @endif
                                @include('vendor.voyager.us_customer_order_leatest.include.quote-version')

                            </h5>
                            <div>
                                @if (checkUserRoles('developer'))
                                    <h3>Hello</h3>
                                @endif
                                <div class="collapse-project" style="font-size: 25px; padding: 0 15px">
                                    <i class="fa-solid fa-chevron-right collapse-close collapse-action"
                                        data-action="close" data-other="open" data-style="show"
                                        style="display: none"></i>
                                    <i class="fa-solid fa-chevron-down collapse-open collapse-action" data-action="open"
                                        data-other="close" data-style="hide"></i>
                                </div>
                            </div>
                        </div>

                    </div>

                    @php
                        $response = $order_detail->sinalite_detail;
                        // dd($response);
                    @endphp
                    @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                    <div class="project-linked-quotes-row hide-on-collapse"
                        style="display: flex; justify-content: flex-end; padding: 0 20px 8px;">
                        @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-pricing-block')
                    </div>

                    @if (@$manager)
                        @include('vendor.voyager.us_customer_order_leatest.query.manage.price_calulate_sku')
                    @else
                        @include('vendor.voyager.us_customer_order_leatest.query.price_calulate_sku')
                    @endif

                    @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                </td>
            </tr>
        @endforeach

    </tbody>
</table>
<input type="hidden" id="wpsAll" value="{{ json_encode($wpsAll) }}">
<style>
    tr.old-price-hidden {
        display: none !important;
    }
</style>
<script>
    if (!window.__oldPriceToggleBound) {
        window.__oldPriceToggleBound = true;
        document.addEventListener('click', function(e) {
            var btn = e.target.closest ? e.target.closest('.old-price-toggle') : null;
            if (!btn) {
                return;
            }
            e.preventDefault();
            var tbody = btn.closest('tbody');
            if (!tbody) {
                return;
            }
            var rows = tbody.querySelectorAll('tr.old-price-row');
            var hide = !rows.length || !rows[0].classList.contains('old-price-hidden');
            rows.forEach(function(row) {
                row.classList.toggle('old-price-hidden', hide);
            });
            var icon = btn.querySelector('.old-price-icon');
            if (icon) {
                icon.classList.toggle('fa-chevron-up', !hide);
                icon.classList.toggle('fa-chevron-down', hide);
            }
        });
    }
</script>
