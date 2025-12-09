jQuery(document).ready(function ($) {

    // Track button clicks
    $('.fbcn-call-button').on('click', function () {
        if (typeof fbcnSettings !== 'undefined' && fbcnSettings.ajax_url) {
            $.post(fbcnSettings.ajax_url, {
                action: 'fbcn_track_click',
                nonce: fbcnSettings.nonce
            });
        }
    });

});