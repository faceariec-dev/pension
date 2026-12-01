<?php
// Oprava nefunkčních odkazů podle auditu (oprava-odkazu.json):
//   archiv     – odkaz nahradit kopií z archivu webu (Wayback Machine),
//   soubor     – PDF stáhnout z archivu a uložit k závodu jako soubor,
//   mrtvy      – odkaz odebrat (nikde už neexistuje),
//   registrace – zastaralou registraci odebrat u budoucích závodů.
// Spuštění: wp eval-file oprava-odkazu.php oprava-odkazu.json
$items = json_decode( file_get_contents( $args[0] ), true );
$races = get_posts( array( 'post_type' => 'bp_zavod', 'post_status' => 'any', 'posts_per_page' => -1 ) );
$today = wp_date( 'Y-m-d' );
foreach ( $races as $race ) {
	$label = $race->post_title . ' ' . bp_race_year( $race->ID );
	$lines = preg_split( '/\R/', (string) get_post_meta( $race->ID, '_bp_vysledky_odkazy', true ) );
	$new   = array();
	$changed = false;
	foreach ( $lines as $line ) {
		if ( '' === trim( $line ) ) {
			continue;
		}
		$hit = null;
		foreach ( $items as $it ) {
			if ( 'registrace' !== $it['akce'] && false !== strpos( $line, $it['url'] ) ) {
				$hit = $it;
				break;
			}
		}
		if ( ! $hit ) {
			$new[] = $line;
			continue;
		}
		$changed = true;
		list( $popis ) = false !== strpos( $line, '|' ) ? array_map( 'trim', explode( '|', $line, 2 ) ) : array( '' );
		$host = preg_replace( '/^www\./', '', (string) wp_parse_url( $hit['url'], PHP_URL_HOST ) );
		if ( 'archiv' === $hit['akce'] ) {
			$new[] = ( $popis ?: 'Výsledky (' . $host . ')' ) . ' – archiv | ' . $hit['nahrada'];
			WP_CLI::log( "$label: odkaz nahrazen archivem ($host)" );
		} elseif ( 'soubor' === $hit['akce'] ) {
			$sub = '/zavody/' . bp_race_year( $race->ID ) . '/' . $race->post_name;
			// Název souboru z parametru media=… (adresy typu fetch.php?media=vysledky.pdf).
			$att = bp_import_file( array( 'url' => $hit['zdroj'], 'popis' => 'Výsledky ' . $label ), $race->ID, $sub, array(), '' );
			if ( is_wp_error( $att ) && preg_match( '/media=([^&]+\.pdf)/i', $hit['zdroj'], $mm ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$tmp = download_url( $hit['zdroj'], 120 );
				$att = is_wp_error( $tmp ) ? $tmp : media_handle_sideload( array( 'name' => sanitize_file_name( $mm[1] ), 'tmp_name' => $tmp ), $race->ID, 'Výsledky ' . $label );
				if ( ! is_wp_error( $att ) ) {
					update_post_meta( $att, '_bp_import_zdroj', $hit['zdroj'] );
				}
			}
			if ( is_wp_error( $att ) ) {
				$new[]   = $line;
				$changed = false;
				WP_CLI::warning( "$label: soubor z archivu se nepodařilo stáhnout: " . $att->get_error_message() );
				continue;
			}
			$ids   = array_map( 'intval', (array) get_post_meta( $race->ID, '_bp_vysledky_soubory', true ) );
			$ids[] = $att;
			update_post_meta( $race->ID, '_bp_vysledky_soubory', array_values( array_unique( array_filter( $ids ) ) ) );
			WP_CLI::log( "$label: PDF výsledků uloženo na web (z archivu $host)" );
		} else {
			WP_CLI::log( "$label: MRTVÝ ODKAZ ODEBRÁN ($host) " . $hit['url'] );
		}
	}
	if ( $changed ) {
		if ( $new ) {
			update_post_meta( $race->ID, '_bp_vysledky_odkazy', implode( "\n", $new ) );
		} else {
			delete_post_meta( $race->ID, '_bp_vysledky_odkazy' );
		}
	}
	$reg = (string) get_post_meta( $race->ID, '_bp_reg_online', true );
	foreach ( $items as $it ) {
		if ( 'registrace' === $it['akce'] && $reg === $it['url'] && bp_race_date( $race->ID ) >= $today ) {
			delete_post_meta( $race->ID, '_bp_reg_online' );
			WP_CLI::log( "$label: zastaralá registrace odebrána" );
		}
	}
}
WP_CLI::success( 'Hotovo.' );
