<?php
/**
 * Testes das correções da 0.9.2. Não precisam de WordPress:
 *   php teste-lets-cookies-0.9.2.php /caminho/para/lets-cookies
 * Não coloque este arquivo no site.
 */
if ( PHP_SAPI !== 'cli' ) { exit; }
error_reporting( E_ALL );
set_error_handler( function ( $n, $m, $f, $l ) { throw new ErrorException( $m, 0, $n, $f, $l ); } );
define( 'ABSPATH', '/' ); define( 'DB_NAME', 'teste' ); define( 'ARRAY_A', 'ARRAY_A' );
define( 'DAY_IN_SECONDS', 86400 ); define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );

// Imitações mínimas das funções do WordPress.
$now = 1200000; $transients = array(); $options = array(); $salt = 'sal-a'; $scheduled = array();
function apply_filters( $h, $v ) { return $v; }
function add_filter() {}
function add_action() {}
function is_admin() { return false; }
function is_feed() { return false; }
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function update_option( $k, $v ) { $GLOBALS['options'][ $k ] = $v; return true; }
function get_transient( $k ) { $t = $GLOBALS['transients'][ $k ] ?? null; return $t && $t[1] > $GLOBALS['now'] ? $t[0] : false; }
function set_transient( $k, $v, $e ) { $GLOBALS['transients'][ $k ] = array( $v, $GLOBALS['now'] + $e ); }
function wp_next_scheduled( $h ) { return isset( $GLOBALS['scheduled'][ $h ] ); }
function wp_schedule_single_event( $t, $h ) { $GLOBALS['scheduled'][ $h ] = $t; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function wp_parse_args( $a, $d ) { return array_merge( $d, $a ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8', false ); }
function esc_html( $s ) { return esc_attr( $s ); }
function esc_url( $s ) { return preg_match( '#^((https?:)?//|mailto:|/|\#)#i', $s ) ? esc_attr( $s ) : ''; }
function wp_salt() { return $GLOBALS['salt']; }

class Banco_Falso {
	public $prefix = 'wp_'; public $rows = array(); public $lock = '1'; public $log = array();
	public function prepare( $q, ...$a ) { return array( $q, $a ); }
	public function get_var( $q ) {
		$this->log[] = strtok( $q[0], '(' );
		if ( false !== strpos( $q[0], 'GET_LOCK' ) ) { return $this->lock; }
		return false !== strpos( $q[0], 'row_hash' ) && $this->rows ? end( $this->rows )['row_hash'] : null;
	}
	public function insert( $t, $r ) { $this->log[] = 'INSERT'; $this->rows[] = array( 'id' => count( $this->rows ) + 1 ) + $r; return 1; }
	public function get_results( $q ) { return array_map( function ( $r ) { return array_map( 'strval', $r ); }, array_values( array_filter( $this->rows, function ( $r ) use ( $q ) { return $r['id'] > $q[1][1]; } ) ) ); }
}
$wpdb = new Banco_Falso();

$dir = rtrim( $argv[1] ?? __DIR__ . '/lets-cookies', '/' );
foreach ( array( 'class-settings', 'class-catalog', 'class-consent-log', 'class-blocker', 'functions' ) as $f ) { require "$dir/includes/$f.php"; }

$fail = 0; $total = 0;
function ok( $name, $test ) {
	global $fail, $total; ++$total;
	try { $r = $test(); $msg = ''; } catch ( Throwable $e ) { $r = false; $msg = ' (' . $e->getMessage() . ')'; }
	if ( ! $r ) { ++$fail; }
	echo $r ? '  ok     ' : '  FALHA  ', $name, $msg, "\n";
}
function page( $x ) { return "<html><head></head><body>$x</body></html>"; }
function filtered( $x ) { return Lets_Cookies_Page_Blocker::filter( page( $x ) ); }

echo "1. Bloqueio\n";
$yt = 'https://www.youtube.com/embed/abcdefg'; $fb = 'https://connect.facebook.net/en_US/fbevents.js';
foreach ( array(
	'pixel do Meta'                         => "<script>fbq('init','1');</script>",
	'pixel no mesmo script do reCAPTCHA'    => "<script>var r='https://www.google.com/recaptcha/api.js';fbq('init','1');</script>",
	'script adiado (WP Rocket)'             => "<script type=\"rocketlazyloadscript\" data-rocket-src=\"$fb\"></script>",
	'script adiado em data: (WP Rocket)'    => '<script type="rocketlazyloadscript" data-rocket-src="data:text/javascript;base64,' . base64_encode( "fbq('init','1');" ) . '"></script>',
	'script adiado (LiteSpeed)'             => "<script type=\"litespeed/javascript\" data-src=\"$fb\"></script>",
	'script com src sem aspas'              => "<script async src=$fb></script>",
) as $n => $x ) {
	ok( $n, function () use ( $x ) { return preg_match( '#<script type="text/plain" data-lets-category="marketing"[^>]*>#', filtered( $x ), $m ) && ! preg_match( '#\s(src|data-src|data-rocket-src)=#', $m[0] ); } );
}
foreach ( array(
	'iframe comum'            => "<iframe src=\"$yt\"></iframe>",
	'iframe sem aspas'        => "<iframe src=$yt></iframe>",
	'iframe com espaço'       => "<iframe src = '$yt'></iframe>",
	'iframe data-src'         => "<iframe class=\"lazyload\" data-src=\"$yt\"></iframe>",
	'iframe about:blank'      => "<iframe src=\"about:blank\" data-lazy-src=\"$yt\"></iframe>",
) as $n => $x ) {
	ok( $n, function () use ( $x ) { $o = filtered( $x ); return false !== strpos( $o, 'lets-ck-embed' ) && 1 === substr_count( $o, '<iframe' ) && false !== strpos( $o, '<iframe data-lets-src=' ); } );
}
ok( 'imagem-pixel do Meta', function () { $o = filtered( '<img src="https://www.facebook.com/tr?id=1&amp;ev=PageView" width=1>' ); return false !== strpos( $o, ' data-lets-src="https://www.facebook.com/tr?id=1&amp;ev=PageView"' ) && false === strpos( $o, ' src=' ); } );
ok( 'pixel do LinkedIn em noscript', function () { return filtered( '<noscript><img src="https://px.ads.linkedin.com/collect/?pid=1"></noscript>' ) === page( '' ); } );

echo "   O que não pode mudar\n";
foreach ( array(
	'reCAPTCHA sozinho'              => '<script src="https://www.google.com/recaptcha/api.js"></script>',
	'script comum'                   => '<script src=/tema.js defer></script><script>var a = 1 < 2;</script>',
	'JSON-LD'                        => '<script type="application/ld+json">{"sameAs":"https://connect.facebook.net"}</script>',
	'data-lets-ignore'               => "<script data-lets-ignore src=\"$fb\"></script>",
	'script adiado sem rastreador'   => '<script type="rocketlazyloadscript" data-rocket-src="/tema.js"></script>',
	'imagem e link comuns'           => '<img src="/foto.jpg" alt="a"><a href="https://www.facebook.com/travel">x</a>',
	'imagem dentro de código'        => "<script>var h = '<img src=\"https://www.facebook.com/tr?id=1\">';</script>",
	'iframe de outro site'           => '<iframe src="https://exemplo.com.br/x"></iframe>',
	'noscript comum'                 => '<noscript>Ligue o JavaScript <a href="https://www.facebook.com/travel">x</a></noscript>',
) as $n => $x ) {
	ok( $n, function () use ( $x ) { return filtered( $x ) === page( $x ); } );
}

echo "2. Página grande\n";
$big = str_repeat( 'x', 3000000 );
foreach ( array( 'script' => "<script>$big</script>", 'noscript' => "<noscript>$big</noscript>", 'iframe sem fechamento' => "<iframe src=\"https://a.com\">$big", 'tag sem fechamento' => "<script $big" ) as $n => $x ) {
	ok( "$n de 3 MB sai inteiro", function () use ( $x ) { return filtered( $x . '<p>fim</p>' ) === page( $x . '<p>fim</p>' ); } );
}

echo "3. lets_cookies_embed()\n";
foreach ( array( 'javascript://youtube.com/%0aalert(1)', ' JavaScript://youtube.com/%0aalert(1)', 'data://youtube.com/x' ) as $u ) {
	ok( "recusa $u", function () use ( $u ) { return false === stripos( lets_cookies_embed( $u ), 'script:' ) && false === stripos( lets_cookies_embed( $u ), 'data:' ); } );
}
ok( 'aceita https', function () use ( $yt ) { return false !== strpos( lets_cookies_embed( $yt ), 'https://www.youtube-nocookie.com/embed/abcdefg' ); } );
ok( 'aceita // sem protocolo', function () { return false !== strpos( lets_cookies_embed( '//player.vimeo.com/video/123' ), 'lets-ck-embed' ); } );

echo "4. Limite de envios\n";
ok( '1 registro por minuto nunca é barrado (1000 min)', function () {
	for ( $i = 0; $i < 1000; $i++ ) { if ( ! Lets_Cookies_Consent_Log::within_rate_limit( 'rede-a', "v$i", $GLOBALS['now'] ) ) { return false; } $GLOBALS['now'] += 60; }
	return true;
} );
ok( 'a rede é barrada no 301º da mesma janela e liberada na seguinte', function () {
	$GLOBALS['now'] = 6000000; $n = 0;
	while ( $n < 400 && Lets_Cookies_Consent_Log::within_rate_limit( 'rede-b', "v$n", $GLOBALS['now'] ) ) { ++$n; }
	$GLOBALS['now'] += 600;
	return 300 === $n && Lets_Cookies_Consent_Log::within_rate_limit( 'rede-b', 'novo', $GLOBALS['now'] );
} );
ok( 'nenhum código vale mais de 10 minutos, mesmo com envios seguidos', function () {
	$GLOBALS['transients'] = array(); $GLOBALS['now'] = 9000000; $start = $GLOBALS['now'];
	for ( $i = 0; $i < 9; $i++ ) { Lets_Cookies_Consent_Log::within_rate_limit( 'rede-c', 'v', $GLOBALS['now'] ); $GLOBALS['now'] += 60; }
	return max( array_column( $GLOBALS['transients'], 1 ) ) <= $start + 600;
} );

echo "5. Sequência dos registros\n";
$insert = new ReflectionMethod( 'Lets_Cookies_Consent_Log', 'insert' ); $insert->setAccessible( true );
$data   = array( 'consent_id' => 'id', 'version' => 1, 'notice' => 'n', 'action' => 'custom', 'source' => 'panel', 'provider' => '', 'choices' => array( 'functional' => false, 'analytics' => true, 'embedded' => false, 'marketing' => false ) );
ok( 'trava antes de ler e solta depois de gravar', function () use ( $insert, $data, $wpdb ) {
	$insert->invoke( null, $data );
	return array( 'SELECT GET_LOCK', 'SELECT row_hash FROM %i ORDER BY id DESC LIMIT 1', 'INSERT', 'SELECT RELEASE_LOCK' ) === $wpdb->log;
} );
ok( 'registros íntegros conferem', function () use ( $insert, $data ) {
	for ( $i = 0; $i < 4; $i++ ) { $insert->invoke( null, $data ); }
	return array( 'ok' => 4, 'broken' => array(), 'skipped' => 1 ) === Lets_Cookies_Consent_Log::verify_chain();
} );
ok( 'registro alterado é apontado', function () use ( $wpdb ) {
	$wpdb->rows[2]['marketing'] = 1; $v = Lets_Cookies_Consent_Log::verify_chain(); $wpdb->rows[2]['marketing'] = 0;
	return array( 3 ) === $v['broken'];
} );
ok( 'registro apagado no meio é apontado', function () use ( $wpdb ) {
	$keep = $wpdb->rows; unset( $wpdb->rows[2] ); $v = Lets_Cookies_Consent_Log::verify_chain(); $wpdb->rows = $keep;
	return array( 4 ) === $v['broken'];
} );
ok( 'troca da chave não vira alarme falso', function () { $GLOBALS['salt'] = 'sal-b'; $v = Lets_Cookies_Consent_Log::verify_chain(); $GLOBALS['salt'] = 'sal-a'; return array() === $v['broken'] && 5 === $v['skipped']; } );
ok( 'fila cheia não grava; banco sem trava grava', function () use ( $insert, $data, $wpdb ) {
	$n = count( $wpdb->rows ); $wpdb->lock = '0'; $a = $insert->invoke( null, $data ); $same = count( $wpdb->rows ) === $n;
	$wpdb->lock = null; $b = $insert->invoke( null, $data );
	return false === $a && $same && true === $b && count( $wpdb->rows ) === $n + 1;
} );

echo "\n", $fail ? "$fail de $total testes falharam.\n" : "Todos os $total testes passaram.\n";
exit( $fail ? 1 : 0 );
