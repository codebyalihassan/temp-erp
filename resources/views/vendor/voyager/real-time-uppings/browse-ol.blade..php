@extends('voyager::master')

@section('page_title', 'Real Time Uppings')

@section('css')
    <style>
        .rtu-split-row {
            min-height: calc(100vh - 180px);
        }

        .rtu-panel {
            height: 100%;
            min-height: calc(100vh - 180px);
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }

        .rtu-panel .panel-body {
            flex: 1;
            overflow: auto;
        }

        .rtu-response-panel .panel-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .rtu-response-status {
            font-size: 12px;
            font-weight: 600;
        }

        .rtu-response-status.success {
            color: #1a7f37;
        }

        .rtu-response-status.error {
            color: #c9302c;
        }

        .rtu-response-empty {
            color: #94a3b8;
            text-align: center;
            padding: 40px 20px;
        }

        #apiResponseContent {
            margin: 0;
            padding: 16px;
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 8px;
            font-size: 12px;
            line-height: 1.5;
            white-space: pre-wrap;
            word-break: break-word;
            max-height: 240px;
            overflow: auto;
        }

        #apiResponseImages {
            display: none;
            margin-bottom: 16px;
        }

        .rtu-image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 12px;
        }

        .rtu-image-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
        }

        .rtu-image-card img {
            width: 100%;
            height: 180px;
            object-fit: contain;
            background: #f8fafc;
            cursor: pointer;
        }

        .rtu-image-card .rtu-image-label {
            padding: 8px 10px;
            font-size: 11px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            word-break: break-all;
        }

        .rtu-json-toggle {
            margin-bottom: 10px;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }

        #apiResponseLoader {
            display: none;
            text-align: center;
            padding: 48px 24px;
        }

        .rtu-submit-spinner {
            width: 48px;
            height: 48px;
            border: 4px solid #e2e8f0;
            border-top-color: #22c55e;
            border-radius: 50%;
            animation: rtu-spin 0.9s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes rtu-spin {
            to { transform: rotate(360deg); }
        }

        #apiSubmitStatusText {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 8px;
        }

        #apiSubmitStatusStep {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 16px;
        }

        .rtu-submit-steps {
            list-style: none;
            padding: 0;
            margin: 0 auto;
            max-width: 280px;
            text-align: left;
        }

        .rtu-submit-steps li {
            font-size: 13px;
            color: #94a3b8;
            padding: 6px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rtu-submit-steps li.active {
            color: #15803d;
            font-weight: 600;
        }

        .rtu-submit-steps li.done {
            color: #64748b;
        }

        .rtu-submit-steps li i {
            width: 14px;
            text-align: center;
        }
    </style>
@stop

@section('page_header')
    <h1 class="page-title">
        <i class="voyager-upload"></i> Real Time Uppings
    </h1>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="row rtu-split-row">
            <div class="col-md-6">
                <div class="panel panel-bordered rtu-panel">
                    <div class="panel-heading">
                        <h3 class="panel-title">New Upping</h3>
                    </div>
                    <form id="realTimeUppingForm" action="{{ url('admin/real-time-uppings') }}" method="POST">
                        @csrf
                        <div class="panel-body">
                            <div class="form-group">
                                <label class="font-weight-bold">DXF File <span class="text-danger">*</span></label>
                                <div class="col-md-12 fire file-type-parent"
                                    style="padding: 15px; border: 1px dashed #cbd5e1; border-radius: 8px;"
                                    data-dir="real-time-uppings/dxf">
                                    <div class="file-type"
                                        style="cursor: pointer; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 5px;"
                                        onclick="handelUploadFile(this)">
                                        <img style="width: 80px; height: 80px;"
                                            src="{{ asset('assets/icons/other.png') }}" alt="DXF">
                                        <label style="margin: 0; cursor: pointer;">Upload DXF File</label>
                                    </div>
                                    <div class="progress prog_set" id="dxfUploadProgressWrap"
                                        style="margin-top: 10px; display: none;">
                                        <progress style="width: 100%; height: 22px;" value="0" max="100"
                                            id="progressBar"></progress>
                                    </div>
                                    <input style="display: none" type="file" class="firebase-upload-file"
                                        accept=".dxf,application/dxf,application/x-dxf">
                                    <input type="hidden" name="dxf_file" class="image-url-input">
                                    <p class="help-block text-muted" id="dxfFileName"
                                        style="margin-top: 10px; margin-bottom: 0;">
                                        Click above to select a .dxf file. It will upload to Firebase automatically.
                                    </p>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="quantity" class="font-weight-bold">Quantity <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="form-control" min="1" required
                                    placeholder="Enter quantity">
                            </div>

                            <div class="form-group">
                                <label for="no_of_ups" class="font-weight-bold">No of Ups <span
                                        class="text-danger">*</span></label>
                                <input type="number" name="no_of_ups" id="no_of_ups" class="form-control" min="1" required
                                    placeholder="Enter number of ups">
                            </div>
                        </div>
                        <div class="panel-footer text-right">
                            <button type="submit" class="btn btn-success" id="realTimeUppingSubmitBtn">
                                <i class="voyager-check"></i> Submit
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel panel-bordered rtu-panel rtu-response-panel">
                    <div class="panel-heading">
                        <h3 class="panel-title">API Response</h3>
                        <span class="rtu-response-status" id="apiResponseStatus">Waiting for submission</span>
                    </div>
                    <div class="panel-body">
                        <div class="rtu-response-empty" id="apiResponseEmpty">
                            Submit the form to see the API response here.
                        </div>
                        <div id="apiResponseLoader">
                            <div class="rtu-submit-spinner"></div>
                            <div id="apiSubmitStatusText">Uploading DXF</div>
                            <div id="apiSubmitStatusStep">Step 1 of 5</div>
                            <ul class="rtu-submit-steps" id="apiSubmitStatusSteps">
                                <li data-step="0"><i class="fa fa-circle"></i> Uploading DXF</li>
                                <li data-step="1"><i class="fa fa-circle-o"></i> Making XML</li>
                                <li data-step="2"><i class="fa fa-circle-o"></i> Processing XML</li>
                                <li data-step="3"><i class="fa fa-circle-o"></i> Generating images</li>
                                <li data-step="4"><i class="fa fa-circle-o"></i> Responding</li>
                            </ul>
                        </div>
                        <div id="apiResponseImages"></div>
                        <div class="rtu-json-toggle" id="apiResponseJsonToggle" style="display: none;">
                            <i class="fa fa-code"></i> Toggle raw JSON response
                        </div>
                        <pre id="apiResponseContent" style="display: none;"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        function handelUploadFile(el) {
            const parent = el.closest('.file-type-parent');
            if (!parent) {
                return;
            }
            const fileInput = parent.querySelector('input.firebase-upload-file');
            if (fileInput) {
                fileInput.click();
            }
        }

        function setDxfUploadProgress($fire, value) {
            const progressEl = $fire.find('#progressBar')[0];
            if (!progressEl) {
                return;
            }
            progressEl.value = value;
            progressEl.setAttribute('value', value);
        }

        function showDxfUploadProgress($fire) {
            $fire.find('#dxfUploadProgressWrap').show();
            setDxfUploadProgress($fire, 0);
        }

        function getResponseImageUrls(payload) {
            if (payload.image_urls && payload.image_urls.length) {
                return payload.image_urls;
            }

            const apiData = payload.data || {};
            const paths = apiData.image_paths || payload.image_paths || [];

            if (!paths.length) {
                return [];
            }

            const base = window.location.origin;
            return paths.map(function(path) {
                const normalized = String(path).replace(/\\/g, '/');
                const match = normalized.match(/real_time_upping\/.+$/i);
                return match ? (base + '/' + match[0]) : null;
            }).filter(Boolean);
        }

        function renderResponseImages(imageUrls) {
            const $container = $('#apiResponseImages');

            if (!imageUrls.length) {
                $container.hide().empty();
                return;
            }

            let html = '<div class="rtu-image-grid">';
            imageUrls.forEach(function(url, index) {
                const fileName = url.split('/').pop();
                html += '<div class="rtu-image-card">' +
                    '<a href="' + url + '" target="_blank">' +
                    '<img src="' + url + '" alt="Form ' + (index + 1) + '">' +
                    '</a>' +
                    '<div class="rtu-image-label">' + fileName + '</div>' +
                    '</div>';
            });
            html += '</div>';

            $container.html(html).show();
        }

        function renderApiResponse(payload, isError) {
            $('#apiResponseLoader').hide();
            $('#apiResponseEmpty').hide();

            const imageUrls = getResponseImageUrls(payload || {});
            renderResponseImages(imageUrls);

            $('#apiResponseJsonToggle').show();
            if (imageUrls.length) {
                $('#apiResponseContent').hide().text(
                    typeof payload === 'string' ? payload : JSON.stringify(payload, null, 2)
                );
            } else {
                $('#apiResponseContent').show().text(
                    typeof payload === 'string' ? payload : JSON.stringify(payload, null, 2)
                );
            }

            const $status = $('#apiResponseStatus');
            if (isError) {
                $status.removeClass('success').addClass('error').text('Request failed');
            } else if (payload && payload.success) {
                $status.removeClass('error').addClass('success').text(
                    imageUrls.length ? ('Success — ' + imageUrls.length + ' image(s)') : 'Success'
                );
            } else {
                $status.removeClass('success').addClass('error').text('Completed with errors');
            }
        }

        var submitStatusTimers = [];
        var submitStatusTimeoutTimer = null;
        var submitRequestCompleted = false;
        var submitTimedOut = false;
        var submitStatusXhr = null;

        var SUBMIT_STATUS_STEPS = [
            { duration: 5000, label: 'Uploading DXF' },
            { duration: 5000, label: 'Making XML' },
            { duration: 5000, label: 'Processing XML' },
            { duration: 10000, label: 'Generating images' },
            { duration: 5000, label: 'Responding' }
        ];

        function clearSubmitStatusTimers() {
            submitStatusTimers.forEach(function(timer) {
                clearTimeout(timer);
            });
            submitStatusTimers = [];

            if (submitStatusTimeoutTimer) {
                clearTimeout(submitStatusTimeoutTimer);
                submitStatusTimeoutTimer = null;
            }
        }

        function updateSubmitStatusUI(stepIndex) {
            const step = SUBMIT_STATUS_STEPS[stepIndex];
            if (!step) {
                return;
            }

            $('#apiSubmitStatusText').text(step.label);
            $('#apiSubmitStatusStep').text('Step ' + (stepIndex + 1) + ' of ' + SUBMIT_STATUS_STEPS.length);
            $('#apiResponseStatus').removeClass('success error').text(step.label + '...');

            $('#apiSubmitStatusSteps li').each(function() {
                const index = parseInt($(this).data('step'), 10);
                const $icon = $(this).find('i');

                $(this).removeClass('active done');
                if (index < stepIndex) {
                    $(this).addClass('done');
                    $icon.attr('class', 'fa fa-check');
                } else if (index === stepIndex) {
                    $(this).addClass('active');
                    $icon.attr('class', 'fa fa-spinner fa-spin');
                } else {
                    $icon.attr('class', 'fa fa-circle-o');
                }
            });
        }

        function startSubmitStatusProgress() {
            clearSubmitStatusTimers();
            submitRequestCompleted = false;
            submitTimedOut = false;

            $('#apiResponseLoader').show();
            updateSubmitStatusUI(0);

            var elapsed = SUBMIT_STATUS_STEPS[0].duration;
            for (var i = 1; i < SUBMIT_STATUS_STEPS.length; i++) {
                (function(stepIndex, delay) {
                    submitStatusTimers.push(setTimeout(function() {
                        if (!submitRequestCompleted && !submitTimedOut) {
                            updateSubmitStatusUI(stepIndex);
                        }
                    }, delay));
                })(i, elapsed);
                elapsed += SUBMIT_STATUS_STEPS[i].duration;
            }

            submitStatusTimeoutTimer = setTimeout(function() {
                if (submitRequestCompleted || submitTimedOut) {
                    return;
                }

                submitTimedOut = true;
                if (submitStatusXhr) {
                    submitStatusXhr.abort();
                }
                clearSubmitStatusTimers();
                $('#apiResponseLoader').hide();

                const payload = {
                    success: false,
                    message: 'Error while processing files. The request took longer than expected.'
                };

                renderApiResponse(payload, true);
                toastr.error(payload.message);
                $('#realTimeUppingSubmitBtn').prop('disabled', false);
            }, elapsed + 5000);
        }

        function stopSubmitStatusProgress() {
            submitRequestCompleted = true;
            clearSubmitStatusTimers();
            $('#apiResponseLoader').hide();
        }

        function setApiResponseLoading() {
            $('#apiResponseEmpty').hide();
            $('#apiResponseImages').hide().empty();
            $('#apiResponseJsonToggle').hide();
            $('#apiResponseContent').hide();
            startSubmitStatusProgress();
        }

        $('#apiResponseJsonToggle').on('click', function() {
            $('#apiResponseContent').toggle();
        });

        var dxfUploadProgressTimer = null;

        $(document).on('change', '#realTimeUppingForm input.firebase-upload-file', function(e) {
            const $fire = $(this).closest('.fire');
            const file = e.target.files && e.target.files[0];

            if (!file) {
                return;
            }

            showDxfUploadProgress($fire);
            $('#dxfFileName').text('Uploading: ' + file.name);

            clearInterval(dxfUploadProgressTimer);
            dxfUploadProgressTimer = setInterval(function() {
                const $bar = $fire.find('#progressBar');
                const val = parseFloat($bar.val()) || parseFloat($bar.attr('value')) || 0;
                setDxfUploadProgress($fire, val);

                if ($fire.find('.image-url-input').val()) {
                    setDxfUploadProgress($fire, 100);
                    clearInterval(dxfUploadProgressTimer);
                }
            }, 150);
        });

        $(document).on('input', '#realTimeUppingForm .image-url-input', function() {
            const $fire = $(this).closest('.fire');

            if ($(this).val()) {
                setDxfUploadProgress($fire, 100);
                clearInterval(dxfUploadProgressTimer);
                $('#dxfFileName').text('DXF uploaded successfully.');
            }
        });

        $('#realTimeUppingForm').on('submit', function(e) {
            e.preventDefault();

            const $form = $(this);
            const $btn = $('#realTimeUppingSubmitBtn');

            if (!$form.find('[name="dxf_file"]').val()) {
                toastr.error('Please upload a DXF file first.');
                return;
            }

            setApiResponseLoading();
            $btn.prop('disabled', true);

            submitStatusXhr = $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                data: $form.serialize(),
                success: function(response) {
                    if (submitTimedOut) {
                        return;
                    }
                    stopSubmitStatusProgress();
                    renderApiResponse(response, false);
                    if (response.success) {
                        toastr.success(response.message || 'Submitted successfully');
                    } else {
                        toastr.warning(response.message || 'API returned an error');
                    }
                },
                error: function(xhr) {
                    if (submitTimedOut) {
                        return;
                    }
                    stopSubmitStatusProgress();

                    const payload = xhr.responseJSON || {
                        success: false,
                        message: xhr.statusText || 'Request failed',
                        http_code: xhr.status
                    };
                    renderApiResponse(payload, true);
                    toastr.error(payload.message || 'Request failed');
                },
                complete: function() {
                    if (!submitTimedOut) {
                        $btn.prop('disabled', false);
                    }
                    submitStatusXhr = null;
                }
            });
        });
    </script>
@stop
