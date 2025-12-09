jQuery(document).ready(function ($) {

    // Initialize Color Pickers
    $('.fbcn-color-picker').wpColorPicker({
        change: function (event, ui) {
            // Trigger change event for live preview
            $(event.target).val(ui.color.toString()).trigger('change');
        }
    });

    // Elements
    const $enable = $('#enable');
    const $buttonText = $('#button_text');
    const $buttonColor = $('#button_color');
    const $textColor = $('#text_color');
    const $horizontalPos = $('input[name="fbcn_basic_settings[horizontal_position]"]');
    const $verticalPos = $('#vertical_position');
    const $verticalDisplay = $('#vertical_position_display');

    const $previewButton = $('#fbcn-preview-button');
    const $previewText = $previewButton.find('.fbcn-button-text');
    const $previewIcon = $previewButton.find('.fbcn-button-icon');

    // Welcome Modal Logic
    const $welcomeModal = $('#fbcn-welcome-modal');
    const $welcomeForm = $('#fbcn-welcome-form');
    const $skipLink = $('#fbcn-skip-welcome');

    if ($welcomeModal.length) {
        // Prevent scrolling while modal is open
        $('body').css('overflow', 'hidden');

        $welcomeForm.on('submit', function (e) {
            e.preventDefault();

            const $btn = $(this).find('button');
            const originalText = $btn.text();

            $btn.prop('disabled', true).text('Saving...');

            const data = {
                action: 'fbcn_save_user_details',
                nonce: fbcnAdmin.nonce,
                name: $('#user_name').val(),
                email: $('#user_email').val()
            };

            $.post(fbcnAdmin.ajax_url, data, function (response) {
                closeModal();
            });
        });

        $skipLink.on('click', function (e) {
            e.preventDefault();
            closeModal();
        });

        function closeModal() {
            $welcomeModal.fadeOut(300, function () {
                $(this).remove();
                $('body').css('overflow', '');
            });
        }
    }

    // Update Preview Function
    function updatePreview() {
        // Visibility
        if ($enable.is(':checked')) {
            $previewButton.removeClass('hidden');
        } else {
            $previewButton.addClass('hidden');
        }

        // Text
        $previewText.text($buttonText.val() || 'Call Now');

        // Colors
        const btnColor = $buttonColor.val();
        const txtColor = $textColor.val();

        $previewButton.css({
            'background-color': btnColor,
            'color': txtColor
        });

        // Horizontal Position
        const hPos = $('input[name="fbcn_basic_settings[horizontal_position]"]:checked').val();

        // Reset left/right
        $previewButton.css({
            'left': 'auto',
            'right': 'auto'
        });

        if (hPos === 'left') {
            $previewButton.css('left', '20px');
        } else {
            $previewButton.css('right', '20px');
        }

        // Update Radio Card Styles
        $('.fbcn-radio-card').removeClass('selected');
        $('input[name="fbcn_basic_settings[horizontal_position]"]:checked').closest('.fbcn-radio-card').addClass('selected');

        // Vertical Position
        const vPos = parseInt($verticalPos.val());
        $verticalDisplay.text(vPos);

        // Calculate percentage (same logic as PHP)
        // Position 1 = 5%, Position 10 = 90%
        const vPercent = 5 + ((vPos - 1) / 9 * 85);
        $previewButton.css('top', vPercent + '%');
    }

    // Event Listeners
    $enable.on('change', updatePreview);
    $buttonText.on('input', updatePreview);
    $buttonColor.on('change', updatePreview); // wpColorPicker triggers change
    $textColor.on('change', updatePreview);   // wpColorPicker triggers change
    $horizontalPos.on('change', updatePreview);
    $verticalPos.on('input', updatePreview);

    // Initial Update
    updatePreview();

});