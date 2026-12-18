<!DOCTYPE html>
<html lang="{{ config('app.locale') }}" dir="{{ __('voyager::generic.is_rtl') == 'true' ? 'rtl' : 'ltr' }}">

<head>
    <?php
    $admin_favicon = Voyager::setting('admin.icon_image', '');
    $siteTitle = setting('admin.title');
    $siteDescription = setting('admin.description');
    ?>
    <title>@yield('page_title', $siteTitle . ' - ' . $siteDescription)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="assets-path" content="{{ route('voyager.voyager_assets') }}" />
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    @if ($admin_favicon == '')
        <link rel="shortcut icon" href="{{ voyager_asset('images/logo-icon.png') }}" type="image/png">
    @else
        <link rel="shortcut icon" href="{{ Voyager::image($admin_favicon) }}" type="image/png">
    @endif
    <link rel="stylesheet" href="{{ asset('assets/custom/css/query-chat.css') }}">
    <link rel="stylesheet" href="{{asset('assets/custom/css/ribbon.css')}}?v=2025-12-31">

    <link rel="stylesheet" href="{{ asset('assets/custom/css/toggle.css') }}">
    <link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
    <link href="{{ asset('/fontawesome/css/all.css') }}" rel="stylesheet">
    <link href="{{ asset('/fontawesome/css/fontawesome.css') }}" rel="stylesheet">
    <link href="{{ asset('/fontawesome/css/brands.css') }}" rel="stylesheet">
    <link href="{{ asset('/fontawesome/css/solid.css') }}" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.min.css">
    @yield('css')
    @if (__('voyager::generic.is_rtl') == 'true')
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-rtl/3.4.0/css/bootstrap-rtl.css">
        <link rel="stylesheet" href="{{ voyager_asset('css/rtl.css') }}">
    @endif

    <?php
    $user = Auth::user();
    $isSiteDataCleared = @$user->site_data_clear;
    $device_token = userSessionFcmToken();
    $avatar = @$user->avatar;
    if (\Illuminate\Support\Str::startsWith($avatar, 'http://') || \Illuminate\Support\Str::startsWith($avatar, 'https://')) {
        $user_avatar = $avatar;
    } else {
        $user_avatar = Voyager::image($avatar);
    }
    $newLayout = @$user->layout === 'new';
    ?>
    <input type="hidden" id="isSiteDataCleared" value="{{ $isSiteDataCleared }}">


    @if (!empty(config('voyager.additional_css')))
        <!-- Additional CSS -->
        @foreach (config('voyager.additional_css') as $css)
            <link rel="stylesheet" type="text/css" href="{{ asset($css) }}">
        @endforeach
    @endif

    @yield('head')

    <link href="{{ asset('assets/custom/css/master.css') }}?v=1" rel="stylesheet">

    <!-- Copy Serial Button Styles -->
    <style>

    </style>
</head>

<body class="voyager @if (isset($dataType) && isset($dataType->slug)) {{ $dataType->slug }} @endif">
    <input type="hidden" id="deviceToken" value="{{ $device_token }}">


    <div class="app-container">
        <div class="fadetoblack visible-xs"></div>
        <div class="row content-container">
            @if ($newLayout)
                @include('voyager::dashboard.navbar1')
                <div class="side-menu @if (@$newLayout) side-menu-new-layout @endif"></div>
            @else
                @include('vendor.voyager.notification')
                @include('voyager::dashboard.navbar')
                @include('voyager::dashboard.sidebar')
            @endif
            <div class="main_search" style="display: none">
                <div class="black_overlay"
                    style="height: 100vh; width: 100%; background-color: transparent; z-index: 99; position:fixed;">
                </div>
                <div class="search-container"
                    style="position:fixed; z-index: 5000; left: 50%; transform: translateX(-50%);margin-top: 61px">
                    <!-- Search header with dropdown and input -->
                    <div class="search-header">
                        <select id="moduleFilter">
                            <option value="all">All Modules</option>
                            <option value="Project">Project</option>
                            <option value="Quote">Quote</option>
                            <option value="Estimate">Estimate</option>
                            {{--                            <option value="Contacts">Contacts</option> --}}
                            {{--                            <option value="Customers">Customers</option> --}}
                            <option value="Invoice">Invoice</option>
                            <option value="Share & Approve">Share & Approve</option>
                            <option value="Order">Order</option>
                            <option value="Packing List">Packing List</option>
                            {{--                            <option value="Quote">Quote</option> --}}
                        </select>
                        <input type="text" id="searchInput" style="width: 100%"
                            placeholder="Type 3 Letter then search work">
                    </div>

                    <!-- Search history section -->
                    <div class="search-history" style="max-height: 500px; overflow-y: scroll">
                        <div class="search-history-title">Search History</div>
                        {{--            @foreach ($invoiceallid as $singleid) --}}
                        {{--                <div class="search-item" data-module="Invoices"> --}}
                        {{--                    {{$singleid}} <span>Invoice</span> --}}
                        {{--                </div> --}}
                        {{--            @endforeach --}}


                    </div>
                </div>
            </div>
                @php
                    $firebaseConfig = [
        'apiKey' => getenv('STORAGE_FIREBASE_API_KEY'),
        'authDomain' => getenv('STORAGE_FIREBASE_AUTH_DOMAIN'),
        'projectId' => getenv('STORAGE_FIREBASE_PROJECT_ID'),
        'storageBucket' => getenv('STORAGE_FIREBASE_STORAGE_BUCKET'),
        'messagingSenderId' => getenv('STORAGE_FIREBASE_MESSAGING_SENDER_ID'),
        'appId' => getenv('STORAGE_FIREBASE_APP_ID'),
    ];
                    $encoded = base64_encode(json_encode($firebaseConfig));
                @endphp

                <script>
                    window.firebaseConfig = JSON.parse(atob("<?php echo $encoded; ?>"));
                </script>
            <script>
                (function() {
                    var appContainer = document.querySelector('.app-container'),
                        sidebar = appContainer.querySelector('.side-menu'),
                        navbar = appContainer.querySelector('nav.navbar.navbar-top'),
                        loader = document.getElementById('voyager-loader'),
                        hamburgerMenu = document.querySelector('.hamburger'),
                        sidebarTransition = sidebar.style.transition,
                        navbarTransition = navbar.style.transition,
                        containerTransition = appContainer.style.transition;

                    sidebar.style.WebkitTransition = sidebar.style.MozTransition = sidebar.style.transition =
                        appContainer.style.WebkitTransition = appContainer.style.MozTransition = appContainer.style.transition =
                        navbar.style.WebkitTransition = navbar.style.MozTransition = navbar.style.transition = 'none';

                    if (window.innerWidth > 768 && window.localStorage && window.localStorage['voyager.stickySidebar'] ==
                        'true') {
                        appContainer.className += ' expanded no-animation';
                        if (loader) {
                            loader.style.left = (sidebar.clientWidth / 2) + 'px';

                        }
                        hamburgerMenu.className += ' is-active no-animation';
                    }

                    navbar.style.WebkitTransition = navbar.style.MozTransition = navbar.style.transition = navbarTransition;
                    sidebar.style.WebkitTransition = sidebar.style.MozTransition = sidebar.style.transition = sidebarTransition;
                    appContainer.style.WebkitTransition = appContainer.style.MozTransition = appContainer.style.transition =
                        containerTransition;
                })();
            </script>
            <!-- Main Content -->
            <div class="container-fluid">

                <div id="loaderCustomMaster"></div>
                <div id="loaderCustomMasterFullDiv"></div>
                <div id="history-panel" class="slide-panel history-panel">
                    <div class="history-header" style="justify-content: start">
                        <button class="close-btn" onclick="toggleHistoryPanel(this)">×</button>
                        <h2 style="padding-left:20px;">Customer History</h2>
                    </div>
                    <div class="history-data">

                    </div>
                </div>
                <div id="product-history-panel" class="slide-panel history-panel">
                    <div class="history-header">
                        <h2>Product History</h2>
                        <button class="close-btn" onclick="toggleProductHistoryPanel(this)">×</button>
                    </div>

                    <div class="history-data">
                    </div>


                </div>
                @if ($newLayout)
                    <div class="side-body padding-top" style="margin-left: 0">
                        <div style="margin-top: 20px"></div>
                        @if (strpos(request()->url(), 'admin/all-apps') === false)
                            <div class="row">
                                <div class="col-md-1" style="margin-top: 40px">
                                    @include('voyager::dashboard.side-apps')
                                </div>
                                <div class="col-md-11" style="padding-left: 0;margin-left: 0">
                                    < @yield('page_header') @yield('content') </div>
                                </div>
                            @else
                                @yield('page_header')
                                @yield('content')
                        @endif

                    </div>
                @else
                    <div class="side-body padding-top">
                        @yield('page_header')
                        <div id="voyager-notifications"></div>
                        @yield('content')
                    </div>
                @endif

            </div>
        </div>
    </div>
    @include('voyager::partials.app-footer')
    <input type="hidden" id="siteTitle" value="{{ $siteTitle }}">
    <input type="hidden" id="siteDescription" value="{{ $siteDescription }}">


    <!-- Javascript Libs -->


    <script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
    <!-- Prevent Enter key from submitting forms globally -->
    <script type="text/javascript" src="{{ asset('assets/custom/js/prevent-enter-submit.js') }}"></script>
    <!-- Global API Loader - Shows loader automatically for all API calls -->
    @if (!checkUserRoles('shipment_tag_china'))
        <script type="text/javascript" src="{{ asset('assets/custom/NotificationHelper.js') }}"></script>
        <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-app.js"></script>
        <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-storage.js"></script>
        <script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-messaging.js"></script>

        {{--        <script src="https://www.gstatic.com/firebasejs/10.7.1/firebase-app.js"></script> --}}
        {{--        <script src="https://www.gstatic.com/firebasejs/10.7.1/firebase-storage.js"></script> --}}
        {{--        <script src="https://www.gstatic.com/firebasejs/10.7.1/firebase-messaging.js"></script> --}}
        <script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>
    @endif
    <script type="text/javascript" src="{{ asset('assets/custom/js/clear-site-data.js') }}"></script>

    <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>

    <script type="text/javascript" src="{{ asset('assets/custom/js/query-chat.js') }}"></script>

    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />


    <script>
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        // document.cookie = 'authToken=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        // document.cookie = 'sessionID=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
        //
        // // Perform a hard refresh
        //  location.reload(true);
        @if (Session::has('alerts'))
            let alerts = {!! json_encode(Session::get('alerts')) !!};
            helpers.displayAlerts(alerts, toastr);
        @endif

        @if (Session::has('message'))

            // TODO: change Controllers to use AlertsMessages trait... then remove this
            var alertType = {!! json_encode(Session::get('alert-type', 'info')) !!};
            var alertMessage = {!! json_encode(Session::get('message')) !!};
            var alerter = toastr[alertType];

            if (alerter) {
                alerter(alertMessage);
            } else {
                toastr.error("toastr alert-type " + alertType + " is unknown");
            }
        @endif

        function getBaseURL() {
            const currentURL = window.location.href;
            const adminIndex = currentURL.indexOf('/admin');
            return adminIndex !== -1 ? currentURL.slice(0, adminIndex) : currentURL;
        }

        function getUrlPrefix() {
            const url = window.location.href;
            const match = url.match(/admin\/([^/]+)/);
            return match ? match[1] : null;
        }

        const baseURL = '{{ url('/') }}'


        $('input.date-range').daterangepicker({
            opens: 'left'
        });
    </script>
    @include('voyager::media.manager')
    @yield('javascript')
    @stack('javascript')
    @if (!empty(config('voyager.additional_js')))
        <!-- Additional Javascript -->
        @foreach (config('voyager.additional_js') as $js)
            <script type="text/javascript" src="{{ asset($js) }}"></script>
        @endforeach
    @endif
    <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
    <script src="{{ asset('assets/custom/js/pusher.js') }}?v=1"></script>


    <!-- Modal -->
    @if (strpos(request()->url(), 'calculate_price'))
    @else
        <div class="modal fade" id="imageModal" role="dialog">
            <div class="modal-dialog modal-lg">

                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Image</h4>
                    </div>
                    <div class="modal-body" style="justify-content: center;display: flex">
                        <img id="image-show" style="width: 600px;margin: auto" src="" alt="">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>

            </div>
        </div>
        <div id="selectFileTypeModal" class="modal fade" role="dialog">
            <div class="loader-modal">
                <div class="custom-loader-for-modal"></div>
            </div>
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Choose File Type</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            @foreach (['image', 'video', 'other'] as $fileType)
                                @php
                                    $acceptType = $fileType . '/*';
                                    $_dir_path = 'comments/' . $fileType;
                                @endphp
                                <div class="col-md-4 file-type-parent fire" style="padding: 15px"
                                    data-dir="{{ $_dir_path }}">
                                    <div class="file-type"
                                        style="cursor: pointer;display: flex; flex-direction: column; justify-content: center;align-items: center;gap: 5px"
                                        onclick="handelUploadFile(this)">
                                        <img style="width: 100px; height: 100px;"
                                            src="{{ asset("assets/icons/$fileType.png") }}" alt="Attach">
                                        <label>{{ ucfirst($fileType) }}</label>
                                    </div>
                                    <progress value='0' max='100' style="width: 100%; display: none;"
                                        id='progressBar'></progress>
                                    <input style="display: none" id="upload-{{ $fileType }}" type="file"
                                        class="firebase-upload-file" data-type="{{ $fileType }}"
                                        @if ($fileType !== 'other') accept="{{ $acceptType }}" @endif>
                                    <!-- Paste input field (like WhatsApp) -->
                                    <input type="text" class="form-control file-text-input"
                                        placeholder="Or paste image here (Ctrl+V or Cmd+V)"
                                        style="margin-top: 5px; display: none;" autocomplete="off">
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
                    </div>
                </div>

            </div>
        </div>
        <div id="uploadedFilePreviewModal" class="modal fade" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Send File</h4>
                    </div>
                    <div class="modal-body">
                        <div class="row" style="display: flex;align-items: end">
                            <div class="col-md-10 file-preview" style="text-align: center">

                            </div>
                            <div class="col-md-2 file-preview" style="text-align: center">
                                <button class="btn btn-primary send-file" style="cursor: pointer">
                                    <img style="width: 20px; height: 20px;"
                                        src="{{ asset('assets/icons/send-text.png') }}" alt="">
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @endif


    <script>
        handlePageTitle()
        const viewImage = document.querySelectorAll(".view_image")
        const imageShow = document.getElementById("image-show")
        const imageModal = document.getElementById("imageModal")
        const HTMLBody = document.querySelector("body")
        const notificationsUL = document.getElementById("notificationsUL")

        $(document).on("click", ".view_image", function(e) {
            e.preventDefault()
            const element = e.currentTarget
            let imageURL = element.getAttribute("src") ?? element.getAttribute("data-src");
            if (imageURL) {
                imageShow.setAttribute("src", imageURL)
                HTMLBody.classList.add("modal-open")
                // imageModal.classList.add("in")
                // imageModal.style.display = "block"
                $('#imageModal').modal();
            } else {
                toastr.error("Image URL is In-valid")
            }

        })


        $(document).on("click", "button[type='submit']", function() {
            var button = $(this);
            button.addClass("button-unclickable");

            setTimeout(function() {
                button.removeClass("button-unclickable");
            }, 3000);
        });
        $('#hard-refresh').click(function(e) {
            e.preventDefault();
            location.reload(true)
        })

        function handleRejectRequestChangeShipment(requestId) {

            if (confirm("Are you sure to want to reject this request?")) {


                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = '_token';
                csrfInput.value = '{{ csrf_token() }}';

                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/admin/request-change-shipments/${requestId}/reject`;
                form.style.display = 'none';
                form.appendChild(csrfInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        function loadNotifications() {
            // $.ajax({
            //     url: '/admin/get-notifications',
            //     type: 'POST',
            //     data: {
            //         _token: csrfToken
            //     },
            //     success: function(response) {
            //         notificationsUL.innerHTML = response
            //         // console.log("response",response)
            //         // if (response.status) {
            //         //     toastr.success(response.message);
            //         //     location.reload();
            //         // } else {
            //         //     toastr.error(response.message);
            //         // }
            //     }
            // })
        }

        document.addEventListener("wheel", function(event) {
            if (document.activeElement.type === "number") {
                document.activeElement.blur();
            }
        });
        @if (!checkUserRoles('shipment_tag_china'))
            const changeLayout = document.getElementById("change-layout");
            if (changeLayout) {
                changeLayout.addEventListener("click", function() {
                    let data = {
                        _token: csrfToken
                    }
                    const url = "/admin/change-layout"
                    const xhr = new XMLHttpRequest();
                    xhr.open("POST", url, true);
                    xhr.setRequestHeader("Content-Type", "application/json");
                    xhr.onreadystatechange = function() {
                        if (xhr.readyState === 4) {
                            if (xhr.status === 200) {
                                const response = JSON.parse(xhr.responseText);
                                if (response.status) {
                                    location.reload()
                                } else {
                                    toastr.error(response.message);
                                }
                            } else {
                                console.error("Error:", xhr.status, xhr.statusText);
                            }
                        }
                    };
                    xhr.onerror = function(error) {
                        console.error("Network error:", error);
                    };
                    xhr.send(JSON.stringify(data));
                })
            }

            document.addEventListener('DOMContentLoaded', function() {
                var currentUserId = {{ Auth::user()->id }};
                (function(c, l, a, r, i, t, y) {
                    c[a] = c[a] || function() {
                        (c[a].q = c[a].q || []).push(arguments)
                    };
                    t = l.createElement(r);
                    t.async = 1;
                    t.src = "https://www.clarity.ms/tag/" + i;
                    y = l.getElementsByTagName(r)[0];
                    y.parentNode.insertBefore(t, y);
                    clarity("set", "userId", currentUserId.toString());
                })(window, document, "clarity", "script", "i2bn4j6hoz");
            });
        @endif
        document.addEventListener('DOMContentLoaded', function() {
            loadNotifications()
        });


        function checkDevID(id) {
            const url = new URL(window.location.href);
            const params = new URLSearchParams(url.search);
            return params.has('id') && params.get('id') === id
        }

        $(document).on("change", ".permanent_selected", function() {
            this.checked = true;
            alert('This option is permanently selected');
        });

        function updateInputNameWithValue(element) {
            console.log("input changed");
            const checkboxDiv = element.parentElement;
            const labelText = checkboxDiv.querySelector('label').textContent.trim();
            const checkbox = checkboxDiv.querySelector('input[type="checkbox"]');
            const inputVal = element.value
            checkbox.value = `${labelText} | ${inputVal}`
        }

        $(document).ready(function() {
            const inputNew = document.querySelectorAll(".input_new");
            inputNew.forEach(function(input) {
                updateInputNameWithValue(input)
            })
        });

        $(document).on("click", ".deleteBtn", function() {
            const prompt = confirm("Are you sure to want to delete this?");
            if (prompt) {
                const url = $(this).data('url');
                $.ajax({
                    url: url,
                    type: 'DELETE',
                    data: {
                        _token: csrfToken
                    },
                    success: function(response) {
                        if (response.status) {
                            toastr.success(response.message);
                            location.reload();
                        } else {
                            toastr.error(response.message);
                        }
                    }
                })
            }
        })
        $(document).ready(function() {
            $('input[type="text"]').not('.specific').on('input', function() {
                var blockedChars = /['"]/g;
                $(this).val($(this).val().replace(blockedChars, ''));
            });
        });
        $(document).ready(function() {
            $('#moduleFilter').change(function() {
                var selectedModule = $(this).val();
                $('.search-item').each(function() {
                    var itemModule = $(this).data('module');
                    if (selectedModule === 'all' || itemModule === selectedModule) {
                        $(this).removeClass('hidden');
                    } else {
                        $(this).addClass('hidden');
                    }
                });
            });
        });
        $('.search').click(function() {
            $('.main_search').css('display', 'block');
        });

        $('.black_overlay').click(function() {
            $('.main_search').css('display', 'none');
        });
        $(document).ready(function() {
            let debounceTimeout;

            $('#searchInput').on('keyup', function() {
                clearTimeout(debounceTimeout); // Clear any previously set timeout

                var searchId = $('#searchInput').val();
                if (searchId.length >= 3) {
                    var selectedModule = $('#moduleFilter').val();

                    // Set a new timeout to delay the AJAX request
                    debounceTimeout = setTimeout(function() {
                        $.ajax({
                            url: `${baseURL}/search`,
                            method: 'GET',
                            data: {
                                id: searchId,
                                module: selectedModule
                            },
                            success: function(response) {
                                $('.search-history').html(response);
                            },
                            error: function(xhr, status, error) {
                                console.error('Error:', error);
                                $('#searchResults').html(
                                    '<p>Something went wrong. Please try again later.</p>'
                                );
                            }
                        });
                    }, 1000); // Delay of 500ms (can adjust the time as needed)
                } else {
                    $('#searchResults').html('');
                }
            });
        });
        $(document).on('click', '.search-item.quote', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                const haveUrl = $(this).data('url');
                const defaultIndex = haveUrl ? 2 : 0
                var url = haveUrl ?? `${baseURL}/admin/us-customer-order-latests/${id}?iframe=1`;
                // var buttons = [
                //     { name: 'Query View', url: `${baseURL}/admin/us-customer-order-latests/'+id+'?iframe=1`, style: 'margin-left:85px' },
                //     { name: 'Calculate Price', url: `${baseURL}/admin/us-customer-order-latests/calculate_price/web/'+id+'/edit?iframe=1`, style: '' },
                //     { name: 'Quote Price', url: `${baseURL}/admin/us-customer-order-latests/'+id+'/quote?iframe=1`, style: '' }
                // ];

                var buttons = [{
                        name: 'Query View',
                        url: `${baseURL}/admin/us-customer-order-latests/${id}?iframe=1`,
                        style: 'margin-left:85px'
                    },
                    {
                        name: 'Calculate Price',
                        url: `${baseURL}/admin/us-customer-order-latests/calculate_price/web/${id}/edit?iframe=1`,
                        style: ''
                    },
                    {
                        name: 'Quote Price',
                        url: `${baseURL}/admin/us-customer-order-latests/${id}/quote?iframe=1`,
                        style: ''
                    }
                ];
                loadiframe(url, buttons, defaultIndex);
            }

        });

        $('.close').on('click', function() {
            $('.iframemodel').empty();
            $('#quickViewLoader').hide();
            $('.loadernew').hide();
        });

        // Reset loader when Quick View modal is closed
        $('#quickViewModal').on('hidden.bs.modal', function() {
            $('.iframemodel').empty();
            $('#quickViewLoader').hide();
            $('.loadernew').hide();
        });

        $(document).on('click', '.redirect-btn', function() {
            $('.redirect-btn').removeClass('bnt-iframe-new-active');
            $(this).addClass('bnt-iframe-new-active');
            const url = $(this).data('url');
            var $loader = $('.loadernew');
            var $quickViewLoader = $('#quickViewLoader');

            // Show both loaders
            $loader.show();
            $quickViewLoader.show();

            $('#quickViewModal').modal('show');
            $('.iframemodel').empty();

            var iframe = $('<iframe>', {
                id: 'quickViewIframe',
                src: url,
                frameborder: 0,
                style: 'width: 100%; height: 92vh; opacity: 0;',
            });
            $('.iframemodel').append(iframe);

            iframe.on('load', function() {
                $loader.hide();
                $quickViewLoader.hide();
                $(this).css('opacity', '1');
            });
        });
        $(document).on('click', '.search-item.estimate', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/us-estimate-invoice/` + id;
                var buttons = [];
                loadiframe(url, buttons);
                // $('.modal-backdrop').remove(); // Remove any existing backdrop

            }
        });
        $(document).on('click', '.search-item.invoice', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/query-account/` + id;
                var buttons = [];
                loadiframe(url, buttons);
            }
        });
        $(document).on('click', '.search-item.order', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/portal-complete-orders/pdf/` + id;
                var buttons = [];
                loadiframe(url, buttons);
            }
        });
        $(document).on('click', '.search-item.packing', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/us-order-packing-lists/` + id + '/download_pdf';
                var buttons = [];
                loadiframe(url, buttons);
            }
        });
        $(document).on('click', '.search-item.project', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/projects/` + id + '?iframe=1';
                var buttons = [];
                loadiframe(url, buttons);
            }
        });
        $(document).on('click', '.search-item.pdfs', function() {
            if ($(event.target).is('a')) {
                event.stopPropagation(); // Stops the click event from propagating to .quote
            } else {
                var id = $(this).data('id');
                var url = `${baseURL}/admin/pdfs/` + id + '/preview';
                var buttons = [];
                loadiframe(url, buttons);
            }
        });

        // Copy Serial Button Functionality
        $(document).on('click', '.copy-serial-btn', function(e) {
            e.preventDefault();
            const button = $(this);
            const serial = button.data('serial');

            // Copy to clipboard
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(serial).then(function() {
                    // Success feedback
                    const originalHtml = button.html();
                    button.html('<i class="voyager-check"></i> Copied!');
                    button.css({
                        'background': 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)',
                        'transform': 'scale(1.05)'
                    });

                    // Show success toast
                    // toastr.success('Serial ' + serial + ' copied to clipboard!');

                    // Reset button after 2 seconds
                    setTimeout(function() {
                        button.html(originalHtml);
                        button.css({
                            'background': 'linear-gradient(135deg, #667eea 0%, #22A7F0 100%)',
                            'transform': 'scale(1)'
                        });
                    }, 2000);
                }).catch(function(err) {
                    console.error('Failed to copy: ', err);
                    toastr.error('Failed to copy serial');
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = serial;
                textArea.style.position = 'fixed';
                textArea.style.left = '-999999px';
                document.body.appendChild(textArea);
                textArea.select();
                try {
                    document.execCommand('copy');
                    toastr.success('Serial ' + serial + ' copied to clipboard!');

                    // Success feedback
                    const originalHtml = button.html();
                    button.html('<i class="voyager-check"></i> Copied!');
                    button.css({
                        'background': 'linear-gradient(135deg, #11998e 0%, #38ef7d 100%)',
                        'transform': 'scale(1.05)'
                    });

                    setTimeout(function() {
                        button.html(originalHtml);
                        button.css({
                            'background': 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                            'transform': 'scale(1)'
                        });
                    }, 2000);
                } catch (err) {
                    console.error('Fallback copy failed: ', err);
                    toastr.error('Failed to copy serial');
                }
                document.body.removeChild(textArea);
            }
        });

        function loadiframe(url, buttons, defaultIndex = 0) {

            var $loader = $('.loadernew');
            var $quickViewLoader = $('#quickViewLoader');
            var $modal = $('#quickViewModal');
            var $iframeContainer = $('.iframemodel');
            var $buttonContainer = $('.appendbtn');

            // Show both loaders
            $loader.show();
            $quickViewLoader.show();

            $modal.modal({
backdrop: false,
                show: true
            });

            $iframeContainer.empty();
            $('<iframe>', {
                id: 'quickViewIframe',
                src: url,
                frameborder: 0,
                style: 'width: 100%; height: 92vh; opacity: 0;'
            }).on('load', function() {
                $loader.hide();
                $quickViewLoader.hide();
                $(this).css('opacity', '1');
            }).appendTo($iframeContainer);
            $buttonContainer.empty();
            $buttonContainer.append(
                ` <button type="button" class="btn btn-default" data-dismiss="modal" aria-hidden="true" style="margin-left: -10px;"><i class="fa fa-arrow-left"></i></button><h5 class="modal-title" style="position: absolute;left: 60px;margin-top: 13px">Quick View</h5>`
            );
            buttons.forEach(function(button, index) {
                $buttonContainer.append(`
        <button type="button" class="btn btn-default redirect-btn bnt-iframe-new ${index === defaultIndex ? 'bnt-iframe-new-active' : ''}"
                data-url="${button.url}" style="${button.style}">
            ${button.name}
        </button>
    `);
            });

        }

        $(document).on("click", ".notification_Data", function(e) {
            const listTag = e.target.closest(".list_Tag_Notification")
            const link = listTag.getAttribute("data-link")
            if (link !== "" && link !== null && link !== undefined) {
                const urlPattern = /(https?:\/\/[^\s]+)/g;
                if (urlPattern.test(link)) {
                    window.location.href = link
                }
            }
        })

        const notificationSpecificDiv = document.getElementById('notificationSpecificDiv');
        const openNotificationButton = document.getElementById('openNotification');
        const closeNotificationButton = document.getElementById('closeNotification');

        document.addEventListener('click', function(event) {
            if (openNotificationButton.contains(event.target)) {
                openNotification()
            } else if (notificationSpecificDiv.contains(event.target)) {
                if (closeNotificationButton.contains(event.target)) {
                    closeNotification()
                }
            } else {
                closeNotification()
            }
        });

        function openNotification() {
            notificationSpecificDiv.style.display = "block"
        }

        function closeNotification() {
            notificationSpecificDiv.style.display = "none"
        }

        function handleShipmentService(form) {
            const shippingServiceSelect = form.querySelectorAll(".shipping_service_select")
            const typeMain = form.querySelectorAll(".type_main")
            const services = [];
            const types = [];
            typeMain.forEach((type) => {
                types.push(parseInt(type.value))
            })
            shippingServiceSelect.forEach((service) => {
                services.push(parseInt(service.value))
            })
            const uniqueServices = arrayUnique(services);
            const uniqueTypes = arrayUnique(types);

            const isExWork = uniqueServices.includes(5) || uniqueServices.includes(10);

            if (isExWork && uniqueServices.length > 1) {
                return {
                    "status": false,
                    "message": "You Have To Select Unique Shipment Service in all Projects "
                };
            // } else if (!isExWork && uniqueTypes.includes(4)) {
            //     return {
            //         "status": false,
            //         "message": "You Have To Select Ex work in Rigid Boxes"
            //     };
            } else {
                return {
                    "status": true
                };
            }
        }

        const arrayUnique = (arr) =>
            arr.reduce((unique, item) => (unique.includes(item) ? unique : [...unique, item]), []);

        let shiftPressCount = 0;
        let shiftPressTimeout;

        document.addEventListener("keydown", (event) => {
            if (event.key === "Shift") {
                shiftPressCount++;
                if (shiftPressCount === 2) {
                    const navbarSearch = document.querySelector(".navbarSearch")
                    navbarSearch.click()
                    clearTimeout(shiftPressTimeout);
                } else {
                    shiftPressTimeout = setTimeout(() => {
                        shiftPressCount = 0;
                    }, 500);
                }
            }
        });

        const loaderCustomMaster = document.getElementById("loaderCustomMaster")
        const loaderCustomMasterFullDiv = document.getElementById("loaderCustomMasterFullDiv")

        function showCustomLoaderMaster() {
            loaderCustomMaster.style.display = "inline-block"
            loaderCustomMasterFullDiv.style.display = "block"
        }

        function hideCustomLoaderMaster() {
            loaderCustomMaster.style.display = "none"
            loaderCustomMasterFullDiv.style.display = "none"
        }


        function handleAdminSettingChange(input) {
            const setting_name = input.getAttribute("data-name")
            const status = +input.checked
            $.ajax({
                url: `/admin/update-admin-settings/${setting_name}/${status}`,
                type: 'post',
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                },
                success: function(response) {
                    if (typeof refreshTable === "function") {
                        refreshTable()
                    } else if (typeof refreshTab === "function") {
                        refreshTab()
                    } else {
                        location.reload()
                    }
                },
                error: function(xhr, status, error) {

                }
            });
        }

        function handlePageTitle() {
            const siteTitle = document.getElementById("siteTitle").value
            const siteDescription = document.getElementById("siteDescription").value
            const defaultSiteTitle = siteTitle + ' - ' + siteDescription
            let pageTitle = document.querySelector("p.page-title")
            if (pageTitle !== null) {
                pageTitle = pageTitle.textContent.trim()
                if (pageTitle === "") {
                    pageTitle = defaultSiteTitle;
                } else {
                    pageTitle += "  ||  " + siteTitle;
                }
            } else {
                pageTitle = defaultSiteTitle
            }
            if (pageTitle && pageTitle !== "") {
                document.title = pageTitle
            }
        }

        function updateShipmentServiceId(button) {
            const td = button.closest("td");
            const input = td.querySelector("select");
            const actualVal = td.getAttribute("data-shipment_service_id");
            const invoice_id = td.getAttribute("data-id");
            if (input.value === actualVal) {
                toastr.error("Shipment Service is Same as Previous Service")
            } else {
                const newValue = input.value
                const invoice_type = td.getAttribute("data-type")
                $.ajax({
                    url: `/admin/update-invoice-shipment-service/${invoice_id}/${newValue}/${invoice_type}`,
                    type: 'POST',
                    success: function(response) {
                        if (response.status) {
                            td.setAttribute("data-shipment_service_id", newValue)
                            button.classList.add("hide")
                            toastr.success(response.message)
                        } else {
                            toastr.error(response.message)
                        }
                        console.log('Success:', response);
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                    }
                });

            }
        }

        function showHideShipmentServiceSaveBtn(select) {
            const project_id = select.value
            const td = select.closest("td")
            const actualProject_id = td.getAttribute("data-shipment_service_id")
            const button = td.querySelector("button")
            if (project_id === actualProject_id) {
                button.classList.add("hide")
            } else {
                button.classList.remove("hide")
            }
        }

        $(document).on('change', 'input.firebase-upload-file', function(e) {
            const fireDiv = $(this).closest(".fire");
            if (fireDiv.length > 0) {
                uploadFileToFireBase(e.target);
            }
        });



        async function uploadFileToFireBase(fileInput) {
            return new Promise(async (resolve, reject) => {
                const monthNames = ["January", "February", "March", "April", "May", "June",
                    "July", "August", "September", "October", "November", "December"
                ];

                // Get files from input or directly if file object is passed
                let files = [];
                if (fileInput.files) {
                    files = Array.from(fileInput.files);
                    console.log(`📂 File Upload Started: ${files.length} file(s) selected`, files.map(f => f
                        .name));
                } else {
                    files = [fileInput];
                    console.log(`📂 File Upload Started: Single file`, fileInput.name);
                }

                if (!files.length) {
                    console.error('❌ No file selected');
                    reject(new Error('No file selected'));
                    return;
                }

                var fireDiv = $(fileInput).closest(".fire");
                if (fireDiv.length === 0) {
                    return;
                }
                const dirPath = fireDiv.attr("data-dir") || fireDiv.data("dir") || "uploads";
                let options = fireDiv.attr("data-options") || fireDiv.data("options") || {};



                // Parse options if it's a string
                if (options && typeof options === 'string') {
                    // If empty string, default to empty object
                    if (options.trim() === '') {
                        options = {};
                    } else {
                        try {
                            options = JSON.parse(options);
                            console.log('options after json parse', options);
                        } catch (error) {
                            console.error('Error parsing options:', error);
                            // Default to empty object on parse error
                            options = {};
                        }
                    }
                } else if (typeof options !== 'object' || options === null) {
                    // If not string and not object, default to empty object
                    options = {};
                }

                console.log('options (final)', options);

                // Find progress bar and input field
                var progressBar = fireDiv.find("#progressBar");
                var this_input = fireDiv.find('.image-url-input');

                // Find submit button from closest form (unless disabled in options)
                var submitButton = null;
                var originalSubmitBtnHtml = '';
                if (options.disableSubmitBtn !== false && fileInput.files) {
                    submitButton = $(fileInput).closest('form').find('button[type="submit"]');
                    if (submitButton.length) {
                        originalSubmitBtnHtml = submitButton.html();
                        submitButton.prop('disabled', true)
                        // .html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
                        console.log('🔒 Submit button disabled during upload');
                    }
                }


                console.log('📊 Upload elements:', {
                    progressBar,
                    this_input,
                    submitButton: submitButton ? submitButton.length : 0
                });

                // Array to store all download URLs
                const downloadURLs = [];
                let uploadedCount = 0;

                try {
                    console.log(`🚀 Starting upload to Firebase path: ${dirPath}`);

                    // Upload all files
                    for (let i = 0; i < files.length; i++) {
                        const file = files[i];
                        console.log(
                            `📤 [${i + 1}/${files.length}] Uploading: ${file.name} (${(file.size / 1024).toFixed(2)} KB)`
                        );

                        // Build firebase path
                        const d = new Date();
                        const time = d.getTime();
                        const day = d.getDate();
                        const month = monthNames[d.getMonth()];
                        const year = d.getFullYear();
                        const fileName = file.name.replace(/[^a-zA-Z0-9_-]/g, '')
                        const fileNameForFirebase =
                            `${dirPath}/${year}/${month}_${year}/${day}_${month}_${year}/${time}_${fileName}`;

                        console.log(`📍 Firebase path: ${fileNameForFirebase}`);

                        await new Promise((resolveFile, rejectFile) => {
                            const storage = firebase.storage();
                            const storageRef = storage.ref(fileNameForFirebase);
                            const uploadTask = storageRef.put(file);

                            uploadTask.on(
                                "state_changed",
                                function(snapshot) {
                                    // Progress callback
                                    const progress = (snapshot.bytesTransferred / snapshot
                                        .totalBytes) * 100;
                                    const transferred = (snapshot.bytesTransferred / 1024)
                                        .toFixed(2);
                                    const total = (snapshot.totalBytes / 1024).toFixed(2);

                                    // Default progress handling
                                    console.log(
                                        `⏳ [${i + 1}/${files.length}] ${file.name}: ${progress.toFixed(1)}% (${transferred}/${total} KB)`
                                    );

                                    // Update progress bar (average if multiple files)
                                    if (progressBar && progressBar.length) {
                                        const totalProgress = ((uploadedCount * 100 +
                                            progress) / files.length);
                                        progressBar.val(totalProgress);
                                    }

                                },
                                function(error) {
                                    // If custom error callback is provided, use it exclusively
                                    if (options.onError && typeof options.onError ===
                                        'function') {
                                        options.onError(error, file, i);
                                    } else {
                                        // Default error handling
                                        console.error(`❌ Upload error for ${file.name}:`,
                                            error);
                                        console.error(`Error details:`, {
                                            code: error.code,
                                            message: error.message,
                                            serverResponse: error.serverResponse
                                        });

                                        if (!options.disableToastr) {
                                            toastr.error(
                                                `Failed to upload ${file.name}: ${error.message}`
                                            );
                                        }
                                    }

                                    // Re-enable submit button on individual file error
                                    if (submitButton && submitButton.length) {
                                        submitButton.prop('disabled', false).html(
                                            originalSubmitBtnHtml);
                                        console.log(
                                            '🔓 Submit button re-enabled after file upload error'
                                            );
                                    }



                                    rejectFile(error);
                                },
                                function() {
                                    // Success callback
                                    uploadTask.snapshot.ref.getDownloadURL().then(function(
                                        downloadURL) {
                                        console.log(
                                            `✅ [${i + 1}/${files.length}] Upload complete: ${file.name}`
                                        );
                                        console.log(`🔗 Download URL: ${downloadURL}`);

                                        downloadURLs.push(downloadURL);
                                        uploadedCount++;

                                        resolveFile(downloadURL);
                                    }).catch(function(error) {
                                        console.error(
                                            `❌ Error getting download URL for ${file.name}:`,
                                            error);

                                        // Re-enable submit button on download URL error
                                        if (submitButton && submitButton.length) {
                                            submitButton.prop('disabled', false)
                                            // .html(originalSubmitBtnHtml);
                                            console.log(
                                                '🔓 Submit button re-enabled after download URL error'
                                                );
                                        }

                                        rejectFile(error);
                                    });
                                }
                            );
                        });
                    }

                    console.log(`🎉 All files uploaded successfully!`);
                    console.log(`📦 Total files: ${downloadURLs.length}`);
                    console.log(`🔗 URLs:`, downloadURLs);

                    // Set value to input if found (comma-separated for multiple files)
                    const urlString = downloadURLs.join(',');
                    if (this_input && this_input.length) {
                        this_input.val(urlString);
                        console.log(`💾 URLs saved to input field`);
                        toastr.success("File uploaded successfully");
                    }

                    // Re-enable submit button on success
                    if (submitButton && submitButton.length) {
                        submitButton.prop('disabled', false)
                        // .html(originalSubmitBtnHtml);
                        console.log('🔓 Submit button re-enabled after successful upload');
                    }

                    if (fireDiv.length > 0 && options.isPaymentHead) {
                        const attachment_preview = fireDiv.find("#attachment_preview");
                        attachment_preview.html(`
                            <button type="button" class="btn btn-xs btn-info view-current-attachment" data-url="${urlString}">
                                    <i class="voyager-eye"></i> View Current Attachment
                                </button>
                        `);
                    }

                    resolve(files.length > 1 ? downloadURLs : downloadURLs[0]);

                } catch (error) {
                    console.error("❌ Firebase upload error:", error);
                    console.error("Error stack:", error.stack);

                    if (!options.disableToastr) {
                        toastr.error("Failed to upload file(s)");
                    }

                    // Re-enable submit button on error
                    if (submitButton && submitButton.length) {
                        submitButton.prop('disabled', false)
                        // .html(originalSubmitBtnHtml);
                        console.log('🔓 Submit button re-enabled after upload error');
                    }

                    reject(error);
                }
            });
        }

        function handlePastedImage(blob, clipboardData, fireDiv) {
            // Get fireDiv as jQuery object if it's a DOM element
            const $fireDiv = fireDiv.jquery ? fireDiv : $(fireDiv);

            // Find elements within fireDiv
            const attachmentFileInput = $fireDiv.find("input[type='file']")[0];
            const attachmentPasteInput = $fireDiv.find("input.file-text-input")[0];

            if (!attachmentFileInput) {
                console.error('File input not found in fireDiv');
                toastr.error('File input not found');
                return;
            }

            // Get file extension from MIME type
            const mimeType = blob.type;
            const extension = mimeType.split('/')[1] || 'png';

            // Convert blob to File object
            const file = new File([blob], `pasted-image-${Date.now()}.${extension}`, {
                type: mimeType,
                lastModified: Date.now()
            });

            // Update file input with the pasted file
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);
            attachmentFileInput.files = dataTransfer.files;

            // Show loading state
            toastr.info('Image pasted! Starting upload...');

            // Clear the paste input if it exists
            if (attachmentPasteInput) {
                attachmentPasteInput.value = '';
            }

            // Trigger Firebase upload with dir and options from .fire attributes
            uploadFileToFireBase(attachmentFileInput).then(function(url) {
                // toastr.success('Image uploaded successfully!');
            }).catch(function(error) {
                console.error('Upload error:', error);
                toastr.error('Failed to upload image. Please try again.');
            });
        }

        $(document).on('paste', '.file-text-input', function(e) {
            e.preventDefault();

            // Get the fireDiv using jQuery
            const $fireDiv = $(this).closest(".fire");

            if ($fireDiv.length === 0) {
                console.error('Fire div not found');
                return;
            }

            // Get clipboard data from original event (jQuery wraps the event)
            const clipboardData = e.originalEvent.clipboardData || e.clipboardData || window.clipboardData;

            if (!clipboardData || !clipboardData.items) {
                console.error('Clipboard data not available');
                return;
            }

            const items = clipboardData.items;
            console.log('Paste event - items:', items);

            for (let i = 0; i < items.length; i++) {
                const item = items[i];

                // Check if the pasted item is an image
                if (item.type.indexOf('image') !== -1) {
                    const blob = item.getAsFile();
                    if (blob) {
                        handlePastedImage(blob, clipboardData, $fireDiv);
                    } else {
                        console.error('Could not get blob from clipboard item');
                        toastr.error('Could not paste image. Please try again.');
                    }
                    break;
                }
            }
        });

        function firstLettersOfString(str) {
            return str
                .split(" ")
                .map(word => word.charAt(0).toUpperCase())
                .join("");
        }

        function getUserProfileIcon(user) {
            if (!user) return "N/A";

            const completeName = user.name;
            const color = user.color ?? "#000000";
            const initials = firstLettersOfString(completeName);

            const circle = `
                <span class="user-profile" data-number="${user?.whatsapp}">
                    <div class="profile-name-icon"
                        title="${completeName}"
                        style="background-color: ${color};">
                        ${initials}
                    </div>
                </span>
            `;

            const displayName = `<span>${completeName}</span>`;

            return `
                <div style="display: flex; flex-direction: column; justify-content: center; align-items: center;">
                    ${circle} ${displayName}
                </div>
            `;
        }
    </script>

</body>

</html>



<div style="display: flex;justify-content: center;">
    <!-- Modal for pricing calculator -->
    <div class="modal fade" id="pricingModal" tabindex="-1" role="dialog" aria-labelledby="pricingModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                {{-- <div class="modal-header">
                <h5 class="modal-title" id="pricingModalLabel">Price Calculator</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div> --}}
                <div class="modal-body" style="position: relative;">
                    <!-- Loader -->
                    <div id="pricingIframeLoader" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 10; text-align: center; background: rgba(255, 255, 255, 0.98); padding: 35px 45px; border-radius: 16px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12); backdrop-filter: blur(10px);">
                        <div style="position: relative; width: 70px; height: 70px; margin: 0 auto;">
                            <div class="spinner-border text-primary" role="status" style="width: 70px; height: 70px; border-width: 5px; border-style: solid; border-color: #e3f2fd; border-right-color: #2196f3; border-top-color: #2196f3; border-radius: 50%;">
                                <span class="sr-only">Loading...</span>
                            </div>
                            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 50px; height: 50px; background: white; border-radius: 50%; box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);"></div>
                        </div>
                        <p style="margin-top: 25px; font-weight: 600; color: #1976d2; font-size: 15px; margin-bottom: 0; letter-spacing: 0.5px;">Loading content...</p>
                    </div>
                    <iframe id="pricingIframe" src="" width="100%" height="60vh"
                        frameborder="0" style="opacity: 0;"></iframe>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="quickViewModal" tabindex="-1" aria-hidden="true" style="z-index: 9999;">
        <div class="modal-dialog modal-lg" style="width: 102%;height: 97vh;margin-top: 0%;left:0;">
            <div class="modal-content" style="height: 100vh">
                <div class="modal-header appendbtn" style="display: flex">
                    <button type="button" class="btn btn-default" data-dismiss="modal" aria-hidden="true"
                        style="margin-left: -10px;">
                        <i class="fa fa-arrow-left"></i>
                    </button>

                    <h5 class="modal-title" style="position: absolute;left: 60px;    margin-top: 13px; ">
                        Quick View</h5>
                </div>
                <div class="modal-body  iframemodel p-0" style="margin-top: -31px; position: relative;">
                    <!-- Loader for Quick View -->
                    <div id="quickViewLoader" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 10; text-align: center; display: none;">
                        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                            <span class="sr-only">Loading...</span>
                        </div>
                        <p style="margin-top: 10px; font-weight: bold; color: #333;">Loading...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="loadernew" style="z-index: 10000000;top: 50%;position: fixed;margin-left: 50%;display: none">
        <img src="{{ voyager_asset('images/logo-icon.png') }}" alt="Loading..." />
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(function() {
                var user_id = "{{ auth()->user()->id }}";
                var user_name = "{{ auth()->user()->name }}";

                // fetch("/save-user-entry", {
                //         method: "POST",
                //         headers: {
                //             "Content-Type": "application/json",
                //             "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]')
                //                 .getAttribute("content")
                //         },
                //         body: JSON.stringify({
                //             user_id: user_id,
                //             user_name: user_name
                //         })
                //     })
                //     .then(response => response.json())
                //     .then(data => {
                //         if (data.status === "entry_exists") {
                //             console.log("Entry already exists, skipping...");
                //         } else if (data.status === "entry_saved") {
                //             localStorage.clear();
                //             sessionStorage.clear();
                //             const url = new URL(window.location.href);
                //             url.searchParams.set('cachebuster', Date.now());
                //             window.location.href = url.toString();
                //         }
                //     })
                //     .catch(error => console.error("Error:", error));
            }, 2000); // 2000 milliseconds = 2 seconds
        });
    </script>
    <script>
        
        const queryRefreshTimeLimit = 10; // seconds
        let inactivityTimer = null;

        function trackUserActivity() {
            
            resetInactivityTimer();

            ['mousemove', 'keydown', 'scroll', 'click'].forEach(event => {
                document.addEventListener(event, resetInactivityTimer);
            });
        }

        function resetInactivityTimer() {
            if(!window.enableRealtime){
                window.enableRealtime = true;
            }
            clearTimeout(inactivityTimer);

            inactivityTimer = setTimeout(() => {
                window.enableRealtime = false;
            }, queryRefreshTimeLimit * 1000);
        }

        function refreshTab() {
            if (window.enableRealtime) {
                getTabData();
            }
        }

        trackUserActivity();
        
        // Define updateReferralPrices globally so it can be called from other scripts
        function updateReferralPrices() {
            // Get these values dynamically each time the function is called
            const creditPercentage = '{{ creditChargesInPercent() }}';
            const creditChargeEl = document.getElementById("credit_charge");
            const creditCharge = creditChargeEl ? parseInt(creditChargeEl.value) === 1 : false;
            const isReferralEl = document.getElementById("is_referral");
            const isReferral = isReferralEl ? parseInt(isReferralEl.value) === 1 : false;

            $('.count, .project-group').each(function() {
                var $row = $(this);
                var $suggestedPrices = $row.find('.sugested-main-price');
                var $referralPrices = $row.find('.referral_unitprice');
                var $qtymainrefrel = $row.find('.qty-main-refrel');
                var $referral_totalprice = $row.find('.referral_totalprice');
                var percentagemain = $row.find('.percentagemain').val();
                var $final_unit_price = $row.find('.final_unit_price');
                var $final_total_price = $row.find('.final_total_price');
                if (isReferral) {
                    // Loop through each suggested price
                    $suggestedPrices.each(function(index) {
                        var suggestedsingleprice = parseFloat($(this).val());
                        var quantity = parseFloat($qtymainrefrel.eq(index).val());
                        console.log("suggestedsingleprice", suggestedsingleprice)

                        if (!isNaN(suggestedsingleprice) && !isNaN(quantity)) {
                            // Calculate referral based on percentage
                            var referral = suggestedsingleprice * (percentagemain / 100);

                            // Final unit price (before rounding)
                            var final_unit_price_this = suggestedsingleprice + referral;
                            final_unit_price_this = parseFloat(final_unit_price_this.toFixed(
                                3));

                            // Final total price (before rounding)
                            var final_total = final_unit_price_this * quantity;
                            var referral_new = final_unit_price_this - suggestedsingleprice;

                            // Total referral price (before rounding)
                            var totalReferralPrice = referral_new * quantity;

                            // Set all values with rounding only at the end
                            $referralPrices.eq(index).val(referral_new.toFixed(4));
                            $referral_totalprice.eq(index).val(totalReferralPrice.toFixed(2));
                            $final_unit_price.eq(index).val(final_unit_price_this.toFixed(3));
                            $final_total_price.eq(index).val(final_total.toFixed(
                                0)); // Rounded total
                        }
                    });
                }

                if (creditCharge) {
                    var $credit_unit_price = $row.find('.credit_unit_price');
                    var $credit_charge_total = $row.find('.credit_charge_total');
                    var $final_unit_price_with_credit = $row.find('.final_unit_price_with_credit');
                    var $final_total_price_with_credit = $row.find('.final_total_price_with_credit');
                    $suggestedPrices.each(function(index) {
                        const quantity = parseFloat($qtymainrefrel.eq(index).val());

                        let unit_price = parseFloat($(this).val());
                        if (isReferral) {
                            unit_price = $final_unit_price.eq(index).val();
                        }
                        if (!isNaN(unit_price) && !isNaN(quantity)) {
                            // Calculate credit charge based on percentage
                            var creditChargeValue = unit_price * (creditPercentage / 100);

                            // Final unit price with credit charge (before rounding)
                            var final_unit_price_with_credit_this = parseFloat(unit_price) +
                                creditChargeValue;
                            final_unit_price_with_credit_this = parseFloat(
                                final_unit_price_with_credit_this.toFixed(3));

                            // Final total price with credit charge (before rounding)
                            var final_total_with_credit = final_unit_price_with_credit_this *
                                quantity;

                            // Set all values with rounding only at the end
                            $credit_unit_price.eq(index).val(creditChargeValue.toFixed(4));
                            $credit_charge_total.eq(index).val((creditChargeValue * quantity)
                                .toFixed(2));
                            $final_unit_price_with_credit.eq(index).val(
                                final_unit_price_with_credit_this.toFixed(3));
                            $final_total_price_with_credit.eq(index).val(final_total_with_credit
                                .toFixed(0)); // Rounded total
                        }
                    });
                }


            });
        }

        function toggleRevisionPanel(button) {
            var panel = document.getElementById('revisionCommentsPanel');
            if (!panel) return;
            var label = button.querySelector('.btn-label');
            if (panel.style.display === 'none' || panel.style.display === '') {
                panel.style.display = 'block';
                if (label) label.textContent = 'Hide Revision Comments';
                button.classList.add('active');
            } else {
                panel.style.display = 'none';
                if (label) label.textContent = 'Revision Comments';
                button.classList.remove('active');
            }
        }

        // Make function globally accessible
        window.updateReferralPrices = updateReferralPrices;

        $(document).ready(function() {
            $(document).on('change', '.percentagemain', function() {
                updateReferralPrices();
            });

            // Call once on page load
            updateReferralPrices();

            // Also call on change of any suggested-main-price input
            $(document).on('input change', '.sugested-main-price', function() {
                updateReferralPrices();
            });
            $(document).on('change', '.plan', function() {
                updateReferralPrices();
            });
            let updateTimer;

            function triggerUpdate() {
                clearTimeout(updateTimer);
                updateTimer = setTimeout(() => {
                    updateReferralPrices();
                }, 100); // 1 second delay
            }

            $(document).on('input change', '.shipment_cost1', triggerUpdate);
            $(document).on('input change', '.shipment_cost2', triggerUpdate);
            $(document).on('input change', '.shipment_cost3', triggerUpdate);
        });

        $(document).ready(function() {
            let activeTooltipGroup = null;

            // Handle heading clicks to toggle tooltips
            $('.mobile-tooltip-trigger').on('click touchend', function(e) {
                e.preventDefault();
                e.stopPropagation();

                const tooltipGroup = $(this).data('tooltip-group');

                // If clicking the same group, hide it
                if (activeTooltipGroup === tooltipGroup) {
                    $('.mobile-tooltip').removeClass('active');
                    activeTooltipGroup = null;
                } else {
                    // Hide all tooltips first
                    $('.mobile-tooltip').removeClass('active');

                    // Show tooltips for this group
                    $(`.mobile-tooltip-wrapper[data-tooltip-group="${tooltipGroup}"] .mobile-tooltip`).addClass('active');
                    activeTooltipGroup = tooltipGroup;
                }
            });

            // Hide tooltips when clicking outside
            $(document).on('click touchend', function(e) {
                if (!$(e.target).closest('.mobile-tooltip-trigger, .mobile-tooltip-wrapper').length) {
                    $('.mobile-tooltip').removeClass('active');
                    activeTooltipGroup = null;
                }
            });

            // Prevent tooltip hiding when clicking on inputs
            $('.mobile-tooltip-wrapper input').on('click touchend', function(e) {
                e.stopPropagation();
            });
        });

        let customerRecordFetched = false




        function handleCustomerFilterForProductHistory(element) {
            console.log("handleCustomerFilterForProductHistory", element)
            const historyData = element.closest(".history-data")
            const checkCustomer = historyData.querySelector("#check-customers").checked
            const checkNearest = historyData.querySelector("#check-nearest").checked
            const checkECom = historyData.querySelector("#check-e-com").checked
            const checkApproved = historyData.querySelector("#check-approved").checked
            const checkSaleRep = historyData.querySelector("#check-sale-rep").checked
            historyData.querySelector(".all-data").innerHTML = localStorage.getItem("productHistoryTableHTML");
            const table = historyData.querySelector(".data-table")
            const customer = table.getAttribute("data-customer")
            const currentSaleRep = parseInt(table.getAttribute("data-saleRep"))
            const eComUsers = JSON.parse(table.getAttribute("data-ecom"))
            const detailId = table.getAttribute("data-id")

            // Ensure table has an ID for scoping
            if (!table.id) {
                table.id = 'product-history-table-' + detailId;
            }
            const tableId = table.id;

            const dataTable = $(table).DataTable({
                lengthMenu: [10],
                order: checkNearest ? false : [1, 'desc']
            });
            console.log("dataTable", dataTable)

            // Remove any existing search function for this specific table
            const existingSearchIndex = $.fn.dataTable.ext.search.findIndex(function(fn) {
                return fn && fn._tableId === tableId;
            });
            if (existingSearchIndex !== -1) {
                $.fn.dataTable.ext.search.splice(existingSearchIndex, 1);
            }

            // Create a custom search function specific to this DataTable instance
            const customSearchFunction = function(settings, rowData, rowIndex) {
                // Only apply this filter to the specific table by checking the table element
                const settingsTable = settings.nTable;
                if (settingsTable !== table) {
                    return true; // Don't filter other tables - return true to show all rows
                }

                const rowNode = dataTable.row(rowIndex).node();
                if (!rowNode) {
                    console.log("rowNode not found issue happening here")
                    return false;
                }
                const customerId = rowNode.getAttribute("data-customer");
                const saleRep = parseInt(rowNode.getAttribute("data-sale"));
                const approveStatus = rowNode.getAttribute("data-approved");
                return (!checkSaleRep || currentSaleRep === saleRep) && (!checkCustomer || customerId ===
                    customer) && (!checkECom || eComUsers.includes(saleRep)) && (!checkApproved ||
                    approveStatus ===
                    "Approved")
            };

            // Mark this function with the table ID so we can remove it later
            customSearchFunction._tableId = tableId;

            // Add the search function to the global array (but it only affects this table)
            $.fn.dataTable.ext.search.push(customSearchFunction);

            dataTable.draw();
        }



        function handleInputCheckBox(element) {
            const isChecked = element.checked;
            const input = element.closest(".parentdiv").querySelector(".input_new");

            if (input) {
                if (isChecked) {
                    input.required = true;
                    input.classList.remove("hide");
                    input.classList.add("show");
                } else {
                    input.required = false; // Set to false when unchecked
                    input.classList.remove("show");
                    input.classList.add("hide");
                }
            }
        }

        function handleParentCheckBox(element) {
            const isChecked = element.checked
            const parent = element.closest(".parentdiv")
            const hangHoleYes = element.closest('.hangholeyes')?.querySelector(".children");
            if (hangHoleYes) {
                hangHoleYes.style.display = "none"
            }
            const children = parent.querySelector(".children")
            if (children) {
                if (isChecked) {
                    if (element.classList.contains("valve")) {
                        children.style.display = "flex"
                    } else {
                        children.style.display = "block"
                    }
                } else {
                    children.style.display = "none"
                }
                const firstInput = children.querySelector("input[type='checkbox']")
                if (firstInput) {
                    firstInput.checked = true
                }
            }

        }




        // Handle chat and call button clicks
        $(document).on('click', '.user-profile-chat-btn, .user-profile-call-btn', function(e) {
            e.stopPropagation(); // Prevent parent span click

            const action = $(this).data('action');
            const phoneNumber = $(this).closest('span.user-profile').data('number');

            if (phoneNumber) {
                if (action === 'chat') {
                    // Open WhatsApp chat
                    // const whatsappUrl = 'https://wa.me/' + phoneNumber;
                    const whatsappUrl = 'whatsapp://send?phone=' + phoneNumber;
                    window.open(whatsappUrl, '_blank');
                } else if (action === 'call') {
                    // Initiate phone call
                    window.location.href = 'tel:+' + phoneNumber;
                }
            }
        });
        $(document).on('click', 'span.user-profile[data-number]', function(e) {
            console.log("clicked");

            if ($(e.target).closest('.user-profile-actions').length > 0) {
                console.log("clicked inside");
                return;
            }

            console.log("clicked outside");

            const phoneNumber = $(this).data('number');
            if (!phoneNumber) return;

            console.log("phoneNumber", phoneNumber);

            // Detect platform
            const userAgent = navigator.userAgent.toLowerCase();

            let whatsappUrl = '';

            if (userAgent.includes('windows')) {
                // Windows desktop app
                whatsappUrl = `whatsapp://send?phone=${phoneNumber}`;
                console.log("Platform: Windows Desktop");
            } else if (userAgent.includes('mac os') || userAgent.includes('macintosh')) {
                // macOS desktop app
                whatsappUrl = `whatsapp://send?phone=${phoneNumber}`;
                console.log("Platform: macOS");
            } else if (userAgent.includes('linux')) {
                // Linux (WhatsApp Desktop via browser fallback)
                whatsappUrl = `https://web.whatsapp.com/send?phone=${phoneNumber}`;
                console.log("Platform: Linux");
            } else if (userAgent.includes('android')) {
                // 🤖 Android
                whatsappUrl = `intent://send/?phone=${phoneNumber}#Intent;scheme=smsto;package=com.whatsapp;end`;
                console.log("Platform: Android");
            } else if (/android|iphone|ipad|ipod/i.test(userAgent)) {
                // Mobile (Android/iOS)
                whatsappUrl = `https://wa.me/${phoneNumber}`;
                console.log("Platform: Mobile");
            } else {
                // Fallback for unknown devices
                whatsappUrl = `https://web.whatsapp.com/send?phone=${phoneNumber}`;
                console.log("Platform: Unknown device, using web version");
            }

            // Open WhatsApp
            window.open(whatsappUrl, '_blank');
        });
    </script>
    <script>
        $(document).ready(function() {
            function toggleInvoiceById() {
                let selectedTagId = $('#tags').val(); // gets selected tag's ID

                if (selectedTagId == '1') {
                    console.log('1');
                    $('.invoice-wrapper').show();
                    $('.invoice-box').select2(); // Initialize Select2 ONLY when showing
                } else {
                    console.log('ok');
                    // Hide first to prevent visual flickering
                    $('.invoice-wrapper').hide();

                    // Cleanup Select2 and reset value
                    $('.invoice-box').select2('destroy');
                    $('.invoice-box').val('');
                }
            }

            // On page load
            toggleInvoiceById();

            // On tag change
            $('#tags').change(function() {
                toggleInvoiceById();
            });
        });

        function getDataTableColumns() {
            let columns = [];
            $("#customersTable").find("thead tr th").each(function(index, th) {
                const columnName = $(th).data("key")
                if (columnName == "actions") {
                    columns.push({
                        data: columnName,
                        orderable: false,
                        searchable: false
                    })
                } else {
                    columns.push({
                        data: columnName
                    })
                }
            });
            return columns;
        }

        async function showChatDetails(button, linkType = null) {
            const url = button.getAttribute("data-action")
            if (url) {
                let html;
                html = makeIframeChatViewHTML(url); // Custom function for iframe
                console.log("html", html)
                const container = button.closest(".container-fluid")
                const detailContent = container.querySelector('.detail-content2');
                detailContent.innerHTML = html;
                const icons = document.querySelectorAll(".close-chat-icon");
                icons.forEach(icon => icon.classList.remove("hide")); // Showconst
                const divchat = document.querySelectorAll(".detail-container2");
                divchat.forEach(icon => icon.classList.remove("hide")); // Show
            }
        }

        function makeIframeChatViewHTML(url) {
            return `
        <div style="width: 100%; height: 95vh; border: 1px solid #ccc;">
            <iframe src="${url}" style="width:100%; height:100%; border:none;"></iframe>
        </div>
    `;
        }

        function hideChatDetails(button) {
            const container = button.closest(".container-fluid")
            const detailContent = container.querySelector('.detail-content2');
            detailContent.innerHTML = '';
            const icons = document.querySelectorAll(".close-chat-icon");
            icons.forEach(icon => icon.classList.add("hide")); // Show
            const divchat = document.querySelectorAll(".detail-container2");
            divchat.forEach(icon => icon.classList.add("hide")); // Show
        }

        $(document).on("input", "input.dimension, input.dimensionall", function(e) {
            const count = 3;
            const value = e.target.value;
            if (value.includes('.')) {
                const parts = value.split('.');
                if (parts[1].length > count) {
                    e.target.value = parts[0] + '.' + parts[1].slice(0, count);
                }
            }
        });


        $(document).on("click", ".change-designer", function(e) {
            const serial = $(this).attr("data-serial")
            const designer = $(this).attr("data-designer")
            const designerSelect = document.getElementById("designer")
            if (parseInt(designer)) {
                if ($(designerSelect).hasClass('select2-hidden-accessible')) {
                    $(designerSelect).select2('destroy');
                }
                designerSelect.options.forEach((option) => {
                    option.removeAttribute("selected")
                    if (option.value === designer) {
                        option.selected = true
                        return true
                    }
                })
                $(designerSelect).select2({
                    width: '100%'
                });
            }
            $("#changeDesignerForm").attr("action", `/admin/artwork-approvals/${serial}/change-designer`)
        })


        // Fix aria-hidden accessibility issue - set up once
        $('#pricingModal').on('shown.bs.modal', function() {
            $(this).attr('aria-hidden', 'false');
        });

        $('#pricingModal').on('hidden.bs.modal', function() {
            // Reset loader and iframe when modal is closed
            const pricingIframe = document.getElementById('pricingIframe');
            const pricingLoader = document.getElementById('pricingIframeLoader');
            if (pricingIframe) {
                pricingIframe.src = 'about:blank';
                pricingIframe.style.opacity = '0';
            }
            if (pricingLoader) {
                pricingLoader.style.display = 'block';
            }
            // Fix aria-hidden accessibility issue
            $(this).attr('aria-hidden', 'true');
            if (typeof refreshTab === "function") {
                refreshTab();
            } else if (typeof refreshTable === "function") {
                refreshTable();
            }
        });



        function openPricingModal(url) {
            // Get window dimensions

            const windowHeight = window.innerHeight;
            const windowWidth = window.innerWidth;

            const pricingModal = document.querySelector('#pricingModal');
            const pricingIframe = document.getElementById('pricingIframe');
            const pricingLoader = document.getElementById('pricingIframeLoader');

            // Show loader immediately
            pricingLoader.style.display = 'block';
            pricingIframe.style.opacity = '0';

            // Set iframe height to 2/3 of window height
            const iframeHeight = Math.floor(windowHeight / 1.3);
            pricingIframe.style.height = iframeHeight + 'px';

            // Set modal width to 90% of window width
            const modalWidth = Math.floor(windowWidth * 0.98);
            const modalDialog = pricingModal.querySelector('.modal-dialog')
            modalDialog.style.width = modalWidth + 'px';
            modalDialog.style.maxWidth = modalWidth + 'px';

            // Show modal first
            $('#pricingModal').modal('show');

            // Clear iframe src first
            pricingIframe.src = 'about:blank';

            // Set up load event handler
            var loadTimeout;
            var urlSet = false; // Flag to track when we've set the target URL

            pricingIframe.onload = function() {
                // Only process if we've already set the target URL (ignore about:blank load)
                if (!urlSet) return;

                // Clear the fallback timeout
                if (loadTimeout) {
                    clearTimeout(loadTimeout);
                }

                // Hide loader and show iframe when completely loaded
                pricingLoader.style.display = 'none';
                pricingIframe.style.opacity = '1';
            };

            // Fallback timeout: Hide loader after 10 seconds if load event doesn't fire
            loadTimeout = setTimeout(function() {
                if (urlSet) {
                    pricingLoader.style.display = 'none';
                    pricingIframe.style.opacity = '1';
                }
            }, 10000);

            // Set new URL after modal is shown - this triggers the load
            setTimeout(function() {
                urlSet = true; // Mark that we're setting the target URL
                pricingIframe.src = url;
            }, 100);
        }


        window.addEventListener('message', function(event) {
            if (event.data.type === 'formSuccess') {
                $('#pricingModal').modal('hide');
                // Refresh the page or update the table
                // location.reload();
            }
        });
    </script>
    <style>
        /* Beautiful spinner animation for pricing modal loader */
        @keyframes spinner-rotate {
            0% {
                transform: rotate(0deg);
            }
            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        #pricingIframeLoader .spinner-border {
            animation: spinner-rotate 0.75s linear infinite;
        }

        #pricingIframeLoader p {
            animation: pulse 1.5s ease-in-out infinite;
        }

        .custoom-action-dropdown {
            display: flex;
            flex-direction: column;
        }

        .custom-action-btn {
            text-decoration: none !important;
            color: white !important;
            font-size: 12px !important;
            padding: 5px 7px !important;
            cursor: pointer !important;
        }

        .custom-status-Pending {
            font-weight: bold;
            color: #c9ae2b;
        }

        .custom-status-Rejected {
            font-weight: bold;
            color: #dc3545 !important;
        }

        .custom-status-Approved {
            font-weight: bold;
            color: #47c900 !important;
        }

        .custom-btn-green {
            background: #47c900 !important;
        }

        .custom-btn-green:hover {
            background: #36a200 !important;
        }

        .custom-btn-yellow {
            background: #c9ae2b !important;
        }

        .custom-btn-yellow:hover {
            background: #a28f26 !important;
        }

        .custom-btn-red {
            background: #dc3545 !important;
        }

        .custom-btn-red:hover {
            background: #c82333 !important;
        }

        .custom-btn-blue {
            background: #007bff !important;
        }

        .custom-btn-blue:hover {
            background: #0056b3 !important;
        }

        .custom-btn-gray {
            background: #6c757d !important;
        }

        .custom-btn-gray:hover {
            background: #5a6268 !important;
        }

        //purple
        .custom-btn-purple {
            background: #6f42c1 !important;
        }

        .custom-btn-purple:hover {
            background: #5a41a7 !important;
        }

        //pink

        .close-chat-icon {
            position: absolute;
            top: 3px;
            width: 30px;
            height: 30px;
            right: 19px;
            font-size: 30px;
            font-weight: 400;
            border: 1px solid red;
            border-radius: 5px;
            cursor: pointer;
            color: red;
            z-index: 2;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
        }
    </style>
    @if (!auth()->user()->hasRole('admin'))
{{--        <script>--}}
{{--            (function() {--}}
{{--                let activityIntervalSet = false;--}}

{{--                function sendActivity(lat = null, lng = null) {--}}
{{--                    $.post('/admin/saved-activity-logs', {--}}
{{--                            user_id: 123,--}}
{{--                            activity: 'User moved on map',--}}
{{--                            latitude: lat,--}}
{{--                            longitude: lng,--}}
{{--                            _token: $('meta[name="csrf-token"]').attr('content')--}}
{{--                        })--}}
{{--                        .done(res => {--}}
{{--                            if (res.status === 2) {--}}
{{--                                alert('Please Enable Location Permission in your browser');--}}
{{--                                window.location.href = '/admin/login';--}}
{{--                            }--}}
{{--                        })--}}
{{--                        .fail(err => console.log('Error:', err.responseText));--}}
{{--                }--}}

{{--                function getLocationAndSendActivity() {--}}
{{--                    if (navigator.geolocation) {--}}
{{--                        navigator.geolocation.getCurrentPosition(--}}
{{--                            position => {--}}
{{--                                const lat = position.coords.latitude;--}}
{{--                                const lng = position.coords.longitude;--}}
{{--                                sendActivity(lat, lng);--}}
{{--                            },--}}
{{--                            error => {--}}
{{--                                console.log('Geolocation error:', error);--}}
{{--                                sendActivity(); // send without location if error--}}
{{--                            }--}}
{{--                        );--}}
{{--                    } else {--}}
{{--                        console.log('Geolocation not supported.');--}}
{{--                        sendActivity(); // fallback--}}
{{--                    }--}}
{{--                }--}}

{{--                if (!activityIntervalSet) {--}}
{{--                    activityIntervalSet = true;--}}
{{--                    setTimeout(() => {--}}
{{--                        getLocationAndSendActivity(); // get lat/lng then send--}}
{{--                    }, 5000); // after 10 seconds--}}
{{--                }--}}
{{--            })();--}}
{{--        </script>--}}
    @endif
    @include('vendor.voyager.history_modal')

    <style>
        #nestedTableModal {
            z-index: 1060 !important;
            pointer-events: none !important; /* Allow clicks to pass through */
        }

        #nestedTableModal .modal-content {
            pointer-events: auto !important; /* But allow clicks on modal content */
        }

        #nestedTableModal.in,
        #nestedTableModal.show {
            display: flex !important;
            justify-content: center;
            opacity: 1 !important;
            z-index: 1060 !important;
            top: 20%;
            left: auto !important;
        }

        .nested td {
            line-height: 1.5 !important;
        }

        /* Ensure modal backdrop doesn't interfere with focus */
        .modal-backdrop {
            z-index: 1040 !important;
            display: none !important; /* Hide backdrop to allow background interaction */
        }

        /* Make modal content scrollable and focusable */
        #nestedTableModal .modal-content {
            max-height: 80vh;
            overflow-y: auto;
        }

        #nestedTableModal .modal-body {
            max-height: 60vh;
            overflow-y: auto;
        }

        /* Ensure interactive elements are focusable */
        #nestedTableModal a,
        #nestedTableModal button,
        #nestedTableModal input,
        #nestedTableModal select,
        #nestedTableModal textarea {
            outline: none;
        }

        #nestedTableModal a:focus,
        #nestedTableModal button:focus,
        #nestedTableModal input:focus,
        #nestedTableModal select:focus,
        #nestedTableModal textarea:focus {
            outline: 2px solid #007cba;
            outline-offset: 1px;
        }

        /* Prevent body scroll lock when modal is open */
        body.modal-open {
            overflow: auto !important;
            padding-right: 0 !important;
        }

        /* Ensure background inputs are always focusable when modal is open */
        body input:not(#nestedTableModal *),
        body textarea:not(#nestedTableModal *),
        body select:not(#nestedTableModal *),
        body button:not(#nestedTableModal *) {
            pointer-events: auto !important;
            z-index: auto !important;
        }

        /* Force focus styles on background elements */
        body input:focus:not(#nestedTableModal *),
        body textarea:focus:not(#nestedTableModal *),
        body select:focus:not(#nestedTableModal *) {
            outline: 2px solid #007cba !important;
            outline-offset: 1px !important;
            border-color: #007cba !important;
        }
    </style>
    <div id="uplaodChatFile" class="modal fade" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content text-center p-3">

                <!-- Close Button -->
                <button type="button" class="close position-absolute end-0 mt-1 me-2" data-dismiss="modal"
                    aria-label="Close" style="z-index: 1051;">
                    <span aria-hidden="true">&times;</span>
                </button>

                <div class="modal-body">
                    <img src="https://erp.print247.us/admin/voyager-assets?path=images%2Flogo-icon.png"
                        class="img-responsive center-block" style="width: 40px; animation: spin 1s linear infinite;"
                        alt="Uploading..." />

                    <p class="text-muted">Please wait while we upload your message.</p>

                    <!-- Progress Bar -->
                    <div class="progress">
                        <div id="uplaodChatFileProgressBar" class="progress-bar progress-bar-striped active"
                            role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                            style="width: 0%;">
                            0%
                        </div>
                    </div>
                    <div id="uplaodChatFileActionButtons" class="mt-3  d-flex justify-content-center gap-2">
                        <button id="uplaodChatFileBtn" class="btn btn-primary hidden">Send</button>
                        <button type="button" class="btn btn-danger" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
