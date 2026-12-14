jQuery(document).ready(function($){
    var credentialFields = '#woocommerce_tropipay_clientid, #woocommerce_tropipay_clientsecret, #woocommerce_tropipay_tropipayentorno';

    // The sync uses the saved settings, so remember them to detect unsaved changes
    var savedValues = {};
    $(credentialFields).each(function(){
        savedValues[this.id] = $(this).val();
    });

    function hasUnsavedCredentials() {
        var changed = false;
        $(credentialFields).each(function(){
            if ($(this).val() !== savedValues[this.id]) {
                changed = true;
            }
        });
        return changed;
    }

    function validateSyncButton() {
        var clientid = $('#woocommerce_tropipay_clientid').val();
        var clientsecret = $('#woocommerce_tropipay_clientsecret').val();
        var $btn = $('#tropipay_sync_btn');
        var $warning = $('#tropipay_sync_warning');

        if (!clientid || !clientsecret) {
            $btn.prop('disabled', true).addClass('disabled').css('cursor', 'not-allowed');
            $warning.text(tropipay_admin_params.txt_warning).css('color', '#a00');
        } else if (hasUnsavedCredentials()) {
            $btn.prop('disabled', true).addClass('disabled').css('cursor', 'not-allowed');
            $warning.text(tropipay_admin_params.txt_unsaved).css('color', '#a00');
        } else {
            $btn.prop('disabled', false).removeClass('disabled').css('cursor', 'pointer');
            $warning.text('');
        }
    }

    function toggleFeeFields() {
        var addFees = $('#woocommerce_tropipay_tropipayaddFees').val();
        var $feeFields = $('#woocommerce_tropipay_tropipayfeecardpercent, #woocommerce_tropipay_tropipayfeecardfixed, #woocommerce_tropipay_tropipayfeebalancepercent, #woocommerce_tropipay_tropipayfeebalancefixed, #woocommerce_tropipay_tropipayshowfees');
        
        $feeFields.each(function(){
            var $row = $(this).closest('tr');
            if (addFees === 'si') {
                $row.show();
            } else {
                $row.hide();
            }
        });
    }

    // Show or hide a settings field with its whole row (the 'hidden' class from PHP only hides the select)
    function setRowVisible($field, visible) {
        if (!$field.length) {
            return;
        }
        $field.removeClass('hidden');
        $field.closest('tr').toggle(visible);
    }

    // Rebuild the destination account selector from the sync response, keeping the chosen account if still active
    function updateAccountSelector(accounts) {
        var $select = $('#woocommerce_tropipay_accountId');
        if (!$select.length || !accounts || !Array.isArray(accounts.options)) {
            return;
        }
        var current = $select.val();
        $select.empty();
        $.each(accounts.options, function(i, option){
            $select.append($('<option>').val(option[0]).text(option[1]));
        });
        var stillActive = $select.find('option').filter(function(){ return this.value === current; }).length > 0;
        $select.val(stillActive ? current : '');
        setRowVisible($select, !!accounts.visible);
    }

    // Rows that do not apply (single account, not a marketplace) are hidden entirely
    var $accountSelect = $('#woocommerce_tropipay_accountId');
    setRowVisible($accountSelect, !$accountSelect.hasClass('hidden'));
    var $paymentcardType = $('#woocommerce_tropipay_tropipaypaymentcardtype');
    setRowVisible($paymentcardType, !$paymentcardType.hasClass('hidden'));

    // Validate on load & input
    validateSyncButton();
    $(credentialFields).on('input change', validateSyncButton);

    // Toggle fees on load & change
    toggleFeeFields();
    $('#woocommerce_tropipay_tropipayaddFees').on('change', toggleFeeFields);

    // Handle AJAX sync
    $('#tropipay_sync_btn').on('click', function(e){
        e.preventDefault();
        var $btn = $(this);
        var $status = $('#tropipay_sync_status');
        
        $btn.prop('disabled', true).text(tropipay_admin_params.txt_syncing);
        $status.text('').css('color', 'inherit');
        
        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: 'tropipay_sync_accounts',
                nonce: tropipay_admin_params.sync_nonce
            },
            success: function(response) {
                var data = response.data;
                if (response.success) {
                    var message = (data && data.message) ? data.message : tropipay_admin_params.txt_synced;
                    $status.text(message).css('color', 'green');
                    // Update the section in place: reloading would drop unsaved edits in other fields
                    if (data && typeof data.status_html === 'string') {
                        $('#tropipay_connection_status_box').html(data.status_html);
                    }
                    if (data && data.accounts) {
                        updateAccountSelector(data.accounts);
                    }
                    if (data && typeof data.marketplace === 'boolean') {
                        setRowVisible($paymentcardType, data.marketplace);
                    }
                    $btn.prop('disabled', false).text(tropipay_admin_params.txt_sync_btn);
                } else {
                    var errorMessage = (typeof data === 'string' && data) ? data : ((data && data.message) ? data.message : tropipay_admin_params.txt_err_sync);
                    $status.text(errorMessage).css('color', 'red');
                    // Environment, masked Client ID, HTTP status, error code and time, for support
                    if (data && data.details) {
                        $status.append($('<br>'), $('<small>').css({ color: '#646970', 'font-weight': 'normal' }).text(data.details));
                    }
                    $btn.prop('disabled', false).text(tropipay_admin_params.txt_sync_btn);
                }
            },
            error: function() {
                $status.text(tropipay_admin_params.txt_err_net).css('color', 'red');
                $btn.prop('disabled', false).text(tropipay_admin_params.txt_sync_btn);
            }
        });
    });
});
