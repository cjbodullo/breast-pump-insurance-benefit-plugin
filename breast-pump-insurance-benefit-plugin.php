<?php
/**
 * Plugin Name: Breast Pump Insurance Benefit
 * Description: BenefitChecker front end for the BabyBrands breast pump insurance guide. Shortcode: [bbib_insurance_guide]. Requires Breast Pump Insurance Guide.
 * Version: 1.0.0
 * Author: Samplits
 * Text Domain: breast-pump-insurance-benefit-plugin
 * Requires Plugins: breast-pump-insurance-plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

define('BBIB_VERSION', '1.0.0');
define('BBIB_PLUGIN_FILE', __FILE__);
define('BBIB_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BBIB_PLUGIN_PATH', plugin_dir_path(__FILE__));

function bbib_register_assets()
{
    wp_register_style(
        'bbib-fonts',
        'https://fonts.googleapis.com/css2?family=Nunito:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap',
        [],
        null
    );
    wp_register_style(
        'bbib-guide',
        BBIB_PLUGIN_URL . 'assets/css/guide.css',
        ['bbib-fonts'],
        bbib_asset_version('assets/css/guide.css')
    );
    wp_register_script(
        'bbib-guide',
        BBIB_PLUGIN_URL . 'assets/js/guide.js',
        [],
        bbib_asset_version('assets/js/guide.js'),
        true
    );
}

/**
 * Version string that changes whenever the file changes, so browsers never use a stale copy.
 */
function bbib_asset_version($relative)
{
    $path = plugin_dir_path(BBIB_PLUGIN_FILE) . $relative;
    $mtime = file_exists($path) ? filemtime($path) : false;
    return $mtime ? BBIB_VERSION . '.' . $mtime : BBIB_VERSION;
}

add_action('wp_enqueue_scripts', 'bbib_register_assets');

/**
 * @param array<string, string> $atts
 */
function bbib_render_shortcode($atts)
{
    $atts = shortcode_atts(
        [
            'return_url' => home_url('/'),
            // "on" shows the $ amount / percentage step; "off" (default) skips it.
            'amount_step' => 'off',
        ],
        $atts,
        'bbib_insurance_guide'
    );

    if (!function_exists('bbgc_public_directory')) {
        return '<div class="bbib-shell"><p>' . esc_html__('This guide is unavailable right now.', 'breast-pump-insurance-benefit-plugin') . '</p></div>';
    }

    $returnUrl = esc_url_raw($atts['return_url']);
    $savedReturn = esc_url_raw((string) get_option('bbgc_return_url', ''));
    if ($savedReturn !== '') {
        $returnUrl = $savedReturn;
    }
    if ($returnUrl === '') {
        $returnUrl = home_url('/');
    }

    $source = function_exists('bbgc_request_source') ? bbgc_request_source() : 'direct';
    $campaign = function_exists('bbgc_request_campaign') ? bbgc_request_campaign() : '';
    $directory = bbgc_public_directory();
    $noticeVersion = defined('BBGC_NOTICE_VERSION') ? BBGC_NOTICE_VERSION : '2026-11-05';

    wp_enqueue_style('bbib-guide');
    wp_enqueue_script('bbib-guide');

    wp_localize_script('bbib-guide', 'BBIB_GUIDE', [
        'logoUrl' => BBIB_PLUGIN_URL . 'assets/images/benefitchecker-logo.png',
        'returnUrl' => $returnUrl,
        'source' => $source,
        'campaign' => $campaign,
        'restUrl' => esc_url_raw(rest_url('bbgc/v1')),
        'noticeVersion' => $noticeVersion,
        'showAmountStep' => in_array(strtolower(trim((string) $atts['amount_step'])), ['on', 'yes', 'true', '1'], true),
        'notice' => __('When you finish, BabyBrands Gift Club will store your answers to improve this guide. Your answers are self-reported, not verified by BabyBrands Gift Club.', 'breast-pump-insurance-benefit-plugin'),
        'insurers' => $directory,
        'privacy' => __('This guide asks for the answers you choose to enter, including your email so BabyBrands Gift Club can link them to your registration. Insurance logins, member numbers, prescriptions and medical documents are not collected here. Browsing the guide is not a signup for marketing.', 'breast-pump-insurance-benefit-plugin'),
        'about' => __('BabyBrands Gift Club  helps you navigate your insurer\'s website. It does not verify benefits or submit claims. Section names vary by plan; check eligibility and conditions with your insurer.', 'breast-pump-insurance-benefit-plugin'),
    ]);

    ob_start();
    ?>
    <div class="bbib-shell" id="bbib-guide">
        <style>
            #bbib-guide .bbib-loading{min-height:220px;display:flex;align-items:center;justify-content:center;padding:40px 20px}
            #bbib-guide .bbib-loading-spinner{display:block;width:28px;height:28px;animation:bbib-spin .7s linear infinite}
            @keyframes bbib-spin{to{transform:rotate(360deg)}}
            @media (prefers-reduced-motion:reduce){#bbib-guide .bbib-loading-spinner{animation:none}}
        </style>
        <div id="bbib-view">
            <div class="bbib-loading" role="status" aria-label="<?php echo esc_attr__('Loading', 'breast-pump-insurance-benefit-plugin'); ?>">
                <svg class="bbib-loading-spinner" width="28" height="28" viewBox="0 0 28 28" aria-hidden="true" focusable="false">
                    <circle cx="14" cy="14" r="11" fill="none" stroke="#E4EAEA" stroke-width="3"></circle>
                    <circle cx="14" cy="14" r="11" fill="none" stroke="#F47174" stroke-width="3" stroke-linecap="round" stroke-dasharray="50 70"></circle>
                </svg>
            </div>
        </div>
        <dialog id="bbib-notice">
            <h2 id="bbib-notice-title"></h2>
            <p id="bbib-notice-body"></p>
            <button type="button" class="bbib-btn bbib-btn-dark" id="bbib-close-notice"><?php esc_html_e('Close', 'breast-pump-insurance-benefit-plugin'); ?></button>
        </dialog>
        <dialog id="bbib-leave" class="bbib-dialog" aria-labelledby="bbib-leave-title">
            <h2 id="bbib-leave-title"><?php esc_html_e('You are leaving the BabyBrands website', 'breast-pump-insurance-benefit-plugin'); ?></h2>
            <p id="bbib-leave-body"></p>
            <div class="bbib-actions">
                <button type="button" class="bbib-btn bbib-btn-dark" id="bbib-leave-go"></button>
                <button type="button" class="bbib-btn bbib-btn-outline" id="bbib-leave-stay"><?php esc_html_e('Stay here', 'breast-pump-insurance-benefit-plugin'); ?></button>
            </div>
        </dialog>
    </div>
    <?php

    return ob_get_clean();
}

add_shortcode('bbib_insurance_guide', 'bbib_render_shortcode');
