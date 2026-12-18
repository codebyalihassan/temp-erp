@php
    $isMorning = $quoteType == 'morning';
    $greeting = $isMorning ? 'Good Morning' : 'Good After Noon';
    $headerGradient = $isMorning
        ? 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'
        : 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)';
    $iconColor = $isMorning ? '#667eea' : '#f5576c';
    $iconClass = $isMorning ? 'fa-sun' : 'fa-moon';
@endphp
<style>
    .calculate-price-modal-setting {
        position: absolute !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
    }
</style>


<div id="motivationalQuoteModal" class="modal fade" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false"
    style="display: none;">
    <div class="modal-dialog modal-dialog-centered @if(@$isCalculatePricePage) calculate-price-modal-setting @endif" role="document">
        <div class="modal-content quote-modal-content">
            <!-- Modal Header -->
            <div class="modal-header quote-modal-header" style="background: {{ $headerGradient }};">
                <div class="header-content">
                    <div class="greeting-section">
                        <i class="fas {{ $iconClass }} greeting-icon"></i>
                        <div class="greeting-text">
                            <h4 class="greeting-title">{{ $greeting }}</h4>
                            <p class="user-name">Hi, <span id="quote_user_name">{{ $userName ?? 'User' }}</span>!</p>
                        </div>
                    </div>
                </div>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body quote-modal-body">
                <div class="quote-container">
                    <div class="quote-icon-wrapper">
                        <i class="fas fa-quote-left quote-icon-left"></i>
                    </div>
                    <p class="quote-text" id="quote_text">
                        {{ $quote['quote'] }}
                    </p>
                    <div class="quote-icon-wrapper quote-icon-right-wrapper">
                        <i class="fas fa-quote-right quote-icon-right"></i>
                    </div>
                </div>
                <div class="quote-footer-info">
                    <div class="info-item">
                        <i class="far fa-calendar-alt"></i>
                        <span id="quote_date">{{ \Carbon\Carbon::now()->format('F d, Y') }}</span>
                    </div>
                    <div class="info-item">
                        <i class="fas fa-building"></i>
                        <span id="quote_department">{{ $quote['department'] }}</span> Department
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer quote-modal-footer">
                <button type="button" class="btn btn-primary quote-close-btn" data-dismiss="modal">
                    <i class="fas fa-check-circle"></i> Got it!
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    #motivationalQuoteModal .quote-modal-content {
        border: none;
        overflow: hidden;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    }

    #motivationalQuoteModal .modal-dialog {
        max-width: 650px;
        margin: 1.75rem auto;
    }

    /* Header Styles */
    #motivationalQuoteModal .quote-modal-header {
        border: none;
        padding: 30px;
        color: white;
        border-radius: 20px 20px 0 0;
        position: relative;
        overflow: hidden;
    }

    #motivationalQuoteModal .quote-modal-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        animation: pulse 3s ease-in-out infinite;
    }

    @keyframes pulse {

        0%,
        100% {
            transform: scale(1);
            opacity: 0.5;
        }

        50% {
            transform: scale(1.1);
            opacity: 0.8;
        }
    }

    #motivationalQuoteModal .header-content {
        position: relative;
        z-index: 1;
        width: 100%;
    }

    #motivationalQuoteModal .greeting-section {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    #motivationalQuoteModal .greeting-icon {
        font-size: 48px;
        animation: rotateIn 0.8s ease-out;
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
    }

    @keyframes rotateIn {
        from {
            opacity: 0;
            transform: rotate(-180deg) scale(0.5);
        }

        to {
            opacity: 1;
            transform: rotate(0deg) scale(1);
        }
    }

    #motivationalQuoteModal .greeting-text {
        flex: 1;
    }

    #motivationalQuoteModal .greeting-title {
        font-size: 28px;
        font-weight: 700;
        margin: 0 0 5px 0;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        animation: slideInLeft 0.6s ease-out;
    }

    @keyframes slideInLeft {
        from {
            opacity: 0;
            transform: translateX(-30px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    #motivationalQuoteModal .user-name {
        font-size: 18px;
        font-weight: 400;
        margin: 0;
        opacity: 0.95;
        animation: slideInLeft 0.8s ease-out;
    }

    #motivationalQuoteModal .close {
        color: white;
        opacity: 0.9;
        font-size: 32px;
        font-weight: 300;
        position: relative;
        z-index: 2;
        transition: all 0.3s ease;
        text-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
    }

    #motivationalQuoteModal .close:hover {
        opacity: 1;
        transform: rotate(90deg) scale(1.1);
    }

    /* Body Styles */
    #motivationalQuoteModal .quote-modal-body {
        padding: 40px 35px;
        text-align: center;
        background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
        position: relative;
    }

    #motivationalQuoteModal .quote-container {
        position: relative;
        margin-bottom: 30px;
    }

    #motivationalQuoteModal .quote-icon-wrapper {
        position: absolute;
        opacity: 0.15;
    }

    #motivationalQuoteModal .quote-icon-left {
        top: -20px;
        left: -10px;
        font-size: 80px;
        color: {{ $iconColor }};
        animation: fadeIn 1s ease-out;
    }

    #motivationalQuoteModal .quote-icon-right-wrapper {
        bottom: -20px;
        right: -10px;
    }

    #motivationalQuoteModal .quote-icon-right {
        font-size: 80px;
        color: {{ $iconColor }};
        animation: fadeIn 1.2s ease-out;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 0.15;
        }
    }

    #motivationalQuoteModal .quote-text {
        font-size: 22px;
        line-height: 1.9;
        color: #2c3e50;
        font-style: italic;
        margin: 0;
        padding: 20px 30px;
        position: relative;
        z-index: 1;
        font-weight: 400;
        animation: fadeInUp 0.8s ease-out;
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    #motivationalQuoteModal .quote-footer-info {
        display: flex;
        justify-content: center;
        gap: 30px;
        flex-wrap: wrap;
        padding-top: 25px;
        border-top: 2px solid #e9ecef;
        margin-top: 20px;
    }

    #motivationalQuoteModal .info-item {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #6c757d;
        font-size: 14px;
        font-weight: 500;
    }

    #motivationalQuoteModal .info-item i {
        color: {{ $iconColor }};
        font-size: 16px;
    }

    /* Footer Styles */
    #motivationalQuoteModal .quote-modal-footer {
        border-top: 1px solid #e9ecef;
        padding: 20px 30px;
        background: white;
        border-radius: 0 0 20px 20px;
        display: flex;
        justify-content: center;
    }

    #motivationalQuoteModal .quote-close-btn {
        border-radius: 50px;
        padding: 12px 35px;
        font-weight: 600;
        font-size: 16px;
        background: {{ $headerGradient }};
        border: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    #motivationalQuoteModal .quote-close-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
    }

    #motivationalQuoteModal .quote-close-btn:active {
        transform: translateY(0);
    }

    #motivationalQuoteModal .quote-close-btn i {
        margin-right: 8px;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        #motivationalQuoteModal .modal-dialog {
            max-width: 95%;
            margin: 10px auto;
        }

        #motivationalQuoteModal .quote-modal-header {
            padding: 20px;
        }

        #motivationalQuoteModal .greeting-icon {
            font-size: 36px;
        }

        #motivationalQuoteModal .greeting-title {
            font-size: 22px;
        }

        #motivationalQuoteModal .user-name {
            font-size: 16px;
        }

        #motivationalQuoteModal .quote-modal-body {
            padding: 30px 20px;
        }

        #motivationalQuoteModal .quote-text {
            font-size: 18px;
            padding: 15px 20px;
        }

        #motivationalQuoteModal .quote-icon-left,
        #motivationalQuoteModal .quote-icon-right {
            font-size: 60px;
        }

        #motivationalQuoteModal .quote-footer-info {
            flex-direction: column;
            gap: 15px;
        }
    }
</style>
