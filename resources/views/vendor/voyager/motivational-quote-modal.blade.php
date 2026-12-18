@php
    $showMorningQuote = auth()->user()->morning_quote == 0;
@endphp
<script>
    const __M_Q_now = new Date();
    const __M_Q_currentHour = __M_Q_now.getHours();
    const __M_Q_currentMinute = __M_Q_now.getMinutes();

    let showMorningQuote = {{ json_encode($showMorningQuote) }};
    let showAfternoonQuote = (__M_Q_currentHour > 1 || (__M_Q_currentHour == 0 && __M_Q_currentMinute > 46)) && __M_Q_currentHour < 18;

    if(showAfternoonQuote) {
        showMorningQuote = false;
    }

    

    $(document).on('show.bs.modal', '#motivationalQuoteModal', function() {
        setTimeout(function() {
            $('#motivationalQuoteModal').modal('hide');
            $('#motivationalQuoteModal').remove();
        }, 30000);
    });
    //also on hide
    $(document).on('hidden.bs.modal', '#motivationalQuoteModal', function() {
        $('#motivationalQuoteModal').remove();
    });


    if (showMorningQuote) {
        console.log("showing MorningQuote",showMorningQuote);
        showMotivationalQuoteModal('morning')
    }

    if(!showAfternoonQuote) {
        trackUserActivityForMotivationalQuoteAfternoon();
    }else{
        console.log("showing AfternoonQuote line 40");
        showMotivationalQuoteModal("afternoon");
    }


    function trackUserActivityForMotivationalQuoteAfternoon() {
        ['mousemove', 'keydown', 'scroll', 'click'].forEach(event => {
            document.addEventListener(event, userActiveForMotivationalQuote);
        });
    }

    function userActiveForMotivationalQuote() {
        if (!showAfternoonQuote) {
            var now = new Date();
            var currentHour = now.getHours();
            var currentMinute = now.getMinutes();
            if ((currentHour > 1 || (currentHour == 0 && currentMinute > 46)) && currentHour < 18) {
                showAfternoonQuote = true;
                console.log("showing AfternoonQuote line 58",showAfternoonQuote);
                showMotivationalQuoteModal("afternoon");
            }
        }
    }


    function showMotivationalQuoteModal(quoteType) {
        const currentUrl = window.location.href;
        const isCalculatePricePage = currentUrl.includes('us-customer-order-latests/calculate_price/web');
        $.ajax({
            url: `/admin/get-motivational-quote/${quoteType}`,
            method: 'GET',
            data: {
                isCalculatePricePage: isCalculatePricePage
            },
            success: function(response) {
                if (response.success) {
                    const modalHTML = response.html;
                    document.body.innerHTML += modalHTML;
                    $('#motivationalQuoteModal').modal('show');
                }
            }
        });
    }
</script>
