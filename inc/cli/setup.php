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
			WP_CLI::error( 'Could not read Primary Menu items.' );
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
