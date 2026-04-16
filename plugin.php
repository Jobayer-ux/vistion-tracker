<?php
/**
 * Plugin Name: Visitor Tracker & Social Proof Pro
 * Plugin URI: https://example.com/
 * Description: Tracks visitors, sends email alerts for new visitors, and shows a social proof popup.
 * Version:1.0.76
 * Author: md jobayer
 * License: GPL-2.0+
 */

if (!defined('ABSPATH')) {
    exit;
}

// Require the Plugin Update Checker library
require_once plugin_dir_path( __FILE__ ) . 'plugin-update-checker/plugin-update-checker.php';

use YahnisElsts\PluginUpdateChecker\v5\PucFactory;

$options = get_option('vt_pro_settings');
$saved_username = isset($options['vt_github_username']) ? sanitize_text_field($options['vt_github_username']) : '';
$saved_repo = isset($options['vt_github_repo']) ? sanitize_text_field($options['vt_github_repo']) : '';
$saved_branch = isset($options['vt_github_branch']) && !empty($options['vt_github_branch']) ? sanitize_text_field($options['vt_github_branch']) : 'main';

if (!empty($saved_username) && !empty($saved_repo)) {
    // Extract repo name just in case user pastes full URL
    $repo_basename = basename(parse_url($saved_repo, PHP_URL_PATH));
    $github_url = 'https://github.com/' . rawurlencode($saved_username) . '/' . rawurlencode($repo_basename) . '/';

    $vtUpdateChecker = PucFactory::buildUpdateChecker(
        $github_url,
        __FILE__,
        'visitor-tracker-pro'
    );
    
    $vtUpdateChecker->setBranch($saved_branch);
}

// Add Options Menu
add_action('admin_menu', 'vt_pro_add_admin_menu');
function vt_pro_add_admin_menu()
{
    add_menu_page(
        'Visitor Tracker & Social Proof Pro Settings',
        'Visitor Tracker Pro',
        'manage_options',
        'visitor-tracker-pro',
        'vt_pro_options_page',
        'dashicons-visibility'
    );
}

// Enqueue WordPress Media functionality on the settings page
add_action('admin_enqueue_scripts', 'vt_pro_admin_scripts');
function vt_pro_admin_scripts($hook)
{
    if (strpos($hook, 'visitor-tracker-pro') !== false) {
        wp_enqueue_media();
    }
}

// Register Settings
add_action('admin_init', 'vt_pro_settings_init');
function vt_pro_settings_init()
{
    register_setting('vt_pro_pluginPage', 'vt_pro_settings');

    add_settings_section('vt_pro_pluginPage_section', __('Feature Settings', 'wordpress'), 'vt_pro_settings_section_callback', 'vt_pro_pluginPage');

    add_settings_field('vt_notification_email', __('Notification Email', 'wordpress'), 'vt_notification_email_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
    add_settings_field('vt_email_alert', __('Enable Email Alerts', 'wordpress'), 'vt_email_alert_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
    add_settings_field('vt_social_popup', __('Enable Social Proof Popup', 'wordpress'), 'vt_social_popup_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');

    add_settings_field('vt_popup_delay', __('Initial Delay (Seconds)', 'wordpress'), 'vt_popup_delay_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
    add_settings_field('vt_popup_interval', __('Interval Between Popups (Seconds)', 'wordpress'), 'vt_popup_interval_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');

    add_settings_field('vt_popup_items', __('Popup Contents (Repeater)', 'wordpress'), 'vt_popup_items_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');

    // Auto Update GitHub Fields
    add_settings_field('vt_github_username', __('GitHub Username', 'wordpress'), 'vt_github_username_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
    add_settings_field('vt_github_repo', __('GitHub Repository Name', 'wordpress'), 'vt_github_repo_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
    add_settings_field('vt_github_branch', __('GitHub Branch', 'wordpress'), 'vt_github_branch_render', 'vt_pro_pluginPage', 'vt_pro_pluginPage_section');
}

function vt_notification_email_render()
{
    $options = get_option('vt_pro_settings');
    $email = isset($options['vt_notification_email']) && !empty($options['vt_notification_email']) ? esc_attr($options['vt_notification_email']) : get_option('admin_email');
    echo "<input type='email' name='vt_pro_settings[vt_notification_email]' value='{$email}' class='regular-text'>";
    echo "<p class='description'>Email address where visitor notifications will be sent.</p>";
}

function vt_email_alert_render()
{
    $options = get_option('vt_pro_settings');
    $checked = isset($options['vt_email_alert']) && $options['vt_email_alert'] === '1' ? 'checked' : '';
    echo "<input type='checkbox' name='vt_pro_settings[vt_email_alert]' {$checked} value='1'>";
}

function vt_social_popup_render()
{
    $options = get_option('vt_pro_settings');
    $checked = isset($options['vt_social_popup']) && $options['vt_social_popup'] === '1' ? 'checked' : '';
    echo "<input type='checkbox' name='vt_pro_settings[vt_social_popup]' {$checked} value='1'>";
}

function vt_popup_delay_render()
{
    $options = get_option('vt_pro_settings');
    $val = isset($options['vt_popup_delay']) ? esc_attr($options['vt_popup_delay']) : '4';
    echo "<input type='number' name='vt_pro_settings[vt_popup_delay]' value='{$val}' class='regular-text'>";
}

function vt_popup_interval_render()
{
    $options = get_option('vt_pro_settings');
    $val = isset($options['vt_popup_interval']) ? esc_attr($options['vt_popup_interval']) : '15';
    echo "<input type='number' name='vt_pro_settings[vt_popup_interval]' value='{$val}' class='regular-text'>";
}

function vt_popup_items_render()
{
    $options = get_option('vt_pro_settings');
    $popups = isset($options['popups']) && is_array($options['popups']) ? array_values($options['popups']) : array(array('name' => 'John Doe', 'message' => 'Recently purchased the Pro Member Plan', 'time' => '5 mins ago', 'image' => ''));
    ?>
    <div id="vt-repeater-container" style="max-width: 800px;">
        <?php foreach ($popups as $index => $popup): ?>
            <div class="vt-repeater-row"
                style="background: #fdfdfd; border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 6px; position: relative;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label><strong>Name / Title</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][<?php echo $index; ?>][name]"
                            value="<?php echo esc_attr($popup['name']); ?>" class="regular-text"
                            style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Message</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][<?php echo $index; ?>][message]"
                            value="<?php echo esc_attr($popup['message']); ?>" class="regular-text"
                            style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Time Text</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][<?php echo $index; ?>][time]"
                            value="<?php echo esc_attr($popup['time']); ?>" class="regular-text"
                            style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Image/Avatar</strong></label><br>
                        <div style="display:flex; gap:10px; align-items: center; margin-top:5px;">
                            <img src="<?php echo esc_url($popup['image']); ?>" class="vt-img-preview"
                                style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1px solid #ddd; display: <?php echo empty($popup['image']) ? 'none' : 'block'; ?>;">
                            <input type="hidden" name="vt_pro_settings[popups][<?php echo $index; ?>][image]"
                                value="<?php echo esc_attr($popup['image']); ?>" class="vt-img-url regular-text"
                                style="width:80px;">
                            <button type="button" class="button vt-upload-btn">Upload / Choose Image</button>
                        </div>
                    </div>
                </div>
                <button type="button" class="button vt-remove-row"
                    style="position:absolute; top: -1px; right: -1px; background: #ffebeb; color: #d63638; border-color: #fca5a5; border-radius: 0 6px 0 6px;">Remove</button>
            </div>
        <?php endforeach; ?>
    </div>
    <button type="button" id="vt-add-row" class="button button-primary">Add New Popup</button>
    <p class="description" style="margin-top:10px;">The popups will show up one after another sequentially.</p>

    <script>
        jQuery(document).ready(function ($) {
            let rowCount = <?php echo count($popups); ?>;

            $('#vt-add-row').click(function (e) {
                e.preventDefault();
                let template = `
            <div class="vt-repeater-row" style="background: #fdfdfd; border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 6px; position: relative;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div>
                        <label><strong>Name / Title</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][${rowCount}][name]" value="New User" class="regular-text" style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Message</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][${rowCount}][message]" value="Joined the membership" class="regular-text" style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Time Text</strong></label><br>
                        <input type="text" name="vt_pro_settings[popups][${rowCount}][time]" value="Just now" class="regular-text" style="width:100%; margin-top:5px;">
                    </div>
                    <div>
                        <label><strong>Image/Avatar</strong></label><br>
                        <div style="display:flex; gap:10px; align-items: center; margin-top:5px;">
                            <img src="" class="vt-img-preview" style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1px solid #ddd; display: none;">
                            <input type="hidden" name="vt_pro_settings[popups][${rowCount}][image]" value="" class="vt-img-url regular-text" style="width:80px;">
                            <button type="button" class="button vt-upload-btn">Upload / Choose Image</button>
                        </div>
                    </div>
                </div>
                <button type="button" class="button vt-remove-row" style="position:absolute; top: -1px; right: -1px; background: #ffebeb; color: #d63638; border-color: #fca5a5; border-radius: 0 6px 0 6px;">Remove</button>
            </div>`;
                $('#vt-repeater-container').append(template);
                rowCount++;
            });

            $(document).on('click', '.vt-remove-row', function (e) {
                e.preventDefault();
                if ($('.vt-repeater-row').length > 1) {
                    $(this).closest('.vt-repeater-row').remove();
                } else {
                    alert('You must have at least one popup.');
                }
            });

            let mediaUploader;
            $(document).on('click', '.vt-upload-btn', function (e) {
                e.preventDefault();
                let button = $(this);
                let row = button.closest('div');

                // Set up a specific uploader instance
                let customUploader = wp.media({
                    title: 'Choose Popup Avatar',
                    button: { text: 'Select Avatar' },
                    multiple: false
                });

                customUploader.on('select', function () {
                    let attachment = customUploader.state().get('selection').first().toJSON();
                    row.find('.vt-img-url').val(attachment.url);
                    row.find('.vt-img-preview').attr('src', attachment.url).show();
                });
                customUploader.open();
            });
        });
    </script>
    <?php
}

function vt_github_username_render()
{
    $options = get_option('vt_pro_settings');
    $val = isset($options['vt_github_username']) ? esc_attr($options['vt_github_username']) : '';
    echo "<input type='text' name='vt_pro_settings[vt_github_username]' value='{$val}' class='regular-text' placeholder='e.g., jobayer-ux'>";
    echo "<p class='description'>Your GitHub username or organization name.</p>";
}

function vt_github_repo_render()
{
    $options = get_option('vt_pro_settings');
    $val = isset($options['vt_github_repo']) ? esc_attr($options['vt_github_repo']) : '';
    echo "<input type='text' name='vt_pro_settings[vt_github_repo]' value='{$val}' class='regular-text' placeholder='e.g., vistion-tracker'>";
    echo "<p class='description'>The exact name of the repository or full URL.</p>";
}

function vt_github_branch_render()
{
    $options = get_option('vt_pro_settings');
    $val = isset($options['vt_github_branch']) ? esc_attr($options['vt_github_branch']) : 'main';
    echo "<input type='text' name='vt_pro_settings[vt_github_branch]' value='{$val}' class='regular-text' placeholder='e.g., main'>";
    echo "<p class='description'>Which branch contains the stable release? Usually 'main' or 'master'.</p>";
}

function vt_pro_settings_section_callback()
{
    echo __('Configure the email notifications and social proof popup options below.', 'wordpress');
}

function vt_pro_options_page()
{
    $total_visitors = (int) get_option('vt_total_visitors', 0);
    ?>
    <div class="wrap">
        <h2 style="margin-bottom: 20px;">Visitor Tracker & Social Proof Pro</h2>

        <!-- Metric Card -->
        <div
            style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 25px; margin-bottom: 30px; max-width: 350px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); display: flex; align-items: center; gap: 20px;">
            <div
                style="background: #e0e7ff; color: #4f46e5; width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                <span class="dashicons dashicons-chart-area"
                    style="font-size: 34px; width: 34px; height: 34px; line-height: 34px;"></span>
            </div>
            <div>
                <h4
                    style="margin: 0 0 4px 0; color: #64748b; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">
                    Unique Visitors</h4>
                <p style="margin: 0; font-size: 36px; font-weight: 800; color: #0f172a; line-height: 1;">
                    <?php echo number_format($total_visitors); ?>
                </p>
            </div>
        </div>

        <form action='options.php' method='post'>
            <?php
            settings_fields('vt_pro_pluginPage');
            do_settings_sections('vt_pro_pluginPage');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Enqueue Scripts and Styles
add_action('wp_enqueue_scripts', 'vt_pro_enqueue_scripts');
function vt_pro_enqueue_scripts()
{
    $options = get_option('vt_pro_settings');
    $enable_email_alert = isset($options['vt_email_alert']) ? $options['vt_email_alert'] : '0';
    $enable_social_popup = isset($options['vt_social_popup']) ? $options['vt_social_popup'] : '0';

    if ($enable_email_alert === '1' || $enable_social_popup === '1') {
        wp_enqueue_style('vt-pro-style', plugin_dir_url(__FILE__) . 'style.css', array(), '1.3.0');
        wp_enqueue_script('vt-pro-script', plugin_dir_url(__FILE__) . 'script.js', array('jquery'), '1.3.0', true);

        wp_localize_script('vt-pro-script', 'vt_pro_data', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'enable_email_alert' => $enable_email_alert,
            'enable_social_popup' => $enable_social_popup,
            'popups' => isset($options['popups']) && is_array($options['popups']) ? array_values($options['popups']) : array(),
            'popup_delay' => isset($options['vt_popup_delay']) ? $options['vt_popup_delay'] : '4',
            'popup_interval' => isset($options['vt_popup_interval']) ? $options['vt_popup_interval'] : '15',
            'nonce' => wp_create_nonce('vt_pro_nonce')
        ));
    }
}

// AJAX Handler for Email Alert
add_action('wp_ajax_vt_pro_send_alert', 'vt_pro_send_alert');
add_action('wp_ajax_nopriv_vt_pro_send_alert', 'vt_pro_send_alert');

function vt_pro_send_alert()
{
    check_ajax_referer('vt_pro_nonce', 'nonce');

    // Update Visitor Count
    $total_visitors = (int) get_option('vt_total_visitors', 0);
    $total_visitors++;
    update_option('vt_total_visitors', $total_visitors);

    $options = get_option('vt_pro_settings');

    // Only send mail and lookup IP if Email Alerts are enabled
    if (isset($options['vt_email_alert']) && $options['vt_email_alert'] === '1') {
        $ip = isset($_SERVER['HTTP_CLIENT_IP']) ? $_SERVER['HTTP_CLIENT_IP'] : (isset($_SERVER['HTTP_X_FORWARDED_FOR']) ? $_SERVER['HTTP_X_FORWARDED_FOR'] : $_SERVER['REMOTE_ADDR']);
        if ($ip == '127.0.0.1' || $ip == '::1') {
            $ip = '';
        }

        $country = 'Unknown';
        $api_url = 'http://ip-api.com/json/' . $ip;
        $response = wp_remote_get($api_url);

        if (!is_wp_error($response)) {
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body);
            if (isset($data->country)) {
                $country = sanitize_text_field($data->country);
            }
        }

        $admin_email = isset($options['vt_notification_email']) && !empty($options['vt_notification_email'])
            ? sanitize_email($options['vt_notification_email'])
            : get_option('admin_email');

        $subject = 'New Visitor Alert - ' . get_bloginfo('name');
        $message = "A new visitor has logged on your site!\n\nIP Address: {$ip}\nCountry: {$country}\n\nCheers,\nVisitor Tracker Pro";

        wp_mail($admin_email, $subject, $message);
    }

    wp_send_json_success();
}
