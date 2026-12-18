<script>
    // Copy PDF Password
    $(document).on('click', '.copy-pdf-password', function(e) {
        e.preventDefault();
        const pdfId = $(this).data('pdf-id');
        const pdfSerial = $(this).data('pdf-serial');
        
        $.ajax({
            url: `/admin/pdfs/${pdfId}/get-password`,
            type: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                if (response.success) {
                    // Copy password to clipboard
                    const password = response.password || '';
                    if (password) {
                        // Create temporary input element
                        const tempInput = $('<input>');
                        $('body').append(tempInput);
                        tempInput.val(password).select();
                        document.execCommand('copy');
                        tempInput.remove();
                        
                        toastr.success('Password copied to clipboard!');
                    } else {
                        toastr.warning('No password set for this PDF');
                    }
                } else {
                    toastr.error(response.message || 'Failed to get password');
                }
            },
            error: function(xhr) {
                const errorMsg = xhr.responseJSON && xhr.responseJSON.message 
                    ? xhr.responseJSON.message 
                    : 'Failed to get password';
                toastr.error(errorMsg);
            }
        });
    });

    // Handle Change Password Modal
    $('#changePdfPasswordModal').on('show.bs.modal', function (event) {
        const button = $(event.relatedTarget);
        const pdfId = button.data('pdf-id');
        const pdfSerial = button.data('pdf-serial');
        
        $('#change_password_pdf_id').val(pdfId);
        $('#change_password_pdf_serial').val(pdfSerial);
        
        // Reset form and errors
        $('#changePdfPasswordForm')[0].reset();
        $('.text-danger').hide();
        $('#changePdfPasswordModalLabel').text(`Change Password - ${pdfSerial}`);
        
        // Check if PDF has password to determine if old password is required
        $.ajax({
            url: `/admin/pdfs/${pdfId}/get-password`,
            type: 'GET',
            success: function(response) {
                if (response.success) {
                    const hasPassword = response.password && response.password.length > 0;
                    $('#change_password_has_password').val(hasPassword ? '1' : '0');
                    
                    if (hasPassword) {
                        $('#old_password').prop('required', true);
                        $('#old_password_required').show();
                        $('#old_password_help').hide();
                    } else {
                        $('#old_password').prop('required', false);
                        $('#old_password_required').hide();
                        $('#old_password_help').show();
                    }
                }
            }
        });
    });

    // Handle Change Password Form Submission
    $('#changePdfPasswordForm').on('submit', function(e) {
        e.preventDefault();
        
        // Hide previous errors
        $('.text-danger').hide();
        
        const formData = {
            pdf_id: $('#change_password_pdf_id').val(),
            old_password: $('#old_password').val(),
            new_password: $('#new_password').val(),
            confirm_password: $('#confirm_password').val(),
            _token: $('input[name="_token"]').val()
        };
        
        // Validate passwords match
        if (formData.new_password !== formData.confirm_password) {
            $('#confirm_password_error').text('New password and confirm password do not match').show();
            return;
        }
        
        const pdfId = formData.pdf_id;
        
        $.ajax({
            url: `/admin/pdfs/${pdfId}/change-password`,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    toastr.success(response.message || 'Password changed successfully!');
                    $('#changePdfPasswordModal').modal('hide');
                    $('#changePdfPasswordForm')[0].reset();
                } else {
                    if (response.errors) {
                        // Display field-specific errors
                        if (response.errors.old_password) {
                            $('#old_password_error').text(response.errors.old_password[0]).show();
                        }
                        if (response.errors.new_password) {
                            $('#new_password_error').text(response.errors.new_password[0]).show();
                        }
                        if (response.errors.confirm_password) {
                            $('#confirm_password_error').text(response.errors.confirm_password[0]).show();
                        }
                    } else {
                        toastr.error(response.message || 'Failed to change password');
                    }
                }
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    const errors = xhr.responseJSON.errors;
                    if (errors) {
                        if (errors.old_password) {
                            $('#old_password_error').text(errors.old_password[0]).show();
                        }
                        if (errors.new_password) {
                            $('#new_password_error').text(errors.new_password[0]).show();
                        }
                        if (errors.confirm_password) {
                            $('#confirm_password_error').text(errors.confirm_password[0]).show();
                        }
                    }
                } else {
                    const errorMsg = xhr.responseJSON && xhr.responseJSON.message 
                        ? xhr.responseJSON.message 
                        : 'Failed to change password';
                    toastr.error(errorMsg);
                }
            }
        });
    });
</script>
