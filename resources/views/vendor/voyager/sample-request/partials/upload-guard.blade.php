<script>
    (function ($) {
        function initSampleRequestUploadGuard(options) {
            var $form = $(options.form);
            var $submit = $(options.submit);
            var $fileInput = $(options.fileInput);
            var $progressWrap = $(options.progressWrap);
            var $progressBar = $(options.progressBar);
            var $status = $(options.status);
            var $pasteInput = options.pasteInput ? $(options.pasteInput) : $form.find('.file-text-input');
            var originalHtml = $submit.html();
            var uploading = false;
            var watchTimer = null;
            var idleTicks = 0;
            var lastProgress = 0;

            function setUploading(state, message) {
                uploading = !!state;
                window.sampleRequestUploading = uploading;

                if (uploading) {
                    idleTicks = 0;
                    lastProgress = 0;
                    $progressWrap.addClass('is-active');
                    $status.addClass('is-active');
                    $status.find('.sr-upload-status-text').text(message || 'Uploading attachment(s)...');
                    $submit.prop('disabled', true)
                        .attr('aria-busy', 'true')
                        .html('<i class="voyager-refresh"></i> Uploading...');
                } else {
                    if (watchTimer) {
                        clearInterval(watchTimer);
                        watchTimer = null;
                    }
                    $progressWrap.removeClass('is-active');
                    $status.removeClass('is-active');
                    $status.find('.sr-upload-status-text').text('');
                    $status.find('.sr-upload-status-pct').text('0%');
                    $progressBar.val(0);
                    $submit.prop('disabled', false)
                        .removeAttr('aria-busy')
                        .html(originalHtml);
                }
            }

            function updateProgressUi() {
                var value = parseFloat($progressBar.val()) || 0;
                if (value < 0) value = 0;
                if (value > 100) value = 100;
                $status.find('.sr-upload-status-pct').text(Math.round(value) + '%');
                return value;
            }

            function finishUpload() {
                setUploading(false);
            }

            function startWatch() {
                if (watchTimer) clearInterval(watchTimer);
                watchTimer = setInterval(function () {
                    if (!uploading) return;

                    var value = updateProgressUi();
                    $submit.prop('disabled', true);

                    if (value >= 100) {
                        idleTicks++;
                        if (idleTicks >= 2) {
                            finishUpload();
                        }
                        return;
                    }

                    if (value > lastProgress) {
                        lastProgress = value;
                        idleTicks = 0;
                        return;
                    }

                    // Progress stalled after some movement: wait a bit, then check if master unlocked submit.
                    if (lastProgress > 0) {
                        idleTicks++;
                        if (idleTicks >= 8 && !$submit.attr('aria-busy')) {
                            finishUpload();
                            return;
                        }
                        // Master re-enables submit on completion/error; if progress stalled and
                        // button was re-enabled underneath our force-disable, aria-busy still set by us.
                        // Fallback: after ~3s of no progress change with lastProgress > 0, finish.
                        if (idleTicks >= 15) {
                            finishUpload();
                        }
                    }
                }, 200);
            }

            function beginUpload(message) {
                setUploading(true, message);
                $progressBar.val(0);
                updateProgressUi();
                startWatch();
            }

            $fileInput.on('change', function () {
                if (!this.files || !this.files.length) return;
                beginUpload('Uploading ' + this.files.length + ' file(s)...');
            });

            $pasteInput.on('paste', function () {
                setTimeout(function () {
                    if ($fileInput[0] && $fileInput[0].files && $fileInput[0].files.length) {
                        beginUpload('Uploading pasted image...');
                    }
                }, 30);
            });

            $form.on('submit', function (e) {
                if (uploading || window.sampleRequestUploading || $submit.attr('aria-busy') === 'true') {
                    e.preventDefault();
                    if (window.toastr) {
                        toastr.warning('Please wait until attachment upload finishes.');
                    } else {
                        alert('Please wait until attachment upload finishes.');
                    }
                    return false;
                }
            });

            setUploading(false);
        }

        window.initSampleRequestUploadGuard = initSampleRequestUploadGuard;
    })(jQuery);
</script>
