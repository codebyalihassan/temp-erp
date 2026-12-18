(function () {

    // Prevent multiple connections
    if (window.PUSHER_INITIALIZED) return;
    window.PUSHER_INITIALIZED = true;

    // OPTIONAL: delay connection for better page load
    setTimeout(function () {

        if (!window.enableRealtime) return;
        Pusher.logToConsole = true;
        const pusher = new Pusher("b6b49058085297bb2011", {
            cluster: "ap1",
            forceTLS: true,
            enabledTransports: ['ws', 'wss']
        });

        // Track connection state changes
        let previousState = pusher.connection.state;
        pusher.connection.bind('state_change', function(states) {
            const currentState = states.current;
            const previousStateValue = states.previous;
            
            // Log when state changes from connecting to disconnected
            if (previousStateValue === 'connecting' && currentState === 'disconnected') {
                window.pusherQueryReceive = true;
            }
            console.log("custome console for state changes", states)
            
            // Log all state changes for debugging
            console.log('Pusher state changed:', previousStateValue, '->', currentState);
            
            previousState = currentState;
        });

        const queryRefreshChannel = pusher.subscribe('query');
        queryRefreshChannel.bind('status-update', function(data) {
            // Check if pricing modal is opened, if yes, don't refresh
            const pricingModal = document.getElementById('pricingModal');
            if (pricingModal && pricingModal.classList.contains('show')) {
                return; // Don't refresh if modal is open
            }

            var currentUrl = window.location.href || '';
            if (!(currentUrl.indexOf('us-customer-order-latests') !== -1)) {
                return; // skip refresh if not customer order latest pages
            }
            if(window.isQueryRefreshing) return;

            window.pusherQueryReceive = true;

            if (typeof refreshTab === "function") {
                refreshTab();
            }else if(typeof refreshTable === "function"){
                refreshTable();
            }
        });

        const mylarLabourTimeRefreshChannel = pusher.subscribe('mylar-labour-time');
        mylarLabourTimeRefreshChannel.bind('refresh', function(data) {
            console.log("event Triggered")
            if (typeof refreshTabMylarLabour === "function") {
                refreshTabMylarLabour();
            }
        });

    }, 1500); // delay to improve performance

})();