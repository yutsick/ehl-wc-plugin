<?php
/**
 * Plugin Name: EHL Lottery for WooCommerce
 * Plugin URI: https://example.com
 * Description: Integrates lottery game with WooCommerce checkout
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://example.com
 * Text Domain: ehl-lottery-wc
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('EHL_VERSION', '1.0.0');
define('EHL_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('EHL_PLUGIN_URL', plugin_dir_url(__FILE__));
define('EHL_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Define iframe URL (can be changed here)
define('EHL_IFRAME_URL', 'https://stz-frontend.iogt-nto.se');

// Auto-open is always enabled
define('EHL_AUTO_OPEN', true);

/**
 * Declare HPOS (High-Performance Order Storage) compatibility
 */
add_action('before_woocommerce_init', function() {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
    }
});

/**
 * Main plugin class
 */
class EHL_Lottery_WooCommerce {
    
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
        // Check if WooCommerce is active
        add_action('plugins_loaded', array($this, 'init'));
        
        // Activation hook
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // Deactivation hook
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!$this->is_woocommerce_active()) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // Load text domain
        load_plugin_textdomain('ehl-lottery-wc', false, dirname(EHL_PLUGIN_BASENAME) . '/languages');
        
        // Include required files
        $this->include_files();
        
        // Initialize classes
        $this->init_classes();
    }
    
    /**
     * Include required files
     */
    private function include_files() {
        require_once EHL_PLUGIN_DIR . 'includes/class-admin-settings.php';
        require_once EHL_PLUGIN_DIR . 'includes/class-woocommerce-integration.php';
        require_once EHL_PLUGIN_DIR . 'includes/class-frontend-integration.php';
    }
    
    /**
     * Initialize classes
     */
    private function init_classes() {
        // Initialize admin settings
        if (is_admin()) {
            EHL_Admin_Settings::get_instance();
        }
        
        // Initialize WooCommerce integration
        EHL_WooCommerce_Integration::get_instance();
        
        // Initialize frontend integration
        EHL_Frontend_Integration::get_instance();
    }
    
    /**
     * Check if WooCommerce is active
     */
    private function is_woocommerce_active() {
        return class_exists('WooCommerce');
    }
    
    /**
     * Display notice if WooCommerce is not active
     */
    public function woocommerce_missing_notice() {
        ?>
        <div class="error">
            <p><?php _e('EHL Lottery for WooCommerce requires WooCommerce to be installed and active.', 'ehl-lottery-wc'); ?></p>
        </div>
        <?php
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Check if WooCommerce is active
        if (!$this->is_woocommerce_active()) {
            deactivate_plugins(EHL_PLUGIN_BASENAME);
            wp_die(__('EHL Lottery for WooCommerce requires WooCommerce to be installed and active.', 'ehl-lottery-wc'));
        }
        
        // Set default options
        $defaults = array(
            'user_id' => '',
            'key' => '',
            'show_second_toggle' => false,
            'callback_url' => '',
            'callback_game_finished' => '',
        );
        
        add_option('ehl_settings', $defaults);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Cleanup if needed
        delete_transient('ehl_lottery_triggered');
    }
}

/**
 * Initialize the plugin
 */
function ehl_init() {
    return EHL_Lottery_WooCommerce::get_instance();
}

// Start the plugin
ehl_init();