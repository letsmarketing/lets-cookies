<?php
/**
 * Shortcodes para a página da Política de Cookies e para o rodapé.
 *
 * [lets_cookies_table] ou [lets_cookies_tabela]
 *     Tabela dos cookies em uso, por categoria, igual à do painel do banner
 *     e no idioma da página. Atributos: descricao="nao" tira a descrição
 *     de cada categoria; titulo="h4" troca o nível dos títulos.
 * [lets_cookies_preferences] ou [lets_cookies_preferencias]
 *     Link que reabre as preferências. Atributo: text="…" (ou texto="…").
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Shortcodes {

	public static function init() {
		add_shortcode( 'lets_cookies_table', array( __CLASS__, 'table' ) );
		add_shortcode( 'lets_cookies_tabela', array( __CLASS__, 'table' ) );
		add_shortcode( 'lets_cookies_preferences', array( __CLASS__, 'preferences' ) );
		add_shortcode( 'lets_cookies_preferencias', array( __CLASS__, 'preferences' ) );
		add_shortcode( 'lets_cookies_politica', array( 'Lets_Cookies_Policy', 'render' ) );
		add_shortcode( 'lets_cookies_privacy', array( 'Lets_Cookies_Policy', 'render' ) );
		Lets_Cookies_Links::init();
	}

	/**
	 * Tabela de cookies para a política.
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public static function table( $atts = array() ) {
		$atts    = shortcode_atts(
			array(
				'descricao' => 'sim',
				'titulo'    => 'h3',
			),
			$atts,
			'lets_cookies_table'
		);
		$lang    = Lets_Cookies_Settings::language();
		$labels  = Lets_Cookies_Settings::category_labels( $lang );
		$texts   = Lets_Cookies_Settings::texts();
		$ui      = Lets_Cookies_Settings::ui_strings( $lang );
		$grouped = Lets_Cookies_Catalog::cookies_by_category();
		$tools   = Lets_Cookies_Catalog::services_by_category( $lang );
		$order   = array_merge( array( 'necessary' ), Lets_Cookies_Settings::enabled_categories() );
		$tag     = in_array( strtolower( $atts['titulo'] ), array( 'h2', 'h3', 'h4', 'h5', 'strong' ), true ) ? strtolower( $atts['titulo'] ) : 'h3';
		$desc    = ! in_array( strtolower( (string) $atts['descricao'] ), array( 'nao', 'não', 'no', '0', 'false' ), true );
		$html    = '<div class="lets-ck-policy-table">';

		foreach ( $order as $cat ) {
			// Categoria sem cookie cadastrado também entra se tiver ferramenta (ex.: botões de compartilhar).
			if ( empty( $grouped[ $cat ] ) && ( 'necessary' === $cat || empty( $tools[ $cat ] ) ) ) {
				continue;
			}
			$html .= '<' . $tag . '>' . esc_html( $labels[ $cat ] ) . '</' . $tag . '>';
			if ( $desc && ! empty( $texts[ 'cat_' . $cat ] ) ) {
				$html .= '<p>' . esc_html( $texts[ 'cat_' . $cat ] ) . '</p>';
			}
			if ( 'necessary' !== $cat && ! empty( $tools[ $cat ] ) ) {
				$html .= '<p class="lets-ck-policy-table__tools">' . esc_html( sprintf( $ui['tools'], implode( ', ', $tools[ $cat ] ) ) ) . '</p>';
			}
			if ( empty( $grouped[ $cat ] ) ) {
				continue;
			}
			$html .= '<div class="lets-ck-policy-table__wrap"><table><thead><tr>';
			foreach ( array( 'col_cookie', 'col_provider', 'col_purpose', 'col_duration' ) as $col ) {
				$html .= '<th scope="col">' . esc_html( $ui[ $col ] ) . '</th>';
			}
			$html .= '</tr></thead><tbody>';
			foreach ( $grouped[ $cat ] as $cookie ) {
				$cookie = 'en' === $lang ? Lets_Cookies_Settings::translate_cookie( $cookie ) : $cookie;
				$html  .= '<tr><td><code>' . esc_html( $cookie['name'] ) . '</code></td><td>' . esc_html( $cookie['provider'] ) . '</td><td>' . esc_html( $cookie['purpose'] ) . '</td><td>' . esc_html( $cookie['duration'] ) . '</td></tr>';
			}
			$html .= '</tbody></table></div>';
		}

		return $html . '</div>';
	}

	/**
	 * Link que reabre as preferências.
	 *
	 * @param array|string $atts Atributos.
	 * @return string
	 */
	public static function preferences( $atts = array() ) {
		$atts  = is_array( $atts ) ? $atts : array();
		$texts = Lets_Cookies_Settings::texts();
		$text  = isset( $atts['texto'] ) ? $atts['texto'] : ( isset( $atts['text'] ) ? $atts['text'] : $texts['floating_label'] );
		return '<a href="#lets-cookies" class="lets-cookies-open">' . esc_html( $text ) . '</a>';
	}
}

/**
 * Link "Preferências de cookies" sem editar o tema: item pronto em
 * Aparência > Menus e blocos para o editor (preferências e tabela).
 */
class Lets_Cookies_Links {

	public static function init() {
		add_action( 'admin_head-nav-menus.php', array( __CLASS__, 'menu_box' ) );
		add_action( 'init', array( __CLASS__, 'blocks' ) );
	}

	public static function menu_box() {
		add_meta_box( 'lets-cookies-menu', 'LETS Cookies', array( __CLASS__, 'render_menu_box' ), 'nav-menus', 'side', 'low' );
	}

	/**
	 * Mesma marcação dos itens nativos, para o botão "Adicionar ao menu" funcionar.
	 */
	public static function render_menu_box() {
		$title = Lets_Cookies_Settings::get()['texts']['floating_label'];
		if ( function_exists( 'qtranxf_getLanguage' ) ) {
			$en    = Lets_Cookies_Settings::get()['texts_en']['floating_label'];
			$title = '[:pt]' . $title . '[:en]' . $en . '[:]';
		}
		?>
		<div id="lets-cookies-menu-items" class="posttypediv">
			<div class="tabs-panel tabs-panel-active">
				<ul class="categorychecklist form-no-clear">
					<li>
						<label class="menu-item-title"><input type="checkbox" class="menu-item-checkbox" name="menu-item[-1][menu-item-object-id]" value="-1" checked> Preferências de cookies</label>
						<input type="hidden" class="menu-item-type" name="menu-item[-1][menu-item-type]" value="custom">
						<input type="hidden" class="menu-item-title" name="menu-item[-1][menu-item-title]" value="<?php echo esc_attr( $title ); ?>">
						<input type="hidden" class="menu-item-url" name="menu-item[-1][menu-item-url]" value="#lets-cookies">
						<input type="hidden" class="menu-item-classes" name="menu-item[-1][menu-item-classes]" value="lets-cookies-open">
					</li>
				</ul>
			</div>
			<p class="description" style="margin:8px 0">Reabre o painel do banner. Coloque no menu do rodapé, ao lado da Política de Privacidade.</p>
			<p class="button-controls wp-clearfix">
				<span class="add-to-menu">
					<input type="submit" class="button submit-add-to-menu right" value="Adicionar ao menu" name="add-lets-cookies-menu-item" id="submit-lets-cookies-menu-items">
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<?php
	}

	/**
	 * Blocos dinâmicos, sem etapa de build: o script do editor vai inline.
	 */
	public static function blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script( 'lets-cookies-blocks', false, array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ), LETS_COOKIES_VERSION, true );
		wp_add_inline_script( 'lets-cookies-blocks', self::editor_js() );
		register_block_type(
			'lets-cookies/preferencias',
			array(
				'api_version'     => 2,
				'editor_script'   => 'lets-cookies-blocks',
				'attributes'      => array( 'text' => array( 'type' => 'string', 'default' => '' ) ),
				'render_callback' => function ( $attrs ) {
					$atts = '' !== trim( (string) $attrs['text'] ) ? array( 'texto' => $attrs['text'] ) : array();
					return '<p class="wp-block-lets-cookies-preferencias">' . Lets_Cookies_Shortcodes::preferences( $atts ) . '</p>';
				},
			)
		);
		register_block_type(
			'lets-cookies/tabela',
			array(
				'api_version'     => 2,
				'editor_script'   => 'lets-cookies-blocks',
				'render_callback' => function () {
					return Lets_Cookies_Shortcodes::table( array() );
				},
			)
		);
	}

	/**
	 * Script dos blocos no editor.
	 *
	 * @return string
	 */
	public static function editor_js() {
		return <<<'JS'
(function (wp) {
	if (!wp || !wp.blocks) { return; }
	var el = wp.element.createElement, be = wp.blockEditor, C = wp.components, SSR = wp.serverSideRender;
	wp.blocks.registerBlockType('lets-cookies/preferencias', {
		apiVersion: 2, title: 'Preferências de cookies', icon: 'shield', category: 'widgets',
		description: 'Link que reabre o painel do LETS Cookies.',
		attributes: { text: { type: 'string', default: '' } },
		edit: function (p) {
			return el('div', be.useBlockProps(), [
				el(be.InspectorControls, { key: 'i' }, el(C.PanelBody, { title: 'Texto' }, el(C.TextControl, { label: 'Texto do link (vazio = padrão do plugin)', value: p.attributes.text, onChange: function (v) { p.setAttributes({ text: v }); } }))),
				el('a', { key: 'a', href: '#lets-cookies', onClick: function (e) { e.preventDefault(); } }, p.attributes.text || 'Preferências de cookies')
			]);
		},
		save: function () { return null; }
	});
	wp.blocks.registerBlockType('lets-cookies/tabela', {
		apiVersion: 2, title: 'Tabela de cookies', icon: 'list-view', category: 'widgets',
		description: 'Lista dos cookies em uso, igual à do banner. Para a página da política.',
		edit: function () { return el('div', be.useBlockProps(), SSR ? el(SSR, { block: 'lets-cookies/tabela' }) : 'Tabela de cookies'); },
		save: function () { return null; }
	});
})(window.wp);
JS;
	}
}

/**
 * Aviso de privacidade completo, gerado com os dados da aba Política e as
 * ferramentas ativas no site: [lets_cookies_politica] (ou [lets_cookies_privacy]).
 *
 * O texto é o mesmo para todos os clientes da Lets; o que muda sai do painel.
 * Minuta pendente de revisão jurídica antes de ser adotada como padrão.
 */
class Lets_Cookies_Policy {

	/** Idioma da página atual ('pt' ou 'en'). */
	private static $lang = 'pt';

	/**
	 * Texto no idioma da página.
	 *
	 * @param string $pt Português.
	 * @param string $en Inglês.
	 * @return string
	 */
	private static function x( $pt, $en ) {
		return 'en' === self::$lang ? $en : $pt;
	}

	/**
	 * Empresa e país de sede de cada serviço conhecido.
	 *
	 * @return array<string,array{0:string,1:string,2:string}> [empresa, país PT, país EN]
	 */
	public static function companies() {
		$us = array( 'Estados Unidos', 'United States' );
		return apply_filters(
			'lets_cookies_policy_companies',
			array(
				'ga4'        => array( 'Google', $us[0], $us[1] ),
				'gtm'        => array( 'Google', $us[0], $us[1] ),
				'google_ads' => array( 'Google', $us[0], $us[1] ),
				'youtube'    => array( 'Google', $us[0], $us[1] ),
				'googlemaps' => array( 'Google', $us[0], $us[1] ),
				'recaptcha'  => array( 'Google', $us[0], $us[1] ),
				'clarity'    => array( 'Microsoft', $us[0], $us[1] ),
				'bing'       => array( 'Microsoft', $us[0], $us[1] ),
				'linkedin'   => array( 'LinkedIn', $us[0], $us[1] ),
				'meta'       => array( 'Meta (Facebook e Instagram)', $us[0], $us[1] ),
				'twitter'    => array( 'X (Twitter)', $us[0], $us[1] ),
				'addtoany'   => array( 'AddToAny', $us[0], $us[1] ),
				'vimeo'      => array( 'Vimeo', $us[0], $us[1] ),
				'spotify'    => array( 'Spotify', 'Suécia', 'Sweden' ),
				'soundcloud' => array( 'SoundCloud', 'Alemanha', 'Germany' ),
				'hotjar'     => array( 'Hotjar', 'Malta', 'Malta' ),
				'tiktok'     => array( 'TikTok', '', '' ),
				'rdstation'  => array( 'RD Station', 'Brasil', 'Brazil' ),
			)
		);
	}

	/**
	 * Fornecedores que recebem dados, agrupados por empresa.
	 *
	 * @param array $p Dados da aba Política.
	 * @return array<string,array{services:array,country:string}>
	 */
	public static function recipients( $p ) {
		$companies = self::companies();
		$services  = Lets_Cookies_Catalog::active_services();
		if ( ! empty( $p['recaptcha'] ) ) {
			$services['recaptcha'] = array( 'name' => 'reCAPTCHA', 'category' => 'necessary' );
		}
		$out = array();
		foreach ( $services as $key => $service ) {
			if ( isset( $companies[ $key ] ) ) {
				$company = $companies[ $key ][0];
				$country = 'en' === self::$lang ? $companies[ $key ][2] : $companies[ $key ][1];
			} elseif ( ! empty( $service['custom'] ) && ! empty( $service['cookies'][0][1] ) ) {
				$company = $service['cookies'][0][1];
				$country = '';
			} elseif ( ! empty( $service['custom'] ) ) {
				$company = $service['name'];
				$country = '';
			} else {
				continue;
			}
			if ( ! isset( $out[ $company ] ) ) {
				$out[ $company ] = array( 'services' => array(), 'country' => $country );
			}
			$name = preg_replace( '/\s*\(.*\)$/', '', $service['name'] );
			if ( ! in_array( $name, $out[ $company ]['services'], true ) ) {
				$out[ $company ]['services'][] = $name;
			}
		}
		return $out;
	}

	/**
	 * Data no formato do idioma.
	 *
	 * @param string $ymd Data AAAA-MM-DD.
	 * @return string
	 */
	private static function date( $ymd ) {
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $ymd, $m ) ) {
			return '';
		}
		if ( 'en' === self::$lang ) {
			$months = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );
			return $months[ (int) $m[2] - 1 ] . ' ' . (int) $m[3] . ', ' . $m[1];
		}
		return $m[3] . '/' . $m[2] . '/' . $m[1];
	}

	/**
	 * Campos obrigatórios que faltam na aba Política.
	 *
	 * @param array $p Dados da aba Política.
	 * @return string[]
	 */
	public static function missing( $p ) {
		$missing = array();
		if ( '' === $p['controller_name'] ) {
			$missing[] = 'nome ou razão social do responsável pelo site';
		}
		if ( '' === $p['contact_email'] ) {
			$missing[] = 'e-mail do canal de privacidade';
		}
		if ( '' === $p['dpo_name'] ) {
			$missing[] = 'nome do Encarregado (só pode ficar em branco se o cliente for agente de pequeno porte dispensado de indicar um)';
		}
		return $missing;
	}

	/**
	 * Monta o aviso.
	 *
	 * @param array|string $atts Atributos (titulo="h3" troca o nível dos títulos das seções).
	 * @return string
	 */
	public static function render( $atts = array() ) {
		$atts       = is_array( $atts ) ? $atts : array();
		self::$lang = Lets_Cookies_Settings::language();
		$s          = Lets_Cookies_Settings::get();
		$p          = $s['policy'];
		$enabled    = Lets_Cookies_Settings::enabled_categories();
		$forms      = (array) $p['forms'];
		$h          = isset( $atts['titulo'] ) && in_array( $atts['titulo'], array( 'h2', 'h3', 'h4' ), true ) ? $atts['titulo'] : 'h2';
		$sub        = 'h2' === $h ? 'h3' : 'h4';
		$site       = function_exists( 'get_bloginfo' ) ? get_bloginfo( 'name' ) : '';
		$domain     = function_exists( 'home_url' ) ? wp_parse_url( home_url(), PHP_URL_HOST ) : '';
		$who        = '' !== $p['controller_name'] ? $p['controller_name'] : $site;
		$email      = $p['contact_email'];
		$dpo_email  = '' !== $p['dpo_email'] ? $p['dpo_email'] : $email;
		$mail       = function ( $e ) {
			return '<a href="mailto:' . esc_attr( $e ) . '">' . esc_html( $e ) . '</a>';
		};
		$channel    = '' !== $dpo_email ? self::x( 'pelo e-mail ', 'by email at ' ) . $mail( $dpo_email ) : self::x( 'pelos contatos indicados neste site', 'through the contact details on this site' );
		$n          = 0;
		$title      = function ( $text, $id = '' ) use ( $h, &$n ) {
			++$n;
			return '<' . $h . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '>' . $n . '. ' . esc_html( $text ) . '</' . $h . '>';
		};
		$html = '<div class="lets-ck-policy">';

		// Aviso só para quem administra o site.
		$missing = self::missing( $p );
		if ( $missing && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			$html .= '<div class="lets-ck-policy__admin" style="border:2px solid #b32d2e;padding:12px 16px;margin:0 0 24px"><strong>Só administradores veem este aviso.</strong> Preencha em LETS Cookies &gt; Política: ' . esc_html( implode( '; ', $missing ) ) . '.</div>';
		}

		// 1. Quem somos.
		$id_parts = '';
		if ( '' !== $p['controller_doc'] ) {
			$id_parts .= self::x( ', inscrito(a) no CPF/CNPJ sob o nº ', ', registered in Brazil under tax ID (CPF/CNPJ) no. ' ) . esc_html( $p['controller_doc'] );
		}
		if ( '' !== $p['controller_address'] ) {
			$id_parts .= self::x( ', com endereço em ', ', located at ' ) . esc_html( preg_replace( '/\s*\n\s*/', ', ', $p['controller_address'] ) );
		}
		if ( '' !== $id_parts ) {
			$id_parts .= ',';
		}
		$html .= $title( self::x( 'Quem somos', 'Who we are' ) );
		$html .= '<p>' . sprintf(
			self::x(
				'Este aviso explica como %1$s (“nós”)%2$s trata os dados pessoais de quem visita o site %3$s e entra em contato conosco, conforme a Lei Geral de Proteção de Dados Pessoais (Lei nº 13.709/2018, “LGPD”). Para os tratamentos descritos aqui, somos o controlador dos seus dados.',
				'This notice explains how %1$s (“we”)%2$s processes your personal data when you visit %3$s or contact us. Under Brazil’s General Data Protection Law (Law No. 13,709/2018, or “LGPD”), we are the data controller for the activities described in this notice.'
			),
			'<strong>' . esc_html( $who ) . '</strong>',
			$id_parts,
			esc_html( $domain )
		) . '</p>';

		// 2. Dados coletados.
		$form_items = array(
			'contato'    => self::x( '<strong>Formulário de contato:</strong> nome, e-mail, telefone, empresa e a mensagem que você escrever.', '<strong>Contact form:</strong> name, email address, phone number, company, and message.' ),
			'newsletter' => self::x( '<strong>Newsletter:</strong> nome e e-mail.', '<strong>Newsletter:</strong> name and email address.' ),
			'materiais'  => self::x( '<strong>Download de materiais (como e-books):</strong> nome, e-mail, telefone, empresa e informações sobre o seu interesse no conteúdo.', '<strong>Downloads (such as e-books):</strong> name, email address, phone number, company and information about your interest in the content.' ),
			'eventos'    => self::x( '<strong>Inscrição em eventos:</strong> nome, e-mail, telefone, empresa e cargo.', '<strong>Event registration:</strong> name, email address, phone number, company and job title.' ),
			'curriculos' => self::x( '<strong>Trabalhe conosco:</strong> os dados do currículo que você enviar, como formação, experiência profissional e contatos.', '<strong>Careers:</strong> information in the resume you submit, such as your education, work experience and contact information.' ),
		);
		$html .= $title( self::x( 'Quais dados coletamos', 'What data we collect' ) );
		$html .= '<' . $sub . '>' . esc_html( self::x( 'Dados que você nos informa', 'Data you give us' ) ) . '</' . $sub . '><ul>';
		foreach ( self::POLICY_FORMS_ORDER as $key ) {
			if ( in_array( $key, $forms, true ) ) {
				$html .= '<li>' . $form_items[ $key ] . '</li>';
			}
		}
		if ( ! empty( $p['whatsapp'] ) ) {
			$html .= '<li>' . self::x( '<strong>Atendimento pelo WhatsApp:</strong> número de telefone, nome de perfil e o conteúdo das mensagens.', '<strong>WhatsApp support:</strong> phone number, profile name and the content of the messages.' ) . '</li>';
		}
		$html .= '<li>' . self::x( '<strong>Mensagens por e-mail ou telefone:</strong> os dados que você incluir na mensagem.', '<strong>Email and phone messages:</strong> the data you include in the message.' ) . '</li></ul>';
		$html .= '<p>' . esc_html( self::x( 'Não pedimos dados sensíveis (como dados de saúde, religião ou opinião política) pelo site. Por favor, não inclua esse tipo de informação nos campos de mensagem.', 'We do not ask for sensitive personal data on this site (such as information about your health, religious beliefs or political opinions). Please do not include this kind of information in message fields.' ) ) . '</p>';
		$html .= '<' . $sub . '>' . esc_html( self::x( 'Dados coletados automaticamente', 'Data collected automatically' ) ) . '</' . $sub . '>';
		$html .= '<p>' . esc_html( self::x( 'Como em qualquer site, o servidor registra dados técnicos de cada acesso: endereço IP, data e hora, página acessada e informações do navegador. O site também usa cookies, explicados na seção sobre cookies.', 'Our server logs your IP address, the date and time of each visit, the pages visited and information about your browser. We also use cookies, as explained in the Cookies section.' ) );
		if ( in_array( 'analytics', $enabled, true ) ) {
			$html .= ' ' . esc_html( self::x( 'Só com o seu consentimento, ferramentas de análise coletam dados de navegação, como páginas vistas, tempo de visita, tipo de dispositivo e região aproximada.', 'Our analytics tools collect browsing data only with your consent. This data includes pages viewed, time spent on the site, device type and approximate location (by region).' ) );
		}
		$html .= '</p>';

		// 3. Finalidades e bases legais.
		$v       = self::x( 'Procedimentos preliminares a pedido do titular (art. 7º, V)', 'Pre-contractual steps taken at your request (Article 7(V))' );
		$consent = self::x( 'Consentimento (art. 7º, I)', 'Consent (Article 7(I))' );
		$rows    = array();
		if ( in_array( 'contato', $forms, true ) ) {
			$rows[] = array( self::x( 'Responder ao seu contato e dar andamento ao que você pediu', 'Respond to your message and follow up on your request' ), self::x( 'Dados do formulário de contato', 'Contact form data' ), $v . self::x( ' e legítimo interesse (art. 7º, IX)', ' and legitimate interest (Article 7(IX))' ) );
		}
		if ( in_array( 'materiais', $forms, true ) ) {
			$rows[] = array( self::x( 'Entregar o material que você solicitou', 'Provide the materials you request' ), self::x( 'Dados do formulário de download', 'Download form data' ), $v );
		}
		if ( in_array( 'eventos', $forms, true ) ) {
			$rows[] = array( self::x( 'Fazer e gerenciar sua inscrição em eventos', 'Process and manage your event registration' ), self::x( 'Dados da inscrição', 'Registration data' ), $v );
		}
		if ( array_intersect( array( 'newsletter', 'materiais', 'eventos' ), $forms ) ) {
			$rows[] = array( self::x( 'Enviar newsletter, conteúdos e convites, quando você autorizar', 'Send you newsletters, content and invitations, with your consent' ), self::x( 'Nome e e-mail', 'Name and email address' ), $consent . self::x( ', que você pode retirar a qualquer momento pelo link de descadastro dos e-mails ou pelo nosso canal de privacidade', '. You may withdraw it at any time through the unsubscribe link in our emails or by contacting our data protection officer' ) );
		}
		if ( in_array( 'curriculos', $forms, true ) ) {
			$rows[] = array( self::x( 'Avaliar seu currículo em processos seletivos', 'Review your resume when you apply for a job' ), self::x( 'Dados do currículo', 'Resume data' ), self::x( 'Procedimentos preliminares relacionados a contrato, a pedido do titular (art. 7º, V)', 'Pre-contractual steps taken at your request (Article 7(V))' ) );
		}
		if ( ! empty( $p['whatsapp'] ) ) {
			$rows[] = array( self::x( 'Atender você pelo WhatsApp', 'Respond to your inquiries on WhatsApp' ), self::x( 'Telefone, nome de perfil e mensagens', 'Phone number, profile name and messages' ), $v . self::x( ' e legítimo interesse (art. 7º, IX)', ' and legitimate interest (Article 7(IX))' ) );
		}
		$rows[] = array( self::x( 'Guardar os registros de acesso ao site exigidos pelo Marco Civil da Internet', 'Keep the access logs required by Brazil’s Internet Civil Rights Framework (Marco Civil da Internet)' ), self::x( 'Endereço IP, data e hora do acesso', 'IP address and access date and time' ), self::x( 'Cumprimento de obrigação legal (art. 7º, II; Lei nº 12.965/2014, art. 15)', 'Compliance with a legal obligation (Article 7(II) of the LGPD and Article 15 of Law No. 12,965/2014)' ) );
		$rows[] = array( self::x( 'Proteger o site e os formulários contra fraudes, spam e ataques', 'Protect this site and its forms from fraud, spam and attacks' ) . ( ! empty( $p['recaptcha'] ) ? self::x( ' (inclusive com o reCAPTCHA, do Google)', ' (using tools such as Google reCAPTCHA)' ) : '' ), self::x( 'Dados técnicos de acesso', 'Technical access data' ), self::x( 'Legítimo interesse (art. 7º, IX)', 'Legitimate interest (Article 7(IX))' ) );
		$li     = self::x( 'Legítimo interesse (art. 7º, IX, e art. 10)', 'Legitimate interest (Articles 7(IX) and 10)' );
		$rows[] = array( self::x( 'Fazer o site funcionar com segurança, com cookies estritamente necessários (incluindo o que guarda a sua escolha sobre cookies)', 'Keep the site secure and operational (including by saving your cookie preferences)' ), self::x( 'Cookies estritamente necessários', 'Strictly necessary cookies' ), $li );
		$rows[] = array( self::x( 'Limitar envios em excesso ao registro de escolhas sobre cookies, para proteger o site contra uso automatizado', 'Limit repeated submissions of cookie preferences to prevent automated abuse' ), self::x( 'Código gerado a partir do endereço IP, guardado por até 10 minutos e fora do registro de consentimento', 'Code generated from your IP address, stored separately from consent records for up to 10 minutes' ), $li );
		$rows[] = array( self::x( 'Guardar o registro das suas escolhas sobre cookies', 'Keep a record of your cookie preferences' ), self::x( 'Identificador aleatório, data, escolhas feitas e versão deste aviso', 'Random identifier, date, your choices and the version of this notice' ), self::x( 'Cumprimento de obrigação legal, para comprovar o consentimento (art. 7º, II, e art. 8º, § 2º)', 'Compliance with a legal obligation, to demonstrate consent (Articles 7(II) and 8, paragraph 2)' ) );
		if ( in_array( 'functional', $enabled, true ) ) {
			$rows[] = array( self::x( 'Lembrar suas preferências, como o idioma, quando você autorizar', 'Remember preferences such as your language, with your consent' ), self::x( 'Preferências gravadas por cookies funcionais', 'Preferences stored in functional cookies' ), $consent );
		}
		if ( in_array( 'analytics', $enabled, true ) ) {
			$rows[] = array( self::x( 'Medir a audiência e melhorar o site', 'Measure the audience and improve the site' ), self::x( 'Dados de navegação coletados por cookies de análise', 'Browsing data collected by analytics cookies' ), $consent );
		}
		if ( in_array( 'embedded', $enabled, true ) ) {
			$rows[] = array( self::x( 'Exibir conteúdos de terceiros, como vídeos e mapas, quando você os carrega', 'Display third-party content, such as videos and maps, when you load it' ), self::x( 'Dados de navegação enviados ao fornecedor do conteúdo', 'Browsing data sent to the content provider' ), $consent );
		}
		if ( in_array( 'marketing', $enabled, true ) ) {
			$rows[] = array( self::x( 'Medir campanhas e exibir anúncios relevantes', 'Measure campaign performance and show you relevant ads' ), self::x( 'Dados de navegação coletados por cookies de marketing', 'Browsing data collected by marketing cookies' ), $consent );
		}
		$rows[] = array( self::x( 'Defender nossos direitos em processos judiciais, administrativos ou arbitrais', 'Defend our rights in judicial, administrative or arbitration proceedings' ), self::x( 'Os dados necessários ao caso', 'The data needed for the case' ), self::x( 'Exercício regular de direitos (art. 7º, VI)', 'Regular exercise of rights (Article 7(VI))' ) );

		$html .= $title( self::x( 'Para que usamos os dados e com que base legal', 'Why we use your data and the legal bases we rely on' ) );
		$html .= '<div class="lets-ck-policy-table__wrap lets-ck-policy-table"><table><thead><tr><th scope="col">' . esc_html( self::x( 'Finalidade', 'Purpose' ) ) . '</th><th scope="col">' . esc_html( self::x( 'Dados', 'Data' ) ) . '</th><th scope="col">' . esc_html( self::x( 'Base legal (LGPD)', 'Legal basis (LGPD)' ) ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			$html .= '<tr><td>' . esc_html( $row[0] ) . '</td><td>' . esc_html( $row[1] ) . '</td><td>' . esc_html( $row[2] ) . '</td></tr>';
		}
		$html .= '</tbody></table></div>';
		$html .= '<p>' . esc_html( self::x( 'Quando o tratamento depende do seu consentimento, você pode retirá-lo a qualquer momento, sem custo. Isso não afeta o que foi feito antes da retirada.', 'When we rely on your consent to process your data, you may withdraw it at any time at no cost. Withdrawal does not affect processing that took place before you withdrew consent.' ) ) . '</p>';

		// 4. Compartilhamento.
		$recipients = self::recipients( $p );
		$html      .= $title( self::x( 'Com quem compartilhamos', 'Who we share data with' ) );
		$html      .= '<p>' . esc_html( self::x( 'Não vendemos dados pessoais. Compartilhamos dados apenas com fornecedores que nos ajudam a manter o site e a falar com você, e só na medida necessária para cada finalidade:', 'We do not sell personal data. We share data with the service providers listed below only to the extent needed for each purpose:' ) ) . '</p><ul>';
		$html      .= '<li>' . ( '' !== $p['hosting'] ? sprintf( esc_html( self::x( 'Hospedagem do site: %s.', 'Website hosting: %s.' ) ), esc_html( $p['hosting'] ) ) : esc_html( self::x( 'Empresa que hospeda o site.', 'The company that hosts the site.' ) ) ) . '</li>';
		if ( '' !== $p['email_tool'] && ! isset( $recipients[ $p['email_tool'] ] ) ) {
			$html .= '<li>' . sprintf( esc_html( self::x( 'Envio de e-mails e gestão de contatos: %s.', 'Email delivery and contact management: %s.' ) ), esc_html( $p['email_tool'] ) ) . '</li>';
		}
		foreach ( $recipients as $company => $info ) {
			$html .= '<li><strong>' . esc_html( $company ) . ':</strong> ' . esc_html( implode( ', ', $info['services'] ) ) . '.</li>';
		}
		$html .= '</ul><p>' . esc_html( self::x( 'Também podemos compartilhar dados com autoridades públicas, quando a lei ou uma ordem judicial exigir.', 'We may also share data with public authorities when required by law or court order.' ) ) . '</p>';

		// 5. Transferência internacional.
		$abroad = array();
		foreach ( $recipients as $company => $info ) {
			if ( ! in_array( $info['country'], array( 'Brasil', 'Brazil' ), true ) ) {
				$abroad[] = $company . ( '' !== $info['country'] ? ' (' . $info['country'] . ')' : '' );
			}
		}
		if ( $abroad ) {
			$html .= $title( self::x( 'Transferência internacional', 'International data transfers' ) );
			$html .= '<p>' . sprintf(
				esc_html( self::x( 'Alguns fornecedores tratam dados fora do Brasil: %s. O país entre parênteses é o da sede do fornecedor. Essas transferências seguem a LGPD (art. 33) e a regulamentação da Agência Nacional de Proteção de Dados (ANPD), com as garantias contratuais de proteção oferecidas por esses fornecedores. Você pode pedir mais informações pelo nosso canal de privacidade.', 'Some providers process data outside Brazil, including %s. The countries in parentheses indicate where each provider is headquartered. These transfers are subject to Article 33 of the LGPD and the rules of Brazil’s National Data Protection Agency (ANPD). We rely on the contractual safeguards these providers offer. For more information, contact our data protection officer.' ) ),
				esc_html( implode( '; ', $abroad ) )
			) . '</p>';
		}

		// 6. Prazos.
		$html .= $title( self::x( 'Por quanto tempo guardamos os dados', 'How long we keep data' ) ) . '<ul>';
		$html .= '<li>' . esc_html( self::x( 'Registros de acesso ao site: 6 meses, como exige o Marco Civil da Internet.', 'Website access logs: 6 months, as required by Brazil’s Internet Civil Rights Framework (Marco Civil da Internet).' ) ) . '</li>';
		if ( array_intersect( array( 'contato', 'newsletter', 'materiais', 'eventos' ), $forms ) || ! empty( $p['whatsapp'] ) ) {
			$html .= '<li>' . sprintf( esc_html( self::x( 'Dados de contato e de cadastro: enquanto houver relacionamento ou interesse, e por até %d meses sem nenhuma interação. Quem retira o consentimento deixa de receber nossas comunicações.', 'Contact and registration data: for as long as the relationship or interest continues, and for up to %d months after the last interaction. If you withdraw your consent, we will stop sending you communications that rely on that consent.' ) ), (int) $p['retention_leads'] ) . '</li>';
		}
		if ( in_array( 'curriculos', $forms, true ) ) {
			$html .= '<li>' . sprintf( esc_html( self::x( 'Currículos: até %d meses após o envio.', 'Resumes: up to %d months after submission.' ) ), (int) $p['retention_cv'] ) . '</li>';
		}
		$html .= '<li>' . sprintf( esc_html( self::x( 'Registro das suas escolhas sobre cookies: enquanto a escolha valer (%1$d dias) e por mais %2$d dias, para comprovação.', 'Records of your cookie preferences: for as long as your choice is valid (%1$d days), plus %2$d days to document those choices.' ) ), (int) $s['consent_days'], (int) $s['retention_days'] ) . '</li>';
		$html .= '<li>' . esc_html( self::x( 'Código gerado a partir do endereço IP para limitar envios em excesso: até 10 minutos.', 'Code generated from your IP address to limit repeated submissions: up to 10 minutes.' ) ) . '</li>';
		$html .= '<li>' . esc_html( self::x( 'Cookies: o prazo de cada um está na tabela da seção sobre cookies.', 'Cookies: see the table in the Cookies section for each cookie’s duration.' ) ) . '</li></ul>';
		$html .= '<p>' . esc_html( self::x( 'Depois desses prazos, os dados são eliminados ou anonimizados, salvo quando precisarmos guardá-los para cumprir obrigação legal ou para defender nossos direitos.', 'We delete or anonymize your data after these periods unless we need to keep it to comply with a legal obligation or defend our rights.' ) ) . '</p>';

		// 7. Cookies.
		$texts  = Lets_Cookies_Settings::texts();
		$prefs  = '<a href="#lets-cookies" class="lets-cookies-open">' . esc_html( $texts['floating_label'] ) . '</a>';
		$html  .= $title( self::x( 'Cookies', 'Cookies' ), 'politica-de-cookies' );
		$html  .= '<p>' . sprintf(
			esc_html( self::x( 'Cookies são pequenos arquivos que o site grava no seu navegador. Usamos cookies estritamente necessários, com base no legítimo interesse (art. 7º, IX, e art. 10 da LGPD), e, só com a sua autorização, cookies das demais categorias abaixo. Você escolhe no aviso que aparece na primeira visita e pode mudar sua escolha a qualquer momento em %s. Recusar cookies não essenciais não impede o uso do site.', 'Cookies are small files that a website stores in your browser. We rely on legitimate interest to use strictly necessary cookies (Articles 7(IX) and 10 of the LGPD). We use cookies in the other categories listed below only with your consent. You can make your choices in the banner on your first visit and change them at any time by selecting %s. You can still use the site if you reject non-essential cookies.' ) ),
			$prefs
		) . '</p>';
		$html .= Lets_Cookies_Shortcodes::table( array( 'titulo' => $sub ) );
		$links = array();
		foreach ( Lets_Cookies_Frontend::browser_links() as $link ) {
			$links[] = '<a href="' . esc_url( $link['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $link['name'] ) . '</a>';
		}
		$html .= '<p>' . esc_html( self::x( 'Você também pode bloquear ou apagar cookies nas configurações do navegador:', 'You can also block or delete cookies in your browser settings:' ) ) . ' ' . implode( ', ', $links ) . '.</p>';

		// 8. Direitos.
		$rights = 'en' === self::$lang
			? array( 'confirm whether we process your data;', 'access your data;', 'correct incomplete, inaccurate or outdated data;', 'request that we anonymize, block or delete data that is unnecessary, excessive, or processed in violation of the LGPD;', 'request that we transfer your data to another service provider (data portability);', 'request deletion of data we process based on your consent;', 'find out which organizations we share your data with;', 'learn about your right to withhold consent and the consequences of doing so;', 'withdraw your consent;', 'object to processing based on grounds other than consent if that processing violates the LGPD.' )
			: array( 'confirmar se tratamos seus dados;', 'acessar seus dados;', 'corrigir dados incompletos, inexatos ou desatualizados;', 'pedir a anonimização, o bloqueio ou a eliminação de dados desnecessários, excessivos ou tratados em desacordo com a LGPD;', 'pedir a portabilidade dos dados a outro fornecedor;', 'pedir a eliminação dos dados tratados com base no seu consentimento;', 'saber com quais entidades compartilhamos seus dados;', 'saber que pode não dar o consentimento e quais as consequências disso;', 'retirar o seu consentimento;', 'opor-se a tratamento feito com base em outra hipótese legal, se houver descumprimento da LGPD.' );
		$html .= $title( self::x( 'Seus direitos', 'Your rights' ) );
		$html .= '<p>' . esc_html( self::x( 'Pela LGPD (art. 18), você pode:', 'Under Article 18 of the LGPD, you may:' ) ) . '</p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $rights ) ) . '</li></ul>';
		$html .= '<p>' . sprintf( esc_html( self::x( 'Para exercer seus direitos, fale conosco %s. Podemos pedir informações para confirmar sua identidade antes de atender o pedido. Respondemos pedidos de confirmação e de acesso imediatamente, em formato simplificado, ou por declaração completa em até 15 dias do pedido (art. 19 da LGPD). Você também pode apresentar reclamação à ANPD, pelo site gov.br/anpd.', 'To exercise your rights, contact us %s. We may ask for information to verify your identity before responding. We respond to confirmation and access requests immediately in simplified form, or with a full statement within 15 days of your request (Article 19 of the LGPD). You may also file a complaint with the ANPD at gov.br/anpd.' ) ), $channel ) . '</p>';

		// 9. Segurança.
		$html .= $title( self::x( 'Segurança', 'Security' ) );
		$html .= '<p>' . esc_html( self::x( 'Adotamos medidas técnicas e administrativas para proteger os dados contra acessos não autorizados, perda ou alteração, como conexão criptografada (HTTPS), controle de acesso ao painel do site e cópias de segurança. Nenhum sistema é totalmente imune a falhas; se ocorrer um incidente que possa gerar risco ou dano relevante, avisaremos a ANPD e as pessoas afetadas, como manda a LGPD.', 'We use technical and administrative safeguards, including encrypted connections (HTTPS), restricted access to the site’s dashboard and backups, to protect your data from unauthorized access, loss or alteration. No system is entirely secure. If a security incident may pose a significant risk or cause significant harm to individuals, we will notify the ANPD and the affected individuals, as required by the LGPD.' ) ) . '</p>';

		// 10. Menores.
		$html .= $title( self::x( 'Crianças e adolescentes', 'Children and adolescents' ) );
		$html .= '<p>' . esc_html( self::x( 'Este site não é direcionado a menores de 18 anos, e não coletamos intencionalmente dados de crianças ou adolescentes.', 'This site is not intended for anyone under 18. We do not knowingly collect personal data from anyone under 18.' ) ) . '</p>';

		// 11. Encarregado.
		$html .= $title( self::x( 'Encarregado e canal de privacidade', 'Data protection officer and privacy inquiries' ) );
		if ( '' !== $p['dpo_name'] ) {
			$html .= '<p>' . sprintf( esc_html( self::x( 'Nosso Encarregado pelo tratamento de dados pessoais é %1$s, que pode ser contatado %2$s.', 'Our data protection officer (DPO) is %1$s, who can be contacted %2$s.' ) ), '<strong>' . esc_html( $p['dpo_name'] ) . '</strong>', $channel ) . '</p>';
		} else {
			$html .= '<p>' . sprintf( esc_html( self::x( 'Para qualquer assunto sobre os seus dados pessoais, fale conosco %s.', 'For any matter regarding your personal data, contact us %s.' ) ), $channel ) . '</p>';
		}

		// 12. Alterações.
		$html .= $title( self::x( 'Alterações neste aviso', 'Changes to this notice' ) );
		$html .= '<p>' . esc_html( self::x( 'Podemos atualizar este aviso para refletir mudanças no site ou na legislação. A versão em vigor é sempre a publicada nesta página. Quando a mudança for relevante, pediremos novamente a sua escolha sobre cookies.', 'We may update this notice to reflect changes to the site or applicable law. The current version is always available on this page. If a change materially affects your cookie preferences, we will ask you to make your cookie choices again.' ) ) . '</p>';
		$date = self::date( '' !== $p['updated'] ? $p['updated'] : ( function_exists( 'current_time' ) ? current_time( 'Y-m-d' ) : gmdate( 'Y-m-d' ) ) );
		$html .= '<p><em>' . esc_html( sprintf( self::x( 'Última atualização: %1$s (versão %2$d).', 'Last updated: %1$s (version %2$d).' ), $date, (int) $s['policy_version'] ) ) . '</em></p>';

		return $html . '</div>';
	}

	/** Ordem dos formulários no texto. */
	const POLICY_FORMS_ORDER = array( 'contato', 'newsletter', 'materiais', 'eventos', 'curriculos' );
}
