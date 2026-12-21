<?php

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) 
{
    echo 'Direct access not allowed.';
    exit;
}

$nonce = wp_create_nonce( 'cptslotsb_actions_adminsettings' );

$cpid = 'CP_WPTSLOTSBK';

$gotab   = '';
$message = '';
if (isset($_POST["gotab"]))
{
    $gotab = sanitize_text_field($_POST["gotab"]);
    if ($gotab == '')
        $message = __('Email report settings updated.', 'wp-time-slots-booking-form');
    else if ($gotab == 'fixarea')
        $message = __('Troubleshoot settings updated.', 'wp-time-slots-booking-form');
    else if ($gotab == 'css')
        $message = __('Custom CSS updated.', 'wp-time-slots-booking-form');
    else if ($gotab == 'js')
        $message = __('Custom JavaScript updated.', 'wp-time-slots-booking-form');
    else if ($gotab == 'gdprarea') {
        $gdpr_action = isset($_POST["wpts_gdpr_action"]) ? sanitize_text_field($_POST["wpts_gdpr_action"]) : '';
        if ($gdpr_action === 'purge_ips_anonymize')
            $message = __('All stored IP addresses have been anonymized.', 'wp-time-slots-booking-form');
        else if ($gdpr_action === 'purge_ips_clear')
            $message = __('All stored IP addresses have been cleared.', 'wp-time-slots-booking-form');
        else if ($gdpr_action === 'run_retention_now')
            $message = __('Data retention cleanup completed.', 'wp-time-slots-booking-form');
        else if ($gdpr_action === 'purge_legacy_ical') {
            $purged_count = isset($this->last_purged_ical_count) ? intval($this->last_purged_ical_count) : 0;
            $message = sprintf(
                /* translators: %d: number of removed legacy iCal files */
                __('Legacy public iCal cleanup completed (%d file(s) removed).', 'wp-time-slots-booking-form'),
                $purged_count
            );
        }
        else
            $message = __('GDPR & Privacy settings updated.', 'wp-time-slots-booking-form');
    }
    else if ($gotab == 'mcparea')
    {
        $mcp_section = isset($_POST["wpts_mcp_section"]) ? sanitize_key($_POST["wpts_mcp_section"]) : 'mcp';
        if ($mcp_section === 'slot_finder')
            $message = __('Public AI Slot Finder cost-protection & rate-limit settings updated.', 'wp-time-slots-booking-form');
        else
            $message = __('AI Agents & MCP settings updated.', 'wp-time-slots-booking-form');
    }
} 
else if (isset($_GET["gotab"]))
{
    $gotab = sanitize_text_field($_GET["gotab"]);
}
?>

<style type="text/css">
/* Page-specific styles: General Settings Pill Tabs & CSS Snippets Grid */
    .ahb-tab-wrapper {
        display: flex;
        align-items: center;
        gap: 6px;
        background: var(--wpts-surface);
        border: 1px solid var(--wpts-border) !important;
        padding: 8px !important;
        border-radius: var(--wpts-radius);
        margin: 0 0 24px 0 !important;
        box-shadow: var(--wpts-shadow);
        flex-wrap: wrap;
    }
    .ahb-tab-wrapper .nav-tab {
        float: none !important;
        margin: 0 !important;
        padding: 9px 16px !important;
        border: none !important;
        border-radius: var(--wpts-radius-sm) !important;
        background: transparent !important;
        color: var(--wpts-text-muted) !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        line-height: 1.3 !important;
        transition: all 0.15s ease;
        text-decoration: none;
    }
    .ahb-tab-wrapper .nav-tab:hover {
        background: var(--wpts-bg) !important;
        color: var(--wpts-text) !important;
    }
    .ahb-tab-wrapper .nav-tab.nav-tab-active {
        background: var(--wpts-primary) !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(13, 148, 136, 0.22);
    }
    .ahb-tab {
        display: none;
    }
    .ahb-tab.tab-active {
        display: block;
        animation: wptsFadeIn 0.2s ease-out;
    }
    .wpts-snippets-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 16px;
    }
    .wpts-snippet-card {
        border: 1px solid var(--wpts-border);
        border-radius: var(--wpts-radius-sm);
        background: var(--wpts-bg);
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .wpts-snippet-header {
        padding: 10px 14px;
        background: #ffffff;
        border-bottom: 1px solid var(--wpts-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
        color: var(--wpts-text);
    }
    .wpts-snippet-code {
        margin: 0;
        padding: 14px 16px;
        background: #0f172a;
        color: #e2e8f0;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 12.5px;
        line-height: 1.55;
        overflow-x: auto;
        flex: 1;
        white-space: pre;
    }
    .wpts-mcp-status-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 12px;
        margin-bottom: 20px;
    }
    .wpts-mcp-stat-tile {
        padding: 14px 16px;
        background: var(--wpts-bg);
        border: 1px solid var(--wpts-border);
        border-radius: var(--wpts-radius-sm);
    }
    .wpts-mcp-stat-label {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--wpts-text-muted);
        margin-bottom: 6px;
    }
    .wpts-mcp-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }
    .wpts-mcp-pill.is-ok {
        background: #ecfdf5;
        color: #065f46;
        border: 1px solid #a7f3d0;
    }
    .wpts-mcp-pill.is-warn {
        background: #fffbeb;
        color: #92400e;
        border: 1px solid #fde68a;
    }
    .wpts-mcp-pill.is-muted {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
    }
    .wpts-mcp-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .wpts-mcp-table th,
    .wpts-mcp-table td {
        text-align: left;
        padding: 10px 12px;
        border-bottom: 1px solid var(--wpts-border);
        vertical-align: top;
    }
    .wpts-mcp-table th {
        background: var(--wpts-bg);
        color: var(--wpts-text-muted);
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .wpts-mcp-table code {
        font-size: 12px;
        padding: 2px 6px;
        border-radius: 4px;
        background: var(--wpts-bg);
    }
</style>

<script type="text/javascript">
jQuery(function(){
    var $ = jQuery,
        flag_css_editor = true,
        flag_js_editor = true;
    <?php 
    if ($gotab == 'css' || $gotab == 'js') 
    { 
        if (function_exists('wp_enqueue_code_editor'))
        {
            $settings_js = wp_enqueue_code_editor(array('type' => 'application/javascript'));
            $settings_css = wp_enqueue_code_editor(array('type' => 'text/css'));

            if (!(false === $settings_js && false === $settings_css))
            {
                if ($gotab == 'css') print sprintf('{flag_css_editor = false; if(document.getElementById("ahb_styles_container")) wp.codeEditor.initialize( "ahb_styles_container", %s );}', wp_json_encode( $settings_css ));
                if ($gotab == 'js') print sprintf('{flag_js_editor = false; if(document.getElementById("ahb_javascript_container")) wp.codeEditor.initialize( "ahb_javascript_container", %s );}', wp_json_encode( $settings_js ));
            }
        }      
    }    
    ?>    
    
    $('.ahb-tab-wrapper .nav-tab').click(
        function(){
            $('.ahb-tab-wrapper .nav-tab.nav-tab-active').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');

            var tab = $(this).data('tab');
            $('.ahb-tab.tab-active').removeClass('tab-active');
            $('.ahb-tab[data-tab="'+tab+'"]').addClass('tab-active');

            <?php
            if (function_exists('wp_enqueue_code_editor'))
            {
                $settings_js = wp_enqueue_code_editor(array('type' => 'application/javascript'));
                $settings_css = wp_enqueue_code_editor(array('type' => 'text/css'));

                if (!(false === $settings_js && false === $settings_css))
                {
                    print sprintf('if(tab == 3 && flag_css_editor){flag_css_editor = false; if(document.getElementById("ahb_styles_container")) wp.codeEditor.initialize( "ahb_styles_container", %s );}', wp_json_encode( $settings_css ));
                    print sprintf('if(tab == 4 && flag_js_editor){flag_js_editor = false; if(document.getElementById("ahb_javascript_container")) wp.codeEditor.initialize( "ahb_javascript_container", %s );}', wp_json_encode( $settings_js ));
                }
            }
            ?>
        }
    );
});

function wptsCopyCssSnippet(btn, elementId) {
    if (typeof window.wptsCopyElementText === 'function') {
        window.wptsCopyElementText(elementId, btn, '✓ Copied!');
    }
}
</script>

<div class="wrap wpts-admin-wrap wpts-wrap-md">

    <?php if (!empty($message)) : ?>
    <div id="setting-error-settings_updated" class="wpts-toast">
        <span>✅ <strong><?php echo esc_html($message); ?></strong></span>
        <button type="button" class="wpts-mini-btn" onclick="this.parentElement.style.display='none'">Dismiss</button>
    </div>
    <?php endif; ?>

    <!-- Top Hero & Sub-Navigation Hub -->
    <div class="wpts-hero-shell">
        <div class="wpts-hero-top">
            <div class="wpts-brand-group">
                <div class="wpts-brand-icon">⚙️</div>
                <div class="wpts-title-group">
                    <h1><?php echo esc_html($this->plugin_name); ?> &mdash; <?php esc_html_e('General Settings', 'wp-time-slots-booking-form'); ?></h1>
                    <p class="wpts-subtitle"><?php esc_html_e('Configure global CSV email reports across all calendars, script loading & encoding options, and custom styling.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>

            <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter)); ?>" class="wpts-btn wpts-btn-secondary">
                &larr; <?php esc_html_e('Return to Calendars List', 'wp-time-slots-booking-form'); ?>
            </a>
        </div>

        <?php $this->render_admin_subnav('settings'); ?>
    </div>

    <!-- Settings Tabs Navigation -->
    <nav class="nav-tab-wrapper ahb-tab-wrapper">
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == '') echo ' nav-tab-active'; ?>" data-tab="1">
            📊 <?php esc_html_e('Email Report Settings', 'wp-time-slots-booking-form'); ?>
        </a>
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'fixarea') echo ' nav-tab-active'; ?>" data-tab="2">
            🛠️ <?php esc_html_e('Troubleshoot Area', 'wp-time-slots-booking-form'); ?>
        </a>
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'gdprarea') echo ' nav-tab-active'; ?>" data-tab="5">
            🔒 <?php esc_html_e('GDPR & Privacy', 'wp-time-slots-booking-form'); ?>
        </a>
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'mcparea') echo ' nav-tab-active'; ?>" data-tab="6">
            🤖 <?php esc_html_e('AI Agents & MCP', 'wp-time-slots-booking-form'); ?>
        </a>
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'css') echo ' nav-tab-active'; ?>" data-tab="3">
            🎨 <?php esc_html_e('Edit Styles (CSS)', 'wp-time-slots-booking-form'); ?>
        </a>
        <a href="javascript:void(0);" class="nav-tab<?php if ($gotab == 'js') echo ' nav-tab-active'; ?>" data-tab="4">
            📜 <?php esc_html_e('Edit Scripts (JS)', 'wp-time-slots-booking-form'); ?>
        </a>
    </nav>

    <!-- ==========================================
         TAB 1: AUTOMATIC EMAIL REPORTS
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == '') echo ' tab-active'; ?>" data-tab="1">
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">📊 <?php esc_html_e('Automatic Email Reports for ALL Forms (CSV Attachment)', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Schedule periodic CSV digest reports across all booking calendars. For form-specific reports, configure the Reports tab inside each calendar.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>
            <div class="wpts-card-body">
                <form name="updatereportsettings" action="" method="post">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="" />

                    <div class="wpts-grid wpts-cols-3">
                        <div class="wpts-field">
                            <label><?php esc_html_e('Enable Reports?', 'wp-time-slots-booking-form'); ?></label>
                            <?php $option = get_option('cp_cptslotsb_rep_enable', 'no'); ?>
                            <select name="cp_cptslotsb_rep_enable">
                                <option value="no"<?php if ($option == 'no' || $option == '') echo ' selected'; ?>><?php esc_html_e('No', 'wp-time-slots-booking-form'); ?></option>
                                <option value="yes"<?php if ($option == 'yes') echo ' selected'; ?>><?php esc_html_e('Yes', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                        </div>

                        <div class="wpts-field">
                            <label><?php esc_html_e('Send report every (days):', 'wp-time-slots-booking-form'); ?></label>
                            <input type="text" name="cp_cptslotsb_rep_days" size="1" value="<?php echo esc_attr(get_option('cp_cptslotsb_rep_days', '1')); ?>" />
                        </div>

                        <div class="wpts-field">
                            <label><?php esc_html_e('Send after this hour (server time):', 'wp-time-slots-booking-form'); ?></label>
                            <select name="cp_cptslotsb_rep_hour">
                                <?php
                                $hour = get_option('cp_cptslotsb_rep_hour', '0');
                                for ($k = 0; $k < 24; $k++)
                                    echo '<option value="'.esc_attr($k).'"'.($hour == $k ? ' selected' : '').'>'.($k < 10 ? '0' : '').esc_html($k).':00</option>';
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="wpts-grid wpts-cols-2">
                        <div class="wpts-field">
                            <label><?php esc_html_e('Send email from:', 'wp-time-slots-booking-form'); ?></label>
                            <input type="text" name="cp_cptslotsb_fp_from_email" size="70" value="<?php echo esc_attr(get_option('cp_cptslotsb_fp_from_email', get_the_author_meta('user_email', get_current_user_id()) )); ?>" />
                        </div>
                        <div class="wpts-field">
                            <label><?php esc_html_e('Send to email(s):', 'wp-time-slots-booking-form'); ?></label>
                            <input type="text" name="cp_cptslotsb_rep_emails" size="70" value="<?php echo esc_attr(get_option('cp_cptslotsb_rep_emails', '')); ?>" placeholder="admin@example.com, manager@example.com" />
                        </div>
                    </div>

                    <div class="wpts-grid wpts-cols-2">
                        <div class="wpts-field">
                            <label><?php esc_html_e('Email subject:', 'wp-time-slots-booking-form'); ?></label>
                            <input type="text" name="cp_cptslotsb_rep_subject" size="70" value="<?php echo esc_attr(get_option('cp_cptslotsb_rep_subject', 'Submissions report...')); ?>" />
                        </div>
                        <div class="wpts-field">
                            <label><?php esc_html_e('Email format?', 'wp-time-slots-booking-form'); ?></label>
                            <?php $option = get_option('cp_cptslotsb_rep_emailformat', 'text'); ?>
                            <select name="cp_cptslotsb_rep_emailformat">
                                <option value="text"<?php if ($option != 'html') echo ' selected'; ?>><?php esc_html_e('Plain Text (default)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="html"<?php if ($option == 'html') echo ' selected'; ?>><?php esc_html_e('HTML (use html in the textarea below)', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="wpts-field" style="margin-bottom:20px;">
                        <label><?php esc_html_e('Email Text (CSV file will be attached):', 'wp-time-slots-booking-form'); ?></label>
                        <textarea name="cp_cptslotsb_rep_message" rows="3" cols="80"><?php echo esc_textarea(get_option('cp_cptslotsb_rep_message', 'Attached you will find the data from the form submissions.')); ?></textarea>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;padding-top:16px;border-top:1px solid var(--wpts-border);">
                        <span class="wpts-help"><?php esc_html_e('Note: For setting up a report only for a specific form, use the Reports tab when editing that form\'s settings.', 'wp-time-slots-booking-form'); ?></span>
                        <button type="submit" class="wpts-btn wpts-btn-primary">
                            💾 <?php esc_html_e('Update Report Settings', 'wp-time-slots-booking-form'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 2: TROUBLESHOOT AREA
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == 'fixarea') echo ' tab-active'; ?>" data-tab="2">
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">🛠️ <?php esc_html_e('Troubleshoot Area', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Important: Use this area only if you are experiencing conflicts with third-party plugins, theme scripts, or character encoding.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>
            <div class="wpts-card-body">
                <form method="post" action="" name="cpformconf2">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="fixarea" />

                    <div class="wpts-grid wpts-cols-2">
                        <div class="wpts-field">
                            <label for="ccscriptload"><?php esc_html_e('Script load method', 'wp-time-slots-booking-form'); ?></label>
                            <select id="ccscriptload" name="ccscriptload">
                                <option value="0" <?php if (get_option('cp_tslotsb_LOAD_SCRIPTS',"1") == "1") echo 'selected'; ?>><?php esc_html_e('Classic (Recommended)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="1" <?php if (get_option('cp_tslotsb_LOAD_SCRIPTS',"1") != "1") echo 'selected'; ?>><?php esc_html_e('Direct', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                            <span class="wpts-help"><?php esc_html_e("Change the script load method if the form doesn't appear in the public website.", 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="cccharsets"><?php esc_html_e('Character encoding', 'wp-time-slots-booking-form'); ?></label>
                            <select id="cccharsets" name="cccharsets">
                                <option value=""><?php esc_html_e('Keep current charset (Recommended)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="utf8_general_ci">UTF-8 (<?php esc_html_e('try this first', 'wp-time-slots-booking-form'); ?>)</option>
                                <option value="latin1_swedish_ci">latin1_swedish_ci</option>
                            </select>
                            <span class="wpts-help"><?php esc_html_e('Update the charset if you are getting problems displaying special/non-latin characters. After updating you need to edit the special characters again.', 'wp-time-slots-booking-form'); ?></span>
                        </div>
                    </div>

                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--wpts-border);display:flex;justify-content:flex-end;">
                        <button type="submit" class="wpts-btn wpts-btn-primary">
                            💾 <?php esc_html_e('Update Changes', 'wp-time-slots-booking-form'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 3: EDIT STYLES (CSS)
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == 'css') echo ' tab-active'; ?>" data-tab="3">
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">🎨 <?php esc_html_e('Edit Styles & Custom CSS Guide', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Add custom CSS safely through the WordPress Customizer or the built-in Visual Styles Editor.', 'wp-time-slots-booking-form'); ?></p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'_csseditor_page')); ?>" class="wpts-btn wpts-btn-primary">
                        🖌️ <?php esc_html_e('Open Visual Styles Editor', 'wp-time-slots-booking-form'); ?>
                    </a>
                    <a href="customize.php" class="wpts-btn wpts-btn-soft">
                        ⚙️ <?php esc_html_e('Open WP Theme Customizer', 'wp-time-slots-booking-form'); ?>
                    </a>
                </div>
            </div>
            <div class="wpts-card-body">
                <div class="wpts-alert wpts-alert-info">
                    <span>💡</span>
                    <div>
                        <strong><?php esc_html_e('Important Note:', 'wp-time-slots-booking-form'); ?></strong>
                        <?php esc_html_e("Inserting raw CSS styles directly in this legacy tab is no longer used. Please insert your custom styles in your theme's Additional CSS panel:", 'wp-time-slots-booking-form'); ?>
                        <a href="customize.php" style="font-weight:700;color:#0369a1;text-decoration:underline;"><?php esc_html_e('Appearance → Customize → Additional CSS', 'wp-time-slots-booking-form'); ?></a>,
                        <?php esc_html_e('or use the dedicated', 'wp-time-slots-booking-form'); ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page='.$this->menu_parameter.'_csseditor_page')); ?>" style="font-weight:700;color:#0369a1;text-decoration:underline;"><?php esc_html_e('Styles Editor', 'wp-time-slots-booking-form'); ?></a>.
                    </div>
                </div>

                <div style="text-align:center;margin:20px 0;">
                    <a href="customize.php" style="display:inline-block;">
                        <img src="<?php echo esc_url(plugins_url('/images/edit-styles.png', __FILE__)); ?>" alt="Additional CSS in WordPress Customizer" style="max-width:100%;width:760px;padding:12px;background:var(--wpts-bg);border:1px solid var(--wpts-border);border-radius:var(--wpts-radius-sm);box-shadow:var(--wpts-shadow);" />
                    </a>
                </div>
            </div>
        </div>

        <!-- Sample CSS Snippets Card -->
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">✨ <?php esc_html_e('Sample Styles', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Click "Copy CSS" on any snippet below to paste it into the WordPress Customizer or Styles Editor.', 'wp-time-slots-booking-form'); ?></p>
                </div>
                <a href="https://wptimeslot.dwbooster.com/faq#design" target="_blank" rel="noopener noreferrer" class="wpts-btn wpts-btn-soft">
                    📖 <?php esc_html_e('More Styles in Design FAQ', 'wp-time-slots-booking-form'); ?> &#8599;
                </a>
            </div>
            <div class="wpts-card-body">
                <div class="wpts-snippets-grid">

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Make the calendar 100% width / responsive', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_1')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_1">#fbuilder .ui-datepicker-inline {
    max-width: none !important;
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Make the send button change color on hover', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_2')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_2">.pbSubmit:hover {
    background-color: #4CAF50;
    color: white;
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Change the color of all form field labels', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_3')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_3">#fbuilder, #fbuilder label, #fbuilder span {
    color: #0000ff;
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Change color of fonts inside all fields', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_4')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_4">#fbuilder input[type=text], 
#fbuilder textarea, 
#fbuilder select { 
    color: #0000ff; 
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Add text before the selected date-time', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_5')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_5">.sb_item:before {
    content: "Selected date: ";
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Change the calendar header color', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_6')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_6">#fbuilder .ui-datepicker-header {
    background: #6cc72b;
    color: #444444;
    text-shadow: none;
}</pre>
                    </div>

                    <div class="wpts-snippet-card">
                        <div class="wpts-snippet-header">
                            <span><?php esc_html_e('Change styles of the selected date-times', 'wp-time-slots-booking-form'); ?></span>
                            <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_css_7')"><?php esc_html_e('Copy CSS', 'wp-time-slots-booking-form'); ?></button>
                        </div>
                        <pre class="wpts-snippet-code" id="wpts_css_7">.sb_item {
    color: red;
}</pre>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 4: EDIT SCRIPTS (JS)
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == 'js') echo ' tab-active'; ?>" data-tab="4">
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">📜 <?php esc_html_e('Edit Scripts (JavaScript)', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Security & best practices for adding custom JavaScript to your booking forms.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>
            <div class="wpts-card-body">
                <div class="wpts-alert wpts-alert-warning" style="margin-bottom:0;">
                    <span>⚠️</span>
                    <div>
                        <strong><?php esc_html_e('Important Note:', 'wp-time-slots-booking-form'); ?></strong>
                        <?php esc_html_e("Inserting raw JavaScript directly inside the plugin settings is no longer allowed for security reasons. Please enqueue or insert your custom scripts via your child theme or a dedicated code-snippets plugin.", 'wp-time-slots-booking-form'); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 5: GDPR & PRIVACY CONTROLS
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == 'gdprarea') echo ' tab-active'; ?>" data-tab="5">
        <?php
        $gdpr_ip_mode            = CP_TimeSlotsBooking_GDPR::get_setting('ip_mode', 'anonymize');
        $gdpr_retention_days     = intval(CP_TimeSlotsBooking_GDPR::get_setting('retention_days', 0));
        $gdpr_retention_action   = CP_TimeSlotsBooking_GDPR::get_setting('retention_action', 'anonymize');
        $gdpr_erasure_action     = CP_TimeSlotsBooking_GDPR::get_setting('erasure_action', 'anonymize');
        $gdpr_delete_uploads     = CP_TimeSlotsBooking_GDPR::get_setting('delete_uploads', '1');
        $gdpr_ai_mode            = CP_TimeSlotsBooking_GDPR::get_setting('ai_gdpr_mode', 'redact');
        $gdpr_captcha_cookieless = CP_TimeSlotsBooking_GDPR::get_setting('captcha_cookieless', '1');
        ?>
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">🔒 <?php esc_html_e('GDPR & Privacy Controls', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Manage IP anonymization, automated data retention, WordPress personal data export/erasure, cookie-less CAPTCHA, and external AI privacy.', 'wp-time-slots-booking-form'); ?></p>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url(admin_url('export-personal-data.php')); ?>" class="wpts-btn wpts-btn-secondary">
                        📤 <?php esc_html_e('WP Data Export', 'wp-time-slots-booking-form'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('erase-personal-data.php')); ?>" class="wpts-btn wpts-btn-secondary">
                        🧹 <?php esc_html_e('WP Data Erasure', 'wp-time-slots-booking-form'); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('options-privacy.php')); ?>" class="wpts-btn wpts-btn-soft">
                        📄 <?php esc_html_e('WP Privacy Guide', 'wp-time-slots-booking-form'); ?>
                    </a>
                </div>
            </div>

            <div class="wpts-card-body">
                <form method="post" action="" name="cpformconf_gdpr">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="gdprarea" />

                    <div class="wpts-section-divider">
                        <h4><?php esc_html_e('Data Minimization & IP Handling', 'wp-time-slots-booking-form'); ?></h4>
                    </div>
                    <div class="wpts-grid wpts-cols-2">
                        <div class="wpts-field">
                            <label for="gdpr_ip_mode"><?php esc_html_e('Visitor IP Address Storage', 'wp-time-slots-booking-form'); ?></label>
                            <select id="gdpr_ip_mode" name="gdpr_ip_mode">
                                <option value="anonymize" <?php selected($gdpr_ip_mode, 'anonymize'); ?>><?php esc_html_e('Anonymize IP (Recommended — masks last octet / IPv6 suffix)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="none" <?php selected($gdpr_ip_mode, 'none'); ?>><?php esc_html_e('Do Not Store IP Addresses', 'wp-time-slots-booking-form'); ?></option>
                                <option value="full" <?php selected($gdpr_ip_mode, 'full'); ?>><?php esc_html_e('Store Full IP Address (Legacy)', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                            <span class="wpts-help"><?php esc_html_e('Uses WordPress wp_privacy_anonymize_ip() before saving bookings or sending admin notifications.', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="gdpr_ai_mode"><?php esc_html_e('AI Reply Assistant Privacy (Pollinations.ai)', 'wp-time-slots-booking-form'); ?></label>
                            <select id="gdpr_ai_mode" name="gdpr_ai_mode">
                                <option value="redact" <?php selected($gdpr_ai_mode, 'redact'); ?>><?php esc_html_e('Redact emails, phones & IPs before sending (Recommended)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="block" <?php selected($gdpr_ai_mode, 'block'); ?>><?php esc_html_e('Block external AI transmission completely', 'wp-time-slots-booking-form'); ?></option>
                                <option value="allow" <?php selected($gdpr_ai_mode, 'allow'); ?>><?php esc_html_e('Send full booking message without redaction', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                            <span class="wpts-help"><?php esc_html_e('Prevents customer PII from being transmitted in third-party AI API requests.', 'wp-time-slots-booking-form'); ?></span>
                        </div>
                    </div>

                    <div class="wpts-section-divider">
                        <h4><?php esc_html_e('Automated Data Retention & Right to Erasure', 'wp-time-slots-booking-form'); ?></h4>
                    </div>
                    <div class="wpts-grid wpts-cols-3">
                        <div class="wpts-field">
                            <label for="gdpr_retention_days"><?php esc_html_e('Auto-Cleanup After (Days)', 'wp-time-slots-booking-form'); ?></label>
                            <input type="number" min="0" id="gdpr_retention_days" name="gdpr_retention_days" value="<?php echo esc_attr($gdpr_retention_days); ?>" />
                            <span class="wpts-help"><?php esc_html_e('Set to 0 to disable. Bookings with upcoming future appointment dates are never purged early.', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="gdpr_retention_action"><?php esc_html_e('Retention Cleanup Action', 'wp-time-slots-booking-form'); ?></label>
                            <select id="gdpr_retention_action" name="gdpr_retention_action">
                                <option value="anonymize" <?php selected($gdpr_retention_action, 'anonymize'); ?>><?php esc_html_e('Anonymize PII (Keep slot & stats)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="delete" <?php selected($gdpr_retention_action, 'delete'); ?>><?php esc_html_e('Permanently Delete Records', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                        </div>

                        <div class="wpts-field">
                            <label for="gdpr_erasure_action"><?php esc_html_e('WP Personal Data Eraser Behavior', 'wp-time-slots-booking-form'); ?></label>
                            <select id="gdpr_erasure_action" name="gdpr_erasure_action">
                                <option value="anonymize" <?php selected($gdpr_erasure_action, 'anonymize'); ?>><?php esc_html_e('Anonymize PII (Preserve slot availability)', 'wp-time-slots-booking-form'); ?></option>
                                <option value="delete" <?php selected($gdpr_erasure_action, 'delete'); ?>><?php esc_html_e('Permanently Delete Booking Rows', 'wp-time-slots-booking-form'); ?></option>
                            </select>
                        </div>
                    </div>

                    <div class="wpts-field" style="margin-bottom:18px;">
                        <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:500;">
                            <input type="checkbox" name="gdpr_delete_uploads" value="1" <?php checked($gdpr_delete_uploads, '1'); ?> />
                            <?php esc_html_e('Also delete customer-uploaded files from wp-content/uploads when erasing or anonymizing bookings', 'wp-time-slots-booking-form'); ?>
                        </label>
                    </div>

                    <div class="wpts-section-divider">
                        <h4><?php esc_html_e('CAPTCHA Privacy & Consent Note', 'wp-time-slots-booking-form'); ?></h4>
                    </div>
                    <div class="wpts-grid wpts-cols-2">
                        <div class="wpts-field">
                            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                                <input type="checkbox" name="gdpr_captcha_cookieless" value="1" <?php checked($gdpr_captcha_cookieless, '1'); ?> />
                                <?php esc_html_e('Enable Cookie-less CAPTCHA Mode (Transient-based)', 'wp-time-slots-booking-form'); ?>
                            </label>
                            <span class="wpts-help"><?php esc_html_e('Validates CAPTCHA submissions using short-lived hashed WordPress transients and per-load client tokens—no PHPSESSID or rand_code cookies are set, and full-page caching stays intact.', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label><?php esc_html_e('GDPR Consent Checkboxes', 'wp-time-slots-booking-form'); ?></label>
                            <span class="wpts-help"><?php esc_html_e('Add optional or required acceptance/GDPR checkboxes directly inside each booking form using the Form Builder. Their submitted values are automatically included in WordPress Personal Data Exports and erased/anonymized upon GDPR erasure requests.', 'wp-time-slots-booking-form'); ?></span>
                        </div>
                    </div>

                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--wpts-border);display:flex;justify-content:flex-end;">
                        <button type="submit" class="wpts-btn wpts-btn-primary">
                            💾 <?php esc_html_e('Save Privacy Settings', 'wp-time-slots-booking-form'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- One-Click Privacy Maintenance Card -->
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">🛠️ <?php esc_html_e('Privacy Maintenance Utilities', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Apply privacy rules retroactively to existing bookings in the database.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>
            <div class="wpts-card-body" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Anonymize all stored IP addresses in existing bookings?', 'wp-time-slots-booking-form')); ?>');">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="gdprarea" />
                    <input name="wpts_gdpr_action" type="hidden" value="purge_ips_anonymize" />
                    <button type="submit" class="wpts-btn wpts-btn-secondary">🛡️ <?php esc_html_e('Anonymize All Stored IPs', 'wp-time-slots-booking-form'); ?></button>
                </form>

                <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Permanently clear all IP addresses from existing bookings?', 'wp-time-slots-booking-form')); ?>');">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="gdprarea" />
                    <input name="wpts_gdpr_action" type="hidden" value="purge_ips_clear" />
                    <button type="submit" class="wpts-btn wpts-btn-secondary">🗑️ <?php esc_html_e('Clear All Stored IPs', 'wp-time-slots-booking-form'); ?></button>
                </form>

                <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Run the configured retention cleanup right now?', 'wp-time-slots-booking-form')); ?>');">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="gdprarea" />
                    <input name="wpts_gdpr_action" type="hidden" value="run_retention_now" />
                    <button type="submit" class="wpts-btn wpts-btn-soft">⏱️ <?php esc_html_e('Run Retention Cleanup Now', 'wp-time-slots-booking-form'); ?></button>
                </form>

                <form method="post" action="" onsubmit="return confirm('<?php echo esc_js(__('Remove any legacy Appointment_*.ics files from wp-content/uploads and stale temporary iCal files?', 'wp-time-slots-booking-form')); ?>');">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="gdprarea" />
                    <input name="wpts_gdpr_action" type="hidden" value="purge_legacy_ical" />
                    <button type="submit" class="wpts-btn wpts-btn-secondary">📅 <?php esc_html_e('Purge Legacy Public iCal Files', 'wp-time-slots-booking-form'); ?></button>
                </form>
            </div>
        </div>
    </div>

    <!-- ==========================================
         TAB 6: AI AGENTS & WORDPRESS ABILITIES API (MCP)
         ========================================== -->
    <div class="ahb-tab<?php if ($gotab == 'mcparea') echo ' tab-active'; ?>" data-tab="6">
        <?php
        $can_manage_mcp       = current_user_can('manage_options');
        $abilities_api_active = function_exists('wp_register_ability');
        $mcp_adapter_active   = (
            class_exists('WP\\MCP\\Core\\McpAdapter')
            || class_exists('WP\\MCP\\Plugin')
            || defined('WP_MCP_DIR')
            || defined('MCP_ADAPTER_VERSION')
            || has_action('mcp_adapter_init')
        );

        $mcp_enabled      = (get_option('cptslotsb_mcp_enabled', '0') === '1');
        $mcp_allow_writes = $mcp_enabled && (get_option('cptslotsb_mcp_allow_writes', '0') === '1');
        $mcp_redact_raw   = get_option('cptslotsb_mcp_redact_pii', '');
        if ($mcp_redact_raw !== '') {
            $mcp_redact_pii = ($mcp_redact_raw === '1');
        } elseif (class_exists('CP_TimeSlotsBooking_GDPR') && method_exists('CP_TimeSlotsBooking_GDPR', 'get_setting')) {
            $mcp_redact_pii = (CP_TimeSlotsBooking_GDPR::get_setting('ai_gdpr_mode', 'redact') !== 'allow');
        } else {
            $mcp_redact_pii = true;
        }

        $registered_wpts_abilities = 0;
        if ($abilities_api_active && function_exists('wp_get_abilities')) {
            $all_abilities = wp_get_abilities();
            if (is_array($all_abilities)) {
                foreach (array_keys($all_abilities) as $ab_slug) {
                    if (strpos((string) $ab_slug, 'wp-time-slots/') === 0) {
                        $registered_wpts_abilities++;
                    }
                }
            }
        }

        $aisf_status   = ($this->ai_slot_finder && method_exists($this->ai_slot_finder, 'get_status_info'))
            ? $this->ai_slot_finder->get_status_info()
            : array('client_available' => false, 'connector_ready' => false, 'enabled_calendars' => array(), 'today_usage' => 0, 'daily_limit' => 100, 'connectors_url' => admin_url('options-connectors.php'));
        $aisf_settings = ($this->ai_slot_finder && method_exists($this->ai_slot_finder, 'get_global_settings'))
            ? $this->ai_slot_finder->get_global_settings()
            : array('daily_limit' => 100, 'ip_limit' => 10, 'ip_window_minutes' => 10, 'cache_minutes' => 10);
        ?>

        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">🤖 <?php esc_html_e('AI Agents, WordPress Abilities API & MCP Adapter', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Control whether authorized AI clients (via the official WordPress MCP Adapter or Abilities REST API) can query calendars, slot availability, bookings, and statistics — or perform safe write actions.', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>

            <div class="wpts-card-body">
                <!-- Environment & Exposure Status Tiles -->
                <div class="wpts-mcp-status-grid">
                    <div class="wpts-mcp-stat-tile">
                        <div class="wpts-mcp-stat-label"><?php esc_html_e('WordPress Abilities API', 'wp-time-slots-booking-form'); ?></div>
                        <?php if ($abilities_api_active) : ?>
                            <span class="wpts-mcp-pill is-ok">✅ <?php esc_html_e('Active', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;">
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %d: number of registered plugin abilities */
                                        __('%d plugin abilities registered.', 'wp-time-slots-booking-form'),
                                        $registered_wpts_abilities
                                    )
                                );
                                ?>
                            </div>
                        <?php else : ?>
                            <span class="wpts-mcp-pill is-warn">⚠️ <?php esc_html_e('Not Detected', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;"><?php esc_html_e('Requires WordPress 6.9+ or the Abilities API feature plugin.', 'wp-time-slots-booking-form'); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="wpts-mcp-stat-tile">
                        <div class="wpts-mcp-stat-label"><?php esc_html_e('Official MCP Adapter', 'wp-time-slots-booking-form'); ?></div>
                        <?php if ($mcp_adapter_active) : ?>
                            <span class="wpts-mcp-pill is-ok">✅ <?php esc_html_e('Detected', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;"><?php esc_html_e('Enabled abilities are discoverable by MCP clients.', 'wp-time-slots-booking-form'); ?></div>
                        <?php else : ?>
                            <span class="wpts-mcp-pill is-muted">ℹ️ <?php esc_html_e('Optional Plugin Not Active', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;"><?php esc_html_e('Install the official WordPress MCP Adapter plugin to expose tools to Claude, Cursor, or ChatGPT.', 'wp-time-slots-booking-form'); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="wpts-mcp-stat-tile">
                        <div class="wpts-mcp-stat-label"><?php esc_html_e('Current Exposure & Privacy', 'wp-time-slots-booking-form'); ?></div>
                        <?php if ($mcp_enabled && $mcp_allow_writes) : ?>
                            <span class="wpts-mcp-pill is-warn">✍️ <?php esc_html_e('Read & Write Enabled', 'wp-time-slots-booking-form'); ?></span>
                        <?php elseif ($mcp_enabled) : ?>
                            <span class="wpts-mcp-pill is-ok">🔓 <?php esc_html_e('Read-Only Enabled', 'wp-time-slots-booking-form'); ?></span>
                        <?php else : ?>
                            <span class="wpts-mcp-pill is-muted">🔒 <?php esc_html_e('Disabled (Internal Only)', 'wp-time-slots-booking-form'); ?></span>
                        <?php endif; ?>
                        <div class="wpts-help" style="margin-top:6px;">
                            <?php
                            echo $mcp_redact_pii
                                ? esc_html__('Customer PII redaction: ON', 'wp-time-slots-booking-form')
                                : esc_html__('Customer PII redaction: OFF (full booking data)', 'wp-time-slots-booking-form');
                            ?>
                        </div>
                    </div>

                    <div class="wpts-mcp-stat-tile">
                        <div class="wpts-mcp-stat-label"><?php esc_html_e('WordPress AI Client (WP 7.0+)', 'wp-time-slots-booking-form'); ?></div>
                        <?php if (!empty($aisf_status['connector_ready'])) : ?>
                            <span class="wpts-mcp-pill is-ok">✅ <?php esc_html_e('Connector Ready', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;">
                                <?php
                                echo esc_html(
                                    sprintf(
                                        /* translators: %d: number of calendars with AI Slot Finder enabled */
                                        __('AI Slot Finder enabled on %d calendar(s).', 'wp-time-slots-booking-form'),
                                        count($aisf_status['enabled_calendars'])
                                    )
                                );
                                ?>
                            </div>
                        <?php elseif (!empty($aisf_status['client_available'])) : ?>
                            <span class="wpts-mcp-pill is-warn">⚠️ <?php esc_html_e('No Provider Configured', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;">
                                <a href="<?php echo esc_url($aisf_status['connectors_url']); ?>"><?php esc_html_e('Configure under Settings → Connectors', 'wp-time-slots-booking-form'); ?> &rarr;</a>
                            </div>
                        <?php else : ?>
                            <span class="wpts-mcp-pill is-muted">ℹ️ <?php esc_html_e('Requires WP 7.0+', 'wp-time-slots-booking-form'); ?></span>
                            <div class="wpts-help" style="margin-top:6px;"><?php esc_html_e('Needed for the public AI Slot Finder.', 'wp-time-slots-booking-form'); ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!$can_manage_mcp) : ?>
                <div class="wpts-alert wpts-alert-warning" style="margin-bottom:18px;">
                    <span>⚠️</span>
                    <div>
                        <strong><?php esc_html_e('Administrator Permission Required:', 'wp-time-slots-booking-form'); ?></strong>
                        <?php esc_html_e('Only site administrators (manage_options) can change AI Agents & MCP exposure or PII redaction settings.', 'wp-time-slots-booking-form'); ?>
                    </div>
                </div>
                <?php endif; ?>

                <form method="post" action="" name="cpformconf_mcp">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="mcparea" />
                    <input name="wpts_mcp_section" type="hidden" value="mcp" />

                    <div class="wpts-section-divider">
                        <h4><?php esc_html_e('MCP & REST Exposure Controls', 'wp-time-slots-booking-form'); ?></h4>
                    </div>

                    <div class="wpts-field" style="margin-bottom:18px;">
                        <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" id="wpts_mcp_enabled" name="wpts_mcp_enabled" value="1" style="margin-top:3px;" <?php checked($mcp_enabled); ?> <?php disabled(!$can_manage_mcp); ?> />
                            <span>
                                <?php esc_html_e('Enable Read-Only Abilities for MCP & REST API (Phase 1)', 'wp-time-slots-booking-form'); ?>
                                <span class="wpts-help" style="display:block;font-weight:400;margin-top:4px;">
                                    <?php esc_html_e('Marks the plugin\'s 7 read-only abilities as public to the official WordPress MCP Adapter (mcp.public) and Abilities REST API (show_in_rest). Every call requires an authenticated WordPress user and strictly enforces administrator or per-calendar permissions.', 'wp-time-slots-booking-form'); ?>
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="wpts-field" style="margin-bottom:18px;padding-left:24px;border-left:3px solid var(--wpts-border);">
                        <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" id="wpts_mcp_allow_writes" name="wpts_mcp_allow_writes" value="1" style="margin-top:3px;" <?php checked($mcp_allow_writes); ?> <?php disabled(!$can_manage_mcp || !$mcp_enabled); ?> />
                            <span>
                                <?php esc_html_e('Allow Write Abilities for MCP & REST API (Phase 2)', 'wp-time-slots-booking-form'); ?>
                                <span class="wpts-help" style="display:block;font-weight:400;margin-top:4px;">
                                    <?php esc_html_e('Exposes 5 safe write abilities: creating calendars (admin only), creating validated bookings, blocking time slots, updating booking statuses, and updating payment flags. Hard deletion and email replies remain excluded.', 'wp-time-slots-booking-form'); ?>
                                </span>
                            </span>
                        </label>
                    </div>

                    <div class="wpts-field" style="margin-bottom:18px;">
                        <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" name="wpts_mcp_redact_pii" value="1" style="margin-top:3px;" <?php checked($mcp_redact_pii); ?> <?php disabled(!$can_manage_mcp); ?> />
                            <span>
                                <?php esc_html_e('Redact Customer PII in Ability Responses (Recommended)', 'wp-time-slots-booking-form'); ?>
                                <span class="wpts-help" style="display:block;font-weight:400;margin-top:4px;">
                                    <?php esc_html_e('Automatically scrubs customer email addresses, phone numbers, and IP addresses from booking responses before data reaches external AI models. Uncheck only if you explicitly want authorized AI agents to read full customer contact details.', 'wp-time-slots-booking-form'); ?>
                                </span>
                            </span>
                        </label>
                    </div>

                    <?php if ($mcp_allow_writes) : ?>
                    <div class="wpts-alert wpts-alert-warning" style="margin-bottom:18px;">
                        <span>⚠️</span>
                        <div>
                            <strong><?php esc_html_e('Write Access Enabled:', 'wp-time-slots-booking-form'); ?></strong>
                            <?php esc_html_e('Authenticated AI clients can create calendars (for administrators), create bookings, block time slots, and change booking/payment statuses on calendars they have permission to manage.', 'wp-time-slots-booking-form'); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($mcp_enabled && !$mcp_redact_pii) : ?>
                    <div class="wpts-alert wpts-alert-warning" style="margin-bottom:18px;">
                        <span>⚠️</span>
                        <div>
                            <strong><?php esc_html_e('Privacy Notice:', 'wp-time-slots-booking-form'); ?></strong>
                            <?php esc_html_e('PII redaction is currently disabled while MCP exposure is active. Authenticated AI clients calling list-bookings or get-booking will receive unredacted customer emails and booking text.', 'wp-time-slots-booking-form'); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="wpts-alert wpts-alert-info" style="margin-bottom:0;">
                        <span>🛡️</span>
                        <div>
                            <strong><?php esc_html_e('Built-In Safeguards:', 'wp-time-slots-booking-form'); ?></strong>
                            <?php esc_html_e('Destructive hard-deletes are never exposed via MCP. Programmatic bookings run full server-side capacity validation and suppress notification emails by default unless explicitly requested.', 'wp-time-slots-booking-form'); ?>
                        </div>
                    </div>

                    <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--wpts-border);display:flex;justify-content:flex-end;">
                        <button type="submit" class="wpts-btn wpts-btn-primary" <?php disabled(!$can_manage_mcp); ?>>
                            💾 <?php esc_html_e('Save AI & MCP Settings', 'wp-time-slots-booking-form'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script type="text/javascript">
        (function(){
            var masterCb = document.getElementById('wpts_mcp_enabled');
            var writeCb  = document.getElementById('wpts_mcp_allow_writes');
            if (masterCb && writeCb) {
                masterCb.addEventListener('change', function() {
                    if (!masterCb.checked) {
                        writeCb.checked  = false;
                        writeCb.disabled = true;
                    } else {
                        writeCb.disabled = false;
                    }
                });
            }
        })();
        </script>

        <!-- Public AI Slot Finder Cost Protection & Rate Limits Card -->
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">✨ <?php esc_html_e('Public AI Slot Finder & Form Pre-Fill — Cost Protection', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Protect your WordPress AI Connector API credits with per-IP rate limits, an optional daily site-wide lookup cap, and short-lived intent caching. Enable the search bar per calendar under Calendar Editor → Step 2 (General Settings).', 'wp-time-slots-booking-form'); ?></p>
                </div>
                <div>
                    <span class="wpts-mcp-pill is-muted">
                        <?php
                        if ($aisf_settings['daily_limit'] > 0) {
                            echo esc_html(sprintf(__('Today: %1$d / %2$d lookups', 'wp-time-slots-booking-form'), intval($aisf_status['today_usage']), intval($aisf_settings['daily_limit'])));
                        } else {
                            echo esc_html(sprintf(__('Today: %d lookups (Unlimited)', 'wp-time-slots-booking-form'), intval($aisf_status['today_usage'])));
                        }
                        ?>
                    </span>
                </div>
            </div>
            <div class="wpts-card-body">
                <form method="post" action="" name="cpformconf_aisf">
                    <input name="nonce" type="hidden" value="<?php echo esc_attr($nonce); ?>" />
                    <input name="<?php echo esc_attr($cpid); ?>_post_edition" type="hidden" value="1" />
                    <input name="gotab" type="hidden" value="mcparea" />
                    <input name="wpts_mcp_section" type="hidden" value="slot_finder" />

                    <div class="wpts-grid wpts-cols-4">
                        <div class="wpts-field">
                            <label for="wpts_aisf_daily_limit"><?php esc_html_e('Daily Site-Wide Lookup Cap', 'wp-time-slots-booking-form'); ?></label>
                            <input type="number" min="0" max="100000" id="wpts_aisf_daily_limit" name="wpts_aisf_daily_limit" value="<?php echo esc_attr($aisf_settings['daily_limit']); ?>" <?php disabled(!$can_manage_mcp); ?> />
                            <span class="wpts-help"><?php esc_html_e('Max AI calls per day (0 = unlimited). Cached queries do not count.', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="wpts_aisf_ip_limit"><?php esc_html_e('Max Requests per Visitor IP', 'wp-time-slots-booking-form'); ?></label>
                            <input type="number" min="1" max="500" id="wpts_aisf_ip_limit" name="wpts_aisf_ip_limit" value="<?php echo esc_attr($aisf_settings['ip_limit']); ?>" <?php disabled(!$can_manage_mcp); ?> />
                            <span class="wpts-help"><?php esc_html_e('Tracked using salted hashed IPs (no raw IPs stored).', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="wpts_aisf_ip_window"><?php esc_html_e('Rate-Limit Window (Minutes)', 'wp-time-slots-booking-form'); ?></label>
                            <input type="number" min="1" max="1440" id="wpts_aisf_ip_window" name="wpts_aisf_ip_window" value="<?php echo esc_attr($aisf_settings['ip_window_minutes']); ?>" <?php disabled(!$can_manage_mcp); ?> />
                            <span class="wpts-help"><?php esc_html_e('Sliding window duration for the per-IP cap.', 'wp-time-slots-booking-form'); ?></span>
                        </div>

                        <div class="wpts-field">
                            <label for="wpts_aisf_cache_minutes"><?php esc_html_e('Intent Cache TTL (Minutes)', 'wp-time-slots-booking-form'); ?></label>
                            <input type="number" min="0" max="120" id="wpts_aisf_cache_minutes" name="wpts_aisf_cache_minutes" value="<?php echo esc_attr($aisf_settings['cache_minutes']); ?>" <?php disabled(!$can_manage_mcp); ?> />
                            <span class="wpts-help"><?php esc_html_e('Caches parsed date/time intents (availability is always live). 0 disables.', 'wp-time-slots-booking-form'); ?></span>
                        </div>
                    </div>

                    <div class="wpts-field" style="margin-top:16px;">
                        <label for="wpts_aisf_preferred_models"><?php esc_html_e('Preferred Lightweight Model(s) (Optional)', 'wp-time-slots-booking-form'); ?></label>
                        <input type="text" id="wpts_aisf_preferred_models" name="wpts_aisf_preferred_models" value="<?php echo esc_attr(isset($aisf_settings['preferred_models']) ? $aisf_settings['preferred_models'] : ''); ?>" placeholder="<?php esc_attr_e('Auto (lightweight defaults: gemini-3.5-flash-lite, gemini-3.1-flash-lite, gemini-2.5-flash-lite, gpt-5-mini, claude-haiku-4-5)', 'wp-time-slots-booking-form'); ?>" <?php disabled(!$can_manage_mcp); ?> />
                        <span class="wpts-help"><?php esc_html_e('Leave blank to automatically prefer fast, low-cost / free-tier models on your configured WordPress AI Connector. You can also enter one or more comma-separated model IDs in priority order (e.g. gemini-3.5-flash-lite, gemini-3.8-flash).', 'wp-time-slots-booking-form'); ?></span>
                    </div>

                    <?php if (!empty($aisf_status['last_error']) && is_array($aisf_status['last_error'])) : ?>
                    <div class="wpts-alert wpts-alert-warning" style="margin-top:14px;margin-bottom:0;">
                        <span>⚠️</span>
                        <div>
                            <strong><?php esc_html_e('Last AI Provider Error', 'wp-time-slots-booking-form'); ?></strong>
                            (<?php echo esc_html($aisf_status['last_error']['time']); ?>):
                            <code><?php echo esc_html($aisf_status['last_error']['code']); ?></code>
                            &mdash; <?php echo esc_html($aisf_status['last_error']['message']); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php
                    global $wpdb;
                    $cal_rows = $wpdb->get_results("SELECT id, form_name FROM " . $wpdb->prefix . $this->table_items . " ORDER BY id ASC LIMIT 50");
                    if (is_array($cal_rows) && !empty($cal_rows)) :
                    ?>
                    <div class="wpts-subbox" style="margin-top:16px;">
                        <strong style="display:block;font-size:13px;margin-bottom:8px;"><?php esc_html_e('Per-Calendar Opt-In Status', 'wp-time-slots-booking-form'); ?></strong>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <?php foreach ($cal_rows as $crow) :
                                $is_cal_on = in_array(intval($crow->id), $aisf_status['enabled_calendars'], true);
                            ?>
                                <a href="<?php echo esc_url(admin_url('admin.php?page=' . $this->menu_parameter . '&cal=' . intval($crow->id))); ?>"
                                   class="wpts-mcp-pill <?php echo $is_cal_on ? 'is-ok' : 'is-muted'; ?>"
                                   style="text-decoration:none;">
                                    <?php echo $is_cal_on ? '✅' : '○'; ?>
                                    #<?php echo intval($crow->id); ?> <?php echo esc_html($crow->form_name); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                        <span class="wpts-help" style="display:block;margin-top:8px;"><?php esc_html_e('Click any calendar above to enable or disable the AI Slot Finder in Step 2 (General Settings).', 'wp-time-slots-booking-form'); ?></span>
                    </div>
                    <?php endif; ?>

                    <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--wpts-border);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                        <span class="wpts-help"><?php esc_html_e('Read-only & zero-PII: Visitors only search open times; bookings still submit through your normal form & CAPTCHA.', 'wp-time-slots-booking-form'); ?></span>
                        <button type="submit" class="wpts-btn wpts-btn-primary" <?php disabled(!$can_manage_mcp); ?>>
                            💾 <?php esc_html_e('Save Slot Finder Limits', 'wp-time-slots-booking-form'); ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Registered Abilities Reference & CLI Testing Card -->
        <div class="wpts-card">
            <div class="wpts-card-header">
                <div>
                    <h3 class="wpts-card-title">📋 <?php esc_html_e('Registered Abilities (Phase 1 Read-Only & Phase 2 Write)', 'wp-time-slots-booking-form'); ?></h3>
                    <p class="wpts-card-desc"><?php esc_html_e('Namespace: wp-time-slots/* — Category: wp-time-slots-booking', 'wp-time-slots-booking-form'); ?></p>
                </div>
            </div>
            <div class="wpts-card-body">
                <div style="overflow-x:auto;margin-bottom:20px;">
                    <table class="wpts-mcp-table">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Ability Slug', 'wp-time-slots-booking-form'); ?></th>
                                <th><?php esc_html_e('Mode', 'wp-time-slots-booking-form'); ?></th>
                                <th><?php esc_html_e('Permission Scope', 'wp-time-slots-booking-form'); ?></th>
                                <th><?php esc_html_e('Description', 'wp-time-slots-booking-form'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>wp-time-slots/list-calendars</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Accessible calendars', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Lists calendars with shortcodes, working days, capacity, pricing mode, and total bookings.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/get-calendar-config</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Per-calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Returns structured weekly schedules, special/blackout dates, bounds, pricing tiers, and fields.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/get-available-slots</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Per-calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Computes real-time open slots, remaining capacity, occupancy, and pricing (up to 62 days).', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/find-next-available-dates</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Per-calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Scans forward up to 365 days to return the next N dates with open capacity.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/list-bookings</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Accessible calendars', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Paginated booking search by date, status, payment, and keyword (honors PII redaction).', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/get-booking</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Booking calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Returns complete details for a single booking ID, including parsed email reply history.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/get-booking-stats</code></td>
                                <td><span class="wpts-mcp-pill is-ok"><?php esc_html_e('Read-Only', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Accessible calendars', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Aggregates booking counts, cancellations, revenue, occupancy %, and day/week/month trends.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/create-calendar</code></td>
                                <td><span class="wpts-mcp-pill is-warn"><?php esc_html_e('Write', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Administrators (manage_options)', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Creates a new calendar from schedule rules (working days, hours, duration, capacity, pricing).', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/create-booking</code></td>
                                <td><span class="wpts-mcp-pill is-warn"><?php esc_html_e('Write', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Per-calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Creates a validated booking with optional status, payment flag, and opt-in email notifications.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/block-time-slots</code></td>
                                <td><span class="wpts-mcp-pill is-warn"><?php esc_html_e('Write', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Per-calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Blocks specific slots or entire dates via BLOCKED@BY.ADMIN (idempotent; skips already-full slots).', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/update-booking-status</code></td>
                                <td><span class="wpts-mcp-pill is-warn"><?php esc_html_e('Write', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Booking calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Updates booking status (Approved, Pending, Cancelled, Rejected) and fires status hooks.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                            <tr>
                                <td><code>wp-time-slots/update-payment-status</code></td>
                                <td><span class="wpts-mcp-pill is-warn"><?php esc_html_e('Write', 'wp-time-slots-booking-form'); ?></span></td>
                                <td><?php esc_html_e('Booking calendar access', 'wp-time-slots-booking-form'); ?></td>
                                <td><?php esc_html_e('Marks a booking as paid or unpaid with an optional payment method or audit note.', 'wp-time-slots-booking-form'); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="wpts-snippet-card">
                    <div class="wpts-snippet-header">
                        <span><?php esc_html_e('Quick WP-CLI & MCP Adapter Verification Commands', 'wp-time-slots-booking-form'); ?></span>
                        <button type="button" class="wpts-mini-btn" onclick="wptsCopyCssSnippet(this, 'wpts_mcp_cli_1')"><?php esc_html_e('Copy Commands', 'wp-time-slots-booking-form'); ?></button>
                    </div>
                    <pre class="wpts-snippet-code" id="wpts_mcp_cli_1"># List all registered plugin abilities (should show 12 total)
wp eval 'print_r( array_values( array_filter( array_keys( wp_get_abilities() ), function( $k ) { return strpos( $k, "wp-time-slots/" ) === 0; } ) ) );'

# Enable read + write MCP exposure via CLI (or use the checkboxes above)
wp option update cptslotsb_mcp_enabled 1
wp option update cptslotsb_mcp_allow_writes 1

# Run official WordPress MCP Adapter over STDIO for an admin user
wp mcp-adapter serve --server=mcp-adapter-default-server --user=1</pre>
                </div>
            </div>
        </div>
    </div>

</div>