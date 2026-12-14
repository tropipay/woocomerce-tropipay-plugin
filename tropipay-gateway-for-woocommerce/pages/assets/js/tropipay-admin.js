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
                    var warnings = (data && Array.isArray(data.warnings)) ? data.warnings : [];
                    $status.text(message + ' ' + tropipay_admin_params.txt_reloading).css('color', 'green');
                    if (warnings.length) {
                        $('#tropipay_sync_warning').text(warnings.join(' ')).css('color', '#a00');
                    }
                    // Leave time to read the warnings; the page shows them again after reloading
                    setTimeout(function(){
                        window.location.reload();
                    }, warnings.length ? 5000 : 1500);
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
