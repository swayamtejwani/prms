<?php
/**
 * Initialize the PRMS site from WP-CLI.
 *
 * @package PRMS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provision the initial PRMS pages, navigation and header links.
 */
class PRMS_Setup_Command {

	/**
	 * Set up a site using the active PRMS theme.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Report the planned changes without writing them.
	 *
	 * ## EXAMPLES
	 *
	 *     wp prms setup --dry-run
	 *     wp prms setup
	 *
	 * @param array $args Positional arguments.
	 * @param array $assoc_args Named arguments.
	 */
	public function __invoke( $args, $assoc_args ) {
		$dry_run = isset( $assoc_args['dry-run'] );

		$reading = array(
			'show_on_front'  => get_option( 'show_on_front' ),
			'page_on_front'  => (int) get_option( 'page_on_front' ),
			'page_for_posts' => (int) get_option( 'page_for_posts' ),
		);

		WP_CLI::log(
			sprintf(
				'Current Reading settings: show_on_front=%s, page_on_front=%d, page_for_posts=%d.',
				$reading['show_on_front'],
				$reading['page_on_front'],
				$reading['page_for_posts']
			)
		);

		if ( ! isset( get_registered_nav_menus()['primary'] ) ) {
			WP_CLI::error( 'The active theme does not register the primary menu location.' );
		}

		$titles = array(
			'home'             => 'Home',
			'about'            => 'About',
			'jobseekers'       => 'Jobseekers',
			'digitalmarketing' => 'Digitalmarketing',
			'blog'             => 'Blog',
			'faq'              => 'FAQ',
			'contact'          => 'Contact',
		);
		$pages        = $this->get_pages( $titles );
		$menu         = wp_get_nav_menu_object( 'Primary Menu' );
		$menu_id      = $menu ? (int) $menu->term_id : 0;
		$locations    = get_nav_menu_locations();
		$items        = $menu ? $this->get_menu_items( $menu_id ) : array();
		$services_url = home_url( '/#services' );

		$services = $this->find_services( $items, $services_url );
		$pages    = $this->create_pages( $titles, $pages, $dry_run );
		$this->setup_menu( $menu_id, $items, $locations, $pages, $services, $services_url, $dry_run );

		$desired_reading = array(
			'page_on_front'  => array( $pages['home'], 'Home' ),
			'page_for_posts' => array( $pages['blog'], 'Blog' ),
			'show_on_front'  => array( 'page', 'page' ),
		);
		foreach ( $desired_reading as $option => list( $value, $label ) ) {
			if ( $reading[ $option ] === $value && 0 !== $value ) {
				continue;
			}

			WP_CLI::log( sprintf( 'Set %s to %s.', $option, $label ) );
			if ( ! $dry_run && ! update_option( $option, $value ) && (string) get_option( $option ) !== (string) $value ) {
				WP_CLI::error( sprintf( 'Could not update %s.', $option ) );
			}
		}

		$this->setup_header_links( $pages, $dry_run );
		$this->setup_footer_menus( $pages, $dry_run );
		$this->setup_footer_settings( $dry_run );
		$this->setup_homepage_hero( $pages, $dry_run );
		$this->setup_homepage_trust_strip( $pages['home'], $dry_run );
		$this->setup_homepage_about( $pages, $dry_run );
		$this->setup_homepage_services( $pages['home'], $dry_run );
		$this->setup_homepage_audience( $pages, $dry_run );
		$this->setup_homepage_careers( $pages, $dry_run );
		$this->setup_homepage_final_cta( $pages, $dry_run );

		WP_CLI::success( $dry_run ? 'Dry run complete. No changes written by PRMS setup.' : 'PRMS setup complete.' );
	}

	/**
	 * Resolve existing top-level pages before making any changes.
	 *
	 * @param array $titles Page titles keyed by slug.
	 * @return array Page IDs keyed by slug, with zero for missing pages.
	 */
	private function get_pages( $titles ) {
		$pages = array();

		foreach ( $titles as $slug => $title ) {
			$page = get_page_by_path( $slug, OBJECT, array( 'page' ) );

			if ( $page && 'publish' !== $page->post_status ) {
				WP_CLI::error( sprintf( 'Page /%s (ID %d) has status %s. Resolve it before running setup.', $slug, $page->ID, $page->post_status ) );
			}

			if ( ! $page && $slug !== wp_unique_post_slug( $slug, 0, 'publish', 'page', 0 ) ) {
				WP_CLI::error( sprintf( 'Page slug /%s is unavailable. Resolve the conflict before running setup.', $slug ) );
			}

			$pages[ $slug ] = $page ? (int) $page->ID : 0;
		}

		return $pages;
	}

	/**
	 * Create missing published pages.
	 *
	 * @param array $titles Page titles keyed by slug.
	 * @param array $pages Page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 * @return array Page IDs keyed by slug.
	 */
	private function create_pages( $titles, $pages, $dry_run ) {
		foreach ( $titles as $slug => $title ) {
			if ( $pages[ $slug ] ) {
				WP_CLI::log( sprintf( 'Reuse /%s (ID %d).', $slug, $pages[ $slug ] ) );
				continue;
			}

			WP_CLI::log( sprintf( 'Create published page %s (/%s).', $title, $slug ) );
			if ( $dry_run ) {
				continue;
			}

			// Keep WordPress's automatic page insertion out of unrelated menus.
			$priority = has_action( 'transition_post_status', '_wp_auto_add_pages_to_menu' );
			if ( false !== $priority ) {
				remove_action( 'transition_post_status', '_wp_auto_add_pages_to_menu', $priority );
			}

			try {
				$page_id = wp_insert_post(
					array(
						'post_type'   => 'page',
						'post_status' => 'publish',
						'post_title'  => $title,
						'post_name'   => $slug,
					),
					true
				);
			} finally {
				if ( false !== $priority ) {
					add_action( 'transition_post_status', '_wp_auto_add_pages_to_menu', $priority, 3 );
				}
			}

			$this->require_id( $page_id, 'Could not create page ' . $slug );
			$pages[ $slug ] = (int) $page_id;
		}

		return $pages;
	}

	/**
	 * Identify an existing Services item by destination or label.
	 *
	 * @param array  $items Saved menu items.
	 * @param string $url Services destination.
	 * @return WP_Post|null Existing menu item.
	 */
	private function find_services( $items, $url ) {
		$by_label = null;
		foreach ( $items as $item ) {
			if ( 'custom' === $item->type && $url === $item->url ) {
				return $item;
			}
			if ( 0 === strcasecmp( trim( $item->title ), 'Services' ) && ! $by_label ) {
				$by_label = $item;
			}
		}

		return $by_label;
	}

	/**
	 * Read saved menu positions and include existing unpublished items.
	 *
	 * @param int $menu_id Navigation menu term ID.
	 * @return array Menu items.
	 */
	private function get_menu_items( $menu_id ) {
		$items = wp_get_nav_menu_items(
			$menu_id,
			array(
				'output'      => OBJECT,
				'post_status' => array( 'publish', 'draft' ),
			)
		);

		if ( false === $items ) {
			WP_CLI::error( 'Could not read items for menu #' . $menu_id . '.' );
		}

		return $items;
	}

	/**
	 * Fill and assign the primary menu while preserving existing items.
	 *
	 * @param int          $menu_id Navigation menu term ID.
	 * @param array        $items Saved menu items.
	 * @param array        $locations Assigned locations.
	 * @param array        $pages Page IDs keyed by slug.
	 * @param WP_Post|null $services Existing Services item.
	 * @param string       $services_url Services destination.
	 * @param bool         $dry_run Whether to preview changes.
	 */
	private function setup_menu( $menu_id, $items, $locations, $pages, $services, $services_url, $dry_run ) {
		$order    = array( 'home', 'about', 'services', 'jobseekers', 'digitalmarketing', 'blog', 'faq', 'contact' );
		$managed  = array();
		$current  = array();
		$position = 0;

		foreach ( $items as $item ) {
			$current[] = (int) $item->ID;
			$position = max( $position, (int) $item->menu_order );
		}

		if ( ! $menu_id ) {
			WP_CLI::log( 'Create Primary Menu.' );
			if ( ! $dry_run ) {
				$menu_id = wp_create_nav_menu( 'Primary Menu' );
				$this->require_id( $menu_id, 'Could not create Primary Menu' );
			}
		}

		foreach ( $order as $slug ) {
			$item = 'services' === $slug ? $services : $this->find_page_item( $items, $pages[ $slug ], $slug, $services );

			if ( $item ) {
				$this->prepare_menu_item( $item, 'services' === $slug ? $services_url : '', 'digitalmarketing' === $slug ? 'Digital Marketing' : '', $dry_run );
				$managed[ $slug ] = (int) $item->ID;
				continue;
			}

			WP_CLI::log( 'Add menu item for ' . $slug . '.' );

			// Negative IDs represent planned items only during a dry run.
			$item_id = -++$position;
			if ( ! $dry_run ) {
				$details = 'services' === $slug
					? array(
						'menu-item-title' => 'Services',
						'menu-item-url'   => $services_url,
						'menu-item-type'  => 'custom',
					)
					: array(
						'menu-item-object-id' => $pages[ $slug ],
						'menu-item-object'    => 'page',
						'menu-item-type'      => 'post_type',
					);

				if ( 'digitalmarketing' === $slug ) {
					$details['menu-item-title'] = 'Digital Marketing';
				}

				$item_id = wp_update_nav_menu_item(
					$menu_id,
					0,
					$details + array(
						'menu-item-status'   => 'publish',
						'menu-item-position' => $position,
					)
				);
				$this->require_id( $item_id, 'Could not add menu item for ' . $slug );
			}
			$managed[ $slug ] = (int) $item_id;
			$current[] = (int) $item_id;
		}

		// Reuse the managed items' existing slots so unrelated items retain their relative order.
		$ordered     = array_values( $managed );
		$managed_ids = array_fill_keys( $ordered, true );
		$desired     = array();
		$next        = 0;

		foreach ( $current as $id ) {
			$desired[] = isset( $managed_ids[ $id ] ) ? $ordered[ $next++ ] : $id;
		}

		if ( $desired !== $current ) {
			WP_CLI::log( 'Order the managed Primary Menu items, with Services between About and Jobseekers.' );
			if ( ! $dry_run ) {
				$this->save_menu_order( $menu_id, $desired );
			}
		}

		if ( ! $menu_id || (int) ( $locations['primary'] ?? 0 ) !== (int) $menu_id ) {
			WP_CLI::log( sprintf( 'Assign Primary Menu to primary (previous menu ID %d).', $locations['primary'] ?? 0 ) );
			if ( ! $dry_run ) {
				$locations['primary'] = (int) $menu_id;
				set_theme_mod( 'nav_menu_locations', $locations );

				if ( (int) ( get_nav_menu_locations()['primary'] ?? 0 ) !== (int) $menu_id ) {
					WP_CLI::error( 'Could not assign the primary menu location.' );
				}
			}
		}
	}

	/**
	 * Match a menu item by page ID or its equivalent custom URL.
	 *
	 * @param array        $items Saved menu items.
	 * @param int          $page_id Linked page ID.
	 * @param string       $slug Target page slug.
	 * @param WP_Post|null $services Reserved Services item.
	 * @return WP_Post|null Matching item.
	 */
	private function find_page_item( $items, $page_id, $slug, $services ) {
		$url          = $page_id ? get_permalink( $page_id ) : '';
		$home_url     = untrailingslashit( home_url( '/' ) );
		$destinations = $url && untrailingslashit( $url ) !== $home_url ? array( untrailingslashit( $url ) ) : array();
		$page_match   = null;
		$custom_match = null;

		if ( 'home' === $slug ) {
			$destinations[] = $home_url;
		}

		foreach ( $items as $item ) {
			if ( $services && (int) $item->ID === (int) $services->ID ) {
				continue;
			}
			$page_link = $page_id && 'post_type' === $item->type && 'page' === $item->object && $page_id === (int) $item->object_id;
			if ( $page_link ) {
				if ( ! $item->menu_item_parent && 'publish' === $item->post_status ) {
					return $item;
				}
				$page_match = $page_match ?? $item;
			} elseif ( 'custom' === $item->type && in_array( untrailingslashit( $item->url ), $destinations, true ) ) {
				$custom_match = $custom_match ?? $item;
			}
		}

		return $page_match ?? $custom_match;
	}

	/**
	 * Place managed links at the main menu level and normalize Services.
	 *
	 * @param WP_Post $item Existing item.
	 * @param string  $services_url Services destination when applicable.
	 * @param string  $label Required menu label when applicable.
	 * @param bool    $dry_run Whether to preview changes.
	 */
	private function prepare_menu_item( $item, $services_url, $label, $dry_run ) {
		$post = array();
		$meta = array();

		if ( 'publish' !== $item->post_status ) {
			$post['post_status'] = 'publish';
		}
		if ( $item->menu_item_parent ) {
			$meta['_menu_item_menu_item_parent'] = '0';
		}
		if ( $label && $label !== $item->post_title ) {
			$post['post_title'] = $label;
		}
		if ( $services_url ) {
			if ( 'Services' !== $item->post_title ) {
				$post['post_title'] = 'Services';
			}
			$custom_meta = array(
				'_menu_item_type'      => 'custom',
				'_menu_item_object'    => 'custom',
				'_menu_item_object_id' => (string) $item->ID,
				'_menu_item_url'       => $services_url,
			);
			foreach ( $custom_meta as $key => $value ) {
				if ( $value !== (string) get_post_meta( $item->ID, $key, true ) ) {
					$meta[ $key ] = $value;
				}
			}
		}

		if ( $post || $meta ) {
			WP_CLI::log( sprintf( 'Update managed menu item #%d (%s)%s.', $item->ID, $item->title, $services_url ? ' to point to ' . $services_url : ' for primary navigation' ) );
		}
		if ( $label && isset( $post['post_title'] ) ) {
			WP_CLI::log( sprintf( 'Set the navigation label to %s.', $label ) );
		}
		if ( $dry_run ) {
			return;
		}
		if ( $post ) {
			$this->require_id( wp_update_post( array( 'ID' => $item->ID ) + $post, true ), 'Could not update menu item #' . $item->ID );
		}
		foreach ( $meta as $key => $value ) {
			if ( ! update_post_meta( $item->ID, $key, wp_slash( $value ) ) && $value !== (string) get_post_meta( $item->ID, $key, true ) ) {
				WP_CLI::error( 'Could not update menu item #' . $item->ID . '.' );
			}
		}
	}

	/**
	 * Save menu order without rewriting menu item metadata.
	 *
	 * @param int   $menu_id Navigation menu term ID.
	 * @param array $desired Menu item IDs in order.
	 */
	private function save_menu_order( $menu_id, $desired ) {
		$positions = wp_list_pluck( $this->get_menu_items( $menu_id ), 'menu_order', 'ID' );

		foreach ( $desired as $index => $id ) {
			$position = $index + 1;
			if ( $position === (int) ( $positions[ $id ] ?? 0 ) ) {
				continue;
			}

			$this->require_id(
				wp_update_post( array( 'ID' => $id, 'menu_order' => $position ), true ),
				'Could not order menu item #' . $id
			);
		}
	}

	/**
	 * Fill empty ACF Link fields using their versioned field keys.
	 *
	 * @param array $pages Page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_header_links( $pages, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'get_field' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Header links were skipped.' );
			return;
		}

		$fields = array(
			'field_prms_header_find_job_link'    => array( 'Find a Job', 'jobseekers' ),
			'field_prms_header_hire_talent_link' => array( 'Hire Talent', 'contact' ),
		);

		foreach ( $fields as $key => list( $label, $slug ) ) {
			$existing = get_field( $key, 'option', false );
			if ( is_array( $existing ) ? array_filter( $existing ) : ! empty( $existing ) ) {
				WP_CLI::log( 'Keep configured header link ' . $label . '.' );
				continue;
			}

			WP_CLI::log( sprintf( 'Set header link %s to the %s page permalink.', $label, $slug ) );
			if ( $dry_run ) {
				continue;
			}

			$url = get_permalink( $pages[ $slug ] );
			if ( ! $url ) {
				WP_CLI::error( 'Could not resolve the permalink for /' . $slug . '.' );
			}

			$link = array( 'title' => $label, 'url' => $url, 'target' => '' );
			update_field( $key, $link, 'option' );
			$saved = get_field( $key, 'option', false );
			if ( ! is_array( $saved ) || $label !== ( $saved['title'] ?? null ) || $url !== ( $saved['url'] ?? null ) ) {
				WP_CLI::error( 'Could not save the ACF header link ' . $label . '.' );
			}
		}
	}

	/**
	 * Fill the footer menu locations and their missing items.
	 *
	 * @param array $pages Setup page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_footer_menus( $pages, $dry_run ) {
		$services = array();
		foreach ( array( 'Recruitment & Staffing', 'Executive Search', 'Contract Staffing', 'Payroll Management', 'HR Consulting' ) as $title ) {
			$services[ $title ] = array( 'url' => home_url( '/#services' ) );
		}

		$resources  = array();
		$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
		foreach ( array(
			'privacy-policy'       => 'Privacy Policy',
			'terms-of-service'     => 'Terms of Service',
			'sitemap'              => 'Sitemap',
			'grievance-redressal' => 'Grievance Redressal',
		) as $slug => $title ) {
			$page = 'privacy-policy' === $slug && $privacy_id ? get_post( $privacy_id ) : null;
			if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
				$page = get_page_by_path( $slug, OBJECT, array( 'page' ) );
			}
			$resources[ $title ] = $page && 'publish' === $page->post_status && get_permalink( $page->ID )
				? array( 'page' => (int) $page->ID )
				: array();
		}

		$menus = array(
			'footer_services'  => array( 'Footer Services', $services ),
			'footer_company'   => array(
				'Footer Company',
				array(
					'About Us'    => array( 'page' => $pages['about'] ),
					'Industries' => array( 'url' => home_url( '/#industries' ) ),
					'Careers'     => array( 'page' => $pages['jobseekers'] ),
					'Insights'    => array( 'page' => $pages['blog'] ),
					'Contact'     => array( 'page' => $pages['contact'] ),
				),
			),
			'footer_resources' => array( 'Footer Resources', $resources ),
		);

		$locations = get_nav_menu_locations();
		$changed   = false;
		foreach ( $menus as $location => list( $name, $links ) ) {
			$assigned = ! empty( $locations[ $location ] ) ? wp_get_nav_menu_object( (int) $locations[ $location ] ) : false;
			$menu     = $assigned ?: wp_get_nav_menu_object( $name );
			$menu_id  = $menu ? (int) $menu->term_id : 0;

			if ( ! $menu_id ) {
				WP_CLI::log( 'Create ' . $name . ' menu.' );
				if ( ! $dry_run ) {
					$menu_id = wp_create_nav_menu( $name );
					$this->require_id( $menu_id, 'Could not create ' . $name . ' menu' );
				}
			}

			$items = $menu_id ? $this->get_menu_items( $menu_id ) : array();
			foreach ( $links as $title => $destination ) {
				if ( $this->has_footer_item( $items, $title, $destination, 'footer_services' === $location ) ) {
					continue;
				}
				if ( ! $destination ) {
					WP_CLI::warning( 'No verified destination for ' . $title . '. Footer link skipped.' );
					continue;
				}

				WP_CLI::log( 'Add ' . $title . ' to ' . $name . '.' );
				if ( $dry_run ) {
					continue;
				}

				$item = isset( $destination['page'] )
					? array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $destination['page'],
					)
					: array(
						'menu-item-type' => 'custom',
						'menu-item-url'  => $destination['url'],
					);

				$this->require_id(
					wp_update_nav_menu_item(
						$menu_id,
						0,
						$item + array(
							'menu-item-title'  => wp_slash( $title ),
							'menu-item-status' => 'publish',
						)
					),
					'Could not add footer link ' . $title
				);
			}

			if ( ! $assigned ) {
				WP_CLI::log( 'Assign ' . $name . ' to ' . $location . '.' );
				$locations[ $location ] = (int) $menu_id;
				$changed                = true;
			}
		}

		if ( $changed && ! $dry_run ) {
			set_theme_mod( 'nav_menu_locations', $locations );
			if ( get_nav_menu_locations() !== $locations ) {
				WP_CLI::error( 'Could not assign the footer menu locations.' );
			}
		}
	}

	/**
	 * Match existing footer items without rewriting editor-managed items.
	 *
	 * @param array  $items Existing menu items.
	 * @param string $title Proposed label.
	 * @param array  $destination Verified destination.
	 * @param bool   $shared_url Whether distinct labels intentionally share a URL.
	 * @return bool Whether the item already exists.
	 */
	private function has_footer_item( $items, $title, $destination, $shared_url ) {
		$page_id = $destination['page'] ?? 0;
		$url     = $page_id ? get_permalink( $page_id ) : ( $destination['url'] ?? '' );

		foreach ( $items as $item ) {
			if ( 0 === strcasecmp( trim( wp_specialchars_decode( $item->title ) ), $title ) ) {
				return true;
			}

			if ( $shared_url ) {
				continue;
			}
			if ( $page_id && 'post_type' === $item->type && 'page' === $item->object && $page_id === (int) $item->object_id ) {
				return true;
			}
			if ( $url && untrailingslashit( $url ) === untrailingslashit( $item->url ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Store default footer copy for fields without a saved value.
	 *
	 * @param bool $dry_run Whether to preview changes.
	 */
	private function setup_footer_settings( $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Footer settings were skipped.' );
			return;
		}

		foreach ( prms_footer_defaults() as $name => $value ) {
			$option = 'options_' . $name;
			$stored = get_option( $option, null );
			if ( null !== $stored && ( is_bool( $value ) || '' !== trim( (string) $stored ) ) ) {
				continue;
			}

			WP_CLI::log( 'Set the default for ' . $name . '.' );
			if ( ! $dry_run ) {
				update_field( 'field_prms_' . $name, $value, 'option' );
				if ( (string) get_option( $option, null ) !== (string) $value ) {
					WP_CLI::error( 'Could not save the default for ' . $name . '.' );
				}
			}
		}
	}

	/**
	 * Seed the Trust Strip once on the Home page.
	 *
	 * @param int  $home_id Home page ID, or zero for a planned page.
	 * @param bool $dry_run Whether to preview changes.
	 */
	private function setup_homepage_trust_strip( $home_id, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage Trust Strip was skipped.' );
			return;
		}

		$field_key = 'field_prms_trust_items';
		$marker    = '_prms_trust_strip_initialized';
		if ( $home_id && ( metadata_exists( 'post', $home_id, 'trust_items' ) || metadata_exists( 'post', $home_id, $marker ) ) ) {
			return;
		}

		$field = acf_get_field( $field_key );
		if ( 'repeater' !== ( $field['type'] ?? '' ) ) {
			WP_CLI::error( 'The Homepage — Trust Strip repeater is unavailable. Check that ACF Local JSON is loading.' );
		}

		WP_CLI::log( 'Set the four initial homepage Trust Strip items.' );
		if ( $dry_run ) {
			return;
		}

		$items = array(
			array( 'field_prms_trust_icon' => 'calendar-check', 'field_prms_trust_label' => '12+ Years Experience' ),
			array( 'field_prms_trust_icon' => 'building', 'field_prms_trust_label' => '50+ Clients' ),
			array( 'field_prms_trust_icon' => 'users', 'field_prms_trust_label' => '1,500+ Candidates' ),
			array( 'field_prms_trust_icon' => 'map-pin', 'field_prms_trust_label' => '30+ Openings' ),
		);

		if ( ! update_field( $field_key, $items, $home_id ) ) {
			WP_CLI::error( 'Could not save the homepage Trust Strip.' );
		}

		// Keep the initialization record if the seeded repeater is later deleted.
		if ( ! update_post_meta( $home_id, $marker, 1 ) && ! metadata_exists( 'post', $home_id, $marker ) ) {
			WP_CLI::error( 'Could not record Trust Strip initialization.' );
		}
	}

	/**
	 * Fill unset ACF fields on the Home page.
	 *
	 * @param array $pages Setup page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_homepage_hero( $pages, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage hero fields were skipped.' );
			return;
		}

		$home_id = $pages['home'];
		foreach ( prms_hero_defaults() as $name => $value ) {
			$this->seed_homepage_field( $home_id, $name, $value, $dry_run );
		}

		foreach ( prms_hero_ctas() as $name => list( $title, $slug ) ) {
			if ( $home_id && metadata_exists( 'post', $home_id, $name ) ) {
				continue;
			}

			$link = prms_hero_page_link( $title, $pages[ $slug ] );
			if ( ! $link && ! $dry_run ) {
				WP_CLI::warning( 'No permalink available for the homepage hero link to ' . $slug . '.' );
				continue;
			}

			$this->seed_homepage_field( $home_id, $name, $link, $dry_run );
		}

		$media = array(
			'hero_video' => array( 'homepage-hero-video', prms_hero_video_asset(), 'video/mp4', __( 'PRMS Homepage Hero Video', 'prms' ) ),
			'hero_image' => array( 'homepage-hero-poster', prms_hero_image_asset(), 'image', __( 'PRMS Homepage Hero Poster', 'prms' ) ),
		);

		foreach ( $media as $field => list( $marker, $asset, $mime, $title ) ) {
			if ( $home_id && metadata_exists( 'post', $home_id, $field ) ) {
				continue;
			}

			$attachment = $this->find_seeded_media( $marker, $mime );

			if ( $attachment ) {
				WP_CLI::log( sprintf( 'Reuse attachment #%d for %s.', $attachment, $field ) );
			} elseif ( $asset ) {
				WP_CLI::log( 'Import ' . $asset . ' into the Media Library.' );
				$attachment = $dry_run ? 0 : $this->import_bundled_media( $asset, $home_id, $title, $marker );
			} else {
				WP_CLI::warning( 'No bundled asset available for ' . $field . '. Field skipped.' );
				continue;
			}

			$this->seed_homepage_field( $home_id, $field, $attachment, $dry_run );
		}
	}

	/**
	 * Fill unset ACF fields for the homepage About section.
	 *
	 * @param array $pages Setup page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_homepage_about( $pages, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage About PRMS fields were skipped.' );
			return;
		}

		$home_id = $pages['home'];
		foreach ( prms_about_defaults() as $name => $value ) {
			$this->seed_homepage_field( $home_id, $name, $value, $dry_run );
		}

		if ( ! $home_id || ! metadata_exists( 'post', $home_id, 'about_cta' ) ) {
			$link = prms_about_default_cta( $pages['about'] ?? 0 );
			if ( $link || ( $dry_run && array_key_exists( 'about', $pages ) && ! $pages['about'] ) ) {
				$this->seed_homepage_field( $home_id, 'about_cta', $link, $dry_run );
			} else {
				WP_CLI::warning( 'No About page permalink is available. Homepage About CTA was skipped.' );
			}
		}

		if ( $home_id && metadata_exists( 'post', $home_id, 'about_image' ) ) {
			return;
		}

		$marker     = 'homepage-about';
		$attachment = $this->find_seeded_media( $marker, 'image/jpeg' );
		$source     = get_theme_file_path( PRMS_ABOUT_IMAGE );
		if ( $attachment ) {
			WP_CLI::log( sprintf( 'Reuse attachment #%d for the About PRMS image.', $attachment ) );
		} elseif ( is_file( $source ) && is_readable( $source ) ) {
			WP_CLI::log( 'Import the original About PRMS image into the Media Library.' );
			if ( ! $dry_run ) {
				$attachment = $this->import_bundled_media( PRMS_ABOUT_IMAGE, $home_id, __( 'PRMS Homepage About', 'prms' ), $marker, prms_about_image_alt() );
			}
		} else {
			WP_CLI::warning( 'The bundled About PRMS image is unavailable. The About Image field was skipped.' );
			return;
		}

		$this->seed_homepage_field( $home_id, 'about_image', $attachment, $dry_run );
	}

	/**
	 * Seed the homepage Services fields and initialize the repeater only once.
	 *
	 * @param int  $home_id Home page ID, or zero when planned.
	 * @param bool $dry_run Whether to preview changes.
	 */
	private function setup_homepage_services( $home_id, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage Services fields were skipped.' );
			return;
		}

		$marker    = '_prms_services_initialized';
		$field_key = 'field_prms_services_items';
		$seed_rows = ! $home_id || ( ! metadata_exists( 'post', $home_id, 'services_items' ) && ! metadata_exists( 'post', $home_id, $marker ) );
		if ( $seed_rows && 'repeater' !== ( acf_get_field( $field_key )['type'] ?? '' ) ) {
			WP_CLI::error( 'The Homepage — Services repeater is unavailable. Check that ACF Local JSON is loading.' );
		}

		foreach ( prms_services_defaults() as $name => $value ) {
			$this->seed_homepage_field( $home_id, $name, $value, $dry_run );
		}

		if ( ! $seed_rows ) {
			return;
		}

		$items = array();
		foreach ( prms_service_defaults() as $row ) {
			$items[] = array(
				'field_prms_service_icon'          => $row['icon'],
				'field_prms_service_title'         => $row['title'],
				'field_prms_service_description'   => $row['description'],
				'field_prms_service_popup_content' => $row['popup_content'],
			);
		}

		$this->seed_homepage_field( $home_id, 'services_items', $items, $dry_run );
		if ( ! $dry_run && ! update_post_meta( $home_id, $marker, 1 ) && ! metadata_exists( 'post', $home_id, $marker ) ) {
			WP_CLI::error( 'Could not record Services initialization.' );
		}
	}

	/**
	 * Seed uninitialized audience panels without replacing editor changes.
	 *
	 * @param array $pages Managed page IDs by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_homepage_audience( $pages, $dry_run ) {
		if ( ! function_exists( 'update_field' ) ) {
			return;
		}

		foreach ( prms_audience_defaults() as $name => $defaults ) {
			if ( prms_audience_is_configured( $pages['home'], $name ) ) {
				continue;
			}

			$values = prms_audience_initial_values( $defaults, $pages[ $defaults['cta_page'] ] );
			$this->seed_homepage_field( $pages['home'], $name, $values, $dry_run );
		}
	}

	/**
	 * Seed unset Careers CTA fields and reuse the imported image on repeat runs.
	 *
	 * @param array $pages Setup page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_homepage_careers( $pages, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage Careers CTA fields were skipped.' );
			return;
		}

		$home_id = $pages['home'];
		foreach ( prms_careers_defaults() as $field => $value ) {
			$this->seed_homepage_field( $home_id, $field, $value, $dry_run );
		}

		$jobseekers_id = $pages['jobseekers'] ?? 0;
		foreach ( prms_careers_ctas() as $field => $label ) {
			if ( $home_id && metadata_exists( 'post', $home_id, $field ) ) {
				continue;
			}

			$link = prms_hero_page_link( $label, $jobseekers_id );
			if ( $link || ( $dry_run && isset( $pages['jobseekers'] ) && ! $jobseekers_id ) ) {
				$this->seed_homepage_field( $home_id, $field, $link, $dry_run );
			} else {
				WP_CLI::warning( 'No Jobseekers page permalink is available. Skipped ' . $field . '.' );
			}
		}

		if ( $home_id && metadata_exists( 'post', $home_id, 'careers_image' ) ) {
			return;
		}

		$marker     = 'homepage-careers';
		$attachment = $this->find_seeded_media( $marker, 'image/jpeg' );
		$source     = get_theme_file_path( PRMS_CAREERS_IMAGE );

		if ( $attachment ) {
			WP_CLI::log( sprintf( 'Reuse attachment #%d for the Careers CTA image.', $attachment ) );
		} elseif ( is_file( $source ) && is_readable( $source ) ) {
			WP_CLI::log( 'Import the original Careers CTA image into the Media Library.' );
			if ( ! $dry_run ) {
				$attachment = $this->import_bundled_media( PRMS_CAREERS_IMAGE, $home_id, __( 'PRMS Homepage Careers', 'prms' ), $marker, prms_careers_image_alt() );
			}
		} else {
			WP_CLI::warning( 'The bundled Careers CTA image is unavailable. The Section Image field was skipped.' );
			return;
		}

		$this->seed_homepage_field( $home_id, 'careers_image', $attachment, $dry_run );
	}

	/**
	 * Initialize unset Final CTA fields and keep a record of seeded feature rows.
	 *
	 * @param array $pages Setup page IDs keyed by slug.
	 * @param bool  $dry_run Whether to preview changes.
	 */
	private function setup_homepage_final_cta( $pages, $dry_run ) {
		if ( ! function_exists( 'acf_add_options_page' ) || ! function_exists( 'update_field' ) ) {
			WP_CLI::warning( 'ACF Pro is unavailable. Homepage Final CTA fields were skipped.' );
			return;
		}

		$home_id   = $pages['home'];
		$marker    = '_prms_final_cta_features_initialized';
		$defaults  = prms_final_cta_defaults();
		$seed_rows = ! $home_id || ( ! metadata_exists( 'post', $home_id, 'final_cta_features' ) && ! metadata_exists( 'post', $home_id, $marker ) );

		if ( $seed_rows && 'repeater' !== ( acf_get_field( 'field_prms_final_cta_features' )['type'] ?? '' ) ) {
			WP_CLI::error( 'The Homepage Final CTA repeater is unavailable. Check that ACF Local JSON is loading.' );
		}

		foreach ( array( 'final_cta_heading', 'final_cta_description' ) as $field ) {
			$this->seed_homepage_field( $home_id, $field, $defaults[ $field ], $dry_run );
		}

		if ( $seed_rows ) {
			$rows = array();
			foreach ( $defaults['final_cta_features'] as $row ) {
				$rows[] = array(
					'field_prms_final_cta_feature_title'       => $row['title'],
					'field_prms_final_cta_feature_description' => $row['description'],
				);
			}
			$this->seed_homepage_field( $home_id, 'final_cta_features', $rows, $dry_run );

			if ( ! $dry_run && ! update_post_meta( $home_id, $marker, 1 ) && ! metadata_exists( 'post', $home_id, $marker ) ) {
				WP_CLI::error( 'Could not record Final CTA feature initialization.' );
			}
		}

		$contact_id = $pages['contact'] ?? 0;
		foreach ( prms_final_cta_labels() as $field => $label ) {
			if ( $home_id && metadata_exists( 'post', $home_id, $field ) ) {
				continue;
			}

			$link = prms_hero_page_link( $label, $contact_id );
			if ( $link || ( $dry_run && isset( $pages['contact'] ) && ! $contact_id ) ) {
				$this->seed_homepage_field( $home_id, $field, $link, $dry_run );
			} else {
				WP_CLI::warning( 'No Contact page permalink is available. Skipped ' . $field . '.' );
			}
		}
	}

	/**
	 * Seed an ACF value only when its storage is absent.
	 *
	 * @param int    $home_id Home page ID.
	 * @param string $name Homepage field name.
	 * @param mixed  $value Default value.
	 * @param bool   $dry_run Whether to preview changes.
	 */
	private function seed_homepage_field( $home_id, $name, $value, $dry_run ) {
		if ( $home_id && metadata_exists( 'post', $home_id, $name ) ) {
			return;
		}

		WP_CLI::log( 'Set homepage field ' . $name . '.' );
		if ( ! $dry_run && ! update_field( 'field_prms_' . $name, $value, $home_id ) ) {
			WP_CLI::error( 'Could not save homepage field ' . $name . '.' );
		}
	}

	/**
	 * Find a previously seeded attachment with a usable URL.
	 *
	 * @param string $marker Stable attachment identifier.
	 * @param string $mime WordPress MIME type or category.
	 * @return int Attachment ID, or zero when unavailable.
	 */
	private function find_seeded_media( $marker, $mime ) {
		$attachments = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => $mime,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_prms_seed_asset',
				'meta_value'     => $marker,
			)
		);
		$attachment  = (int) ( $attachments[0] ?? 0 );

		return $attachment && wp_get_attachment_url( $attachment ) ? $attachment : 0;
	}

	/**
	 * Sideload a copy of bundled media without moving the theme source.
	 *
	 * @param string $asset Theme-relative media path.
	 * @param int    $home_id Home page ID.
	 * @param string $title Attachment title.
	 * @param string $marker Stable identifier for reuse.
	 * @param string $alt Default image alternative text.
	 * @return int Attachment ID.
	 */
	private function import_bundled_media( $asset, $home_id, $title, $marker, $alt = '' ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$source = get_theme_file_path( $asset );
		$name   = wp_basename( $source );
		$temp   = wp_tempnam( $name );

		if ( ! $temp ) {
			WP_CLI::error( 'Could not allocate a temporary file for ' . $asset . '.' );
		}

		$meta = array( '_prms_seed_asset' => $marker );
		if ( '' !== $alt ) {
			$meta['_wp_attachment_image_alt'] = $alt;
		}

		$attachment = false;
		try {
			if ( copy( $source, $temp ) ) {
				$attachment = media_handle_sideload(
					array(
						'name'     => $name,
						'tmp_name' => $temp,
						'error'    => 0,
						'size'     => filesize( $temp ),
					),
					$home_id,
					$title,
					array( 'meta_input' => $meta )
				);
			}
		} finally {
			if ( is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
		}

		$this->require_id( $attachment, 'Could not import ' . $asset );
		return (int) $attachment;
	}

	/**
	 * Stop on failed WordPress writes.
	 *
	 * @param int|WP_Error $result WordPress write result.
	 * @param string       $message Failure context.
	 */
	private function require_id( $result, $message ) {
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $message . ': ' . $result->get_error_message() );
		}
		if ( ! $result ) {
			WP_CLI::error( $message . '.' );
		}
	}
}

WP_CLI::add_command( 'prms setup', 'PRMS_Setup_Command' );
