<?php
/**
 * Published-content lookup for the admin target picker.
 *
 * The asset dropdown is populated from the site's actual navigation menu(s) —
 * pages and posts — so it stays in sync with the real website navigation, then
 * supplemented with any remaining published pages and posts (sorted by title)
 * so nothing is hidden. Picking an item only prefills the editable URL field;
 * manual URLs remain fully supported.
 *
 * @package QrCombinator
 */

namespace QrCombinator\Admin;

defined( 'ABSPATH' ) || exit;

final class PageList {

	/**
	 * Fetch the items for the target dropdown: navigation-menu items first
	 * (in menu order, using their nav labels), then any remaining published
	 * pages/posts not already listed.
	 *
	 * @return array<int,array{id:int,title:string,url:string,type:string}>
	 */
	public static function published_pages(): array {
		$seen   = array();
		$result = array();

		foreach ( self::menu_items() as $item ) {
			if ( ! isset( $seen[ $item['id'] ] ) ) {
				$seen[ $item['id'] ] = true;
				$result[]            = $item;
			}
		}

		foreach ( self::all_pages() as $item ) {
			if ( ! isset( $seen[ $item['id'] ] ) ) {
				$seen[ $item['id'] ] = true;
				$result[]            = $item;
			}
		}

		return $result;
	}

	/**
	 * Collect page/post items from the site's navigation menu(s), in menu order.
	 *
	 * @return array<int,array{id:int,title:string,url:string,type:string}>
	 */
	private static function menu_items(): array {
		$menus = wp_get_nav_menus();

		if ( empty( $menus ) || is_wp_error( $menus ) ) {
			return array();
		}

		$result = array();

		foreach ( $menus as $menu ) {
			$items = wp_get_nav_menu_items( $menu );

			if ( empty( $items ) || is_wp_error( $items ) ) {
				continue;
			}

			foreach ( $items as $item ) {
				if ( 'post_type' !== $item->type || ! in_array( $item->object, array( 'page', 'post' ), true ) ) {
					continue;
				}

				if ( 'publish' !== get_post_status( $item->object_id ) ) {
					continue;
				}

				$title = ( isset( $item->title ) && '' !== $item->title )
					? $item->title
					: get_the_title( $item->object_id );

				if ( '' === $title ) {
					continue;
				}

				$result[] = array(
					'id'    => (int) $item->object_id,
					'title' => $title,
					'url'   => get_permalink( $item->object_id ),
					'type'  => (string) $item->object,
				);
			}
		}

		return $result;
	}

	/**
	 * Fetch all published pages and posts (fallback / supplement), sorted by title.
	 *
	 * @return array<int,array{id:int,title:string,url:string,type:string}>
	 */
	private static function all_pages(): array {
		$posts = get_posts( array(
			'post_type'   => array( 'page', 'post' ),
			'post_status' => 'publish',
			'numberposts' => -1,
			'orderby'     => 'title',
			'order'       => 'ASC',
		) );

		$result = array();

		foreach ( $posts as $page ) {
			$title = get_the_title( $page );

			if ( '' === $title ) {
				continue;
			}

			$result[] = array(
				'id'    => (int) $page->ID,
				'title' => $title,
				'url'   => get_permalink( $page ),
				'type'  => (string) $page->post_type,
			);
		}

		return $result;
	}
}
