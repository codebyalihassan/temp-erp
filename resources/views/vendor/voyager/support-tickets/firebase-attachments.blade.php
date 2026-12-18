@php
    $firebaseDir = $firebaseDir ?? 'support-tickets';
    $pickerId = $pickerId ?? 'st-attachment-picker-' . uniqid();
@endphp

<div class="st-firebase-attachments-wrap"
     data-dir="{{ $firebaseDir }}"
     data-max-files="5"
     data-max-bytes="10485760">
    <input type="file"
           id="{{ $pickerId }}"
           class="st-firebase-attachment-picker form-control"
           multiple
           accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.zip">
    <progress class="st-firebase-upload-progress"
              value="0"
              max="100"
              style="display:none;width:100%;margin-top:8px;"></progress>
    <ul class="st-firebase-attachment-queue list-unstyled" style="margin-top:8px;margin-bottom:0;"></ul>
    <div class="st-firebase-attachment-hidden-fields"></div>
</div>

@once
    @push('javascript')
        <script>
            (function () {
                const monthNames = ['January', 'February', 'March', 'April', 'May', 'June',
                    'July', 'August', 'September', 'October', 'November', 'December'];

                const allowedMimes = @json(\App\Services\SupportTicketService::ALLOWED_MIMES);

                function escapeHtml(value) {
                    return String(value || '')
                        .replace(/&/g, '&amp;')
                        .replace(/"/g, '&quot;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                }

                function getWrapItems($wrap) {
                    const raw = $wrap.data('items');
                    return Array.isArray(raw) ? raw.slice() : [];
                }

                function setWrapItems($wrap, items) {
                    $wrap.data('items', items);
                    syncHiddenFields($wrap, items);
                    renderQueue($wrap, items);
                }

                function syncHiddenFields($wrap, items) {
                    const $fields = $wrap.find('.st-firebase-attachment-hidden-fields');
                    $fields.empty();
                    items.forEach(function (item, index) {
                        $fields.append(
                            '<input type="hidden" name="attachments[' + index + '][url]" value="' + escapeHtml(item.url) + '">' +
                            '<input type="hidden" name="attachments[' + index + '][name]" value="' + escapeHtml(item.name) + '">' +
                            '<input type="hidden" name="attachments[' + index + '][mime]" value="' + escapeHtml(item.mime || '') + '">' +
                            '<input type="hidden" name="attachments[' + index + '][size]" value="' + (item.size || 0) + '">'
                        );
                    });
                }

                function getFormSubmitButtons($wrap) {
                    return $wrap.closest('form').find('button[type="submit"]');
                }

                function setFormSubmitVisible($wrap, visible) {
                    const $buttons = getFormSubmitButtons($wrap);
                    if (visible) {
                        $buttons.show();
                    } else {
                        $buttons.hide();
                    }
                }

                function renderQueue($wrap, items) {
                    const $queue = $wrap.find('.st-firebase-attachment-queue');
                    if (!items.length) {
                        $queue.empty();
                        return;
                    }

                    $queue.html(items.map(function (item, index) {
                        return (
                            '<li style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 0;border-bottom:1px dashed #e5e7eb;">' +
                            '<span><i class="voyager-paperclip"></i> ' + escapeHtml(item.name) + '</span>' +
                            '<button type="button" class="btn btn-xs btn-danger st-firebase-attachment-remove" data-index="' + index + '">' +
                            '<i class="voyager-trash"></i></button>' +
                            '</li>'
                        );
                    }).join(''));
                }

                function buildFirebasePath(dirPath, file) {
                    const d = new Date();
                    const time = d.getTime();
                    const day = d.getDate();
                    const month = monthNames[d.getMonth()];
                    const year = d.getFullYear();
                    const lastDotIndex = file.name.lastIndexOf('.');
                    const fileExtension = lastDotIndex !== -1 ? file.name.substring(lastDotIndex) : '';
                    const baseFileName = lastDotIndex !== -1 ? file.name.substring(0, lastDotIndex) : file.name;
                    const cleanedBaseName = baseFileName.replace(/[^a-zA-Z0-9_-]/g, '');
                    const fileName = cleanedBaseName + fileExtension;

                    return dirPath + '/' + year + '/' + month + '_' + year + '/' + day + '_' + month + '_' + year + '/' + time + '_' + fileName;
                }

                function uploadFileToFirebase(file, dirPath, onProgress) {
                    return new Promise(function (resolve, reject) {
                        if (typeof firebase === 'undefined' || !firebase.storage) {
                            reject(new Error('Firebase is not loaded.'));
                            return;
                        }

                        const firebasePath = buildFirebasePath(dirPath, file);
                        const storageRef = firebase.storage().ref(firebasePath);
                        const uploadTask = storageRef.put(file);

                        uploadTask.on('state_changed', function (snapshot) {
                            if (typeof onProgress === 'function') {
                                const progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                                onProgress(progress);
                            }
                        }, reject, function () {
                            uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
                                resolve({
                                    url: downloadURL,
                                    name: file.name,
                                    mime: file.type || 'application/octet-stream',
                                    size: file.size || 0
                                });
                            }).catch(reject);
                        });
                    });
                }

                async function handleFilesSelected($wrap, files) {
                    const dirPath = $wrap.data('dir') || 'support-tickets';
                    const maxFiles = parseInt($wrap.data('max-files'), 10) || 5;
                    const maxBytes = parseInt($wrap.data('max-bytes'), 10) || (10 * 1024 * 1024);
                    const items = getWrapItems($wrap);
                    const fileList = Array.from(files || []);

                    if (!fileList.length) {
                        return;
                    }

                    if (items.length + fileList.length > maxFiles) {
                        toastr.error('You can upload up to ' + maxFiles + ' files.');
                        return;
                    }

                    for (let i = 0; i < fileList.length; i++) {
                        const file = fileList[i];
                        if (file.size > maxBytes) {
                            toastr.error(file.name + ' exceeds 10 MB limit.');
                            return;
                        }
                        if (file.type && allowedMimes.indexOf(file.type) === -1) {
                            toastr.error('File type not allowed: ' + file.name);
                            return;
                        }
                    }

                    const $progress = $wrap.find('.st-firebase-upload-progress');
                    const $picker = $wrap.find('.st-firebase-attachment-picker');
                    $wrap.addClass('is-uploading');
                    $progress.show().val(0);
                    $picker.prop('disabled', true);
                    setFormSubmitVisible($wrap, false);

                    try {
                        for (let i = 0; i < fileList.length; i++) {
                            const file = fileList[i];
                            const uploaded = await uploadFileToFirebase(file, dirPath, function (progress) {
                                const totalProgress = ((i * 100) + progress) / fileList.length;
                                $progress.val(totalProgress);
                            });
                            items.push(uploaded);
                            setWrapItems($wrap, items);
                        }
                        toastr.success('File(s) uploaded to Firebase.');
                    } catch (error) {
                        console.error(error);
                        toastr.error(error.message || 'Firebase upload failed.');
                    } finally {
                        $wrap.removeClass('is-uploading');
                        $progress.hide().val(0);
                        $picker.prop('disabled', false).val('');
                        setFormSubmitVisible($wrap, true);
                    }
                }

                $(document).on('change', '.st-firebase-attachment-picker', function () {
                    const $wrap = $(this).closest('.st-firebase-attachments-wrap');
                    handleFilesSelected($wrap, this.files);
                });

                $(document).on('click', '.st-firebase-attachment-remove', function () {
                    const $wrap = $(this).closest('.st-firebase-attachments-wrap');
                    const index = parseInt($(this).data('index'), 10);
                    const items = getWrapItems($wrap);
                    if (!isNaN(index)) {
                        items.splice(index, 1);
                        setWrapItems($wrap, items);
                    }
                });

                $(document).on('submit', 'form.st-firebase-attachment-form', function (e) {
                    const $form = $(this);
                    const $wrap = $form.find('.st-firebase-attachments-wrap');

                    if ($wrap.hasClass('is-uploading')) {
                        e.preventDefault();
                        toastr.warning('Please wait for uploads to finish.');
                        return false;
                    }

                    $form.find('.st-firebase-attachment-picker').prop('disabled', true).removeAttr('name');
                });
            })();
        </script>
    @endpush
@endonce
