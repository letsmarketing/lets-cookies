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

	public static function init() {
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 0 );
	}

	/**
	 * Liga o buffer só nas páginas do site (nada de painel, feed, REST ou AJAX).
	 */
	public static function start() {
		$settings = Lets_Cookies_Settings::get();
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
		self::remember( self::$found );
		return $out;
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
		self::$found = array();

		$html = preg_replace_callback( '#<script\b([^>]*)>(.*?)</script\s*>#is', array( __CLASS__, 'script_tag' ), $html );

		// Pixels em <noscript> (imagem do Meta, iframe do Tag Manager) carregariam sem perguntar.
		$html = preg_replace_callback(
			'#<noscript\b[^>]*>(.*?)</noscript\s*>#is',
			function ( $m ) {
				foreach ( Lets_Cookies_Page_Blocker::rules() as $rule ) {
					if ( 'code' !== $rule[0] && false !== stripos( $m[1], $rule[1] ) ) {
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
	private static function remember( $found ) {
		if ( ! $found ) {
			return;
		}
		$saved   = get_option( self::DETECTED, array() );
		$saved   = is_array( $saved ) ? $saved : array();
		$now     = time();
		$changed = false;
		foreach ( $found as $service => $category ) {
			if ( ! isset( $saved[ $service ] ) || $saved[ $service ]['seen'] < $now - DAY_IN_SECONDS ) {
				$saved[ $service ] = array(
					'category' => $category,
					'seen'     => $now,
					'first'    => isset( $saved[ $service ]['first'] ) ? $saved[ $service ]['first'] : $now,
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
