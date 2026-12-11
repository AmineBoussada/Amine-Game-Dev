<?php
/**
 * Landing page configuration: validation and normalisation. Pure function,
 * unit-tested; normalize() is idempotent. Unknown keys are dropped, text is
 * cleaned, images need alt text, videos must come from an allowed host.
 *
 * Shape:
 *   schema 1, template, sections[{id,type,visible,data}],
 *   form{form_id}, cta{label}, offers{preselect}, seo{title,description}
 *
 * The order form section always exists and is always visible: a landing
 * page must stay orderable.
 *
 * @package DecoStore
 */

namespace DecoStore\Landing;

use DecoStore\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Config schema.
 */
class LandingConfig {

	const SCHEMA       = 1;
	const MAX_SECTIONS = 30;

	/**
	 * Allowed video URL patterns (YouTube, Vimeo).
	 *
	 * @return string[]
	 */
	public static function video_patterns() {
		return array(
			'~^https://(www\.)?youtube\.com/watch\?v=([A-Za-z0-9_-]{6,20})(&[^\s<>"]*)?$~',
			'~^https://youtu\.be/([A-Za-z0-9_-]{6,20})$~',
			'~^https://(www\.)?youtube\.com/shorts/([A-Za-z0-9_-]{6,20})$~',
			'~^https://(www\.)?vimeo\.com/(\d{3,12})$~',
		);
	}

	/**
	 * Embed URL for an allowed video URL ('' when not allowed).
	 *
	 * @param string $url URL.
	 * @return string
	 */
	public static function video_embed( $url ) {
		foreach ( self::video_patterns() as $i => $re ) {
			if ( preg_match( $re, (string) $url, $m ) ) {
				return 3 === $i ? 'https://player.vimeo.com/video/' . $m[2] : 'https://www.youtube-nocookie.com/embed/' . ( 1 === $i ? $m[1] : $m[2] );
			}
		}
		return '';
	}

	/**
	 * Default configuration for a template (content sections empty).
	 *
	 * @param string $template Template id.
	 * @return array
	 */
	public static function defaults( $template = TemplateRegistry::DEFAULT_ID ) {
		$template = TemplateRegistry::exists( $template ) ? $template : TemplateRegistry::DEFAULT_ID;
		$sections = array();
		foreach ( TemplateRegistry::all()[ $template ]['order'] as $i => $type ) {
			$sections[] = array(
				'id'      => 's' . ( $i + 1 ),
				'type'    => $type,
				'visible' => true,
				'data'    => array(),
			);
		}
		return self::normalize(
			array(
				'template' => $template,
				'sections' => $sections,
			)
		)['config'];
	}

	/**
	 * Does the page show the details tabs?
	 *
	 * @param array $sections Sections.
	 * @return bool
	 */
	public static function has_visible_tabs( array $sections ) {
		foreach ( $sections as $s ) {
			if ( 'details_tabs' === $s['type'] && ! empty( $s['visible'] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Is this section already shown inside the details tabs (description,
	 * reviews, attribute-only specifications)? Then it is not shown twice.
	 *
	 * @param array $section Section.
	 * @return bool
	 */
	public static function covered_by_tabs( array $section ) {
		if ( in_array( $section['type'], array( 'description', 'reviews' ), true ) ) {
			return true;
		}
		return 'specs' === $section['type'] && empty( $section['data']['rows'] );
	}

	/**
	 * Deco pages made before 0.13.4 have the trust badges right under the hero.
	 * When they are still there (the owner never moved them), they move under the
	 * product details. Works on the stored (raw) config; anything else is left as is.
	 *
	 * @param mixed $config Stored config.
	 * @return mixed The config, with the badges moved when that applies.
	 */
	public static function trust_after_details( $config ) {
		if ( ! is_array( $config ) || 'deco' !== ( $config['template'] ?? '' ) || empty( $config['sections'] ) || ! is_array( $config['sections'] ) ) {
			return $config;
		}
		$types   = array_map(
			static function ( $s ) {
				return is_array( $s ) && isset( $s['type'] ) ? $s['type'] : '';
			},
			array_values( $config['sections'] )
		);
		$hero    = array_search( 'hero', $types, true );
		$details = array_search( 'details_tabs', $types, true );
		if ( false === $hero || false === $details || ( $types[ $hero + 1 ] ?? '' ) !== 'trust' ) {
			return $config;
		}
		$sections = array_values( $config['sections'] );
		$trust    = array_splice( $sections, $hero + 1, 1 );
		array_splice( $sections, $details, 0, $trust ); // $details shifted by one: lands right after the details.
		$config['sections'] = $sections;
		return $config;
	}

	/**
	 * Switch template (keeps every section; adds the new template's missing ones).
	 *
	 * @param array  $config   Config.
	 * @param string $template Template id.
	 * @return array
	 */
	public static function switch_template( array $config, $template ) {
		if ( ! TemplateRegistry::exists( $template ) ) {
			return $config;
		}
		$order    = array_flip( TemplateRegistry::all()[ $template ]['order'] );
		$sections = $config['sections'];
		$types    = array_column( $sections, 'type' );
		$next     = count( $sections ) + 1;
		foreach ( array_keys( $order ) as $type ) {
			if ( ! in_array( $type, $types, true ) ) {
				$sections[] = array(
					'id'      => 'n' . $next,
					'type'    => $type,
					'visible' => true,
					'data'    => array(),
				);
				++$next;
			}
		}
		$index = array_flip( array_keys( $sections ) );
		uksort(
			$sections,
			static function ( $a, $b ) use ( $sections, $order, $index ) {
				$ra = isset( $order[ $sections[ $a ]['type'] ] ) ? $order[ $sections[ $a ]['type'] ] : 1000 + $index[ $a ];
				$rb = isset( $order[ $sections[ $b ]['type'] ] ) ? $order[ $sections[ $b ]['type'] ] : 1000 + $index[ $b ];
				return $ra === $rb ? $index[ $a ] - $index[ $b ] : $ra - $rb;
			}
		);
		$config['template'] = $template;
		$config['sections'] = array_values( $sections );
		return self::normalize( $config )['config'];
	}

	/**
	 * Normalise.
	 *
	 * @param mixed $input Raw config.
	 * @return array{config:array,errors:array<int,array{code:string,section:string}>}
	 */
	public static function normalize( $input ) {
		$input  = is_array( $input ) ? $input : array();
		$errors = array();

		$template = isset( $input['template'] ) && TemplateRegistry::exists( $input['template'] ) ? $input['template'] : TemplateRegistry::DEFAULT_ID;
		if ( isset( $input['template'] ) && ! TemplateRegistry::exists( $input['template'] ) ) {
			$errors[] = self::err( 'bad_template', '' );
		}

		$raw = isset( $input['sections'] ) && is_array( $input['sections'] ) ? array_values( $input['sections'] ) : array();
		if ( count( $raw ) > self::MAX_SECTIONS ) {
			$errors[] = self::err( 'too_many_sections', '' );
			$raw      = array_slice( $raw, 0, self::MAX_SECTIONS );
		}
		$types    = SectionTypes::all();
		$sections = array();
		$ids      = array();
		$seen     = array();
		foreach ( $raw as $i => $section ) {
			$section = is_array( $section ) ? $section : array();
			$type    = isset( $section['type'] ) ? $section['type'] : '';
			if ( ! SectionTypes::exists( $type ) ) {
				$errors[] = self::err( 'unknown_section', '' );
				continue;
			}
			if ( ! $types[ $type ]['multiple'] && isset( $seen[ $type ] ) ) {
				$errors[] = self::err( 'duplicate_section', $type );
				continue;
			}
			$seen[ $type ] = true;
			$id            = isset( $section['id'] ) && is_string( $section['id'] ) && preg_match( '/^[a-z0-9_-]{1,20}$/', $section['id'] ) && ! isset( $ids[ $section['id'] ] ) ? $section['id'] : self::free_id( $ids, $i );
			$ids[ $id ]    = true;
			$sections[]    = array(
				'id'      => $id,
				'type'    => $type,
				'visible' => 'order_form' === $type || ! isset( $section['visible'] ) || self::truthy( $section['visible'] ),
				'data'    => self::fields( $types[ $type ]['fields'], isset( $section['data'] ) && is_array( $section['data'] ) ? $section['data'] : array(), $id, $errors ),
			);
		}
		if ( ! isset( $seen['order_form'] ) ) {
			// A landing page must stay orderable: the form is added when missing.
			$id         = self::free_id( $ids, count( $sections ) );
			$sections[] = array(
				'id'      => $id,
				'type'    => 'order_form',
				'visible' => true,
				'data'    => self::fields( $types['order_form']['fields'], array(), $id, $errors ),
			);
		}

		$form  = isset( $input['form'] ) && is_array( $input['form'] ) ? $input['form'] : array();
		$cta   = isset( $input['cta'] ) && is_array( $input['cta'] ) ? $input['cta'] : array();
		$offer = isset( $input['offers'] ) && is_array( $input['offers'] ) ? $input['offers'] : array();
		$seo   = isset( $input['seo'] ) && is_array( $input['seo'] ) ? $input['seo'] : array();

		return array(
			'config' => array(
				'schema'   => self::SCHEMA,
				'template' => $template,
				'sections' => $sections,
				'form'     => array( 'form_id' => self::id( isset( $form['form_id'] ) ? $form['form_id'] : 0 ) ),
				'cta'      => array(
					'label' => Text::line( isset( $cta['label'] ) ? $cta['label'] : '', 40 ),
				),
				'offers'   => array( 'preselect' => self::id( isset( $offer['preselect'] ) ? $offer['preselect'] : 0 ) ),
				'seo'      => array(
					'title'       => Text::line( isset( $seo['title'] ) ? $seo['title'] : '', 70 ),
					'description' => Text::line( isset( $seo['description'] ) ? $seo['description'] : '', 170 ),
				),
			),
			'errors' => $errors,
		);
	}

	/**
	 * Error record.
	 *
	 * @param string $code    Code.
	 * @param string $section Section id or type.
	 * @return array
	 */
	private static function err( $code, $section ) {
		return array(
			'code'    => $code,
			'section' => (string) $section,
		);
	}

	/**
	 * Boolean from form-ish input.
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	private static function truthy( $v ) {
		return true === $v || 1 === $v || '1' === $v || 'true' === $v || 'on' === $v || 'yes' === $v;
	}

	/**
	 * Non-negative id.
	 *
	 * @param mixed $v Value.
	 * @return int
	 */
	private static function id( $v ) {
		if ( is_int( $v ) && $v > 0 ) {
			return $v;
		}
		return is_string( $v ) && preg_match( '/^\d{1,15}$/', $v ) ? (int) $v : 0;
	}

	/**
	 * A section id not used yet.
	 *
	 * @param array $ids Used ids (keys).
	 * @param int   $i   Position.
	 * @return string
	 */
	private static function free_id( array $ids, $i ) {
		$n = $i + 1;
		while ( isset( $ids[ 's' . $n ] ) ) {
			++$n;
		}
		return 's' . $n;
	}

	/**
	 * Normalise the data of a section (or a repeater item).
	 *
	 * @param array  $fields  Field definitions.
	 * @param array  $data    Raw data.
	 * @param string $section Section id (for errors).
	 * @param array  $errors  Errors (by reference).
	 * @return array
	 */
	private static function fields( array $fields, array $data, $section, array &$errors ) {
		$out = array();
		foreach ( $fields as $key => $def ) {
			$raw = array_key_exists( $key, $data ) ? $data[ $key ] : null;
			switch ( $def['kind'] ) {
				case 'text':
					$out[ $key ] = Text::line( $raw, $def['max'] );
					break;
				case 'textarea':
					$out[ $key ] = Text::block( $raw, $def['max'] );
					break;
				case 'bool':
					$out[ $key ] = null === $raw ? (bool) $def['default'] : self::truthy( $raw );
					break;
				case 'image':
					$img         = is_array( $raw ) ? $raw : array();
					$out[ $key ] = array(
						'id'  => self::id( isset( $img['id'] ) ? $img['id'] : 0 ),
						'alt' => Text::line( isset( $img['alt'] ) ? $img['alt'] : '', 150 ),
					);
					if ( $out[ $key ]['id'] && '' === $out[ $key ]['alt'] && ! ( isset( $def['alt'] ) && 'optional' === $def['alt'] ) ) {
						$errors[] = self::err( 'alt_required', $section );
					}
					if ( ! $out[ $key ]['id'] ) {
						$out[ $key ]['alt'] = '';
					}
					break;
				case 'video':
					$url = is_string( $raw ) ? trim( $raw ) : '';
					if ( '' !== $url && '' === self::video_embed( $url ) ) {
						$errors[] = self::err( 'bad_video', $section );
						$url      = '';
					}
					$out[ $key ] = $url;
					break;
				case 'repeater':
					$items = array();
					$max   = isset( $def['max_items'] ) ? (int) $def['max_items'] : SectionTypes::MAX_ITEMS;
					foreach ( is_array( $raw ) ? array_slice( array_values( $raw ), 0, $max ) : array() as $item ) {
						$item  = self::fields( $def['fields'], is_array( $item ) ? $item : array(), $section, $errors );
						$needs = $item[ $def['needs'] ];
						if ( ( is_array( $needs ) && ! $needs['id'] ) || ( ! is_array( $needs ) && '' === $needs ) ) {
							continue; // An empty row is dropped, not reported.
						}
						$items[] = $item;
					}
					if ( is_array( $raw ) && count( $raw ) > $max ) {
						$errors[] = self::err( 'too_many_items', $section );
					}
					$out[ $key ] = $items;
					break;
			}
		}
		return $out;
	}

	/**
	 * Does a section have something to show? (Empty content sections are skipped.)
	 * WooCommerce-fed sections are decided by the renderer.
	 *
	 * @param array $section Normalised section.
	 * @return bool
	 */
	public static function has_content( array $section ) {
		$d = $section['data'];
		switch ( $section['type'] ) {
			case 'pain_points':
			case 'benefits':
			case 'before_after':
			case 'steps':
			case 'faq':
				return ! empty( $d['items'] );
			case 'image':
				return ! empty( $d['image']['id'] );
			case 'video':
				return '' !== $d['url'];
			case 'delivery_info':
				return '' !== $d['text'];
			default:
				return true;
		}
	}
}
