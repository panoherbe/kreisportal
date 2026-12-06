<?php
/**
 * Brotkrumen, strukturierte Daten (schema.org als JSON-LD), Beschreibung und Sitemap.
 */

defined( 'ABSPATH' ) || exit;

const KP_TRAEGER = 'Landkreis Lindenheide';

/** Pfad der aktuellen Ansicht als Liste [Bezeichnung, Adresse]. Leer auf der Startseite. */
function kp_brotkrumen_pfad(): array {
	if ( is_front_page() ) {
		return array();
	}
	$pfad    = array( array( 'Startseite', home_url( '/' ) ) );
	$archiv  = static function ( string $typ ) use ( &$pfad ): void {
		$objekt = get_post_type_object( $typ );
		if ( 'kp_meldung' === $typ || 'kp_wissen' === $typ ) {
			$pfad[] = array( 'Intranet', home_url( '/intranet/' ) );
		}
		if ( $objekt && $objekt->has_archive ) {
			$pfad[] = array( $objekt->labels->name, get_post_type_archive_link( $typ ) );
		}
	};

	if ( is_home() ) {
		$pfad[] = array( 'Aktuelles und Presse', '' );
	} elseif ( is_singular() ) {
		$post = get_queried_object();
		if ( 'post' === $post->post_type ) {
			$pfad[] = array( 'Aktuelles und Presse', get_permalink( (int) get_option( 'page_for_posts' ) ) );
		} elseif ( 'page' !== $post->post_type ) {
			$archiv( $post->post_type );
		}
		foreach ( array_reverse( get_post_ancestors( $post ) ) as $vorfahr ) {
			$pfad[] = array( get_the_title( $vorfahr ), get_permalink( $vorfahr ) );
		}
		$pfad[] = array( get_the_title( $post ), '' );
	} elseif ( is_post_type_archive() ) {
		$typ = get_query_var( 'post_type' );
		$typ = is_array( $typ ) ? reset( $typ ) : $typ;
		if ( in_array( $typ, array( 'kp_meldung', 'kp_wissen' ), true ) ) {
			$pfad[] = array( 'Intranet', home_url( '/intranet/' ) );
		}
		$pfad[] = array( post_type_archive_title( '', false ), '' );
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$begriff = get_queried_object();
		$oben    = array(
			'kp_lebenslage'        => 'kp_dienstleistung',
			'kp_veranstaltungsart' => 'kp_veranstaltung',
			'kp_wissensbereich'    => 'kp_wissen',
			'kp_fachbereich'       => 'kp_einheit',
		);
		if ( isset( $oben[ $begriff->taxonomy ] ) ) {
			$archiv( $oben[ $begriff->taxonomy ] );
		} elseif ( in_array( $begriff->taxonomy, array( 'category', 'post_tag' ), true ) ) {
			$pfad[] = array( 'Aktuelles und Presse', get_permalink( (int) get_option( 'page_for_posts' ) ) );
		}
		$pfad[] = array( $begriff->name, '' );
	} elseif ( is_search() ) {
		$pfad[] = array( 'Suche', '' );
	} elseif ( is_404() ) {
		$pfad[] = array( 'Seite nicht gefunden', '' );
	}
	return $pfad;
}

/** Brotkrumen als Navigation. */
function kp_brotkrumen_html(): string {
	$pfad = kp_brotkrumen_pfad();
	if ( count( $pfad ) < 2 ) {
		return '';
	}
	$html  = '<nav class="kp-brotkrumen" aria-label="Sie sind hier"><ol>';
	$letzt = count( $pfad ) - 1;
	foreach ( $pfad as $i => [ $name, $url ] ) {
		if ( $i === $letzt || '' === $url ) {
			$html .= '<li><span' . ( $i === $letzt ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</span></li>';
		} else {
			$html .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a></li>';
		}
	}
	return $html . '</ol></nav>';
}

/** Anschrift eines Standorts als schema.org PostalAddress. */
function kp_schema_anschrift( int $standort ): array {
	if ( ! $standort ) {
		return array();
	}
	return array(
		'@type'           => 'PostalAddress',
		'streetAddress'   => kp_m( $standort, 'kp_strasse' ),
		'postalCode'      => kp_m( $standort, 'kp_plz' ),
		'addressLocality' => kp_m( $standort, 'kp_ort' ),
		'addressCountry'  => 'DE',
	);
}

function kp_schema_organisation( int $einheit ): array {
	if ( ! $einheit || 'publish' !== get_post_status( $einheit ) ) {
		return array( '@type' => 'GovernmentOrganization', 'name' => KP_TRAEGER, 'url' => home_url( '/' ) );
	}
	$org = array(
		'@type' => 'GovernmentOrganization',
		'name'  => get_the_title( $einheit ),
		'url'   => get_permalink( $einheit ),
	);
	if ( kp_m( $einheit, 'kp_telefon' ) ) {
		$org['telephone'] = kp_tel_e164( kp_m( $einheit, 'kp_telefon' ) );
	}
	if ( kp_m( $einheit, 'kp_email' ) ) {
		$org['email'] = kp_m( $einheit, 'kp_email' );
	}
	$anschrift = kp_schema_anschrift( (int) kp_m( $einheit, 'kp_standort' ) );
	if ( $anschrift ) {
		$org['address'] = $anschrift;
	}
	return $org;
}

/** Strukturierte Daten der aktuellen Ansicht. */
function kp_strukturierte_daten(): array {
	$graph = array();
	if ( is_front_page() ) {
		$graph[] = array(
			'@type'       => 'GovernmentOrganization',
			'@id'         => home_url( '/#traeger' ),
			'name'        => KP_TRAEGER,
			'url'         => home_url( '/' ),
			'email'       => 'post@lindenheide.example',
			'telephone'   => '+493023125100',
			'description' => 'Erfundener Landkreis (Beispieldaten eines Prototyps).',
		);
		$graph[] = array(
			'@type'           => 'WebSite',
			'name'            => KP_TRAEGER,
			'url'             => home_url( '/' ),
			'inLanguage'      => 'de',
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={suchbegriff}' ),
				'query-input' => 'required name=suchbegriff',
			),
		);
	}

	if ( is_singular() ) {
		$post = get_queried_object();
		$id   = $post->ID;
		if ( 'publish' === $post->post_status ) {
			switch ( $post->post_type ) {
				case 'kp_dienstleistung':
					$einheit = (int) kp_m( $id, 'kp_einheit' );
					$dienst  = array(
						'@type'       => 'GovernmentService',
						'name'        => get_the_title( $post ),
						'description' => kp_kurztext( $post, 40 ),
						'url'         => get_permalink( $post ),
						'provider'    => kp_schema_organisation( $einheit ),
						'areaServed'  => array( '@type' => 'AdministrativeArea', 'name' => KP_TRAEGER ),
						'serviceType' => wp_get_post_terms( $id, 'kp_lebenslage', array( 'fields' => 'names' ) ),
					);
					$kanaele = array();
					if ( kp_m( $id, 'kp_online_url' ) ) {
						$kanaele[] = array( '@type' => 'ServiceChannel', 'name' => 'Online-Antrag', 'serviceUrl' => kp_m( $id, 'kp_online_url' ) );
					}
					if ( kp_m( $id, 'kp_termin_url' ) ) {
						$kanaele[] = array( '@type' => 'ServiceChannel', 'name' => 'Termin vor Ort', 'serviceUrl' => kp_m( $id, 'kp_termin_url' ) );
					}
					if ( $einheit && kp_m( $einheit, 'kp_telefon' ) ) {
						$kanaele[] = array( '@type' => 'ServiceChannel', 'name' => 'Telefon', 'servicePhone' => array( '@type' => 'ContactPoint', 'telephone' => kp_tel_e164( kp_m( $einheit, 'kp_telefon' ) ), 'contactType' => 'Bürgerservice' ) );
					}
					if ( $kanaele ) {
						$dienst['availableChannel'] = $kanaele;
					}
					$graph[] = $dienst;
					break;

				case 'kp_veranstaltung':
					$standort = (int) kp_m( $id, 'kp_standort' );
					$ereignis = array(
						'@type'               => 'Event',
						'name'                => get_the_title( $post ),
						'description'         => kp_kurztext( $post, 40 ),
						'url'                 => get_permalink( $post ),
						'startDate'           => kp_iso( kp_m( $id, 'kp_beginn' ) ),
						'eventStatus'         => 'https://schema.org/EventScheduled',
						'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
						'location'            => array_filter(
							array(
								'@type'   => 'Place',
								'name'    => kp_m( $id, 'kp_ort' ) ?: ( $standort ? get_the_title( $standort ) : KP_TRAEGER ),
								'address' => kp_schema_anschrift( $standort ),
							)
						),
						'organizer'           => kp_schema_organisation( (int) kp_m( $id, 'kp_veranstalter' ) ),
					);
					if ( kp_m( $id, 'kp_ende' ) ) {
						$ereignis['endDate'] = kp_iso( kp_m( $id, 'kp_ende' ) );
					}
					if ( str_starts_with( mb_strtolower( kp_m( $id, 'kp_eintritt' ) ), 'frei' ) ) {
						$ereignis['isAccessibleForFree'] = true;
					}
					$graph[] = $ereignis;
					break;

				case 'kp_stelle':
					$ort    = (int) kp_m( $id, 'kp_einsatzort' );
					$umfang = kp_m( $id, 'kp_umfang' );
					$stelle = array(
						'@type'              => 'JobPosting',
						'title'              => get_the_title( $post ),
						'description'        => wp_kses_post( apply_filters( 'the_content', $post->post_content ) ),
						'datePosted'         => get_the_date( 'Y-m-d', $post ),
						'validThrough'       => kp_m( $id, 'kp_frist' ) ? kp_m( $id, 'kp_frist' ) . 'T23:59:59' . wp_date( 'P' ) : '',
						'employmentType'     => array_values( array_filter( array( str_contains( $umfang, 'Vollzeit' ) ? 'FULL_TIME' : '', str_contains( $umfang, 'Teilzeit' ) ? 'PART_TIME' : '' ) ) ),
						'hiringOrganization' => array( '@type' => 'GovernmentOrganization', 'name' => KP_TRAEGER, 'sameAs' => home_url( '/' ) ),
						'jobLocation'        => array( '@type' => 'Place', 'address' => kp_schema_anschrift( $ort ) ),
						'identifier'         => array( '@type' => 'PropertyValue', 'name' => KP_TRAEGER, 'value' => kp_m( $id, 'kp_kennziffer' ) ),
						'directApply'        => (bool) kp_m( $id, 'kp_bewerbung_url' ),
					);
					if ( kp_m( $id, 'kp_entgelt_min' ) ) {
						$stelle['baseSalary'] = array(
							'@type'    => 'MonetaryAmount',
							'currency' => 'EUR',
							'value'    => array(
								'@type'    => 'QuantitativeValue',
								'minValue' => (float) kp_m( $id, 'kp_entgelt_min' ),
								'maxValue' => (float) ( kp_m( $id, 'kp_entgelt_max' ) ?: kp_m( $id, 'kp_entgelt_min' ) ),
								'unitText' => 'MONTH',
							),
						);
					}
					$graph[] = array_filter( $stelle );
					break;

				case 'kp_einheit':
					$org = kp_schema_organisation( $id );
					if ( kp_m( $id, 'kp_kurzname' ) ) {
						$org['alternateName'] = kp_m( $id, 'kp_kurzname' );
					}
					$org['parentOrganization'] = $post->post_parent ? kp_schema_organisation( $post->post_parent ) : array( '@type' => 'GovernmentOrganization', 'name' => KP_TRAEGER, 'url' => home_url( '/' ) );
					$graph[]                   = $org;
					break;

				case 'kp_standort':
					$graph[] = array_filter(
						array(
							'@type'   => 'GovernmentOffice',
							'name'    => get_the_title( $post ),
							'url'     => get_permalink( $post ),
							'address' => kp_schema_anschrift( $id ),
						)
					);
					break;

				case 'kp_person':
					$graph[] = array_filter(
						array(
							'@type'     => 'Person',
							'name'      => get_the_title( $post ),
							'jobTitle'  => kp_m( $id, 'kp_funktion' ),
							'telephone' => kp_m( $id, 'kp_telefon' ) ? kp_tel_e164( kp_m( $id, 'kp_telefon' ) ) : '',
							'email'     => kp_m( $id, 'kp_email' ),
							'worksFor'  => kp_schema_organisation( (int) kp_m( $id, 'kp_einheit' ) ),
						)
					);
					break;
			}
		}
	}

	$pfad = kp_brotkrumen_pfad();
	if ( count( $pfad ) >= 2 && ! kp_ist_intranet() ) {
		$eintraege = array();
		foreach ( $pfad as $i => [ $name, $url ] ) {
			$eintrag = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $name );
			if ( '' !== $url ) {
				$eintrag['item'] = $url;
			}
			$eintraege[] = $eintrag;
		}
		$graph[] = array( '@type' => 'BreadcrumbList', 'itemListElement' => $eintraege );
	}
	return $graph;
}

add_action(
	'wp_head',
	static function (): void {
		$graph = kp_strukturierte_daten();
		if ( ! $graph ) {
			return;
		}
		$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
		echo '<script type="application/ld+json">' . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	},
	20
);

/** Kurzbeschreibung für Suchmaschinen und Vorschaukarten. */
add_action(
	'wp_head',
	static function (): void {
		if ( kp_ist_intranet() ) {
			return;
		}
		$text = '';
		if ( is_front_page() ) {
			$text = 'Bürgerservice, Ansprechpersonen, Termine und Neuigkeiten des Landkreises Lindenheide (erfundener Landkreis, Prototyp).';
		} elseif ( is_singular() ) {
			$text = kp_kurztext( get_queried_object(), 30 );
		} elseif ( is_post_type_archive() ) {
			$text = post_type_archive_title( '', false ) . ' des Landkreises Lindenheide (Prototyp).';
		} elseif ( is_tax() ) {
			$text = wp_strip_all_tags( term_description() ) ?: single_term_title( '', false ) . ' – Landkreis Lindenheide (Prototyp).';
		}
		if ( $text ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( $text, 30, '…' ) ) );
		}
	},
	4
);

/** Sitemap: keine Intranet-Typen und keine Benutzerseiten. */
add_filter(
	'wp_sitemaps_post_types',
	static function ( array $typen ): array {
		foreach ( kp_interne_typen() as $typ ) {
			unset( $typen[ $typ ] );
		}
		return $typen;
	}
);
add_filter(
	'wp_sitemaps_taxonomies',
	static function ( array $tax ): array {
		unset( $tax['kp_wissensbereich'], $tax['post_tag'] );
		return $tax;
	}
);
add_filter(
	'wp_sitemaps_add_provider',
	static fn( $anbieter, string $name ) => 'users' === $name ? false : $anbieter,
	10,
	2
);

/** Benutzerliste der REST-API und Autorenseiten nur für Angemeldete: Anmeldenamen bleiben intern. */
add_filter(
	'rest_endpoints',
	static function ( array $endpunkte ): array {
		if ( ! is_user_logged_in() ) {
			foreach ( array_keys( $endpunkte ) as $route ) {
				if ( str_starts_with( $route, '/wp/v2/users' ) ) {
					unset( $endpunkte[ $route ] );
				}
			}
		}
		return $endpunkte;
	}
);
add_filter(
	'redirect_canonical',
	static function ( $ziel ) {
		return isset( $_GET['author'] ) ? false : $ziel; // phpcs:ignore WordPress.Security.NonceVerification
	}
);
add_action(
	'template_redirect',
	static function (): void {
		if ( ! is_user_logged_in() && ( is_author() || isset( $_GET['author'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	},
	1
);
