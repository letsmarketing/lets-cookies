<?php
/**
 * Catálogo de serviços conhecidos e dos cookies que eles instalam.
 *
 * Os prazos marcados com 'confirmar' => true vieram de listagens públicas e
 * devem ser conferidos pelo verificador antes de cada versão.
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Catalog {

	/**
	 * Todos os serviços do catálogo.
	 *
	 * @return array<string,array>
	 */
	public static function services() {
		$services = array(
			'lets_cookies' => array(
				'name'     => 'Lets Cookies (este site)',
				'category' => 'necessary',
				'cookies'  => array(
					array( 'lets_cookies_consent', 'Este site', 'Guarda a sua escolha sobre cookies, para o aviso não reaparecer a cada página.', '6 meses' ),
				),
			),
			'recaptcha'    => array(
				'name'     => 'Google reCAPTCHA',
				'category' => 'necessary',
				'cookies'  => array(
					array( '_GRECAPTCHA', 'Google', 'Diferencia pessoas de robôs para proteger os formulários contra spam e fraude.', '6 meses', true, 'Tells people apart from bots to protect forms against spam and fraud.' ),
				),
			),
			'ga4'          => array(
				'name'     => 'Google Analytics',
				'category' => 'analytics',
				'cookies'  => array(
					array( '_ga', 'Google', 'Distingue visitantes para medir a audiência.', '2 anos' ),
					array( '_ga_<ID>', 'Google', 'Mantém o estado da sessão.', '2 anos' ),
				),
			),
			'gtm'          => array(
				'name'     => 'Google Tag Manager',
				'category' => 'analytics',
				'cookies'  => array(),
			),
			'clarity'      => array(
				'name'     => 'Microsoft Clarity',
				'category' => 'analytics',
				'cookies'  => array(
					array( '_clck', 'Microsoft', 'Guarda o identificador do Clarity e preferências deste site.', '1 ano', true ),
					array( '_clsk', 'Microsoft', 'Une as páginas vistas numa mesma sessão.', '1 dia', true ),
					array( 'CLID', 'Microsoft', 'Identifica a primeira visita a sites com Clarity.', '1 ano', true ),
					array( 'MUID', 'Microsoft', 'Identifica o navegador em serviços da Microsoft.', '1 ano', true ),
				),
			),
			'rdstation'    => array(
				'name'     => 'RD Station Marketing',
				'category' => 'marketing',
				'cookies'  => array(
					array( '__trf.src', 'RD Station', 'Registra a origem da visita para a automação de marketing.', '1 ano', true ),
					array( 'rdtrk', 'RD Station', 'Associa as visitas a um contato da base de marketing.', '1 ano', true ),
				),
			),
			'google_ads'   => array(
				'name'     => 'Google Ads',
				'category' => 'marketing',
				'cookies'  => array(
					array( '_gcl_au', 'Google', 'Mede as conversões dos anúncios do Google Ads.', '3 meses' ),
					array( 'IDE', 'Google (doubleclick.net)', 'Exibe anúncios do Google a quem visitou o site e mede os resultados.', '1 ano', true ),
				),
			),
			'hotjar'       => array(
				'name'     => 'Hotjar',
				'category' => 'analytics',
				'cookies'  => array(
					array( '_hjSessionUser_<ID>', 'Hotjar', 'Identifica o visitante entre as visitas para medir o uso do site.', '1 ano', true ),
					array( '_hjSession_<ID>', 'Hotjar', 'Une as páginas vistas numa mesma sessão.', '30 minutos', true ),
				),
			),
			'tiktok'       => array(
				'name'     => 'TikTok Pixel',
				'category' => 'marketing',
				'cookies'  => array(
					array( '_ttp', 'TikTok', 'Mede campanhas e permite anúncios no TikTok.', '13 meses', true ),
				),
			),
			'bing'         => array(
				'name'     => 'Microsoft Advertising (Bing)',
				'category' => 'marketing',
				'cookies'  => array(
					array( '_uetsid', 'Microsoft', 'Mede conversões de anúncios da Microsoft na sessão.', '1 dia', true ),
					array( '_uetvid', 'Microsoft', 'Identifica o visitante para medir conversões de anúncios da Microsoft.', '13 meses', true ),
				),
			),
			'addtoany'     => array(
				'name'     => 'AddToAny (botões de compartilhar)',
				'name_en'  => 'AddToAny (share buttons)',
				'category' => 'embedded',
				'cookies'  => array(),
			),
			'twitter'      => array(
				'name'     => 'X (Twitter)',
				'category' => 'embedded',
				'cookies'  => array(),
			),
			'meta'         => array(
				'name'     => 'Meta Pixel',
				'category' => 'marketing',
				'cookies'  => array(
					array( '_fbp', 'Meta', 'Mede campanhas e permite anúncios no Facebook e Instagram.', '3 meses', true ),
				),
			),
			'linkedin'     => array(
				'name'     => 'LinkedIn Insight',
				'category' => 'marketing',
				'cookies'  => array(
					array( 'li_sugr', 'LinkedIn', 'Identifica o navegador para medir campanhas.', '3 meses', true ),
					array( 'bcookie', 'LinkedIn', 'Identifica o navegador em serviços do LinkedIn.', '1 ano', true ),
				),
			),
			'youtube'      => array(
				'name'     => 'YouTube',
				'category' => 'embedded',
				'cookies'  => array(
					array( 'YSC', 'YouTube (Google)', 'Registra as visualizações dos vídeos incorporados.', 'Sessão' ),
					array( 'VISITOR_INFO1_LIVE', 'YouTube (Google)', 'Guarda preferências do player e mede a conexão.', '6 meses', true ),
					array( 'VISITOR_PRIVACY_METADATA', 'YouTube (Google)', 'Guarda o estado de privacidade do visitante no YouTube.', '6 meses', true ),
				),
			),
			'vimeo'        => array(
				'name'     => 'Vimeo',
				'category' => 'embedded',
				'cookies'  => array(
					array( 'vuid', 'Vimeo', 'Registra as visualizações dos vídeos incorporados.', '2 anos', true ),
				),
			),
			'spotify'      => array(
				'name'     => 'Spotify',
				'category' => 'embedded',
				'cookies'  => array(
					array( 'sp_t', 'Spotify', 'Identificador anônimo do player.', '1 ano', true ),
					array( 'sp_landing', 'Spotify', 'Registra a página de entrada no player.', '1 dia', true ),
				),
			),
			'soundcloud'   => array(
				'name'     => 'SoundCloud',
				'category' => 'embedded',
				'cookies'  => array(
					array( 'sc_anonymous_id', 'SoundCloud', 'Identificador anônimo do player de áudio.', '1 ano', true ),
				),
			),
			'googlemaps'   => array(
				'name'     => 'Google Maps',
				'category' => 'embedded',
				'cookies'  => array(
					array( 'NID', 'Google', 'Guarda preferências e informações do mapa incorporado.', '6 meses', true ),
				),
			),
		);

		/**
		 * Permite acrescentar serviços próprios de um site.
		 *
		 * @param array $services Catálogo.
		 */
		return apply_filters( 'lets_cookies_catalog', $services );
	}

	/**
	 * Serviços em uso neste site: o próprio plugin, integrações com ID
	 * preenchido e os conteúdos incorporados, se a categoria estiver ativa.
	 *
	 * @return array<string,array>
	 */
	public static function active_services() {
		$settings = Lets_Cookies_Settings::get();
		$enabled  = Lets_Cookies_Settings::enabled_categories();
		$all      = self::services();
		$active   = array( 'lets_cookies' => $all['lets_cookies'] );

		foreach ( $settings['integrations'] as $key => $id ) {
			if ( '' !== $id && isset( $all[ $key ] ) && in_array( $all[ $key ]['category'], $enabled, true ) ) {
				$active[ $key ] = $all[ $key ];
			}
		}

		// O cookie de sessão do GA4 leva o ID da propriedade: _ga_<ID> vira _ga_ABC123.
		if ( isset( $active['ga4'] ) ) {
			foreach ( $active['ga4']['cookies'] as $i => $cookie ) {
				if ( '_ga_<ID>' === $cookie[0] ) {
					$active['ga4']['cookies'][ $i ][0] = '_ga_' . substr( $settings['integrations']['ga4'], 2 );
				}
			}
		}

		if ( in_array( 'embedded', $enabled, true ) ) {
			foreach ( (array) $settings['embed_providers'] as $key ) {
				if ( isset( $all[ $key ] ) ) {
					$active[ $key ] = $all[ $key ];
				}
			}
		}

		// Ferramentas que outros plugins ou o tema carregam, encontradas pelo bloqueio na página inteira.
		if ( ! empty( $settings['page_blocking'] ) && class_exists( 'Lets_Cookies_Page_Blocker' ) ) {
			foreach ( Lets_Cookies_Page_Blocker::detected() as $key => $info ) {
				if ( isset( $all[ $key ] ) && ! isset( $active[ $key ] ) && ( 'necessary' === $all[ $key ]['category'] || in_array( $all[ $key ]['category'], $enabled, true ) ) ) {
					$active[ $key ] = $all[ $key ];
				}
			}
		}

		// reCAPTCHA marcado na aba Política: entra na lista mesmo antes de ser visto numa página.
		if ( ! empty( $settings['policy']['recaptcha'] ) && isset( $all['recaptcha'] ) ) {
			$active['recaptcha'] = $all['recaptcha'];
		}

		foreach ( self::custom_services() as $key => $service ) {
			if ( 'necessary' === $service['category'] || in_array( $service['category'], $enabled, true ) ) {
				$active[ $key ] = $service;
			}
		}

		/**
		 * Ajusta a lista de serviços ativos (por exemplo, para tirar provedores
		 * de vídeo que o site não usa).
		 */
		return apply_filters( 'lets_cookies_active_services', $active );
	}

	/**
	 * Serviços cadastrados no painel, no mesmo formato do catálogo.
	 *
	 * @return array<string,array>
	 */
	public static function custom_services() {
		$settings = Lets_Cookies_Settings::get();
		$out      = array();
		foreach ( (array) $settings['custom_services'] as $i => $row ) {
			$cookies = array();
			foreach ( (array) $row['cookies'] as $c ) {
				$cookies[] = array( $c[0], $row['provider'], $c[1], $c[2], false, isset( $c[3] ) ? $c[3] : '' );
			}
			$out[ 'custom_' . ( $i + 1 ) ] = array(
				'name'     => $row['name'],
				'category' => $row['category'],
				'cookies'  => $cookies,
				'src'      => isset( $row['src'] ) ? $row['src'] : '',
				'code'     => isset( $row['code'] ) ? $row['code'] : '',
				'custom'   => true,
			);
		}
		return $out;
	}

	/**
	 * Cookies ativos agrupados por categoria.
	 *
	 * @return array<string,array> categoria => lista de [nome, provedor, finalidade, prazo, serviço]
	 */
	/**
	 * Nomes das ferramentas ativas por categoria, inclusive as que não têm
	 * cookies cadastrados (como botões de compartilhar), para a política e o
	 * painel citarem toda ferramenta que depende de consentimento.
	 *
	 * @param string $lang Idioma (pt ou en).
	 * @return array categoria => [ nomes ].
	 */
	public static function services_by_category( $lang = 'pt' ) {
		$out = array();
		foreach ( self::active_services() as $key => $service ) {
			if ( 'lets_cookies' === $key || empty( $service['category'] ) ) {
				continue;
			}
			$name = 'en' === $lang && ! empty( $service['name_en'] ) ? $service['name_en'] : $service['name'];
			if ( ! isset( $out[ $service['category'] ] ) || ! in_array( $name, $out[ $service['category'] ], true ) ) {
				$out[ $service['category'] ][] = $name;
			}
		}
		return $out;
	}

	public static function cookies_by_category() {
		$grouped = array();
		foreach ( self::active_services() as $service ) {
			foreach ( $service['cookies'] as $cookie ) {
				$grouped[ $service['category'] ][] = array(
					'name'     => $cookie[0],
					'provider' => $cookie[1],
					'purpose'  => $cookie[2],
					'duration' => $cookie[3],
					'service'  => $service['name'],
				);
				if ( ! empty( $cookie[5] ) ) {
					$grouped[ $service['category'] ][ count( $grouped[ $service['category'] ] ) - 1 ]['purpose_en'] = $cookie[5];
				}
			}
		}
		return $grouped;
	}
}
