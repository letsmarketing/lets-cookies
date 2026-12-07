<?php
/**
 * Configurações do plugin: valores padrão, leitura e sanitização.
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Settings {

	const OPTION = 'lets_cookies_settings';

	/** Categorias que dependem de consentimento (Necessários é sempre ativa). */
	const CATEGORIES = array( 'analytics', 'embedded', 'marketing' );

	/**
	 * Valores padrão, já com textos-modelo em português para a LGPD.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled_categories' => array( 'analytics', 'embedded' ),
			'policy_url'         => '',
			'policy_version'     => 1,
			'rights_url'         => '',
			'retention_days'     => 365,
			'show_floating'      => 1,
			'click_to_load'      => 1,
			'position'           => 'bottom-right',
			'color_primary'      => '#55693c',
			'color_text'         => '#1f1f1f',
			'color_background'   => '#ffffff',
			'color_button_text'  => '#ffffff',
			'integrations'       => array(
				'ga4'      => '',
				'clarity'  => '',
				'rdstation' => '',
				'meta'     => '',
				'linkedin' => '',
			),
			'texts'              => array(
				'title'          => 'Sua privacidade',
				'message'        => 'Usamos cookies necessários para o funcionamento do site. Com o seu consentimento, também usamos cookies para entender como o site é utilizado e para exibir conteúdos de terceiros, como vídeos. Você pode aceitar todos, recusar os não necessários ou escolher por categoria.',
				'policy_link'    => 'Política de Cookies',
				'rights_link'    => 'Exercer seus direitos',
				'accept_all'     => 'Aceitar todos',
				'reject_all'     => 'Rejeitar não necessários',
				'customize'      => 'Personalizar',
				'save'           => 'Salvar preferências',
				'prefs_title'    => 'Preferências de cookies',
				'prefs_intro'    => 'Escolha quais categorias de cookies você autoriza. Os cookies necessários ficam sempre ativos, pois sem eles o site não funciona. Você pode mudar sua escolha a qualquer momento pelo link "Preferências de cookies".',
				'always_active'  => 'Sempre ativos',
				'browser_info'   => 'Você também pode bloquear ou apagar cookies nas configurações do seu navegador. Isso pode afetar o funcionamento do site, e alguns recursos de terceiros podem não ser bloqueáveis por esse caminho.',
				'floating_label' => 'Preferências de cookies',
				'cat_necessary'  => 'Essenciais ao funcionamento e à segurança do site. Permitem a navegação entre páginas e registram a sua própria escolha quanto a cookies. Não dependem de consentimento.',
				'cat_analytics'  => 'Permitem entender como os visitantes usam o site, como as páginas mais acessadas e as dificuldades de navegação, para melhorar o conteúdo. Dependem do seu consentimento.',
				'cat_embedded'   => 'Instalados por conteúdos de terceiros exibidos nas páginas, como vídeos, mapas e podcasts, somente quando você os carrega. Dependem do seu consentimento.',
				'cat_marketing'  => 'Usados por redes sociais e plataformas de anúncios para medir campanhas e exibir publicidade relevante. Dependem do seu consentimento.',
			),
			'texts_en'           => self::default_texts_en(),
		);
	}

	/**
	 * Textos padrão em inglês, para sites bilíngues.
	 *
	 * @return array<string,string>
	 */
	public static function default_texts_en() {
		return array(
			'title'          => 'Your privacy',
			'message'        => 'We use cookies that are necessary for the site to work. With your consent, we also use cookies to understand how the site is used and to show third-party content, such as videos. You can accept all, reject non-essential cookies or choose by category.',
			'policy_link'    => 'Cookie Policy',
			'rights_link'    => 'Exercise your rights',
			'accept_all'     => 'Accept all',
			'reject_all'     => 'Reject non-essential',
			'customize'      => 'Customize',
			'save'           => 'Save preferences',
			'prefs_title'    => 'Cookie preferences',
			'prefs_intro'    => 'Choose which cookie categories you allow. Necessary cookies are always active, because the site does not work without them. You can change your choice at any time through the "Cookie preferences" link.',
			'always_active'  => 'Always active',
			'browser_info'   => 'You can also block or delete cookies in your browser settings. This may affect how the site works, and some third-party features may not be blockable this way.',
			'floating_label' => 'Cookie preferences',
			'cat_necessary'  => 'Essential for the site to work and stay secure. They allow navigation between pages and store your own cookie choice. They do not require consent.',
			'cat_analytics'  => 'Help us understand how visitors use the site, such as the most visited pages and navigation issues, so we can improve the content. They require your consent.',
			'cat_embedded'   => 'Set by third-party content shown on the pages, such as videos, maps and podcasts, only when you load it. They require your consent.',
			'cat_marketing'  => 'Used by social networks and advertising platforms to measure campaigns and show relevant ads. They require your consent.',
		);
	}

	/**
	 * Idioma da página atual: 'en' ou 'pt'. Usa o qTranslate-XT ou o Polylang
	 * quando existem; senão, o idioma do WordPress. Pode ser trocado pelo
	 * filtro lets_cookies_language.
	 *
	 * @return string
	 */
	public static function language() {
		$lang = '';
		if ( function_exists( 'qtranxf_getLanguage' ) ) {
			$lang = (string) qtranxf_getLanguage();
		} elseif ( function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language();
		} elseif ( function_exists( 'determine_locale' ) ) {
			$lang = (string) determine_locale();
		}
		$lang = 0 === strpos( strtolower( $lang ), 'en' ) ? 'en' : 'pt';
		$lang = apply_filters( 'lets_cookies_language', $lang );
		return 'en' === $lang ? 'en' : 'pt';
	}

	/**
	 * Textos do banner no idioma da página.
	 *
	 * @return array<string,string>
	 */
	public static function texts() {
		$s = self::get();
		return 'en' === self::language() ? $s['texts_en'] : $s['texts'];
	}

	/**
	 * Nomes das categorias exibidos ao visitante.
	 *
	 * @param string|null $lang Idioma ('pt' ou 'en'); sem valor, o da página.
	 * @return array<string,string>
	 */
	public static function category_labels( $lang = null ) {
		$lang = null === $lang ? self::language() : $lang;
		if ( 'en' === $lang ) {
			return array(
				'necessary' => 'Necessary',
				'analytics' => 'Analytics',
				'embedded'  => 'Embedded content',
				'marketing' => 'Marketing',
			);
		}
		return array(
			'necessary' => 'Necessários',
			'analytics' => 'Analíticos',
			'embedded'  => 'Conteúdo incorporado',
			'marketing' => 'Marketing',
		);
	}

	/**
	 * Textos fixos da interface (não editáveis no painel).
	 *
	 * @param string|null $lang Idioma; sem valor, o da página.
	 * @return array<string,string>
	 */
	public static function ui_strings( $lang = null ) {
		$lang = null === $lang ? self::language() : $lang;
		if ( 'en' === $lang ) {
			return array(
				'close'        => 'Close',
				'view_cookies' => 'View cookies',
				'col_cookie'   => 'Cookie',
				'col_provider' => 'Provider',
				'col_purpose'  => 'Purpose',
				'col_duration' => 'Duration',
				'embed_notice' => 'This content is provided by %s, which may set cookies and transfer browsing data outside Brazil.',
				'embed_load'   => 'Load content',
				'embed_note'   => 'Requires consent to "Embedded content" cookies.',
				'embed_open'   => 'Open on %s',
				'embed_title'  => 'Content from %s',
			);
		}
		return array(
			'close'        => 'Fechar',
			'view_cookies' => 'Ver cookies',
			'col_cookie'   => 'Cookie',
			'col_provider' => 'Provedor',
			'col_purpose'  => 'Finalidade',
			'col_duration' => 'Prazo',
			'embed_notice' => 'Este conteúdo é fornecido por %s, que pode instalar cookies e transferir dados de navegação para fora do Brasil.',
			'embed_load'   => 'Carregar conteúdo',
			'embed_note'   => 'Requer autorização dos cookies de “Conteúdo incorporado”.',
			'embed_open'   => 'Abrir no %s',
			'embed_title'  => 'Conteúdo de %s',
		);
	}

	/**
	 * Traduz finalidade, provedor e prazo de um cookie para o inglês.
	 *
	 * @param array $cookie name, provider, purpose, duration.
	 * @return array
	 */
	public static function translate_cookie( $cookie ) {
		$purposes = apply_filters(
			'lets_cookies_purposes_en',
			array(
				'lets_cookies_consent'     => 'Stores your cookie choice so the notice does not reappear on every page.',
				'_ga'                      => 'Distinguishes visitors to measure the audience.',
				'_ga_*'                    => 'Keeps the session state.',
				'_gid'                     => 'Distinguishes visitors to measure daily audience.',
				'_gcl_au'                  => 'Measures Google Ads conversions.',
				'_clck'                    => 'Stores the Clarity identifier and preferences for this site.',
				'_clsk'                    => 'Links the pages viewed in the same session.',
				'CLID'                     => 'Identifies the first visit to sites using Clarity.',
				'MUID'                     => 'Identifies the browser across Microsoft services.',
				'__trf.src'                => 'Records the source of the visit for marketing automation.',
				'rdtrk'                    => 'Links visits to a contact in the marketing database.',
				'_fbp'                     => 'Measures campaigns and enables ads on Facebook and Instagram.',
				'li_sugr'                  => 'Identifies the browser to measure campaigns.',
				'bcookie'                  => 'Identifies the browser across LinkedIn services.',
				'YSC'                      => 'Records views of embedded videos.',
				'VISITOR_INFO1_LIVE'       => 'Stores player preferences and measures the connection.',
				'VISITOR_PRIVACY_METADATA' => 'Stores the visitor privacy state on YouTube.',
				'vuid'                     => 'Records views of embedded videos.',
				'sp_t'                     => 'Anonymous player identifier.',
				'sp_landing'               => 'Records the entry page in the player.',
				'sc_anonymous_id'          => 'Anonymous identifier of the audio player.',
				'NID'                      => 'Stores preferences and information for Google services such as Maps.',
			)
		);
		$name = (string) $cookie['name'];
		if ( isset( $purposes[ $name ] ) ) {
			$cookie['purpose'] = $purposes[ $name ];
		} elseif ( 0 === strpos( $name, '_ga_' ) && isset( $purposes['_ga_*'] ) ) {
			$cookie['purpose'] = $purposes['_ga_*'];
		}
		if ( 'Este site' === $cookie['provider'] ) {
			$cookie['provider'] = 'This site';
		}
		$cookie['duration'] = self::translate_duration( $cookie['duration'] );
		return $cookie;
	}

	/**
	 * "6 meses" vira "6 months", "Sessão" vira "Session" e assim por diante.
	 *
	 * @param string $duration Prazo em português.
	 * @return string
	 */
	public static function translate_duration( $duration ) {
		$duration = trim( (string) $duration );
		if ( 0 === strcasecmp( $duration, 'Sessão' ) ) {
			return 'Session';
		}
		if ( preg_match( '/^(\d+)\s*(minutos?|horas?|dias?|semanas?|m[eê]s|meses|anos?)$/iu', $duration, $m ) ) {
			$n     = (int) $m[1];
			$units = array(
				'minuto' => 'minute',
				'hora'   => 'hour',
				'dia'    => 'day',
				'semana' => 'week',
				'mes'    => 'month',
				'ano'    => 'year',
			);
			$unit  = strtolower( $m[2] );
			$unit  = str_replace( array( 'ê', 'meses' ), array( 'e', 'mes' ), $unit );
			$unit  = rtrim( $unit, 's' );
			$unit  = 'me' === $unit ? 'mes' : $unit;
			if ( isset( $units[ $unit ] ) ) {
				return $n . ' ' . $units[ $unit ] . ( 1 === $n ? '' : 's' );
			}
		}
		return $duration;
	}

	/**
	 * Endereço no idioma da página (qTranslate-XT), para a política em /en/.
	 *
	 * @param string $url Endereço configurado.
	 * @return string
	 */
	public static function localize_url( $url ) {
		if ( '' !== $url && 'en' === self::language() && 0 !== strpos( $url, 'mailto:' ) && function_exists( 'qtranxf_convertURL' ) ) {
			$url = qtranxf_convertURL( $url, 'en' );
		}
		return apply_filters( 'lets_cookies_localized_url', $url );
	}

	/**
	 * Configurações atuais mescladas com os padrões.
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = get_option( self::OPTION, array() );
		$defaults = self::defaults();
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$merged                 = array_merge( $defaults, $saved );
		$merged['integrations'] = array_merge( $defaults['integrations'], isset( $saved['integrations'] ) && is_array( $saved['integrations'] ) ? $saved['integrations'] : array() );
		$merged['texts']        = array_merge( $defaults['texts'], isset( $saved['texts'] ) && is_array( $saved['texts'] ) ? $saved['texts'] : array() );
		$merged['texts_en']     = array_merge( $defaults['texts_en'], isset( $saved['texts_en'] ) && is_array( $saved['texts_en'] ) ? $saved['texts_en'] : array() );
		return $merged;
	}

	/**
	 * Categorias ativas no site, na ordem de exibição.
	 *
	 * @return string[]
	 */
	public static function enabled_categories() {
		$settings = self::get();
		$enabled  = array_values( array_intersect( self::CATEGORIES, (array) $settings['enabled_categories'] ) );
		return $enabled;
	}

	/**
	 * Sanitiza o que vem do formulário do painel.
	 *
	 * @param array $input Dados enviados.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$current  = self::get();
		$input    = is_array( $input ) ? $input : array();
		$out      = $current;

		$cats                      = isset( $input['enabled_categories'] ) ? (array) $input['enabled_categories'] : array();
		$out['enabled_categories'] = array_values( array_intersect( self::CATEGORIES, array_map( 'sanitize_key', $cats ) ) );

		$out['policy_url']     = isset( $input['policy_url'] ) ? esc_url_raw( trim( $input['policy_url'] ) ) : '';
		$out['rights_url']     = isset( $input['rights_url'] ) ? esc_url_raw( trim( $input['rights_url'] ) ) : '';
		$out['policy_version'] = isset( $input['policy_version'] ) ? max( 1, absint( $input['policy_version'] ) ) : $current['policy_version'];
		$out['retention_days'] = isset( $input['retention_days'] ) ? min( 3650, max( 30, absint( $input['retention_days'] ) ) ) : $current['retention_days'];
		$out['show_floating']  = empty( $input['show_floating'] ) ? 0 : 1;
		$out['click_to_load']  = empty( $input['click_to_load'] ) ? 0 : 1;
		$out['position']       = ( isset( $input['position'] ) && in_array( $input['position'], array( 'bottom-right', 'bottom-left', 'bottom-bar' ), true ) ) ? $input['position'] : 'bottom-right';

		foreach ( array( 'color_primary', 'color_text', 'color_background', 'color_button_text' ) as $key ) {
			$color       = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
			$out[ $key ] = $color ? $color : $defaults[ $key ];
		}

		$patterns = array(
			'ga4'       => '/^G-[A-Z0-9]{4,20}$/',
			'clarity'   => '/^[a-z0-9]{6,20}$/',
			'rdstation' => '/^[a-f0-9-]{8,64}$/i',
			'meta'      => '/^[0-9]{6,20}$/',
			'linkedin'  => '/^[0-9]{3,20}$/',
		);
		foreach ( $patterns as $key => $pattern ) {
			$value = isset( $input['integrations'][ $key ] ) ? trim( (string) $input['integrations'][ $key ] ) : '';
			if ( 'ga4' === $key ) {
				$value = strtoupper( $value );
			}
			if ( 'clarity' === $key ) {
				$value = strtolower( $value );
			}
			$out['integrations'][ $key ] = ( '' !== $value && preg_match( $pattern, $value ) ) ? $value : '';
		}

		foreach ( array_keys( $defaults['texts'] ) as $key ) {
			if ( isset( $input['texts'][ $key ] ) ) {
				// options.php já remove as barras antes de chamar este callback.
				$text                 = sanitize_textarea_field( $input['texts'][ $key ] );
				$out['texts'][ $key ] = '' !== trim( $text ) ? $text : $defaults['texts'][ $key ];
			}
		}

		foreach ( array_keys( $defaults['texts_en'] ) as $key ) {
			if ( isset( $input['texts_en'][ $key ] ) ) {
				$text                    = sanitize_textarea_field( $input['texts_en'][ $key ] );
				$out['texts_en'][ $key ] = '' !== trim( $text ) ? $text : $defaults['texts_en'][ $key ];
			}
		}

		return $out;
	}

	/**
	 * Contraste entre duas cores (WCAG), de 1 a 21.
	 *
	 * @param string $a Cor em hexadecimal.
	 * @param string $b Cor em hexadecimal.
	 * @return float
	 */
	public static function contrast( $a, $b ) {
		$lum = function ( $hex ) {
			$hex = ltrim( (string) $hex, '#' );
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			$out = array();
			foreach ( array( 0, 2, 4 ) as $p ) {
				$c     = hexdec( substr( $hex, $p, 2 ) ) / 255;
				$out[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
			}
			return 0.2126 * $out[0] + 0.7152 * $out[1] + 0.0722 * $out[2];
		};
		$l1 = $lum( $a );
		$l2 = $lum( $b );
		return ( max( $l1, $l2 ) + 0.05 ) / ( min( $l1, $l2 ) + 0.05 );
	}
}
