<?php
/**
 * Bloqueio de conteúdos e scripts de terceiros até o consentimento.
 *
 * - Iframes de provedores conhecidos no conteúdo viram um aviso com botão
 *   "Carregar conteúdo"; o iframe fica num <template> inerte.
 * - Scripts saem como type="text/plain" com data-lets-category e só são
 *   ativados pelo JS quando a categoria é autorizada.
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Blocker {

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'filter_content' ), 99 );
		add_filter( 'widget_text_content', array( __CLASS__, 'filter_content' ), 99 );
		add_filter( 'widget_custom_html_content', array( __CLASS__, 'filter_content' ), 99 );

		// Campos do ACF usados nos temas próprios (vídeo ou mapa colado em campo, fora do conteúdo).
		$filters = apply_filters(
			'lets_cookies_content_filters',
			array( 'acf/format_value/type=oembed', 'acf/format_value/type=wysiwyg', 'acf/format_value/type=textarea' )
		);
		foreach ( (array) $filters as $hook ) {
			add_filter( $hook, array( __CLASS__, 'filter_content' ), 99 );
		}
	}

	/**
	 * Provedores reconhecidos: domínio => [serviço, nome exibido].
	 *
	 * @return array
	 */
	public static function providers() {
		return apply_filters(
			'lets_cookies_embed_providers',
			array(
				'youtube.com'          => array( 'youtube', 'YouTube' ),
				'youtube-nocookie.com' => array( 'youtube', 'YouTube' ),
				'youtu.be'             => array( 'youtube', 'YouTube' ),
				'vimeo.com'            => array( 'vimeo', 'Vimeo' ),
				'spotify.com'          => array( 'spotify', 'Spotify' ),
				'soundcloud.com'       => array( 'soundcloud', 'SoundCloud' ),
				'google.com'           => array( 'googlemaps', 'Google Maps' ),
				'google.com.br'        => array( 'googlemaps', 'Google Maps' ),
			)
		);
	}

	/**
	 * Descobre o provedor de uma URL.
	 *
	 * @param string $url URL do iframe.
	 * @return array|null [serviço, nome]
	 */
	public static function provider_for( $url ) {
		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		if ( '' === $host ) {
			return null;
		}
		foreach ( self::providers() as $domain => $info ) {
			if ( $host === $domain || substr( $host, -strlen( '.' . $domain ) ) === '.' . $domain ) {
				// Em google.com só o que for mapa conta como Google Maps.
				if ( 'googlemaps' === $info[0] && false === strpos( (string) wp_parse_url( $url, PHP_URL_PATH ), '/maps' ) && 0 !== strpos( $host, 'maps.' ) ) {
					continue;
				}
				return $info;
			}
		}
		return null;
	}

	/**
	 * Troca iframes de provedores conhecidos por avisos bloqueados.
	 *
	 * @param string $html Conteúdo.
	 * @return string
	 */
	public static function filter_content( $html ) {
		if ( is_admin() || is_feed() || ! is_string( $html ) || false === stripos( $html, '<iframe' ) ) {
			return $html;
		}
		return preg_replace_callback( '#<iframe\b[^>]*>.*?</iframe>#is', array( __CLASS__, 'replace_iframe' ), $html );
	}

	/**
	 * @param array $m Casamento do regex.
	 * @return string
	 */
	public static function replace_iframe( $m ) {
		$tag = $m[0];
		if ( false !== strpos( $tag, 'data-lets-src' ) ) {
			return $tag; // Já tratado.
		}
		if ( ! preg_match( '#\ssrc=(["\'])(.*?)\1#i', $tag, $s ) ) {
			return $tag;
		}
		$src      = html_entity_decode( $s[2], ENT_QUOTES );
		$provider = self::provider_for( $src );
		if ( null === $provider ) {
			return $tag;
		}
		$width  = preg_match( '#\swidth=(["\']?)([\d.]+%?)#i', $tag, $a ) ? $a[2] : '16';
		$height = preg_match( '#\sheight=(["\']?)([\d.]+)#i', $tag, $b ) ? $b[2] : '9';
		$title  = preg_match( '#\stitle=(["\'])(.*?)\1#i', $tag, $t ) ? html_entity_decode( $t[2], ENT_QUOTES ) : '';
		return self::placeholder( $provider[0], $provider[1], $src, $width, $height, $title );
	}

	/**
	 * Monta o aviso bloqueado de um conteúdo incorporado.
	 *
	 * @param string $service Chave do serviço (youtube, vimeo, ...).
	 * @param string $name    Nome exibido.
	 * @param string $src     URL do iframe.
	 * @param string $width   Largura (número ou %).
	 * @param string $height  Altura em px.
	 * @param string $title   Título acessível do iframe.
	 * @return string
	 */
	public static function placeholder( $service, $name, $src, $width = '16', $height = '9', $title = '' ) {
		if ( 'youtube' === $service ) {
			$src = preg_replace( '#^https?://(www\.)?youtube\.com/#i', 'https://www.youtube-nocookie.com/', $src );
		}
		if ( false !== strpos( (string) $width, '%' ) ) {
			$style = 'height:' . (int) $height . 'px';
		} else {
			$ratio = ( (float) $width > 0 ) ? round( (float) $height / (float) $width * 100, 2 ) : 56.25;
			$style = 'padding-top:' . $ratio . '%';
		}
		$ui    = Lets_Cookies_Settings::ui_strings();
		$title = '' !== $title ? $title : sprintf( $ui['embed_title'], $name );
		$open  = self::public_url( $service, $src );

		$iframe = sprintf(
			'<iframe data-lets-src="%s" title="%s" loading="lazy" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>',
			esc_attr( $src ),
			esc_attr( $title )
		);

		$html  = '<div class="lets-ck-embed" data-lets-category="embedded" data-lets-service="' . esc_attr( $service ) . '" style="' . esc_attr( $style ) . '">';
		$html .= '<template>' . $iframe . '</template>';
		$html .= '<div class="lets-ck-embed__box">';
		$html .= '<p>' . sprintf( esc_html( $ui['embed_notice'] ), '<strong>' . esc_html( $name ) . '</strong>' ) . '</p>';
		$html .= '<button type="button" class="lets-ck-embed__btn">' . esc_html( $ui['embed_load'] ) . '</button>';
		$html .= '<p class="lets-ck-embed__note">' . esc_html( $ui['embed_note'] );
		if ( $open ) {
			$html .= ' <a href="' . esc_url( $open ) . '" target="_blank" rel="noopener noreferrer">' . sprintf( esc_html( $ui['embed_open'] ), esc_html( $name ) ) . '</a>';
		}
		$html .= '</p></div></div>';
		return $html;
	}

	/**
	 * Endereço para abrir o conteúdo no site do provedor (sem carregar nada aqui).
	 */
	private static function public_url( $service, $src ) {
		if ( 'youtube' === $service && preg_match( '#/embed/([A-Za-z0-9_-]{6,})#', $src, $id ) ) {
			return 'https://www.youtube.com/watch?v=' . $id[1];
		}
		if ( 'vimeo' === $service && preg_match( '#/video/(\d+)#', $src, $id ) ) {
			return 'https://vimeo.com/' . $id[1];
		}
		if ( 'spotify' === $service ) {
			return str_replace( '/embed/', '/', strtok( $src, '?' ) );
		}
		if ( 'soundcloud' === $service ) {
			parse_str( (string) wp_parse_url( $src, PHP_URL_QUERY ), $q );
			$url = isset( $q['url'] ) ? (string) $q['url'] : '';
			return 0 === strpos( $url, 'https://soundcloud.com/' ) ? $url : 'https://soundcloud.com';
		}
		if ( 'googlemaps' === $service ) {
			return 'https://www.google.com/maps';
		}
		return '';
	}

	/**
	 * Script bloqueado até o consentimento da categoria.
	 *
	 * @param string $category analytics | embedded | marketing.
	 * @param string $code     JavaScript inline (opcional).
	 * @param string $src      URL do script externo (opcional).
	 * @param string $service  Chave do serviço, para depuração.
	 * @return string
	 */
	public static function script( $category, $code = '', $src = '', $service = '' ) {
		$attrs = 'type="text/plain" data-lets-category="' . esc_attr( $category ) . '"';
		if ( '' !== $service ) {
			$attrs .= ' data-lets-service="' . esc_attr( $service ) . '"';
		}
		if ( '' !== $src ) {
			$attrs .= ' data-lets-src="' . esc_url( $src ) . '"';
		}
		// O código é gerado pelo próprio plugin a partir de IDs já validados.
		return '<script ' . $attrs . '>' . $code . '</script>' . "\n";
	}
}

/**
 * Bloqueio na página inteira: scripts e iframes de rastreamento que outros
 * plugins ou o tema imprimem (Site Kit, plugin do RD Station, YouTube no
 * header, AddToAny, pixels colados no tema) viram text/plain com a categoria
 * certa e só rodam depois do consentimento.
 *
 * Fica neste arquivo para a atualização pelo editor de plugins do WordPress,
 * que não cria arquivos novos.
 */
class Lets_Cookies_Page_Blocker {

	const DETECTED = 'lets_cookies_detected';

	/** Serviços encontrados na página atual. */
	private static $found = array();

	/** Quantas vezes o carregador de cada serviço aparece na página atual. */
	private static $counts = array();

	/** Visita de verificação pedida pelo painel (botão "Verificar o site agora"). */
	private static $scan = false;

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 0 );
	}

	/**
	 * Liga o buffer só nas páginas do site (nada de painel, feed, REST ou AJAX).
	 */
	public static function start() {
		$settings = Lets_Cookies_Settings::get();
		if ( self::scan_requested() && ! is_admin() && ! is_feed() ) {
			self::$scan = true;
			if ( function_exists( 'nocache_headers' ) ) {
				nocache_headers();
			}
			ob_start( array( __CLASS__, 'finish' ) );
			return;
		}
		if ( empty( $settings['page_blocking'] ) || is_admin() || is_feed() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) ) {
			return;
		}
		if ( ! apply_filters( 'lets_cookies_page_blocking', true ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'finish' ) );
	}

	/**
	 * Callback do buffer.
	 *
	 * @param string $html Página.
	 * @return string
	 */
	public static function finish( $html ) {
		if ( ! self::is_html( $html ) ) {
			return $html;
		}
		$out = self::filter( $html );
		self::remember( self::$found, self::$scan );
		if ( self::$scan ) {
			update_option(
				Lets_Cookies_Health::LAST_SCAN,
				array(
					'time'   => time(),
					'ok'     => true,
					'found'  => self::$found,
					'counts' => self::$counts,
				),
				false
			);
			$settings = Lets_Cookies_Settings::get();
			if ( empty( $settings['page_blocking'] ) ) {
				return $html;
			}
		}
		return $out;
	}

	/**
	 * A visita de verificação traz um código de uso único, criado pelo painel
	 * e válido por poucos minutos.
	 *
	 * @return bool
	 */
	public static function scan_requested() {
		if ( empty( $_GET[ Lets_Cookies_Health::SCAN_ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		$token = get_transient( Lets_Cookies_Health::TOKEN );
		$given = (string) wp_unslash( $_GET[ Lets_Cookies_Health::SCAN_ARG ] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return is_string( $token ) && '' !== $token && hash_equals( $token, $given );
	}

	/**
	 * Só mexe em respostas HTML.
	 *
	 * @param string $html Corpo da resposta.
	 * @return bool
	 */
	private static function is_html( $html ) {
		if ( function_exists( 'headers_list' ) ) {
			foreach ( headers_list() as $header ) {
				if ( 0 === stripos( $header, 'content-type:' ) && false === stripos( $header, 'text/html' ) ) {
					return false;
				}
			}
		}
		return false !== stripos( $html, '<body' ) || false !== stripos( $html, '</head>' );
	}

	/**
	 * Regras: trecho procurado no endereço ou no código => [serviço, categoria].
	 * A primeira regra que bate decide.
	 *
	 * @return array<int,array{0:string,1:string,2:string,3:string}> [onde (src|code|any), trecho, serviço, categoria]
	 */
	public static function rules() {
		$rules = array(
			// Necessários: só entram na lista de cookies, nunca são bloqueados.
			array( 'any', 'google.com/recaptcha', 'recaptcha', 'necessary' ),
			array( 'any', 'gstatic.com/recaptcha', 'recaptcha', 'necessary' ),
			array( 'any', 'recaptcha.net/recaptcha', 'recaptcha', 'necessary' ),
			array( 'src', 'googletagmanager.com/gtag/js?id=AW-', 'google_ads', 'marketing' ),
			array( 'src', 'googletagmanager.com/gtag/js', 'ga4', 'analytics' ),
			array( 'src', 'googletagmanager.com/gtm.js', 'gtm', 'analytics' ),
			array( 'code', 'googletagmanager.com/gtm.js', 'gtm', 'analytics' ),
			array( 'any', 'google-analytics.com/analytics.js', 'ga4', 'analytics' ),
			array( 'any', 'google-analytics.com/ga.js', 'ga4', 'analytics' ),
			array( 'any', 'googleadservices.com', 'google_ads', 'marketing' ),
			array( 'any', 'doubleclick.net', 'google_ads', 'marketing' ),
			array( 'any', 'clarity.ms/tag', 'clarity', 'analytics' ),
			array( 'any', 'static.hotjar.com', 'hotjar', 'analytics' ),
			array( 'any', '/js/loader-scripts/', 'rdstation', 'marketing' ),
			array( 'any', 'connect.facebook.net', 'meta', 'marketing' ),
			array( 'code', 'fbq(', 'meta', 'marketing' ),
			array( 'any', 'snap.licdn.com', 'linkedin', 'marketing' ),
			array( 'code', '_linkedin_partner_id', 'linkedin', 'marketing' ),
			array( 'any', 'analytics.tiktok.com', 'tiktok', 'marketing' ),
			array( 'any', 'bat.bing.com', 'bing', 'marketing' ),
			array( 'src', 'youtube.com/iframe_api', 'youtube', 'embedded' ),
			array( 'src', 'youtube.com/player_api', 'youtube', 'embedded' ),
			array( 'src', 'static.addtoany.com', 'addtoany', 'embedded' ),
			array( 'src', 'platform.twitter.com/widgets.js', 'twitter', 'embedded' ),
		);
		/**
		 * Acrescenta ou tira regras. Cada regra: [ 'src'|'code'|'any', trecho, serviço, categoria ].
		 */
		return apply_filters( 'lets_cookies_block_rules', $rules );
	}

	/**
	 * Descobre serviço e categoria de um script.
	 *
	 * @param string $src  Endereço (vazio se inline).
	 * @param string $code Código inline.
	 * @return array|null [serviço, categoria]
	 */
	public static function classify( $src, $code ) {
		foreach ( self::rules() as $rule ) {
			list( $where, $needle, $service, $category ) = $rule;
			$hit = ( 'src' !== $where && '' !== $code && false !== stripos( $code, $needle ) )
				|| ( 'code' !== $where && '' !== $src && false !== stripos( $src, $needle ) );
			if ( $hit ) {
				return array( $service, $category );
			}
		}
		// Configuração do gtag colada no tema ou impressa por outro plugin (Site Kit).
		if ( '' !== $code && preg_match_all( '#gtag\(\s*[\'"]config[\'"]\s*,\s*[\'"](G|GT|AW|DC)-#i', $code, $m ) ) {
			$prefixes = array_map( 'strtoupper', $m[1] );
			$ads_only = ! array_intersect( $prefixes, array( 'G', 'GT' ) );
			return $ads_only ? array( 'google_ads', 'marketing' ) : array( 'ga4', 'analytics' );
		}
		return null;
	}

	/**
	 * Aplica o bloqueio ao HTML.
	 *
	 * @param string $html Página inteira.
	 * @return string
	 */
	public static function filter( $html ) {
		self::$found  = array();
		self::$counts = array();

		$html = preg_replace_callback( '#<script\b([^>]*)>(.*?)</script\s*>#is', array( __CLASS__, 'script_tag' ), $html );

		// Pixels em <noscript> (imagem do Meta, iframe do Tag Manager) carregariam sem perguntar.
		$html = preg_replace_callback(
			'#<noscript\b[^>]*>(.*?)</noscript\s*>#is',
			function ( $m ) {
				foreach ( Lets_Cookies_Page_Blocker::rules() as $rule ) {
					if ( 'necessary' !== $rule[3] && 'code' !== $rule[0] && false !== stripos( $m[1], $rule[1] ) ) {
						return '';
					}
				}
				return false !== stripos( $m[1], 'facebook.com/tr' ) || false !== stripos( $m[1], 'googletagmanager.com/ns.html' ) ? '' : $m[0];
			},
			$html
		);

		// Iframes do tema, fora do conteúdo (mapa no rodapé, vídeo no cabeçalho).
		$pos = stripos( $html, '<body' );
		if ( false !== $pos ) {
			$body = Lets_Cookies_Blocker::filter_content( substr( $html, $pos ) );
			$html = substr( $html, 0, $pos ) . $body;
		}
		return $html;
	}

	/**
	 * Converte uma tag <script> de rastreamento em text/plain.
	 *
	 * @param array $m Correspondência da regex.
	 * @return string
	 */
	private static function script_tag( $m ) {
		$attrs = $m[1];
		$code  = $m[2];

		if ( preg_match( '#\sdata-lets-(category|ignore)\b#i', ' ' . $attrs ) || preg_match( '#\sid=["\']?lets-cookies#i', ' ' . $attrs ) ) {
			return $m[0];
		}
		$type = '';
		if ( preg_match( '#\stype\s*=\s*["\']?([^"\'\s>]+)#i', ' ' . $attrs, $t ) ) {
			$type = strtolower( $t[1] );
		}
		if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'application/javascript', 'module' ), true ) ) {
			return $m[0];
		}
		$src = '';
		if ( preg_match( '#\ssrc\s*=\s*(["\'])(.*?)\1#is', ' ' . $attrs, $s ) || preg_match( '#\ssrc\s*=\s*([^\s>]+)#i', ' ' . $attrs, $s2 ) ) {
			$src = isset( $s[2] ) ? $s[2] : $s2[1];
		}

		$hit = self::classify( html_entity_decode( $src ), $code );
		if ( null === $hit ) {
			return $m[0];
		}
		list( $service, $category ) = $hit;
		self::$found[ $service ] = $category;
		if ( self::is_loader( $service, $src, $code ) ) {
			self::$counts[ $service ] = ( isset( self::$counts[ $service ] ) ? self::$counts[ $service ] : 0 ) + 1;
		}
		// Necessário (reCAPTCHA): fica registrado para a lista de cookies, mas roda sem esperar.
		if ( 'necessary' === $category ) {
			return $m[0];
		}

		// Categoria desligada no site: o serviço nunca é autorizado, mas continua bloqueado.
		$new = preg_replace( '#\stype\s*=\s*(["\'])[^"\']*\1|\stype\s*=\s*[^\s>]+#i', '', ' ' . $attrs );
		$new = preg_replace( '#\ssrc\s*=\s*(["\'])#i', ' data-lets-src=$1', $new, 1 );
		if ( false === strpos( $new, 'data-lets-src' ) ) {
			$new = preg_replace( '#\ssrc\s*=#i', ' data-lets-src=', $new, 1 );
		}
		$extra = ' type="text/plain" data-lets-category="' . esc_attr( $category ) . '" data-lets-service="' . esc_attr( $service ) . '"';
		if ( 'module' === $type ) {
			$extra .= ' data-lets-type="module"';
		}
		$new = trim( $new );
		return '<script' . $extra . ( '' !== $new ? ' ' . $new : '' ) . '>' . $code . '</script>';
	}

	/**
	 * Guarda os serviços encontrados, para listá-los no painel e na política.
	 * Só grava quando aparece algo novo ou a cada dia, para não pesar o banco.
	 *
	 * @param array $found serviço => categoria.
	 */
	/**
	 * Diz se o script carrega a ferramenta (e não só a chama, como um
	 * fbq('track') solto). Serve para contar instalações repetidas.
	 *
	 * @param string $service Serviço.
	 * @param string $src     Endereço do script.
	 * @param string $code    Código inline.
	 * @return bool
	 */
	private static function is_loader( $service, $src, $code ) {
		if ( '' !== $src ) {
			return true;
		}
		foreach ( self::rules() as $rule ) {
			if ( $rule[2] === $service && 'src' !== $rule[0] && preg_match( '#[./]#', $rule[1] ) && false !== stripos( $code, $rule[1] ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Quantas vezes cada serviço apareceu na última página filtrada.
	 *
	 * @return array
	 */
	public static function counts() {
		return self::$counts;
	}

	private static function remember( $found, $force = false ) {
		if ( ! $found ) {
			return;
		}
		$saved   = get_option( self::DETECTED, array() );
		$saved   = is_array( $saved ) ? $saved : array();
		$now     = time();
		$changed = false;
		foreach ( $found as $service => $category ) {
			$count = isset( self::$counts[ $service ] ) ? self::$counts[ $service ] : 0;
			if ( $force || ! isset( $saved[ $service ] ) || $saved[ $service ]['seen'] < $now - DAY_IN_SECONDS || ( isset( $saved[ $service ]['count'] ) ? $saved[ $service ]['count'] : 0 ) < $count ) {
				$saved[ $service ] = array(
					'category' => $category,
					'seen'     => $now,
					'first'    => isset( $saved[ $service ]['first'] ) ? $saved[ $service ]['first'] : $now,
					'count'    => $count,
				);
				$changed           = true;
			}
		}
		if ( $changed ) {
			update_option( self::DETECTED, $saved, false );
		}
	}

	/**
	 * Serviços vistos no site nos últimos 30 dias.
	 *
	 * @return array serviço => [category, seen, first]
	 */
	public static function detected() {
		$saved = get_option( self::DETECTED, array() );
		$out   = array();
		foreach ( is_array( $saved ) ? $saved : array() as $service => $info ) {
			if ( isset( $info['seen'] ) && $info['seen'] >= time() - 30 * DAY_IN_SECONDS ) {
				$out[ $service ] = $info;
			}
		}
		return $out;
	}
}

/**
 * Situação do site para o painel: o que está instalado, por onde, e o que
 * pode dar errado (código duplicado, outro gerenciador de cookies, categoria
 * desligada). Também fica neste arquivo por causa do editor de plugins.
 */
class Lets_Cookies_Health {

	const LAST_SCAN = 'lets_cookies_last_scan';
	const TOKEN     = 'lets_cookies_scan_token';
	const SCAN_ARG  = 'lets_cookies_scan';

	/**
	 * Gerenciadores de cookies conhecidos, pela pasta do plugin.
	 *
	 * @return array
	 */
	public static function consent_plugins() {
		return array(
			'cookie-law-info'                        => 'CookieYes',
			'complianz-gdpr'                         => 'Complianz',
			'complianz-gdpr-premium'                 => 'Complianz',
			'cookiebot'                              => 'Cookiebot',
			'cookie-notice'                          => 'Cookie Notice',
			'gdpr-cookie-compliance'                 => 'GDPR Cookie Compliance',
			'gdpr-cookie-consent'                    => 'WP Cookie Consent',
			'real-cookie-banner'                     => 'Real Cookie Banner',
			'real-cookie-banner-pro'                 => 'Real Cookie Banner',
			'borlabs-cookie'                         => 'Borlabs Cookie',
			'iubenda-cookie-law-solution'            => 'iubenda',
			'uk-cookie-consent'                      => 'Termly',
			'cookie-script-com'                      => 'Cookie-Script',
			'beautiful-and-responsive-cookie-consent' => 'Beautiful Cookie Consent Banner',
			'wpconsent-cookies-banner-privacy-suite' => 'WPConsent',
		);
	}

	/**
	 * Plugins que costumam carregar uma das ferramentas da aba Integrações.
	 * serviço => [ pasta => nome ].
	 *
	 * @return array
	 */
	public static function loader_plugins() {
		return array(
			'gtm'       => array( 'duracelltomi-google-tag-manager' => 'GTM4WP' ),
			'rdstation' => array(
				'integracao-rd-station' => 'plugin RD Station',
				'rd-station'            => 'plugin RD Station',
			),
			'meta'      => array(
				'pixelyoursite'          => 'PixelYourSite',
				'official-facebook-pixel' => 'Meta Pixel for WordPress',
			),
			'clarity'   => array( 'microsoft-clarity' => 'plugin Microsoft Clarity' ),
		);
	}

	/**
	 * Pastas dos plugins ativos.
	 *
	 * @return array
	 */
	public static function active_dirs() {
		$list = (array) get_option( 'active_plugins', array() );
		if ( function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site_option' ) ) {
			$list = array_merge( $list, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$dirs = array();
		foreach ( $list as $file ) {
			$dirs[] = strtok( (string) $file, '/' );
		}
		return array_values( array_unique( $dirs ) );
	}

	/**
	 * Outros gerenciadores de cookies ativos.
	 *
	 * @param array|null $dirs Pastas ativas (para testes).
	 * @return array Nomes.
	 */
	public static function conflicts( $dirs = null ) {
		$dirs  = null === $dirs ? self::active_dirs() : $dirs;
		$known = self::consent_plugins();
		$out   = array();
		foreach ( $dirs as $dir ) {
			if ( isset( $known[ $dir ] ) ) {
				$out[] = $known[ $dir ];
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Plugins ativos que carregam cada serviço por conta própria.
	 *
	 * @param array|null $dirs Pastas ativas (para testes).
	 * @return array serviço => [ nomes ].
	 */
	public static function plugin_loaders( $dirs = null ) {
		$dirs = null === $dirs ? self::active_dirs() : $dirs;
		$out  = array();
		foreach ( self::loader_plugins() as $service => $plugins ) {
			foreach ( $plugins as $dir => $label ) {
				if ( in_array( $dir, $dirs, true ) ) {
					$out[ $service ][] = $label;
				}
			}
		}
		// Site Kit: só conta os módulos ligados que imprimem a tag no site.
		if ( in_array( 'google-site-kit', $dirs, true ) ) {
			$modules = (array) get_option( 'googlesitekit_active_modules', array() );
			$ga      = get_option( 'googlesitekit_analytics-4_settings', array() );
			$ga_tag  = ! is_array( $ga ) || ! isset( $ga['useSnippet'] ) || $ga['useSnippet'];
			if ( in_array( 'analytics-4', $modules, true ) && $ga_tag ) {
				$out['ga4'][] = 'Site Kit';
			}
			$tm = get_option( 'googlesitekit_tagmanager_settings', array() );
			if ( in_array( 'tagmanager', $modules, true ) && ( ! is_array( $tm ) || ! isset( $tm['useSnippet'] ) || $tm['useSnippet'] ) ) {
				$out['gtm'][] = 'Site Kit';
			}
			if ( in_array( 'ads', $modules, true ) ) {
				$out['google_ads'][] = 'Site Kit';
			}
		}
		foreach ( $out as $service => $labels ) {
			$out[ $service ] = array_values( array_unique( $labels ) );
		}
		return $out;
	}

	/**
	 * Uma linha por ferramenta, com por onde ela entra e a situação.
	 *
	 * @param array      $s        Configurações.
	 * @param array      $detected Serviços vistos nas páginas.
	 * @param array      $loaders  Plugins que carregam cada serviço.
	 * @param array|null $scan     Última verificação.
	 * @return array
	 */
	public static function services_report( $s, $detected, $loaders, $scan = null ) {
		$catalog = Lets_Cookies_Catalog::services();
		$labels  = Lets_Cookies_Settings::category_labels();
		$enabled = Lets_Cookies_Settings::enabled_categories();
		$keys    = array();
		foreach ( (array) $s['integrations'] as $key => $value ) {
			if ( '' !== trim( (string) $value ) ) {
				$keys[] = $key;
			}
		}
		$keys = array_values( array_unique( array_merge( $keys, array_keys( $detected ), array_keys( $loaders ) ) ) );
		$rows = array();
		foreach ( $keys as $key ) {
			$lets     = '' !== trim( (string) ( isset( $s['integrations'][ $key ] ) ? $s['integrations'][ $key ] : '' ) );
			$seen     = isset( $detected[ $key ] );
			$category = $seen ? $detected[ $key ]['category'] : ( isset( $catalog[ $key ] ) ? $catalog[ $key ]['category'] : 'marketing' );
			$count    = $seen && isset( $detected[ $key ]['count'] ) ? (int) $detected[ $key ]['count'] : 0;
			if ( is_array( $scan ) && ! empty( $scan['ok'] ) && $seen && $scan['time'] >= $detected[ $key ]['seen'] - 60 ) {
				$count = isset( $scan['counts'][ $key ] ) ? (int) $scan['counts'][ $key ] : $count;
			}
			$others = isset( $loaders[ $key ] ) ? $loaders[ $key ] : array();
			if ( $seen && ! $others ) {
				$others = array( 'outro plugin ou o tema' );
			}
			$via = array();
			if ( $lets ) {
				$via[] = 'Lets Cookies (Integrações)';
			}
			$via = array_merge( $via, $others );

			$name = isset( $catalog[ $key ] ) ? $catalog[ $key ]['name'] : $key;
			if ( 'necessary' === $category ) {
				$status = 'ok';
				$text   = 'Necessário para o site funcionar: carrega sem pedir consentimento e aparece na lista de cookies.';
			} elseif ( ! in_array( $category, $enabled, true ) ) {
				$status = 'error';
				$text   = sprintf( 'A categoria %s está desligada na aba Geral: esta ferramenta nunca vai rodar.', $labels[ $category ] );
			} elseif ( $lets && ( $seen || isset( $loaders[ $key ] ) ) ) {
				$status = 'error';
				$text   = sprintf( 'Instalada duas vezes: pelo Lets Cookies e por %s. Apague o campo na aba Integrações ou desligue a ferramenta em %s.', implode( ', ', $others ), implode( ', ', $others ) );
			} elseif ( $count > 1 ) {
				$status = 'error';
				$text   = sprintf( 'O código aparece %d vezes na página inicial. Deixe só uma instalação (veja plugins como WPCode e o código do tema).', $count );
			} elseif ( ! $lets && ! $seen ) {
				$status = 'warning';
				$text   = sprintf( '%s está ativo, mas a ferramenta não foi vista no site. Clique em "Verificar o site agora".', implode( ', ', $others ) );
			} elseif ( ! $lets && empty( $s['page_blocking'] ) ) {
				$status = 'error';
				$text   = 'Carrega sem pedir consentimento: o bloqueio na página inteira está desligado.';
			} else {
				$status = 'ok';
				$text   = sprintf( 'Só carrega depois do consentimento de %s.', $labels[ $category ] );
			}
			$rows[ $key ] = array(
				'name'     => $name,
				'category' => $labels[ $category ],
				'via'      => $via,
				'status'   => $status,
				'text'     => $text,
			);
		}
		return $rows;
	}

	/**
	 * O pior estado entre os avisos gerais e as ferramentas.
	 *
	 * @param array $issues Avisos gerais.
	 * @param array $report Linhas das ferramentas.
	 * @return string ok|warning|error
	 */
	public static function worst( $issues, $report ) {
		$all = array();
		foreach ( $issues as $i ) {
			$all[] = $i[0];
		}
		foreach ( $report as $r ) {
			$all[] = $r['status'];
		}
		if ( in_array( 'error', $all, true ) ) {
			return 'error';
		}
		return in_array( 'warning', $all, true ) ? 'warning' : 'ok';
	}

	/**
	 * Problemas gerais do site, do mais grave para o menos grave.
	 *
	 * @param array $s         Configurações.
	 * @param array $conflicts Outros gerenciadores ativos.
	 * @return array [ [ status, texto ] ].
	 */
	public static function site_issues( $s, $conflicts ) {
		$out = array();
		if ( $conflicts ) {
			$out[] = array( 'error', sprintf( 'Outro gerenciador de cookies está ativo: %s. Dois banners brigam entre si e um pode liberar o que o outro bloqueia. Desative em Plugins e deixe só o Lets Cookies.', implode( ', ', $conflicts ) ) );
		}
		if ( empty( $s['page_blocking'] ) ) {
			$out[] = array( 'warning', 'O bloqueio na página inteira está desligado: ferramentas instaladas por outros plugins ou pelo tema carregam sem consentimento.' );
		}
		if ( '' === $s['policy_url'] ) {
			$out[] = array( 'warning', 'Falta o link da Política de Cookies (logo abaixo): o banner fica sem o link para a política e para o exercício de direitos.' );
		}
		if ( '' === $s['rights_url'] ) {
			$out[] = array( 'warning', 'Falta o link para exercer direitos (logo abaixo). A ANPD pede o contato do encarregado (DPO) publicado no site (Resolução CD/ANPD nº 18/2024): use a página do encarregado ou um mailto: com o e-mail dele.' );
		}
		$low = array();
		if ( Lets_Cookies_Settings::contrast( $s['color_primary'], $s['color_button_text'] ) < 4.5 ) {
			$low[] = 'botões';
		}
		if ( Lets_Cookies_Settings::contrast( $s['color_background'], $s['color_text'] ) < 4.5 ) {
			$low[] = 'texto do banner';
		}
		if ( $low ) {
			$out[] = array( 'warning', sprintf( 'Contraste abaixo de 4,5:1 (%s): parte dos visitantes não consegue ler o banner. Ajuste as cores logo abaixo.', implode( ' e ', $low ) ) );
		}
		$change = self::consent_change( $s );
		if ( $change ) {
			$out[] = array( 'warning', sprintf( 'Entraram ferramentas que pedem consentimento desde a versão %d da política: %s. Quem já aceitou não foi avisado delas. O Guia da ANPD pede novo consentimento quando a finalidade muda: use o botão "Pedir consentimento de novo".', (int) $s['policy_version'], implode( ', ', $change ) ) );
		}
		return $out;
	}

	const FINGERPRINT = 'lets_cookies_consent_services';

	/**
	 * Serviços que pedem consentimento hoje (sem os necessários), com seus cookies.
	 *
	 * @return array chave => [ nome, categoria, cookies ].
	 */
	public static function consent_services() {
		$out = array();
		foreach ( Lets_Cookies_Catalog::active_services() as $key => $service ) {
			if ( 'necessary' === $service['category'] ) {
				continue;
			}
			$names = array();
			foreach ( (array) $service['cookies'] as $c ) {
				$names[] = (string) $c[0];
			}
			sort( $names );
			$out[ $key ] = array( $service['name'], $service['category'], $names );
		}
		ksort( $out );
		return $out;
	}

	/**
	 * Ferramentas que entraram depois da versão atual da política. A primeira
	 * leitura de cada versão guarda o que estava ativo nela: aumentar a versão
	 * (pelo botão ou à mão) é aceitar a lista nova.
	 *
	 * @param array      $s       Configurações.
	 * @param array|null $current Serviços atuais (para testes).
	 * @return array Nomes das ferramentas novas.
	 */
	public static function consent_change( $s, $current = null ) {
		$current = null === $current ? self::consent_services() : $current;
		$saved   = get_option( self::FINGERPRINT, array() );
		$version = (int) $s['policy_version'];
		if ( ! is_array( $saved ) || ! isset( $saved['version'], $saved['services'] ) || (int) $saved['version'] !== $version ) {
			update_option( self::FINGERPRINT, array( 'version' => $version, 'services' => $current ), false );
			return array();
		}
		$added = array();
		foreach ( $current as $key => $info ) {
			if ( ! isset( $saved['services'][ $key ] ) || $saved['services'][ $key ][1] !== $info[1] ) {
				$added[] = $info[0];
			}
		}
		return $added;
	}

	/**
	 * Aumenta a versão da política e guarda a lista atual como aceita.
	 *
	 * @return int Versão nova.
	 */
	public static function bump_version() {
		$opt     = get_option( Lets_Cookies_Settings::OPTION, array() );
		$opt     = is_array( $opt ) ? $opt : array();
		$s       = Lets_Cookies_Settings::get();
		$version = (int) $s['policy_version'] + 1;
		$opt['policy_version'] = $version;
		// Grava só a versão: a limpeza do formulário mexeria em campos que não vieram nele.
		$hook = 'sanitize_option_' . Lets_Cookies_Settings::OPTION;
		$cb   = array( 'Lets_Cookies_Settings', 'sanitize' );
		$had  = function_exists( 'remove_filter' ) && remove_filter( $hook, $cb );
		update_option( Lets_Cookies_Settings::OPTION, $opt );
		if ( $had ) {
			add_filter( $hook, $cb );
		}
		update_option( self::FINGERPRINT, array( 'version' => $version, 'services' => self::consent_services() ), false );
		return $version;
	}

	/**
	 * Tira uma opção do cache em memória, para a próxima leitura ir ao banco.
	 *
	 * @param string $name Opção.
	 */
	private static function forget_cached_option( $name ) {
		if ( ! function_exists( 'wp_cache_delete' ) ) {
			return;
		}
		wp_cache_delete( $name, 'options' );
		$notoptions = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $notoptions ) && isset( $notoptions[ $name ] ) ) {
			unset( $notoptions[ $name ] );
			wp_cache_set( 'notoptions', $notoptions, 'options' );
		}
	}

	/**
	 * Visita a página inicial como um visitante, para atualizar a lista do
	 * que o site carrega.
	 *
	 * @return array Resultado gravado.
	 */
	public static function run_scan() {
		$token = wp_generate_password( 24, false );
		set_transient( self::TOKEN, $token, 5 * MINUTE_IN_SECONDS );
		$before = get_option( self::LAST_SCAN, array() );
		$url    = add_query_arg( self::SCAN_ARG, $token, home_url( '/' ) );
		$resp   = wp_remote_get(
			$url,
			array(
				'timeout'     => 20,
				'redirection' => 3,
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'headers'     => array( 'Cache-Control' => 'no-cache' ),
			)
		);
		delete_transient( self::TOKEN );
		// A visita gravou a opção em outro processo: esquece a cópia em memória deste.
		self::forget_cached_option( self::LAST_SCAN );
		self::forget_cached_option( Lets_Cookies_Page_Blocker::DETECTED );
		$after = get_option( self::LAST_SCAN, array() );
		if ( is_array( $after ) && ! empty( $after['ok'] ) && ( ! is_array( $before ) || empty( $before['time'] ) || $after['time'] !== $before['time'] ) ) {
			return $after;
		}
		$error = is_wp_error( $resp )
			? 'O servidor não conseguiu abrir a própria página inicial (' . $resp->get_error_message() . ').'
			: 'A página inicial abriu (código ' . wp_remote_retrieve_response_code( $resp ) . '), mas não passou pelo Lets Cookies. Pode ser cache do servidor: limpe o cache e tente de novo.';
		$result = array(
			'time'   => time(),
			'ok'     => false,
			'error'  => $error,
			'found'  => array(),
			'counts' => array(),
		);
		update_option( self::LAST_SCAN, $result, false );
		return $result;
	}
}
