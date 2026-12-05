<?php
/**
 * Configuration tab — side card with the self-checking setup checklist
 */

if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly
?>
<div class="card info gmb-setup-card" id="wgmbr-setup-card">
    <img class="pattern-info" src="<?php echo esc_url(WGMBR_PLUGIN_URL . 'assets/images/gmb-pattern-info.png'); ?>"
         alt=""
         width="550"
         height="256"
         loading="lazy"
         fetchpriority="low"
    >
    <h2><?php esc_html_e('Setup checklist', 'reviews-for-google-my-business'); ?></h2>
    <p>
        <?php
        printf(
            /* translators: %s: link to the Documentation tab */
            esc_html__('Steps tick themselves as you progress. The detailed guide, and a prompt to let an AI assistant do it with you, are in the %s tab.', 'reviews-for-google-my-business'),
            '<a href="#help">' . esc_html__('Documentation', 'reviews-for-google-my-business') . '</a>'
        );
        ?>
    </p>
    <?php
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Every value is escaped in wgmbr_get_setup_checklist_html()
    echo wgmbr_get_setup_checklist_html();
    ?>
</div>
