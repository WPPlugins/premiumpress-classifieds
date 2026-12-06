<?php
/**
 * Bootstrap. Decides once the theme has loaded whether to run or stand aside.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPClassifieds_Plugin {

	/** Bump to force a one-time rewrite flush after the rules change. */
	const FLUSH_VERSION = '1';
	const FLUSH_OPT     = 'ppclassifieds_rewrite_version';

	/** @var PPClassifieds_Plugin|null */
	private static $instance = null;

	/** @var bool True once this plugin has taken charge of the site's listings. */
	private static $running = false;

	public static function running(): bool {
		return self::$running;
	}

	public static function instance(): PPClassifieds_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'after_setup_theme', array( $this, 'boot' ), 1 );
	}

	public function boot(): void {
		if ( PPClassifieds_Compat::theme_active() ) {
			PPClassifieds_Compat::register_paused_notice();
			return;
		}
		// Only one PremiumPress listings plugin can run at a time: they share the same
		// listings, so the first one loaded stays in charge and the others stand aside.
		if ( PPClassifieds_Compat::sibling_active() ) {
			PPClassifieds_Compat::register_sibling_notice();
			return;
		}
		self::$running = true;

		( new PPClassifieds_Post_Types() )->register();
		( new PPClassifieds_Ads() )->register();
		( new PPClassifieds_Meta() )->register();
		( new PPClassifieds_Settings() )->register();
		( new PPClassifieds_Frontend() )->register();
		( new PPClassifieds_Listings_Grid() )->register();
		( new PPClassifieds_Geo() )->register();
		( new PPClassifieds_Map() )->register();
		( new PPClassifieds_Search() )->register();
		( new PPClassifieds_Emails() )->register();
		( new PPClassifieds_Lifecycle() )->register();
		( new PPClassifieds_Submit() )->register();
		( new PPClassifieds_Engage() )->register();
		( new PPClassifieds_Wizard() )->register();

		add_action( 'init', array( $this, 'maybe_flush' ), 999 );
		// Sites that had the plugin before profiles existed record theirs too.
		add_action( 'admin_init', array( 'PPClassifieds_Profiles', 'remember_single' ) );
		// Coming back from a PremiumPress theme: our rules need rebuilding.
		add_action( 'after_switch_theme', array( __CLASS__, 'request_flush' ) );
	}

	public function maybe_flush(): void {
		if ( get_option( self::FLUSH_OPT ) === self::FLUSH_VERSION ) {
			return;
		}
		flush_rewrite_rules( false );
		update_option( self::FLUSH_OPT, self::FLUSH_VERSION );
	}

	public static function request_flush(): void {
		delete_option( self::FLUSH_OPT );
	}

	public static function activate(): void {
		self::request_flush();
		// Only when this plugin will be in charge: no PremiumPress theme and no other
		// PremiumPress listings plugin already running.
		if ( ! PPClassifieds_Compat::theme_active() && ! PPClassifieds_Compat::sibling_active() ) {
			PPClassifieds_Ads::activate();
			PPClassifieds_Profiles::remember_single();
			PPClassifieds_Pages::ensure();
			PPClassifieds_Lifecycle::schedule();
			set_transient( PPClassifieds_Settings::REDIRECT_T, 1, MINUTE_IN_SECONDS );
		}
	}

	public static function deactivate(): void {
		// Listings stay in the database (a PremiumPress theme can use them); only our
		// URLs go, so drop the rules that pointed at them.
		delete_option( self::FLUSH_OPT );
		flush_rewrite_rules( false );
		PPClassifieds_Lifecycle::unschedule();
	}
}
