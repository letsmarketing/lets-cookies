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
	const CATEGORIES = array( 'functional', 'analytics', 'embedded', 'marketing' );

	/** Revisão dos textos-padrão: subir quando um texto-padrão mudar, para trocar os antigos nos sites. */
	const TEXTS_REV = 2;

	/** Textos-padrão antigos: quem nunca os editou recebe os novos. */
	const OLD_DEFAULTS_PT = array(
		'message'     => 'Usamos cookies necessários para o funcionamento do site. Com o seu consentimento, também usamos cookies para entender como o site é utilizado e para exibir conteúdos de terceiros, como vídeos. Você pode aceitar todos, recusar os não necessários ou escolher por categoria.',
		'prefs_intro' => 'Escolha quais categorias de cookies você autoriza. Os cookies necessários ficam sempre ativos, pois sem eles o site não funciona. Você pode mudar sua escolha a qualquer momento pelo link "Preferências de cookies".',
		'browser_info'  => 'Você também pode bloquear ou apagar cookies nas configurações do seu navegador. Isso pode afetar o funcionamento do site, e alguns recursos de terceiros podem não ser bloqueáveis por esse caminho.',
		'cat_necessary' => 'Essenciais ao funcionamento e à segurança do site. Permitem a navegação entre páginas e registram a sua própria escolha quanto a cookies. Não dependem de consentimento.',
		'cat_analytics' => 'Permitem entender como os visitantes usam o site, como as páginas mais acessadas e as dificuldades de navegação, para melhorar o conteúdo. Dependem do seu consentimento.',
		'cat_embedded'  => 'Instalados por conteúdos de terceiros exibidos nas páginas, como vídeos, mapas e podcasts, somente quando você os carrega. Dependem do seu consentimento.',
	);

	const OLD_DEFAULTS_EN = array(
		'message' => array(
			'We use cookies that are necessary for the site to work. With your consent, we also use cookies to understand how the site is used and to show third-party content, such as videos. You can accept all, reject non-essential cookies or choose by category.',
			'We use cookies and similar technologies to keep this site working properly and securely. With your consent, we may also use them to analyse browsing, personalise features, provide third-party content and carry out marketing and advertising activities. You can accept all, reject non-essential ones or choose by category.',
		),
		'prefs_intro' => array(
			'Choose which cookie categories you allow. Necessary cookies are always active, because the site does not work without them. You can change your choice at any time through the "Cookie preferences" link.',
			'Choose the purposes for which you allow the use of cookies and similar technologies. Strictly necessary cookies remain active because they are essential. You can change or withdraw your permissions at any time, free of charge, through the "Cookie preferences" link.',
		),
		'browser_info' => array(
			'You can also block or delete cookies in your browser settings. This may affect how the site works, and some third-party features may not be blockable this way.',
			'You can also block or delete cookies in your browser settings. This may affect how the site works. Some tracking technologies may not be fully controlled through browser settings. To manage the permissions given on this site, also use the "Cookie preferences" option.',
		),
		'cat_necessary' => array(
			'Essential for the site to work and stay secure. They allow navigation between pages and store your own cookie choice. They do not require consent.',
			'Used to make the site work properly and securely, including essential features, security mechanisms and the storage of your privacy preferences. They remain active regardless of consent, subject to the legal bases applicable to the processing of personal data.',
		),
		'cat_analytics' => array(
			'Help us understand how visitors use the site, such as the most visited pages and navigation issues, so we can improve the content. They require your consent.',
			'Help us understand how visitors use the site, identify the most visited pages and assess performance and any browsing difficulties, helping to improve content and features. Their use on this site depends on your consent.',
		),
		'cat_embedded' => array(
			'Set by third-party content shown on the pages, such as videos, maps and podcasts, only when you load it. They require your consent.',
			'May be used by external providers that deliver videos, maps, podcasts and other content integrated into the site. These providers may process information about your device and your browsing. Loading this content, when it involves processing that requires consent, depends on your permission.',
		),
		'reject_all' => array(
			'Reject non-essential',
		),
		'cat_functional' => array(
			'Allow us to personalise site features and store preferences related to your browsing experience, such as language and other optional settings. When they are not strictly necessary, their use depends on your consent.',
		),
		'cat_marketing' => array(
			'Used by social networks and advertising platforms to measure campaigns and show relevant ads. They require your consent.',
		),
	);

	/**
	 * Troca os textos-padrão antigos pelos novos, sem tocar nos que
	 * o cliente editou.
	 *
	 * @return bool Se algo mudou.
	 */
	public static function migrate_texts() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			return false;
		}
		$changed = false;
		foreach ( array( 'texts' => self::OLD_DEFAULTS_PT, 'texts_en' => self::OLD_DEFAULTS_EN ) as $group => $old ) {
			if ( empty( $saved[ $group ] ) || ! is_array( $saved[ $group ] ) ) {
				continue;
			}
			foreach ( $old as $key => $texts ) {
				if ( isset( $saved[ $group ][ $key ] ) && in_array( trim( $saved[ $group ][ $key ] ), (array) $texts, true ) ) {
					unset( $saved[ $group ][ $key ] );
					$changed = true;
				}
			}
		}
		if ( $changed ) {
			$hook = 'sanitize_option_' . self::OPTION;
			$cb   = array( __CLASS__, 'sanitize' );
			$had  = function_exists( 'remove_filter' ) && remove_filter( $hook, $cb );
			update_option( self::OPTION, $saved );
			if ( $had ) {
				add_filter( $hook, $cb );
			}
		}
		return $changed;
	}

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
			'consent_days'       => 180,
			'retention_days'     => 365,
			'show_floating'      => 1,
			'click_to_load'      => 1,
			'page_blocking'      => 1,
			'position'           => 'bottom-right',
			'color_primary'      => '#55693c',
			'color_text'         => '#1f1f1f',
			'color_background'   => '#ffffff',
			'color_button_text'  => '#ffffff',
			'integrations'       => array(
				'ga4'        => '',
				'gtm'        => '',
				'clarity'    => '',
				'rdstation'  => '',
				'google_ads' => '',
				'meta'       => '',
				'linkedin'   => '',
			),
			'embed_providers'    => array( 'youtube', 'vimeo', 'spotify', 'soundcloud', 'googlemaps' ),
			'custom_services'    => array(),
			'policy'             => self::default_policy(),
			'texts'              => array(
				'title'          => 'Sua privacidade',
				'message'        => 'Usamos cookies e tecnologias semelhantes para garantir o funcionamento e a segurança deste site. Com o seu consentimento, também podemos utilizá-los para analisar a navegação, personalizar funcionalidades, disponibilizar conteúdos de terceiros e realizar atividades de marketing e publicidade. Você pode aceitar todos, recusar os não necessários ou escolher por categoria.',
				'policy_link'    => 'Política de Cookies',
				'rights_link'    => 'Exercer seus direitos',
				'accept_all'     => 'Aceitar todos',
				'reject_all'     => 'Rejeitar não necessários',
				'customize'      => 'Personalizar',
				'save'           => 'Salvar preferências',
				'prefs_title'    => 'Preferências de cookies',
				'prefs_intro'    => 'Escolha as finalidades para as quais você autoriza o uso de cookies e tecnologias semelhantes. Os cookies estritamente necessários permanecem ativos pela sua essencialidade. Você pode alterar ou revogar suas autorizações a qualquer momento e gratuitamente, pelo link "Preferências de cookies".',
				'always_active'  => 'Sempre ativos',
				'browser_info'   => 'Você também pode bloquear ou apagar cookies nas configurações do seu navegador. Isso pode afetar o funcionamento do site. Algumas tecnologias de rastreamento podem não ser integralmente controladas pelas configurações do navegador. Para gerenciar as autorizações concedidas neste site, utilize também a opção "Preferências de cookies".',
				'floating_label' => 'Preferências de cookies',
				'cat_necessary'  => 'São utilizados para viabilizar o funcionamento adequado e seguro do site, incluindo funcionalidades essenciais, mecanismos de segurança e o armazenamento de suas preferências de privacidade. Permanecem ativos independentemente de consentimento, observadas as hipóteses legais aplicáveis ao tratamento de dados pessoais.',
				'cat_functional' => 'Permitem personalizar funcionalidades do site e armazenar preferências relacionadas à sua experiência de navegação, como idioma e outras configurações opcionais. Quando não forem estritamente necessários, sua utilização dependerá do seu consentimento.',
				'cat_analytics'  => 'Permitem entender como os visitantes usam o site, identificar as páginas mais acessadas, avaliar o desempenho e eventuais dificuldades de navegação, contribuindo para a melhoria dos conteúdos e funcionalidades. Sua utilização neste site depende do seu consentimento.',
				'cat_embedded'   => 'Podem ser utilizados por provedores externos responsáveis pela disponibilização de vídeos, mapas, podcasts e outros conteúdos integrados ao site. Esses provedores podem tratar informações relacionadas ao seu dispositivo e à sua navegação. O carregamento desses conteúdos, quando envolver tratamento sujeito a consentimento, dependerá de sua autorização.',
				'cat_marketing'  => 'Usados por redes sociais e plataformas de anúncios para medir campanhas e exibir publicidade relevante. Dependem do seu consentimento.',
			),
			'texts_en'           => self::default_texts_en(),
		);
	}

	/**
	 * Dados do aviso de privacidade gerado pelo plugin ([lets_cookies_politica]).
	 *
	 * @return array
	 */
	public static function default_policy() {
		return array(
			'controller_name'    => '',
			'controller_doc'     => '',
			'controller_address' => '',
			'contact_email'      => '',
			'dpo_name'           => '',
			'dpo_email'          => '',
			'forms'              => array( 'contato' ),
			'recaptcha'          => 0,
			'whatsapp'           => 0,
			'email_tool'         => '',
			'hosting'            => '',
			'retention_leads'    => 24,
			'retention_cv'       => 12,
			'updated'            => '',
		);
	}

	/** Formulários que o aviso sabe descrever. */
	const POLICY_FORMS = array( 'contato', 'newsletter', 'materiais', 'eventos', 'curriculos' );

	/**
	 * Textos padrão em inglês, para sites bilíngues.
	 *
	 * @return array<string,string>
	 */
	public static function default_texts_en() {
		return array(
			'title'          => 'Your privacy',
			'message'        => 'We use cookies and similar technologies to keep this site running smoothly and securely. With your consent, we may also use them to analyze how you use the site, personalize features, display third-party content and support marketing and advertising. You can accept all cookies, reject non-essential cookies or choose by category.',
			'policy_link'    => 'Cookie Policy',
			'rights_link'    => 'Exercise your rights',
			'accept_all'     => 'Accept all',
			'reject_all'     => 'Reject non-essential cookies',
			'customize'      => 'Customize',
			'save'           => 'Save preferences',
			'prefs_title'    => 'Cookie preferences',
			'prefs_intro'    => 'Choose how we may use cookies and similar technologies. Strictly necessary cookies are always active. You can change your preferences or withdraw your consent at any time, free of charge, through the "Cookie preferences" link.',
			'always_active'  => 'Always active',
			'browser_info'   => 'You can also block or delete cookies in your browser settings. This may affect how the site works. Your browser settings may not fully control all tracking technologies. To manage your choices on this site, select "Cookie preferences".',
			'floating_label' => 'Cookie preferences',
			'cat_necessary'  => 'These cookies help the site run securely, enable essential features and security mechanisms, and save your privacy preferences. They stay active without your consent when we have another legal basis for processing your personal data.',
			'cat_functional' => 'These cookies let us personalize site features and remember your preferences, such as your language and other optional settings. We ask for your consent before using any that are not strictly necessary.',
			'cat_analytics'  => 'These cookies help us understand how visitors use the site, see which pages they visit most often, measure site performance, and identify navigation problems. We use this information to improve content and features. These cookies require your consent.',
			'cat_embedded'   => 'Third-party providers may use these cookies to display videos, maps, podcasts and other content on this site. They may process information about your device and browsing activity. If that processing requires your consent, we ask for it before loading the content.',
			'cat_marketing'  => 'Social media and advertising platforms use these cookies to measure campaign performance and show you relevant ads. We use these cookies only with your consent.',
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
				'necessary'  => 'Strictly necessary',
				'functional' => 'Functional and preference cookies',
				'analytics'  => 'Analytics',
				'embedded'   => 'Embedded content',
				'marketing'  => 'Marketing and advertising',
			);
		}
		return array(
			'necessary'  => 'Estritamente necessários',
			'functional' => 'Funcionais ou de preferências',
			'analytics'  => 'Analíticos',
			'embedded'   => 'Conteúdo incorporado',
			'marketing'  => 'Marketing e publicidade',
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
				'view_cookies' => 'View cookies and technologies',
				'col_cookie'   => 'Name',
				'col_provider' => 'Provider',
				'col_purpose'  => 'Purpose',
				'col_duration' => 'Duration',
				'embed_notice' => 'This content is provided by %s. If you allow content from this provider, it may use cookies and similar technologies to process information about your device and browsing activity, including outside Brazil.',
				'embed_load'   => 'Allow content from this provider',
				'embed_note'   => 'This allows content only from this provider. To allow all embedded content, select "Cookie preferences".',
				'embed_allowed'=> 'Providers you’ve approved: %s.',
				'tools'        => 'Tools: %s.',
				'embed_clear'  => 'Withdraw consent for individual providers',
				'embed_open'   => 'Open on %s',
				'embed_title'  => 'Content from %s',
				'your_code'    => 'Your cookie preference ID: %s. Provide this ID when requesting a record of your choices or exercising your privacy rights.',
				'choice_date'  => 'Preferences last updated: %s.',
			);
		}
		return array(
			'close'        => 'Fechar',
			'view_cookies' => 'Ver cookies e tecnologias',
			'col_cookie'   => 'Nome',
			'col_provider' => 'Provedor',
			'col_purpose'  => 'Finalidade',
			'col_duration' => 'Prazo',
			'embed_notice' => 'Este conteúdo é fornecido por %s. Ao autorizar seu carregamento, informações relacionadas ao seu dispositivo e à sua navegação poderão ser tratadas pelo provedor, inclusive no exterior, mediante a utilização de cookies e tecnologias semelhantes.',
			'embed_load'   => 'Autorizar conteúdos deste provedor',
			'embed_note'   => 'Libera só este provedor. Para autorizar todos os conteúdos incorporados, use as preferências de cookies.',
			'embed_allowed'=> 'Autorizados individualmente: %s.',
			'tools'        => 'Ferramentas: %s.',
			'embed_clear'  => 'Remover autorizações individuais',
			'embed_open'   => 'Abrir no %s',
			'embed_title'  => 'Conteúdo de %s',
			'your_code'    => 'Código da sua escolha: %s. Informe esse código se pedir a comprovação das suas escolhas ou for exercer seus direitos.',
			'choice_date'  => 'Última escolha: %s.',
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
				'lets_cookies_consent'     => 'Saves your cookie preferences so the banner doesn’t appear on every page.',
				'_GRECAPTCHA'              => 'Distinguishes humans from bots to protect forms from spam and fraud.',
				'_ga'                      => 'Distinguishes between visitors to measure site traffic.',
				'_ga_*'                    => 'Maintains session state.',
				'_gid'                     => 'Distinguishes between visitors to measure daily site traffic.',
				'_gcl_au'                  => 'Measures Google Ads conversions.',
				'_hjSessionUser_*'         => 'Identifies the visitor across visits to measure site usage.',
				'_hjSession_*'             => 'Groups page views into a single session.',
				'_ttp'                     => 'Measures campaign performance and helps deliver ads on TikTok.',
				'_uetsid'                  => 'Measures conversions from Microsoft ads during the session.',
				'_uetvid'                  => 'Identifies visitors to measure conversions from Microsoft ads.',
				'IDE'                      => 'Shows Google ads to people who visited the site and measures the results.',
				'_clck'                    => 'Stores the Clarity identifier and preferences for this site.',
				'_clsk'                    => 'Groups page views into a single session.',
				'CLID'                     => 'Identifies the first visit to sites using Clarity.',
				'MUID'                     => 'Identifies the browser across Microsoft services.',
				'__trf.src'                => 'Records the source of the visit for marketing automation.',
				'rdtrk'                    => 'Links visits to a contact in the marketing database.',
				'_fbp'                     => 'Measures campaign performance and helps deliver ads on Facebook and Instagram.',
				'li_sugr'                  => 'Identifies the browser to measure campaign performance.',
				'bcookie'                  => 'Identifies the browser across LinkedIn services.',
				'YSC'                      => 'Records views of embedded videos.',
				'VISITOR_INFO1_LIVE'       => 'Stores video player preferences and measures connection speed.',
				'VISITOR_PRIVACY_METADATA' => 'Stores the visitor’s YouTube privacy settings.',
				'vuid'                     => 'Records views of embedded videos.',
				'sp_t'                     => 'Anonymous player identifier.',
				'sp_landing'               => 'Records the landing page for the Spotify player.',
				'sc_anonymous_id'          => 'Anonymous audio player identifier.',
				'NID'                      => 'Stores preferences and information about the embedded map.',
			)
		);
		$name = (string) $cookie['name'];
		if ( ! empty( $cookie['purpose_en'] ) ) {
			$cookie['purpose'] = $cookie['purpose_en'];
		} elseif ( isset( $purposes[ $name ] ) ) {
			$cookie['purpose'] = $purposes[ $name ];
		} else {
			foreach ( $purposes as $pattern => $text ) {
				if ( '*' === substr( $pattern, -1 ) && 0 === strpos( $name, substr( $pattern, 0, -1 ) ) ) {
					$cookie['purpose'] = $text;
					break;
				}
			}
		}
		unset( $cookie['purpose_en'] );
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
		$merged['custom_services'] = isset( $saved['custom_services'] ) && is_array( $saved['custom_services'] ) ? $saved['custom_services'] : array();
		$merged['texts']        = array_merge( $defaults['texts'], isset( $saved['texts'] ) && is_array( $saved['texts'] ) ? $saved['texts'] : array() );
		$merged['policy']       = array_merge( $defaults['policy'], isset( $saved['policy'] ) && is_array( $saved['policy'] ) ? $saved['policy'] : array() );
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
		$out['consent_days']   = isset( $input['consent_days'] ) ? min( 395, max( 30, absint( $input['consent_days'] ) ) ) : $current['consent_days'];
		$out['show_floating']  = empty( $input['show_floating'] ) ? 0 : 1;
		$out['click_to_load']  = empty( $input['click_to_load'] ) ? 0 : 1;
		$out['page_blocking']  = empty( $input['page_blocking'] ) ? 0 : 1;
		$out['position']       = ( isset( $input['position'] ) && in_array( $input['position'], array( 'bottom-right', 'bottom-left', 'bottom-bar' ), true ) ) ? $input['position'] : 'bottom-right';

		foreach ( array( 'color_primary', 'color_text', 'color_background', 'color_button_text' ) as $key ) {
			$color       = isset( $input[ $key ] ) ? sanitize_hex_color( $input[ $key ] ) : '';
			$out[ $key ] = $color ? $color : $defaults[ $key ];
		}

		$patterns = array(
			'ga4'        => '/^G-[A-Z0-9]{4,20}$/',
			'gtm'        => '/^GTM-[A-Z0-9]{4,12}$/',
			'clarity'    => '/^[a-z0-9]{6,20}$/',
			'rdstation'  => '/^[a-f0-9-]{8,64}$/i',
			'google_ads' => '/^AW-[0-9]{6,15}$/',
			'meta'       => '/^[0-9]{6,20}$/',
			'linkedin'   => '/^[0-9]{3,20}$/',
		);
		foreach ( $patterns as $key => $pattern ) {
			$value = isset( $input['integrations'][ $key ] ) ? trim( (string) $input['integrations'][ $key ] ) : '';
			if ( in_array( $key, array( 'ga4', 'gtm', 'google_ads' ), true ) ) {
				$value = strtoupper( $value );
			}
			if ( 'clarity' === $key ) {
				$value = strtolower( $value );
			}
			$out['integrations'][ $key ] = ( '' !== $value && preg_match( $pattern, $value ) ) ? $value : '';
		}

		if ( isset( $input['embed_providers_sent'] ) ) {
			$providers              = isset( $input['embed_providers'] ) ? (array) $input['embed_providers'] : array();
			$out['embed_providers'] = array_values( array_intersect( $defaults['embed_providers'], array_map( 'sanitize_key', $providers ) ) );
		}

		if ( isset( $input['policy'] ) && is_array( $input['policy'] ) ) {
			$out['policy'] = self::sanitize_policy( $input['policy'], $current['policy'] );
		}

		if ( isset( $input['custom_services'] ) && is_array( $input['custom_services'] ) ) {
			$out['custom_services'] = self::sanitize_services( $input['custom_services'], $current['custom_services'] );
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
	 * Dados do aviso de privacidade.
	 *
	 * @param array $in      Campos enviados.
	 * @param array $current Valores salvos.
	 * @return array
	 */
	public static function sanitize_policy( $in, $current ) {
		$out = self::default_policy();
		foreach ( array( 'controller_name', 'controller_doc', 'email_tool', 'hosting', 'dpo_name' ) as $key ) {
			$out[ $key ] = isset( $in[ $key ] ) ? sanitize_text_field( $in[ $key ] ) : ( isset( $current[ $key ] ) ? $current[ $key ] : '' );
		}
		$out['controller_address'] = isset( $in['controller_address'] ) ? sanitize_textarea_field( $in['controller_address'] ) : $current['controller_address'];
		foreach ( array( 'contact_email', 'dpo_email' ) as $key ) {
			$email       = isset( $in[ $key ] ) ? sanitize_email( $in[ $key ] ) : ( isset( $current[ $key ] ) ? $current[ $key ] : '' );
			$out[ $key ] = is_email( $email ) ? $email : '';
		}
		$forms         = isset( $in['forms'] ) ? (array) $in['forms'] : array();
		$out['forms']  = array_values( array_intersect( self::POLICY_FORMS, array_map( 'sanitize_key', $forms ) ) );
		$out['recaptcha'] = empty( $in['recaptcha'] ) ? 0 : 1;
		$out['whatsapp']  = empty( $in['whatsapp'] ) ? 0 : 1;
		$out['retention_leads'] = isset( $in['retention_leads'] ) ? min( 120, max( 1, absint( $in['retention_leads'] ) ) ) : $current['retention_leads'];
		$out['retention_cv']    = isset( $in['retention_cv'] ) ? min( 120, max( 1, absint( $in['retention_cv'] ) ) ) : $current['retention_cv'];
		$date           = isset( $in['updated'] ) ? (string) $in['updated'] : '';
		$out['updated'] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : ( function_exists( 'current_time' ) ? current_time( 'Y-m-d' ) : gmdate( 'Y-m-d' ) );
		return $out;
	}

	/**
	 * Serviços cadastrados no painel. Linhas sem nome são descartadas.
	 * Código de script só é aceito de quem pode publicar HTML sem filtro
	 * (administrador); para os demais, o código salvo antes é mantido.
	 *
	 * @param array $rows     Linhas enviadas.
	 * @param array $previous Serviços já salvos.
	 * @return array
	 */
	public static function sanitize_services( $rows, $previous = array() ) {
		$can_code = ! function_exists( 'current_user_can' ) || current_user_can( 'unfiltered_html' );
		$out      = array();
		foreach ( array_values( $rows ) as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
			if ( '' === trim( $name ) || ! empty( $row['remove'] ) ) {
				continue;
			}
			$category = isset( $row['category'] ) && in_array( $row['category'], array_merge( array( 'necessary' ), self::CATEGORIES ), true ) ? $row['category'] : 'analytics';
			$service  = array(
				'name'     => $name,
				'category' => $category,
				'provider' => isset( $row['provider'] ) && '' !== trim( (string) $row['provider'] ) ? sanitize_text_field( $row['provider'] ) : $name,
				'cookies'  => self::parse_cookie_lines( isset( $row['cookies'] ) ? $row['cookies'] : '' ),
				'src'      => '',
				'code'     => '',
			);
			if ( ! isset( $row['script'] ) && ( isset( $row['src'] ) || isset( $row['code'] ) ) ) {
				// Já no formato salvo (o WordPress chama a sanitização duas vezes ao criar a opção).
				$service['src']  = isset( $row['src'] ) ? esc_url_raw( (string) $row['src'] ) : '';
				$service['code'] = isset( $row['code'] ) && $can_code ? (string) $row['code'] : '';
			} elseif ( $can_code ) {
				$script          = self::parse_script( isset( $row['script'] ) ? (string) $row['script'] : '' );
				$service['src']  = $script['src'];
				$service['code'] = $script['code'];
			} else {
				foreach ( (array) $previous as $old ) {
					if ( isset( $old['name'] ) && $old['name'] === $name ) {
						$service['src']  = isset( $old['src'] ) ? $old['src'] : '';
						$service['code'] = isset( $old['code'] ) ? $old['code'] : '';
					}
				}
			}
			$out[] = $service;
		}
		return $out;
	}

	/**
	 * Uma linha por cookie: nome | finalidade | prazo | finalidade em inglês (opcional).
	 *
	 * @param string $text Texto do campo.
	 * @return array<int,array{0:string,1:string,2:string,3:string}>
	 */
	public static function parse_cookie_lines( $text ) {
		if ( is_array( $text ) ) {
			$lines = array();
			foreach ( $text as $c ) {
				$lines[] = implode( ' | ', array_map( 'strval', (array) $c ) );
			}
			$text = implode( "\n", $lines );
		}
		$cookies = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( '' === $parts[0] ) {
				continue;
			}
			$cookies[] = array(
				sanitize_text_field( $parts[0] ),
				isset( $parts[1] ) ? sanitize_text_field( $parts[1] ) : '',
				isset( $parts[2] ) && '' !== $parts[2] ? sanitize_text_field( $parts[2] ) : 'Sessão',
				isset( $parts[3] ) ? sanitize_text_field( $parts[3] ) : '',
			);
		}
		return array_slice( $cookies, 0, 50 );
	}

	/**
	 * Aceita um endereço de script ou um código colado (com ou sem a tag
	 * <script>). Devolve o endereço e o código separados.
	 *
	 * @param string $raw Texto do campo.
	 * @return array{src:string,code:string}
	 */
	public static function parse_script( $raw ) {
		$raw = trim( $raw );
		$src = '';
		if ( preg_match( '#^https://\S+$#', $raw ) ) {
			return array( 'src' => esc_url_raw( $raw ), 'code' => '' );
		}
		if ( preg_match( '#<script[^>]*\ssrc=["\']?(https://[^"\'\s>]+)#i', $raw, $m ) ) {
			$src = esc_url_raw( $m[1] );
		}
		$code = preg_replace( '#<script\b[^>]*>|</script\s*>#i', '', $raw );
		$code = preg_replace( '#<noscript\b.*?</noscript\s*>#is', '', $code );
		$code = trim( preg_replace( '#<!--.*?-->#s', '', $code ) );
		// Impede que o código feche a tag em que será impresso.
		$code = str_ireplace( '</script', '<\/script', $code );
		return array( 'src' => $src, 'code' => substr( $code, 0, 20000 ) );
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
