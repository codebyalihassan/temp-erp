@extends('voyager::master')

@section('page_title', "Assign Color to User")
@section('page_header')
    <h1 class="page-title">
        <i class="voyager-person"></i>
        Assign Color to User
    </h1>
@stop

@section('content')
    <style>
        .assign-color-card {
            height: 200px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .color-circle-wrap {
            position: relative;
            width: 100px;
            height: 100px;
            flex-shrink: 0;
        }
        .color-circle-static {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 3px solid rgba(0,0,0,0.1);
            cursor: pointer;
        }
        .color-circle-initials {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            font-size: 18px;
            font-weight: bold;
            color: white;
            text-align: center;
            letter-spacing: 2px;
        }
        .assign-color-card .user-select-wrap {
            width: 100%;
            max-width: 180px;
            margin-top: 12px;
        }
        .assign-color-card .form-control {
            font-size: 13px;
            height: 34px;
        }
        .users-no-color-card .user-chip {
            display: inline-block;
            background: #f0f0f0;
            border: 1px solid #ddd;
            border-radius: 6px;
            padding: 6px 12px;
            margin: 4px;
            font-size: 13px;
        }
    </style>
    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-12" id="assign-color-no-color-wrap">
                @include('vendor.voyager.users.partials.assign-color-no-color')
            </div>
        </div>
        <div class="row" id="assign-color-colors-wrap">
            @include('vendor.voyager.users.partials.assign-color-colors')
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(document).on('click', '.color-circle-static', function () {
            var color = $(this).data('color');
            if (!color) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(color).then(function () {
                    toastr.success('Copied: ' + color);
                }).catch(function () {
                    copyColorFallback(color);
                });
            } else {
                copyColorFallback(color);
            }
        });
        function copyColorFallback(color) {
            var $input = $('<input>').val(color).css({ position: 'fixed', left: '-9999px' }).appendTo('body');
            $input[0].select();
            try {
                document.execCommand('copy');
                toastr.success('Copied: ' + color);
            } catch (e) {
                toastr.error('Could not copy');
            }
            $input.remove();
        }

        function initAssignColorSelects() {
            $('.assign-color-user-select').each(function () {
                var $s = $(this), v = $s.val();
                if (v) {
                    $s.data('previous-user-id', v)
                        .data('user-name', $s.find('option:selected').text())
                        .data('user-initials', $s.find('option:selected').data('initials') || '');
                }
            });
        }

        function refreshAssignColorData() {
            $.get('/admin/user-assign-color-fragments')
                .done(function (data) {
                    $('#assign-color-no-color-wrap').html(data.no_color_html);
                    $('#assign-color-colors-wrap').html(data.colors_html);
                    initAssignColorSelects();
                })
                .fail(function () {
                    toastr.error('Could not refresh data');
                });
        }

        $(document).ready(function () {
            initAssignColorSelects();
        });

        $(document).on('change', '.assign-color-user-select', function () {
            var $select = $(this);
            var userId = $select.val();
            var color = $select.data('color');
            var $card = $select.closest('.assign-color-card');
            var initials = $select.find('option:selected').data('initials') || '';
            $card.find('.color-circle-initials').text(initials);

            if (userId) {
                $select.data('previous-user-id', userId)
                    .data('user-name', $select.find('option:selected').text())
                    .data('user-initials', initials);
                $.ajax({
                    url: '/admin/users/' + userId + '/update-color',
                    method: 'POST',
                    data: {
                        color: color,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.status === 'success') {
                            toastr.success(response.message);
                            refreshAssignColorData();
                        } else {
                            toastr.error(response.message || 'Failed to update color');
                        }
                    },
                    error: function () {
                        toastr.error('Failed to update color');
                    }
                });
                return;
            }

            var previousUserId = $select.data('previous-user-id');
            if (!previousUserId) return;
            var userName = $select.data('user-name') || '';
            var userInitials = $select.data('user-initials') || '';
            $.ajax({
                url: '/admin/users/' + previousUserId + '/update-color',
                method: 'POST',
                data: {
                    color: '',
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function (response) {
                    if (response.status === 'success') {
                        toastr.success(response.message);
                        refreshAssignColorData();
                    } else {
                        toastr.error(response.message || 'Failed to remove color');
                    }
                },
                error: function () {
                    toastr.error('Failed to remove color');
                }
            });
        });
    </script>
@stop
