
<style>
    .dpropen{
        border-left: solid 10px transparent;
        border-right: solid 10px transparent;
        border-top: solid 8px #fff;
        content: '';
        display: inline-block;
        width: 0;
        height: 0;
        margin-left: 5px;
    }

</style>
<div class="dropdown" style="display: inline-flex;">
    <!-- Button with both "Old Quote" text and dropdown functionality -->
    <button class="btn btn-info btn-sm old-quote-btn " type="button" id="dropdownMenu1" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" onclick="showDetails(this)" data-action="{{url('admin/projects/detail-quote-view-HTML/'.$order_detail->old_detail_id.'?version=old')}}" style="text-decoration:none;color: white;">
        <span  class="voyager-eye"></span> Old Quote
        <span class="caret dpropen" ></span>
    </button>

    <!-- Dropdown Menu -->
    <ul class="dropdown-menu" role="menu" aria-labelledby="dropdownMenu1" style="margin-left: 2px; min-width: 99px !important; width: 110px !important;">
        <!-- Calculator Option -->
        <li role="presentation">
            <a class="btn btn-info" target="_blank" style="text-decoration:none;color: white;margin-top: -4px;margin-bottom: -4px;font-size: 10px;margin: -4px;" role="menuitem" tabindex="-1" href="{{url('admin/us-customer-order-latests/calculate_price/web/'.$order_taking->p_id.'/edit')}}">
                <span style=" margin-left: -12px;" class="voyager-eye"></span> View Prices
            </a>
        </li>
    </ul>
</div>
@if($loop->last)
    <style>
        .css-70qvj9{
            height: auto !important;
        }
    </style>
    <script>
        // Hide dropdown on click of the button (Old Quote text)
        $('.btn-info').click(function(event) {
            event.stopPropagation(); // Prevent the event from propagating to the caret
        });

        // Handle caret click to toggle the dropdown visibility
        $('.dpropen').click(function(event) {
            event.stopPropagation(); // Prevent the event from affecting the button click
            var $dropdownMenu = $(this).closest('tr').find('.dropdown-menu'); // Find the dropdown menu within the closest 'tr'

            // Toggle the visibility of the dropdown menu
            $dropdownMenu.toggle();

            // Toggle the 'open' class based on visibility of the dropdown
            $(this).closest('tr').toggleClass('open', $dropdownMenu.is(':visible')); // Toggle 'open' class for the closest 'tr'
        });

        // Close dropdown when clicking outside
        $(document).click(function() {
            $('.dropdown-menu').hide();  // Hide all dropdown menus
            $('.dropdown').removeClass('open');  // Remove 'open' class
        });
    </script>

@endif
