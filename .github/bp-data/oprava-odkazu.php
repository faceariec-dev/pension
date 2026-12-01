<?php
// Irontime přesunul výsledky: vysledky.irontime.cz/result211/ → irontime.cz/vysledky211/.
// Pro každý závod vyzkouší novou adresu a funkční odkaz vrátí na web (místo archivu / odebraného odkazu).
// Spuštění: wp eval-file oprava-odkazu.php oprava-odkazu.json
$items = json_decode( file_get_contents( $args[0] ), true );
foreach ( $items as $it ) {
	$races = bp_get_races( array( 'title' => $it['nazev'], 'year' => (int) substr( $it['datum'], 0, 4 ) ) );
	$race  = null;
	foreach ( $races as $r ) {
		if ( bp_race_date( $r->ID ) === $it['datum'] ) {
			$race = $r;
		}
	}
	$label = $it['nazev'] . ' ' . $it['datum'];
	if ( ! $race ) {
		WP_CLI::warning( "$label: závod nenalezen" );
		continue;
	}
	$query = (string) wp_parse_url( $it['url'], PHP_URL_QUERY );
	$new   = 'https://irontime.cz/vysledky' . $it['n'] . '/' . ( $query ? '?' . $query : '' );
	$res   = wp_remote_get( $new, array( 'timeout' => 30, 'redirection' => 5 ) );
	$code  = wp_remote_retrieve_response_code( $res );
	$body  = wp_remote_retrieve_body( $res );
	preg_match( '#<title>(.*?)</title>#is', $body, $m );
	$title = trim( html_entity_decode( wp_strip_all_tags( $m[1] ?? '' ) ) );
	if ( 200 !== (int) $code || '' === $body ) {
		WP_CLI::warning( "$label: $new nefunguje ($code)" );
		continue;
	}
	$lines = array_filter( preg_split( '/\R/', (string) get_post_meta( $race->ID, '_bp_vysledky_odkazy', true ) ), function ( $l ) {
		return '' !== trim( $l ) && false === strpos( $l, 'irontime.cz' );
	} );
	$lines[] = 'Výsledky (irontime.cz) | ' . $new;
	update_post_meta( $race->ID, '_bp_vysledky_odkazy', implode( "\n", $lines ) );
	WP_CLI::log( "$label: OK $new — stránka „" . mb_substr( $title, 0, 80 ) . '“' );
}
WP_CLI::success( 'Hotovo.' );
