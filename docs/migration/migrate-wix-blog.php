<?php
/**
 * Standalone PRMS Wix blog migration. Load only through WP-CLI --require.
 *
 * @package PRMS
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class PRMS_Wix_Blog_Migration {
	/**
	 * Inspect or migrate the PRMS Wix RSS feed.
	 *
	 * ## OPTIONS
	 *
	 * <feed>
	 * : Absolute path to blog-feed.xml.
	 *
	 * [--dry-run]
	 * : Inspect posts and report the plan without writing.
	 *
	 * [--verify]
	 * : Compare existing drafts, images and metadata against the source without writing.
	 *
	 * [--post=<slug>]
	 * : Select one post. Required for a single draft write.
	 *
	 * [--all-drafts]
	 * : Explicitly allow importing all 12 posts as drafts after review.
	 *
	 * [--author=<user>]
	 * : Existing WordPress user ID or login for Prashanth. Required for writes.
	 *
	 * [--map=<file>]
	 * : Write a new CSV mapping file after an actual import. Existing files are preserved.
	 *
	 * @param array $args Positional CLI arguments.
	 * @param array $options Named CLI arguments.
	 */
	public function __invoke( $args, $options ) {
		$verify = isset( $options['verify'] );
		$dry = $verify || isset( $options['dry-run'] );
		$one = $options['post'] ?? '';
		$map = $options['map'] ?? '';
		if ( ( $one && isset( $options['all-drafts'] ) ) || ( ! $dry && ! $one && ! isset( $options['all-drafts'] ) ) ) {
			WP_CLI::error( 'Choose --dry-run, --post=<slug> for one draft, or --all-drafts after explicit approval.' );
		}
		if ( $map && ( $dry || file_exists( $map ) || ! is_writable( dirname( $map ) ) ) ) {
			WP_CLI::error( '--map requires a write run and a new path in a writable directory.' );
		}

		try {
			$author = $this->author( $options['author'] ?? '', $dry );
			$posts  = $this->read_feed( $args[0] );
			if ( $one ) {
				$posts = array_filter( $posts, static function ( $post ) use ( $one ) {
					return $one === $post['slug'];
				} );
				if ( ! $posts ) {
					throw new RuntimeException( 'The requested post slug was not found in the feed.' );
				}
			}

			WP_CLI::log( sprintf( '%s %d post(s) on %s.', $dry ? 'Inspecting' : 'Importing drafts for', count( $posts ), home_url( '/' ) ) );
			$mapping = array();
			foreach ( $posts as $post ) {
				$body = $this->article( $post['url'] );
				$id   = $this->existing_post( $post );
				$featured = $post['featured'] ? $this->image_source( $post['featured'], $post['url'] ) : '';
				WP_CLI::log( sprintf( '[%s] %s | %s UTC | %d inline images, %s featured image, %d categories, %d tags | %s',
					$post['id'], $post['title'], $post['gmt'], count( $body['images'] ), $featured ? 'has' : 'no',
					count( $body['categories'] ), count( $body['tags'] ), $id ? 'existing post #' . $id : ( $dry ? 'would create draft' : 'creating draft' ) ) );
				if ( $verify ) {
					$this->verify_draft( $id, $post, $body, $featured, $author );
					continue;
				}
				if ( $dry ) {
					continue;
				}
				if ( ! $id ) {
					$id = $this->insert( $post, $body, $featured, $author );
				}

				require_once ABSPATH . 'wp-admin/includes/post.php';
				list( $sample, $slug ) = get_sample_permalink( $id );
				$new_url = str_replace( array( '%postname%', '%pagename%' ), $slug, $sample );
				$mapping[] = array(
					$post['title'], $post['url'], $slug, $new_url, $post['gmt'] . ' UTC',
					get_post_meta( $id, '_prms_wix_seo_title', true ),
					get_post_meta( $id, '_prms_wix_seo_description', true ),
					get_post_status( $id ),
					'301 from old URL to confirmed published URL',
				);
				WP_CLI::log( sprintf( 'URL mapping: %s -> %s (post #%d; review before redirects)', $post['url'], $new_url, $id ) );
			}
			if ( $map ) {
				$this->write_map( $map, $mapping );
			}
		} catch ( RuntimeException $error ) {
			WP_CLI::error( $error->getMessage() );
		}

		if ( $verify ) {
			WP_CLI::success( 'Verification complete. No posts, attachments or terms were written.' );
		} else {
			WP_CLI::success( $dry ? 'Dry run complete. No posts, attachments or terms were written.' : 'Draft import complete. Review before publishing or enabling redirects.' );
		}
	}

	private function author( $reference, $dry ) {
		if ( '' === $reference && $dry ) {
			WP_CLI::log( 'No author mapping selected. Provide --author before writing drafts.' );
			return 0;
		}
		$user = ctype_digit( $reference ) ? get_user_by( 'id', (int) $reference ) : get_user_by( 'login', $reference );
		if ( ! $user || ! user_can( $user, 'edit_posts' ) ) {
			throw new RuntimeException( 'Map Prashanth to an existing WordPress author or editor with --author=<ID or login>.' );
		}
		WP_CLI::log( 'Mapped Prashanth to WordPress user #' . $user->ID . '.' );
		return (int) $user->ID;
	}

	private function read_feed( $path ) {
		$xml = is_readable( $path ) ? simplexml_load_file( $path, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING ) : false;
		if ( ! $xml || 12 !== count( $xml->channel->item ) ) {
			throw new RuntimeException( 'Expected the supplied RSS feed with exactly 12 posts.' );
		}
		$posts = array();
		$slugs = array();
		foreach ( $xml->channel->item as $item ) {
			$url = trim( (string) $item->link );
			$id  = trim( (string) $item->guid );
			$author = trim( (string) $item->children( 'http://purl.org/dc/elements/1.1/' )->creator );
			if ( ! preg_match( '~^https://www\.prms\.co\.in/post/([a-z0-9-]+)$~D', $url, $slug ) ||
				! preg_match( '/^[a-f0-9]{24}$/D', $id ) ||
				isset( $posts[ $id ] ) || isset( $slugs[ $slug[1] ] ) || 'Prashanth' !== $author || ! trim( (string) $item->title ) ) {
				throw new RuntimeException( 'Unexpected post identity, duplicate entry, or unmapped author in the RSS feed.' );
			}
			$date = date_create_immutable( (string) $item->pubDate );
			if ( ! $date || ! trim( (string) $item->pubDate ) ) {
				throw new RuntimeException( 'Invalid publication date for Wix post ' . $id );
			}
			$slugs[ $slug[1] ] = true;
			$posts[ $id ] = array(
				'id'       => $id,
				'url'      => $url,
				'slug'     => $slug[1],
				'title'    => trim( (string) $item->title ),
				'excerpt'  => trim( (string) $item->description ),
				'gmt'      => $date->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ),
				'featured' => (string) $item->enclosure['url'],
				'categories' => $this->terms( array_map( 'strval', iterator_to_array( $item->category, false ) ) ),
			);
		}
		return $posts;
	}

	private function article( $url ) {
		$response = wp_safe_remote_get( $url, array( 'timeout' => 25, 'redirection' => 0, 'limit_response_size' => 8 * MB_IN_BYTES ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			throw new RuntimeException( 'Could not fetch the Wix article: ' . $url );
		}
		$document = new DOMDocument();
		$document->loadHTML( '<?xml encoding="UTF-8">' . wp_remote_retrieve_body( $response ), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
		$xpath = new DOMXPath( $document );
		$matches = $xpath->query( '//article[@data-hook="post"]//section[@data-hook="post-description"]' );
		if ( 1 !== $matches->length || strlen( trim( $matches->item( 0 )->textContent ) ) < 100 ) {
			throw new RuntimeException( 'Could not identify one complete Wix Ricos article body: ' . $url );
		}
		$node = $matches->item( 0 );
		$meta = array();
		foreach ( $xpath->query( '//head/meta[@content]' ) as $entry ) {
			$key = $entry->getAttribute( 'property' ) ?: $entry->getAttribute( 'name' );
			$meta[ strtolower( $key ) ][] = trim( $entry->getAttribute( 'content' ) );
		}
		$schema = array();
		foreach ( $xpath->query( '//head/script[@type="application/ld+json"]' ) as $entry ) {
			$data = json_decode( $entry->textContent, true );
			if ( is_array( $data ) && 'BlogPosting' === ( $data['@type'] ?? '' ) ) {
				$schema = $data;
				break;
			}
		}
		$images = array();
		$html   = $this->clean_children( $node, $url, $images );
		return array(
			'html'        => wp_kses_post( $html ),
			'images'      => $images,
			'seo_title'   => trim( $xpath->evaluate( 'string(//head/title)' ) ) ?: ( $meta['og:title'][0] ?? $schema['headline'] ?? '' ),
			'seo_desc'    => $meta['description'][0] ?? $meta['og:description'][0] ?? $schema['description'] ?? '',
			'categories'  => $this->terms( array_merge( $meta['article:section'] ?? array(), (array) ( $schema['articleSection'] ?? array() ) ) ),
			'tags'        => $this->terms( array_merge( $meta['article:tag'] ?? array(), $meta['keywords'] ?? array(), (array) ( $schema['keywords'] ?? array() ) ) ),
		);
	}

	private function terms( $values ) {
		return array_values( array_unique( array_filter( array_map( 'sanitize_text_field', explode( ',', implode( ',', $values ) ) ) ) ) );
	}

	private function clean_children( $parent, $url, &$images ) {
		$html = '';
		$allowed = array( 'p', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote', 'pre', 'code', 'a', 'figure', 'figcaption', 'table', 'thead', 'tbody', 'tr', 'td', 'th', 'sup', 'sub' );
		foreach ( $parent->childNodes as $child ) {
			if ( $child instanceof DOMText ) {
				$html .= htmlspecialchars( $child->nodeValue, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8' );
				continue;
			}
			if ( ! $child instanceof DOMElement || in_array( $child->tagName, array( 'script', 'style', 'nav', 'aside', 'footer', 'button', 'svg', 'noscript', 'iframe', 'form' ), true ) ) {
				continue;
			}

			$tag = $child->tagName;
			if ( 'img' === $tag ) {
				$raw = $child->getAttribute( 'src' ) ?: $child->getAttribute( 'data-src' );
				$source = $this->image_source( $raw, $url );
				$token  = 'https://prms-migration.invalid/image/' . count( $images );
				$alt    = sanitize_text_field( $child->getAttribute( 'alt' ) );
				$images[ $token ] = array( 'url' => $source, 'alt' => $alt );
				$html .= '<img src="' . esc_url( $token ) . '" alt="' . esc_attr( $alt ) . '">';
				continue;
			}
			if ( 'br' === $tag || 'hr' === $tag ) {
				$html .= '<' . $tag . '>';
				continue;
			}

			$inner = $this->clean_children( $child, $url, $images );
			if ( 'h1' === $tag ) {
				$tag = 'h2';
			}
			if ( ! in_array( $tag, $allowed, true ) ) {
				$html .= $inner;
				continue;
			}
			if ( ! trim( $inner ) ) {
				continue;
			}
			$attributes = '';
			if ( 'a' === $tag && $child->hasAttribute( 'href' ) ) {
				$attributes = ' href="' . esc_url( WP_Http::make_absolute_url( $child->getAttribute( 'href' ), $url ) ) . '"';
			}
			if ( 'ol' === $tag && ctype_digit( $child->getAttribute( 'start' ) ) ) {
				$attributes = ' start="' . (int) $child->getAttribute( 'start' ) . '"';
			}
			$html .= '<' . $tag . $attributes . '>' . $inner . '</' . $tag . '>';
		}
		return $html;
	}

	private function image_source( $url, $base ) {
		$parts = wp_parse_url( WP_Http::make_absolute_url( $url, $base ) );
		if ( 'https' !== ( $parts['scheme'] ?? '' ) || 'static.wixstatic.com' !== ( $parts['host'] ?? '' ) ||
			isset( $parts['port'] ) || ! preg_match( '#^/media/([a-zA-Z0-9._~%-]+)(?:/|$)#D', $parts['path'] ?? '', $match ) ) {
			throw new RuntimeException( 'Unexpected inline or featured image source in ' . $base );
		}
		// Strip the Wix resize and crop suffix so variants share one attachment.
		return 'https://static.wixstatic.com/media/' . rawurlencode( rawurldecode( $match[1] ) );
	}

	private function existing_post( $post ) {
		$matches = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => array_keys( get_post_stati() ),
			'posts_per_page' => 2,
			'fields'         => 'ids',
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => '_prms_wix_post_id', 'value' => $post['id'] ),
				array( 'key' => '_prms_wix_post_url', 'value' => $post['url'] ),
			),
		) );
		if ( count( $matches ) > 1 ) {
			throw new RuntimeException( 'Multiple WordPress posts already match ' . $post['url'] );
		}
		if ( ! $matches && $post['slug'] !== wp_unique_post_slug( $post['slug'], 0, 'publish', 'post', 0 ) ) {
			throw new RuntimeException( 'The requested slug is already reserved: ' . $post['slug'] );
		}
		return (int) ( $matches[0] ?? 0 );
	}

	private function find_media( $url ) {
		$found = get_posts( array(
			'post_type' => 'attachment', 'post_status' => array( 'inherit', 'trash' ), 'fields' => 'ids', 'posts_per_page' => 2,
			'meta_key' => '_prms_wix_media_source', 'meta_value' => $url,
		) );
		if ( count( $found ) > 1 || ( $found && 'trash' === get_post_status( $found[0] ) ) ) {
			throw new RuntimeException( 'Review duplicate or trashed attachments for ' . $url );
		}
		return (int) ( $found[0] ?? 0 );
	}

	private function media( $url, $alt ) {
		$existing = $this->find_media( $url );
		if ( $existing ) {
			WP_CLI::log( sprintf( 'Reuse media #%d for %s', $existing, $url ) );
			return $existing;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$temp = download_url( $url, 25 );
		if ( is_wp_error( $temp ) ) {
			throw new RuntimeException( 'Image download failed: ' . $url . ' (' . $temp->get_error_message() . ')' );
		}
		try {
			$type = wp_get_image_mime( $temp );
			$extensions = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif' );
			if ( ! isset( $extensions[ $type ] ) ) {
				throw new RuntimeException( 'Unsupported downloaded image format: ' . $url );
			}
			$id = media_handle_sideload(
				array( 'name' => sanitize_file_name( pathinfo( rawurldecode( basename( $url ) ), PATHINFO_FILENAME ) ) . '.' . $extensions[ $type ], 'tmp_name' => $temp, 'error' => 0, 'size' => filesize( $temp ) ),
				0,
				null,
				array( 'meta_input' => array( '_prms_wix_media_source' => $url, '_wp_attachment_image_alt' => $alt ) )
			);
		} finally {
			if ( is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
		}
		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( 'WordPress could not import image: ' . $url . ( is_wp_error( $id ) ? ' (' . $id->get_error_message() . ')' : '' ) );
		}
		WP_CLI::log( sprintf( 'Imported media #%d from %s', $id, $url ) );
		return (int) $id;
	}

	private function insert( $post, $body, $featured, $author ) {
		$urls = array();
		foreach ( $body['images'] as $token => $image ) {
			$url = wp_get_attachment_url( $this->media( $image['url'], $image['alt'] ) );
			if ( ! $url ) {
				throw new RuntimeException( 'Could not resolve a local image URL: ' . $image['url'] );
			}
			$urls[ $token ] = esc_url( $url );
		}
		$thumbnail = $featured ? $this->media( $featured, '' ) : 0;
		$id = wp_insert_post( wp_slash( array(
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_author'   => $author,
			'post_title'    => $post['title'],
			'post_name'     => $post['slug'],
			'post_date_gmt' => $post['gmt'],
			'post_date'     => get_date_from_gmt( $post['gmt'] ),
			'post_excerpt'  => $post['excerpt'],
			'post_content'  => strtr( $body['html'], $urls ),
			'meta_input'    => array(
				'_prms_wix_post_id'         => $post['id'],
				'_prms_wix_post_url'        => $post['url'],
				'_prms_wix_seo_title'       => $body['seo_title'],
				'_prms_wix_seo_description' => $body['seo_desc'],
			),
		) ), true );
		if ( is_wp_error( $id ) || ! $id ) {
			throw new RuntimeException( 'Could not insert WordPress draft for ' . $post['url'] . ( is_wp_error( $id ) ? ' (' . $id->get_error_message() . ')' : '' ) );
		}
		if ( $thumbnail && ! set_post_thumbnail( $id, $thumbnail ) ) {
			WP_CLI::warning( 'Review featured image assignment on draft #' . $id );
		}
		foreach ( array( 'category' => array_unique( array_merge( $post['categories'], $body['categories'] ) ), 'post_tag' => $body['tags'] ) as $taxonomy => $names ) {
			if ( $names && is_wp_error( wp_set_object_terms( $id, $names, $taxonomy ) ) ) {
				WP_CLI::warning( 'Review ' . $taxonomy . ' assignment on draft #' . $id );
			}
		}
		return (int) $id;
	}

	private function write_map( $path, $rows ) {
		$file = fopen( $path, 'xb' );
		if ( ! $file ) {
			throw new RuntimeException( 'Could not create the redirect mapping file.' );
		}
		try {
			$header = array( 'original_title', 'original_wix_url', 'wordpress_slug', 'proposed_wordpress_url', 'original_publication_date', 'seo_title', 'meta_description', 'migration_status', 'required_redirect' );
			foreach ( array_merge( array( $header ), $rows ) as $row ) {
				if ( false === fputcsv( $file, $row, ',', '"', '' ) ) {
					throw new RuntimeException( 'Could not write the redirect mapping file.' );
				}
			}
		} finally {
			fclose( $file );
		}
	}

	private function verified_image( $url ) {
		$id   = $this->find_media( $url );
		$file = $id ? get_attached_file( $id ) : false;
		if ( ! $file || ! is_readable( $file ) || ! wp_get_image_mime( $file ) || ! wp_get_attachment_url( $id ) ) {
			throw new RuntimeException( 'Missing or unreadable WordPress image for ' . $url );
		}
		return $id;
	}

	private function verify_draft( $id, $source, $body, $featured, $author ) {
		$draft = $id ? get_post( $id ) : null;
		if ( ! $draft || 'draft' !== $draft->post_status || $source['title'] !== $draft->post_title ||
			$source['slug'] !== $draft->post_name || $source['gmt'] !== $draft->post_date_gmt ||
			get_date_from_gmt( $source['gmt'] ) !== $draft->post_date || $source['excerpt'] !== $draft->post_excerpt ||
			( $author && $author !== (int) $draft->post_author ) ||
			$source['id'] !== get_post_meta( $id, '_prms_wix_post_id', true ) ||
			$source['url'] !== get_post_meta( $id, '_prms_wix_post_url', true ) ) {
			throw new RuntimeException( 'Draft metadata does not match the source: ' . $source['url'] );
		}

		if ( ! $body['seo_title'] || ! $body['seo_desc'] ||
			$body['seo_title'] !== get_post_meta( $id, '_prms_wix_seo_title', true ) ||
			$body['seo_desc'] !== get_post_meta( $id, '_prms_wix_seo_description', true ) ) {
			throw new RuntimeException( 'Missing or different SEO metadata on draft #' . $id );
		}

		$urls = array();
		foreach ( $body['images'] as $token => $image ) {
			$urls[ $token ] = esc_url( wp_get_attachment_url( $this->verified_image( $image['url'] ) ) );
		}
		if ( strtr( $body['html'], $urls ) !== $draft->post_content ||
			preg_match( '~<script\b|data-(?:hook|ricos-)|<img\b[^>]+wixstatic\.com~i', $draft->post_content ) ) {
			throw new RuntimeException( 'Draft content differs from the cleaned source or contains Wix markup: #' . $id );
		}
		if ( $featured && $this->verified_image( $featured ) !== (int) get_post_thumbnail_id( $id ) ) {
			throw new RuntimeException( 'Featured image does not match on draft #' . $id );
		}

		WP_CLI::log( sprintf( 'Verified draft #%d: article body, date, slug, excerpt, author, SEO, and local images.', $id ) );
	}
}

WP_CLI::add_command( 'prms-migrate wix', 'PRMS_Wix_Blog_Migration' );
