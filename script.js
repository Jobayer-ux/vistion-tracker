jQuery(document).ready(function($) {

    // Feature 1: Visitor Tracking & Email Alert
    const sessionCookieName = 'vt_pro_email_alert_tracked'; // Continuing use of this cookie to prevent double counting
    const sessionCookie = document.cookie.split('; ').find(row => row.startsWith(sessionCookieName + '='));
    
    if (!sessionCookie) {
        document.cookie = `${sessionCookieName}=true; path=/; max-age=43200`; 
        $.ajax({
            url: vt_pro_data.ajax_url,
            type: 'POST',
            data: {
                action: 'vt_pro_send_alert',
                nonce: vt_pro_data.nonce
            }
        });
    }

    // Feature 2: Social Proof Popup
    if (vt_pro_data.enable_social_popup === '1' && vt_pro_data.popups && vt_pro_data.popups.length > 0) {
        
        let popups = vt_pro_data.popups;
        let currentIndex = 0; // Starts at 0, goes up sequentially

        // Create initial popup HTML layout
        const popupHTML = `
            <div id="vt-pro-popup" class="vt-pro-popup">
                <div id="vt-pro-icon-container" style="display: contents;">
                    <div class="vt-pro-icon">✓</div>
                </div>
                <div class="vt-pro-content">
                    <div class="vt-pro-header">
                        <div class="vt-pro-name" id="vt-pro-name"></div>
                        <div class="vt-pro-time" id="vt-pro-time"></div>
                    </div>
                    <div class="vt-pro-message" id="vt-pro-message"></div>
                </div>
            </div>
        `;
        $('body').append(popupHTML);

        let popupTimer;
        let hideTimer;

        function triggerPopup() {
            // Get current popup data sequentially
            const currentPopup = popups[currentIndex];

            // Update content elements
            $('#vt-pro-name').text(currentPopup.name);
            $('#vt-pro-message').text(currentPopup.message);
            $('#vt-pro-time').text(currentPopup.time);

            // Update Icon or specific Image
            if (currentPopup.image && currentPopup.image !== '') {
                $('#vt-pro-icon-container').html(`<img src="${currentPopup.image}" class="vt-pro-icon-img" alt="Avatar">`);
            } else {
                $('#vt-pro-icon-container').html(`<div class="vt-pro-icon">✓</div>`);
            }

            // Show Popup
            $('#vt-pro-popup').addClass('show');

            // Prepare index for next time (wrap around to 0 if at the end)
            currentIndex = (currentIndex + 1) % popups.length;

            // Hide after 5 seconds
            clearTimeout(hideTimer);
            hideTimer = setTimeout(function() {
                $('#vt-pro-popup').removeClass('show');
            }, 5000);

            // Next appearance based on settings with slight randomness (+0 to 3s)
            const intervalTime = parseInt(vt_pro_data.popup_interval) * 1000;
            const nextAppearanceDelay = intervalTime + Math.floor(Math.random() * 3000);
            
            clearTimeout(popupTimer);
            popupTimer = setTimeout(triggerPopup, nextAppearanceDelay);
        }

        // Delay first popup slightly based on settings
        const initialDelay = parseInt(vt_pro_data.popup_delay) * 1000;
        popupTimer = setTimeout(triggerPopup, initialDelay);
    }
});
