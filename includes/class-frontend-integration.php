<?php
/**
 * Frontend Integration Class
 * 
 * Handles frontend script loading and lottery display
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class EHL_Frontend_Integration {
    
    /**
     * Single instance of the class
     */
    private static $instance = null;
    
    /**
     * Get singleton instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        // Enqueue scripts in footer
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        
        // Add lottery HTML to footer
        add_action('wp_footer', array($this, 'add_lottery_html'));
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        // Only load on order received page
        if (!$this->should_load_lottery()) {
            return;
        }
        
        // Enqueue lottery script
        wp_enqueue_script(
            'ehl-lottery-iframe',
            EHL_PLUGIN_URL . 'assets/js/lottery-iframe.js',
            array(),
            EHL_VERSION,
            true
        );
        
        // Get plugin settings
        $settings = get_option('ehl_settings');
        
        // Get order data
        $order_id = $this->get_current_order_id();
        $order_data = get_transient('ehl_order_data_' . $order_id);
        
        if (!$order_data) {
            return;
        }
        
        // Prepare callback URL
        $callback_url = !empty($settings['callback_url']) 
            ? $settings['callback_url'] 
            : home_url('?ehl_callback=1');
        
        // Localize script with configuration
        // IMPORTANT: Keep numbers as numbers, booleans as booleans for proper JSON encoding
        $config = array(
            'iframeURL' => esc_url($settings['iframe_url']),
            'USER_ID' => esc_js($settings['user_id']),
            'KEY' => esc_js($settings['key']),
            'customerOrderRef' => esc_js($order_data['customerOrderRef']),
            'callbackUrl' => esc_url($callback_url),
            'email' => sanitize_email($order_data['email']),
            'phone' => esc_js($order_data['phone']),
            'winamount' => floatval($order_data['winamount']), // Keep as number
            'customerNo' => esc_js($order_data['customerNo']),
            'show_second_toggle' => (bool) $settings['show_second_toggle'], // Keep as boolean
            'callbackGameFinished' => esc_js($settings['callback_game_finished'] ?? ''),
            'autoOpen' => (bool) $settings['auto_open'], // Keep as boolean
        );
        
        wp_localize_script('ehl-lottery-iframe', 'ehlLotteryConfig', $config);
    }
    
    /**
     * Add lottery HTML wrapper and button to footer
     */
    public function add_lottery_html() {
        // Only load on order received page
        if (!$this->should_load_lottery()) {
            return;
        }
        
        $settings = get_option('ehl_settings');
        $button_text = __('Try Your Luck - Win a Discount!', 'ehl-lottery-wc');
        
        ?>
        <!-- EHL Lottery Integration -->
        <div id="reactAppIframeWrapper" style="display: none;">
            <iframe id="reactAppIframe" frameborder="0" allowfullscreen></iframe>
        </div>
        
        <?php if (!$settings['auto_open']): ?>
        <div id="ehl-lottery-button-container" style="text-align: center; margin: 30px 0;">
            <button id="openIframe" class="button alt" style="padding: 15px 30px; font-size: 18px; cursor: pointer;">
                <?php echo esc_html($button_text); ?>
            </button>
        </div>
        <?php else: ?>
        <button id="openIframe" style="display: none;"></button>
        <?php endif; ?>
        <?php
    }
    
    /**
     * Check if lottery should be loaded on current page
     * 
     * @return bool
     */
    private function should_load_lottery() {
        // Check if we're on order received page
        if (!is_wc_endpoint_url('order-received')) {
            return false;
        }
        
        // Get order ID
        $order_id = $this->get_current_order_id();
        if (!$order_id) {
            return false;
        }
        
        // Check if lottery should be shown for this order
        $show_lottery = get_transient('ehl_show_lottery_' . $order_id);
        if (!$show_lottery) {
            return false;
        }
        
        // Check if settings are configured
        $settings = get_option('ehl_settings');
        if (empty($settings['user_id']) || empty($settings['key'])) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get current order ID from URL
     * 
     * @return int|null Order ID or null
     */
    private function get_current_order_id() {
        global $wp;
        
        if (!isset($wp->query_vars['order-received'])) {
            return null;
        }
        
        $order_id = absint($wp->query_vars['order-received']);
        
        return $order_id ? $order_id : null;
    }
}