<!-- Change PDF Password Modal -->
<div class="modal fade" id="changePdfPasswordModal" tabindex="-1" role="dialog"
    aria-labelledby="changePdfPasswordModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="changePdfPasswordModalLabel">Change PDF Password</h4>
            </div>
            <form id="changePdfPasswordForm">
                <div class="modal-body">
                    <input type="hidden" id="change_password_pdf_id" name="pdf_id">
                    <input type="hidden" id="change_password_pdf_serial" name="pdf_serial">
                    <input type="hidden" id="change_password_has_password" name="has_password">
                    @csrf

                    <div class="form-group" id="old_password_group">
                        <label for="old_password">Old Password <span class="text-danger"
                                id="old_password_required">*</span></label>
                        <input type="password" class="form-control" id="old_password" name="old_password"
                            placeholder="Enter current password">
                        <small class="text-muted" id="old_password_help" style="display: none;">Leave empty if
                            no password is currently set</small>
                        <small class="text-danger" id="old_password_error" style="display: none;"></small>
                    </div>

                    <div class="form-group">
                        <label for="new_password">New Password <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="new_password" name="new_password"
                            required placeholder="Enter new password" minlength="1">
                        <small class="text-danger" id="new_password_error" style="display: none;"></small>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password <span
                                class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="confirm_password"
                            name="confirm_password" required placeholder="Confirm new password">
                        <small class="text-danger" id="confirm_password_error" style="display: none;"></small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
