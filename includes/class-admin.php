<?php
/**
 * Painel do plugin, com menu próprio na barra lateral do WordPress.
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Admin {

	const PAGE = 'lets-cookies';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LETS_COOKIES_FILE ), array( __CLASS__, 'action_links' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_init', array( __CLASS__, 'redirect_old_url' ) );
		add_action( 'admin_post_lets_cookies_scan', array( __CLASS__, 'handle_scan' ) );
		add_action( 'admin_post_lets_cookies_bump', array( __CLASS__, 'handle_bump' ) );
		add_action( 'admin_head', array( __CLASS__, 'admin_styles' ) );
	}

	/**
	 * Botão "Pedir consentimento de novo": aumenta a versão da política.
	 */
	public static function handle_bump() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'lets_cookies_bump' );
		Lets_Cookies_Health::bump_version();
		wp_safe_redirect( add_query_arg( 'lc_bumped', '1', self::page_url() ) );
		exit;
	}

	/**
	 * Botão "Verificar o site agora".
	 */
	public static function handle_scan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.' );
		}
		check_admin_referer( 'lets_cookies_scan' );
		Lets_Cookies_Health::run_scan();
		wp_safe_redirect( add_query_arg( 'lc_scanned', '1', self::page_url() ) );
		exit;
	}

	/**
	 * Endereço da página do plugin (menu próprio na barra lateral).
	 *
	 * @param string $tab Aba, opcional.
	 * @return string
	 */
	public static function page_url( $tab = '' ) {
		$url = admin_url( 'admin.php?page=' . self::PAGE );
		return $tab ? add_query_arg( 'tab', $tab, $url ) : $url;
	}

	/**
	 * Até a 0.1.6 a página ficava em Configurações. Quem tiver o endereço
	 * antigo salvo cai na página nova.
	 */
	public static function redirect_old_url() {
		global $pagenow;
		if ( 'options-general.php' !== $pagenow || ! isset( $_GET['page'] ) || self::PAGE !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		wp_safe_redirect( self::page_url( $tab ) );
		exit;
	}

	/**
	 * Ícone do menu: um cookie em SVG, que o WordPress pinta na cor do tema do painel.
	 *
	 * @return string
	 */
	private static function menu_icon() {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M10 1.5a8.5 8.5 0 1 0 8.4 7.2 2.6 2.6 0 0 1-3.2-2.4 2.6 2.6 0 0 1-3.6-3.3A8.6 8.6 0 0 0 10 1.5zM6.2 6.4a1.3 1.3 0 1 1 0 2.6 1.3 1.3 0 0 1 0-2.6zm5 4a1.3 1.3 0 1 1 0 2.6 1.3 1.3 0 0 1 0-2.6zm-4.4 3a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2zm7-1a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Avisa quando falta o que o Guia da ANPD pede no banner: link para a
	 * Política e para o exercício de direitos (pág. 31).
	 */
	public static function notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s         = Lets_Cookies_Settings::get();
		$conflicts = Lets_Cookies_Health::conflicts();
		if ( $conflicts ) {
			printf(
				'<div class="notice notice-error"><p><strong>Lets Cookies:</strong> %s também está ativo. Dois gerenciadores de cookies no mesmo site brigam entre si: deixe só um. <a href="%s">Ver a situação do site</a>.</p></div>',
				esc_html( implode( ', ', $conflicts ) ),
				esc_url( self::page_url() )
			);
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( '' === $s['policy_url'] && ! ( $screen && false !== strpos( (string) $screen->id, self::PAGE ) ) ) {
			printf(
				'<div class="notice notice-warning"><p><strong>Lets Cookies:</strong> preencha o link da Política de Cookies em <a href="%s">Lets Cookies &gt; Geral</a>. Sem ele, o banner fica sem o link para a política e para o exercício de direitos.</p></div>',
				esc_url( self::page_url() )
			);
		}
	}

	public static function menu() {
		add_menu_page( 'Lets Cookies', 'Lets Cookies', 'manage_options', self::PAGE, array( __CLASS__, 'render' ), self::menu_icon(), 81 );
	}

	public static function register() {
		register_setting(
			'lets_cookies',
			Lets_Cookies_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Lets_Cookies_Settings', 'sanitize' ),
				'default'           => Lets_Cookies_Settings::defaults(),
			)
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">Configurações</a>' );
		return $links;
	}

	private static function field_name( $key, $sub = null ) {
		$name = Lets_Cookies_Settings::OPTION . '[' . $key . ']';
		return null === $sub ? $name : $name . '[' . $sub . ']';
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s      = Lets_Cookies_Settings::get();
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'geral'; // phpcs:ignore WordPress.Security.NonceVerification
		$tabs   = array(
			'geral'      => 'Geral',
			'textos'     => 'Textos',
			'integracoes' => 'Integrações',
			'servicos'   => 'Serviços e cookies',
			'politica'   => 'Política de privacidade',
			'registro'   => 'Registro de consentimento',
		);
		$labels = Lets_Cookies_Settings::category_labels();
		?>
		<div class="wrap">
			<h1>Lets Cookies</h1>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( self::page_url( $key ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( 'geral' === $tab ) : ?>
				<?php self::render_status( $s ); ?>
			<?php endif; ?>

			<?php if ( 'registro' === $tab ) : ?>
				<?php self::render_log(); ?>
			<?php else : ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'lets_cookies' ); ?>
				<?php
				// Campos das outras abas seguem ocultos, para não serem apagados ao salvar.
				self::hidden_fields_except( $tab, $s );
				?>
				<table class="form-table" role="presentation">
				<?php if ( 'geral' === $tab ) : ?>
					<tr>
						<th scope="row">Categorias ativas</th>
						<td>
							<p><label><input type="checkbox" checked disabled> <?php echo esc_html( $labels['necessary'] ); ?> (sempre ativos)</label></p>
							<?php foreach ( Lets_Cookies_Settings::CATEGORIES as $cat ) : ?>
								<p><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'enabled_categories' ) ); ?>[]" value="<?php echo esc_attr( $cat ); ?>" <?php checked( in_array( $cat, (array) $s['enabled_categories'], true ) ); ?>> <?php echo esc_html( $labels[ $cat ] ); ?></label></p>
							<?php endforeach; ?>
							<p class="description">Ative só as categorias que o site realmente usa.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lc-policy">Link da Política de Cookies</label></th>
						<td><input id="lc-policy" type="url" class="regular-text" name="<?php echo esc_attr( self::field_name( 'policy_url' ) ); ?>" value="<?php echo esc_attr( $s['policy_url'] ); ?>" placeholder="https://site.com.br/aviso-de-privacidade/#politica-de-cookies">
						<p class="description">Pode ser uma âncora dentro do Aviso de Privacidade. Na página da política, o shortcode <code>[lets_cookies_tabela]</code> mostra a lista de cookies sempre igual à do banner, nos dois idiomas.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="lc-rights">Link para exercer direitos</label></th>
						<td><input id="lc-rights" type="url" class="regular-text" name="<?php echo esc_attr( self::field_name( 'rights_url' ) ); ?>" value="<?php echo esc_attr( $s['rights_url'] ); ?>" placeholder="Página ou e-mail do encarregado (mailto:)">
						<p class="description">Canal do encarregado (DPO) para revogação, eliminação e oposição.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="lc-version">Versão da política</label></th>
						<td><input id="lc-version" type="number" min="1" class="small-text" name="<?php echo esc_attr( self::field_name( 'policy_version' ) ); ?>" value="<?php echo esc_attr( $s['policy_version'] ); ?>">
						<p class="description">Aumente o número quando a política ou os cookies mudarem: o banner volta a pedir consentimento a todos.</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="lc-consent-days">Validade da escolha (dias)</label></th>
						<td><input id="lc-consent-days" type="number" min="30" max="395" class="small-text" name="<?php echo esc_attr( self::field_name( 'consent_days' ) ); ?>" value="<?php echo esc_attr( $s['consent_days'] ); ?>">
						<p class="description">Depois desse prazo, o aviso volta a aparecer e o visitante escolhe de novo (padrão: 180 dias).</p></td>
					</tr>
					<tr>
						<th scope="row"><label for="lc-retention">Guarda das evidências após o fim da validade (dias)</label></th>
						<td><input id="lc-retention" type="number" min="30" max="3650" class="small-text" name="<?php echo esc_attr( self::field_name( 'retention_days' ) ); ?>" value="<?php echo esc_attr( $s['retention_days'] ); ?>">
						<p class="description">Cada registro fica guardado enquanto a escolha vale e por mais esse prazo; depois é apagado automaticamente. Use o prazo definido na política do cliente.</p></td>
					</tr>
					<tr>
						<th scope="row">Posição do banner</th>
						<td><select name="<?php echo esc_attr( self::field_name( 'position' ) ); ?>">
							<?php foreach ( array( 'bottom-right' => 'Canto inferior direito', 'bottom-left' => 'Canto inferior esquerdo', 'bottom-bar' => 'Barra no rodapé' ) as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['position'], $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select></td>
					</tr>
					<tr>
						<th scope="row">Botão flutuante</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'show_floating' ) ); ?>" value="1" <?php checked( $s['show_floating'], 1 ); ?>> Mostrar botão para reabrir as preferências</label>
						<p class="description">Se desligar, ponha o link no rodapé sem mexer no tema: item "Preferências de cookies" em Aparência &gt; Menus (caixa Lets Cookies), bloco "Preferências de cookies" ou shortcode <code>[lets_cookies_preferencias]</code>. No código do tema: <code>lets_cookies_preferences_link()</code>.</p></td>
					</tr>
					<tr>
						<th scope="row">Conteúdo incorporado</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'click_to_load' ) ); ?>" value="1" <?php checked( $s['click_to_load'], 1 ); ?>> Carregar vídeos, mapas e podcasts só quando o visitante clicar</label>
						<p class="description">Mesmo depois do consentimento, cada conteúdo espera o clique do visitante. Se desligar, os conteúdos carregam sozinhos para quem já autorizou a categoria.</p></td>
					</tr>
					<tr>
						<th scope="row">Scripts de outros plugins e do tema</th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'page_blocking' ) ); ?>" value="1" <?php checked( $s['page_blocking'], 1 ); ?>> Bloquear ferramentas conhecidas em toda a página até o consentimento</label>
						<p class="description">Pega o que o tema ou outros plugins carregam por conta própria (Site Kit, plugin do RD Station, YouTube, AddToAny, Hotjar, pixels do Meta e do LinkedIn). O que for encontrado aparece na aba <a href="<?php echo esc_url( self::page_url( 'servicos' ) ); ?>">Serviços e cookies</a>. Um script que não deve ser bloqueado pode levar o atributo <code>data-lets-ignore</code>.</p></td>
					</tr>
					<?php foreach ( array( 'color_primary' => 'Cor principal', 'color_button_text' => 'Cor do texto dos botões', 'color_text' => 'Cor do texto', 'color_background' => 'Cor de fundo' ) as $key => $label ) : ?>
					<tr>
						<th scope="row"><label for="lc-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><input id="lc-<?php echo esc_attr( $key ); ?>" type="color" name="<?php echo esc_attr( self::field_name( $key ) ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>">
						<?php if ( 'color_button_text' === $key ) : ?>
							<?php $ratio = Lets_Cookies_Settings::contrast( $s['color_primary'], $s['color_button_text'] ); ?>
							<p class="description">Contraste com a cor principal: <?php echo esc_html( number_format_i18n( $ratio, 1 ) ); ?>:1.
							<?php if ( $ratio < 4.5 ) : ?><strong>Abaixo do mínimo recomendado (4,5:1): o texto dos botões fica difícil de ler.</strong><?php endif; ?></p>
						<?php elseif ( 'color_background' === $key ) : ?>
							<?php $ratio = Lets_Cookies_Settings::contrast( $s['color_background'], $s['color_text'] ); ?>
							<p class="description">Contraste com a cor do texto: <?php echo esc_html( number_format_i18n( $ratio, 1 ) ); ?>:1.
							<?php if ( $ratio < 4.5 ) : ?><strong>Abaixo do mínimo recomendado (4,5:1, WCAG AA): o texto do banner fica difícil de ler.</strong><?php endif; ?></p>
						<?php endif; ?></td>
					</tr>
					<?php endforeach; ?>

				<?php elseif ( 'textos' === $tab ) : ?>
					<?php
					$text_labels = array(
						'title'          => 'Título do banner',
						'message'        => 'Mensagem do banner',
						'policy_link'    => 'Texto do link da política',
						'rights_link'    => 'Texto do link de direitos',
						'accept_all'     => 'Botão aceitar',
						'reject_all'     => 'Botão rejeitar',
						'customize'      => 'Botão personalizar',
						'save'           => 'Botão salvar preferências',
						'prefs_title'    => 'Título das preferências',
						'prefs_intro'    => 'Introdução das preferências',
						'always_active'  => 'Rótulo "sempre ativos"',
						'browser_info'   => 'Bloqueio pelo navegador',
						'floating_label' => 'Rótulo do botão flutuante',
						'cat_necessary'  => 'Descrição: Estritamente necessários',
						'cat_functional' => 'Descrição: Funcionais ou de preferências',
						'cat_analytics'  => 'Descrição: Analíticos',
						'cat_embedded'   => 'Descrição: Conteúdo incorporado',
						'cat_marketing'  => 'Descrição: Marketing',
					);
					foreach ( $text_labels as $key => $label ) :
						$long = in_array( $key, array( 'message', 'prefs_intro', 'browser_info', 'cat_necessary', 'cat_functional', 'cat_analytics', 'cat_embedded', 'cat_marketing' ), true );
						?>
					<tr>
						<th scope="row"><label for="lc-t-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td>
						<?php if ( $long ) : ?>
							<textarea id="lc-t-<?php echo esc_attr( $key ); ?>" class="large-text" rows="3" name="<?php echo esc_attr( self::field_name( 'texts', $key ) ); ?>"><?php echo esc_textarea( $s['texts'][ $key ] ); ?></textarea>
						<?php else : ?>
							<input id="lc-t-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text" name="<?php echo esc_attr( self::field_name( 'texts', $key ) ); ?>" value="<?php echo esc_attr( $s['texts'][ $key ] ); ?>">
						<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row" colspan="2"><h2 style="margin:24px 0 0">Textos em inglês</h2>
						<p class="description" style="font-weight:normal">Usados nas páginas em inglês de sites bilíngues (qTranslate-XT ou Polylang). Nos outros sites, ficam guardados sem uso.</p></th>
					</tr>
					<?php
					foreach ( $text_labels as $key => $label ) :
						$long = in_array( $key, array( 'message', 'prefs_intro', 'browser_info', 'cat_necessary', 'cat_functional', 'cat_analytics', 'cat_embedded', 'cat_marketing' ), true );
						?>
					<tr>
						<th scope="row"><label for="lc-te-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?> (EN)</label></th>
						<td>
						<?php if ( $long ) : ?>
							<textarea id="lc-te-<?php echo esc_attr( $key ); ?>" class="large-text" rows="3" name="<?php echo esc_attr( self::field_name( 'texts_en', $key ) ); ?>"><?php echo esc_textarea( $s['texts_en'][ $key ] ); ?></textarea>
						<?php else : ?>
							<input id="lc-te-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text" name="<?php echo esc_attr( self::field_name( 'texts_en', $key ) ); ?>" value="<?php echo esc_attr( $s['texts_en'][ $key ] ); ?>">
						<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>

				<?php elseif ( 'integracoes' === $tab ) : ?>
					<?php
					$fields  = self::integration_fields();
					$loaders = Lets_Cookies_Health::plugin_loaders();
					$report  = Lets_Cookies_Health::services_report( $s, Lets_Cookies_Page_Blocker::detected(), $loaders, get_option( Lets_Cookies_Health::LAST_SCAN, null ) );
					?>
					<tr><td colspan="2" style="padding-left:0">
						<div class="lc-box">
							<p><strong>Como instalar as ferramentas de medição e marketing</strong></p>
							<ol>
								<li><strong>Uma ferramenta, um caminho.</strong> Cole o ID aqui <em>ou</em> instale do jeito de sempre (Site Kit, plugin do RD Station, dentro do Tag Manager). Nunca pelos dois: a ferramenta carrega duas vezes e os números dobram.</li>
								<li><strong>Nada de outro plugin de cookies</strong> (CookieYes, Complianz etc.). O Lets Cookies já faz o banner, e dois banners brigam entre si.</li>
								<li><strong>Instalou fora daqui?</strong> Tudo bem: o Lets Cookies segura a ferramenta até o consentimento. Confira em <a href="<?php echo esc_url( self::page_url() ); ?>">Geral &gt; Situação do site</a>, com o botão "Verificar o site agora".</li>
							</ol>
						</div>
					</td></tr>
					<?php
					foreach ( $fields as $key => $f ) :
						$row = isset( $report[ $key ] ) ? $report[ $key ] : null;
						?>
					<tr>
						<th scope="row"><label for="lc-i-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[0] ); ?></label></th>
						<td><input id="lc-i-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text code" name="<?php echo esc_attr( self::field_name( 'integrations', $key ) ); ?>" value="<?php echo esc_attr( $s['integrations'][ $key ] ); ?>" placeholder="<?php echo esc_attr( $f[1] ); ?>">
						<p class="description"><strong>Onde achar:</strong> <?php echo esc_html( $f[3] ); ?></p>
						<p class="description">Categoria: <?php echo esc_html( $f[2] ); ?>. Só carrega depois do consentimento.</p>
						<?php if ( $row && 'ok' !== $row['status'] ) : ?>
							<p class="lc-alert lc-alert-<?php echo esc_attr( $row['status'] ); ?>"><?php echo esc_html( $row['text'] ); ?></p>
						<?php elseif ( '' === $s['integrations'][ $key ] && $row ) : ?>
							<p class="description">Já instalada por <?php echo esc_html( implode( ', ', $row['via'] ) ); ?>: deixe este campo vazio.</p>
						<?php endif; ?>
						</td>
					</tr>
					<?php endforeach; ?>
					<tr><td colspan="2"><p>Ferramentas que não estão na lista (Hotjar, TikTok, chat etc.) entram na aba <a href="<?php echo esc_url( self::page_url( 'servicos' ) ); ?>">Serviços e cookies</a>.</p></td></tr>

				<?php elseif ( 'servicos' === $tab ) : ?>
					<?php self::render_services( $s, $labels ); ?>

				<?php elseif ( 'politica' === $tab ) : ?>
					<?php self::render_policy( $s ); ?>
				<?php endif; ?>
				</table>
				<?php submit_button( 'Salvar' ); ?>
			</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Campos da aba Integrações: rótulo, exemplo, categoria e onde achar o ID.
	 *
	 * @return array
	 */
	private static function integration_fields() {
		return array(
			'ga4'        => array( 'Google Analytics 4', 'G-XXXXXXXXXX', 'Analíticos', 'no Google Analytics, Administrador > Fluxos de dados > clique no site > "ID da métrica" (começa com G-).' ),
			'gtm'        => array( 'Google Tag Manager', 'GTM-XXXXXXX', 'Analíticos. As tags de anúncio dentro do contêiner seguem o Consent Mode e só gravam cookies com Marketing autorizado', 'no Tag Manager, o código no topo da tela, ao lado do nome do contêiner (começa com GTM-).' ),
			'clarity'    => array( 'Microsoft Clarity', 'abcdefghij', 'Analíticos', 'no Clarity, Configurações > Visão geral > "ID do projeto" (10 letras e números).' ),
			'rdstation'  => array( 'RD Station (código de monitoramento)', 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'Marketing', 'no RD Station, Integrações > Código de monitoramento: é o trecho entre /loader-scripts/ e /loader.js. Se o plugin do RD Station já estiver com o código ligado, deixe este campo vazio.' ),
			'google_ads' => array( 'Google Ads (tag de conversão)', 'AW-123456789', 'Marketing', 'no Google Ads, Metas > Conversões > a ação > Configurar tag > "ID de conversão" (começa com AW-). Se as conversões já estão no Tag Manager, deixe vazio.' ),
			'meta'       => array( 'Meta Pixel', '123456789012345', 'Marketing', 'no Gerenciador de Eventos da Meta, Fontes de dados > o pixel > "ID" (15 ou 16 números).' ),
			'linkedin'   => array( 'LinkedIn Insight (partner ID)', '1234567', 'Marketing', 'no LinkedIn Campaign Manager, Dados > Insight Tag > Gerenciar Insight Tag > "Partner ID" (só números).' ),
		);
	}

	/**
	 * Situação do site, no topo da aba Geral.
	 *
	 * @param array $s Configurações.
	 */
	private static function render_status( $s ) {
		$conflicts = Lets_Cookies_Health::conflicts();
		$issues    = Lets_Cookies_Health::site_issues( $s, $conflicts );
		$scan      = get_option( Lets_Cookies_Health::LAST_SCAN, null );
		$report    = Lets_Cookies_Health::services_report( $s, Lets_Cookies_Page_Blocker::detected(), Lets_Cookies_Health::plugin_loaders(), $scan );
		$worst     = Lets_Cookies_Health::worst( $issues, $report );
		$icons     = array(
			'ok'      => array( 'yes-alt', '#00a32a', 'Tudo certo' ),
			'warning' => array( 'warning', '#dba617', 'Atenção' ),
			'error'   => array( 'dismiss', '#d63638', 'Corrigir' ),
		);
		$summary   = array(
			'ok'      => 'Tudo certo: as ferramentas encontradas só carregam depois do consentimento.',
			'warning' => 'Quase lá: veja os avisos abaixo.',
			'error'   => 'Há itens para corrigir antes de o site ir para o ar.',
		);
		?>
		<div class="lc-status" style="--lc-c:<?php echo esc_attr( $icons[ $worst ][1] ); ?>">
			<h2><span class="dashicons dashicons-<?php echo esc_attr( $icons[ $worst ][0] ); ?>" style="color:<?php echo esc_attr( $icons[ $worst ][1] ); ?>"></span>Situação do site</h2>
			<p style="margin:0"><?php echo esc_html( $summary[ $worst ] ); ?></p>

			<?php if ( isset( $_GET['lc_scanned'] ) && is_array( $scan ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<p class="lc-alert <?php echo $scan['ok'] ? 'lc-alert-ok' : 'lc-alert-error'; ?>">
					<?php echo $scan['ok'] ? esc_html( sprintf( 'Verificação feita: %d ferramenta(s) encontrada(s) na página inicial.', count( (array) $scan['found'] ) ) ) : esc_html( $scan['error'] ); ?>
				</p>
			<?php endif; ?>

			<?php if ( isset( $_GET['lc_bumped'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
				<p class="lc-alert lc-alert-ok"><?php echo esc_html( sprintf( 'Versão da política aumentada para %d: o banner volta a pedir consentimento a todos os visitantes.', (int) $s['policy_version'] ) ); ?></p>
			<?php endif; ?>

			<?php foreach ( $issues as $i ) : ?>
				<p class="lc-alert lc-alert-<?php echo esc_attr( $i[0] ); ?>"><?php echo esc_html( $i[1] ); ?></p>
			<?php endforeach; ?>

			<?php if ( Lets_Cookies_Health::consent_change( $s ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:8px">
				<input type="hidden" name="action" value="lets_cookies_bump">
				<?php wp_nonce_field( 'lets_cookies_bump' ); ?>
				<button type="submit" class="button button-primary">Pedir consentimento de novo</button>
				<span class="description" style="margin-left:8px">Aumenta a versão da política para <?php echo esc_html( (int) $s['policy_version'] + 1 ); ?>. Todos os visitantes veem o banner de novo.</span>
			</form>
			<?php endif; ?>

			<?php if ( $report ) : ?>
			<table class="widefat striped">
				<thead><tr><th>Ferramenta</th><th>Instalada por</th><th>Categoria</th><th>Situação</th></tr></thead>
				<tbody>
				<?php foreach ( $report as $r ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $r['name'] ); ?></strong></td>
						<td><?php echo esc_html( implode( ' + ', $r['via'] ) ); ?></td>
						<td><?php echo esc_html( $r['category'] ); ?></td>
						<td><span class="dashicons dashicons-<?php echo esc_attr( $icons[ $r['status'] ][0] ); ?>" style="color:<?php echo esc_attr( $icons[ $r['status'] ][1] ); ?>" aria-label="<?php echo esc_attr( $icons[ $r['status'] ][2] ); ?>"></span><?php echo esc_html( $r['text'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
				<p>Nenhuma ferramenta de medição ou marketing encontrada até agora.</p>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="lets_cookies_scan">
				<?php wp_nonce_field( 'lets_cookies_scan' ); ?>
				<button type="submit" class="button">Verificar o site agora</button>
				<a class="button" href="<?php echo esc_url( add_query_arg( 'lets-cookies-preview', '1', home_url( '/' ) ) ); ?>" target="_blank" rel="noopener">Ver o aviso como visitante</a>
				<span class="description" style="margin-left:8px">
				<?php
				if ( is_array( $scan ) && ! empty( $scan['time'] ) ) {
					echo esc_html( 'Última verificação: ' . wp_date( 'd/m/Y \à\s H:i', $scan['time'] ) . '. ' );
				}
				?>
				"Verificar" abre a página inicial como um visitante e lista o que ela carrega; rode depois de instalar ou tirar uma ferramenta. "Ver o aviso" mostra o banner como para quem nunca escolheu, sem gravar a sua escolha nem criar registro.</span>
			</form>
		</div>
		<?php
	}

	/**
	 * Estilos do painel (situação, avisos e caixa de instruções).
	 */
	public static function admin_styles() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || false === strpos( (string) $screen->id, self::PAGE ) ) {
			return;
		}
		?>
		<style>
			.lc-status{background:#fff;border:1px solid #c3c4c7;border-left:4px solid var(--lc-c);padding:12px 16px;margin:16px 0;max-width:1000px}
			.lc-status h2{margin:0 0 4px;font-size:15px;display:flex;align-items:center;gap:4px}
			.lc-status table{margin-top:12px}
			.lc-status td .dashicons{margin-right:4px}
			.lc-box{background:#f6f7f7;border:1px solid #dcdcde;padding:4px 16px;max-width:900px}
			.lc-box li{margin-bottom:6px}
			.lc-alert{padding:6px 10px;border-left:4px solid;margin:8px 0 0;max-width:720px}
			.lc-alert-error{border-color:#d63638;background:#fcf0f1}
			.lc-alert-warning{border-color:#dba617;background:#fcf9e8}
			.lc-alert-ok{border-color:#00a32a;background:#edfaef}
		</style>
		<script>
		document.addEventListener('DOMContentLoaded', function () {
			var form = document.querySelector('.wrap form[action="options.php"]');
			if (!form) { return; }
			var dirty = false;
			form.addEventListener('input', function () { dirty = true; });
			form.addEventListener('change', function () { dirty = true; });
			form.addEventListener('submit', function () { dirty = false; });
			window.addEventListener('beforeunload', function (e) {
				if (dirty) { e.preventDefault(); e.returnValue = ''; }
			});
		});
		</script>
		<?php
	}

	/**
	 * Repete como campos ocultos os valores das abas que não estão na tela,
	 * já que o formulário grava a opção inteira de uma vez.
	 */
	private static function hidden_fields_except( $tab, $s ) {
		$name = Lets_Cookies_Settings::OPTION;
		$out  = array();
		if ( 'geral' !== $tab ) {
			foreach ( (array) $s['enabled_categories'] as $cat ) {
				$out[] = array( $name . '[enabled_categories][]', $cat );
			}
			foreach ( array( 'policy_url', 'rights_url', 'policy_version', 'consent_days', 'retention_days', 'position', 'color_primary', 'color_text', 'color_background', 'color_button_text' ) as $key ) {
				$out[] = array( $name . '[' . $key . ']', $s[ $key ] );
			}
			if ( $s['show_floating'] ) {
				$out[] = array( $name . '[show_floating]', '1' );
			}
			if ( $s['click_to_load'] ) {
				$out[] = array( $name . '[click_to_load]', '1' );
			}
			if ( $s['page_blocking'] ) {
				$out[] = array( $name . '[page_blocking]', '1' );
			}
		}
		if ( 'textos' !== $tab ) {
			foreach ( $s['texts'] as $key => $value ) {
				$out[] = array( $name . '[texts][' . $key . ']', $value );
			}
			foreach ( $s['texts_en'] as $key => $value ) {
				$out[] = array( $name . '[texts_en][' . $key . ']', $value );
			}
		}
		if ( 'integracoes' !== $tab ) {
			foreach ( $s['integrations'] as $key => $value ) {
				$out[] = array( $name . '[integrations][' . $key . ']', $value );
			}
		}
		foreach ( $out as $field ) {
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $field[0] ), esc_attr( $field[1] ) );
		}
	}

	/**
	 * Aba Política de privacidade: dados que o aviso gerado pelo plugin usa.
	 *
	 * @param array $s Configurações.
	 */
	private static function render_policy( $s ) {
		$p       = $s['policy'];
		$f       = function ( $key ) {
			return self::field_name( 'policy', $key );
		};
		$missing = Lets_Cookies_Policy::missing( $p );
		$forms   = array(
			'contato'    => 'Contato',
			'newsletter' => 'Newsletter',
			'materiais'  => 'Download de materiais (e-books)',
			'eventos'    => 'Inscrição em eventos',
			'curriculos' => 'Trabalhe conosco (currículos)',
		);
		?>
		<tr><td colspan="2" style="padding-left:0">
			<p><strong>Como usar:</strong> crie a página "Política de Privacidade" (ou use a que já existe) com o shortcode <code>[lets_cookies_politica]</code> e coloque o endereço dela na aba Geral, terminando em <code>#politica-de-cookies</code>. O texto se adapta sozinho às ferramentas ativas e ao idioma da página. Em sites com qTranslate, a mesma página serve em português e em inglês.</p>
			<p class="description">Texto-padrão da Lets, gerado pelo plugin. Ao mudar dados relevantes aqui, suba a "Versão da política" na aba Geral para o banner voltar a pedir a escolha.</p>
			<?php if ( $missing ) : ?>
				<p style="color:#b32d2e"><strong>Falta preencher:</strong> <?php echo esc_html( implode( '; ', $missing ) ); ?>.</p>
			<?php endif; ?>
		</td></tr>
		<tr><th scope="row"><label for="lc-p-name">Responsável pelo site (controlador)</label></th>
			<td><input id="lc-p-name" type="text" class="regular-text" name="<?php echo esc_attr( $f( 'controller_name' ) ); ?>" value="<?php echo esc_attr( $p['controller_name'] ); ?>" placeholder="Razão social, ex.: BVZ Advogados">
			<p><input type="text" class="regular-text" name="<?php echo esc_attr( $f( 'controller_doc' ) ); ?>" value="<?php echo esc_attr( $p['controller_doc'] ); ?>" placeholder="CNPJ (opcional)" aria-label="CNPJ"></p>
			<p><textarea class="large-text" rows="2" name="<?php echo esc_attr( $f( 'controller_address' ) ); ?>" placeholder="Endereço (opcional)" aria-label="Endereço"><?php echo esc_textarea( $p['controller_address'] ); ?></textarea></p></td></tr>
		<tr><th scope="row"><label for="lc-p-email">E-mail do canal de privacidade</label></th>
			<td><input id="lc-p-email" type="email" class="regular-text" name="<?php echo esc_attr( $f( 'contact_email' ) ); ?>" value="<?php echo esc_attr( $p['contact_email'] ); ?>" placeholder="privacidade@cliente.com.br">
			<p class="description">Onde o visitante pede acesso, correção ou exclusão dos dados.</p></td></tr>
		<tr><th scope="row"><label for="lc-p-dpo">Encarregado (DPO)</label></th>
			<td><input id="lc-p-dpo" type="text" class="regular-text" name="<?php echo esc_attr( $f( 'dpo_name' ) ); ?>" value="<?php echo esc_attr( $p['dpo_name'] ); ?>" placeholder="Nome completo ou razão social">
			<p><input type="email" class="regular-text" name="<?php echo esc_attr( $f( 'dpo_email' ) ); ?>" value="<?php echo esc_attr( $p['dpo_email'] ); ?>" placeholder="E-mail do Encarregado (se diferente do canal)" aria-label="E-mail do Encarregado"></p>
			<p class="description">A Resolução CD/ANPD nº 18/2024 pede o nome e o contato do Encarregado no site. Só fica em branco se o cliente for agente de pequeno porte dispensado de indicar um; aí o texto cita apenas o canal de privacidade.</p></td></tr>
		<tr><th scope="row">Formulários do site</th>
			<td><?php foreach ( $forms as $key => $label ) : ?>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $f( 'forms' ) ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $p['forms'], true ) ); ?>> <?php echo esc_html( $label ); ?></label></p>
			<?php endforeach; ?>
			<p><label><input type="checkbox" name="<?php echo esc_attr( $f( 'recaptcha' ) ); ?>" value="1" <?php checked( $p['recaptcha'], 1 ); ?>> Os formulários usam reCAPTCHA (Google)</label></p>
			<p><label><input type="checkbox" name="<?php echo esc_attr( $f( 'whatsapp' ) ); ?>" value="1" <?php checked( $p['whatsapp'], 1 ); ?>> Botão de atendimento pelo WhatsApp</label></p></td></tr>
		<tr><th scope="row"><label for="lc-p-tool">Fornecedores</label></th>
			<td><input id="lc-p-tool" type="text" class="regular-text" name="<?php echo esc_attr( $f( 'email_tool' ) ); ?>" value="<?php echo esc_attr( $p['email_tool'] ); ?>" placeholder="Ferramenta de e-mail marketing (ex.: RD Station)">
			<p><input type="text" class="regular-text" name="<?php echo esc_attr( $f( 'hosting' ) ); ?>" value="<?php echo esc_attr( $p['hosting'] ); ?>" placeholder="Hospedagem (ex.: Hostinger)" aria-label="Hospedagem"></p>
			<p class="description">As ferramentas das abas Integrações e Serviços entram sozinhas na lista de compartilhamento.</p></td></tr>
		<tr><th scope="row">Prazos de guarda</th>
			<td><label>Contatos e cadastros sem interação: <input type="number" min="1" max="120" class="small-text" name="<?php echo esc_attr( $f( 'retention_leads' ) ); ?>" value="<?php echo esc_attr( $p['retention_leads'] ); ?>"> meses</label>
			<p><label>Currículos: <input type="number" min="1" max="120" class="small-text" name="<?php echo esc_attr( $f( 'retention_cv' ) ); ?>" value="<?php echo esc_attr( $p['retention_cv'] ); ?>"> meses</label></p>
			<p class="description">Os registros de acesso (6 meses, Marco Civil) e o registro de consentimento (aba Geral) entram sozinhos. Confirme com o time de performance se o RD Station está configurado para respeitar o prazo de contatos.</p></td></tr>
		<tr><th scope="row"><label for="lc-p-date">Última atualização</label></th>
			<td><input id="lc-p-date" type="date" name="<?php echo esc_attr( $f( 'updated' ) ); ?>" value="<?php echo esc_attr( '' !== $p['updated'] ? $p['updated'] : current_time( 'Y-m-d' ) ); ?>"></td></tr>
		<?php
	}

	/**
	 * Aba Serviços e cookies: provedores de conteúdo usados e serviços
	 * cadastrados à mão (o que antes exigia filtro no functions.php).
	 *
	 * @param array $s      Configurações.
	 * @param array $labels Nomes das categorias.
	 */
	private static function render_services( $s, $labels ) {
		$catalog   = Lets_Cookies_Catalog::services();
		$providers = array( 'youtube', 'vimeo', 'spotify', 'soundcloud', 'googlemaps' );
		$rows      = array_values( (array) $s['custom_services'] );
		$rows[]    = array();
		$rows[]    = array();
		$can_code  = current_user_can( 'unfiltered_html' );
		$base      = self::field_name( 'custom_services' );
		$detected = Lets_Cookies_Page_Blocker::detected();
		$enabled  = Lets_Cookies_Settings::enabled_categories();
		?>
		<tr>
			<th scope="row">Encontrados no site</th>
			<td>
			<?php if ( ! $s['page_blocking'] ) : ?>
				<p>O bloqueio na página inteira está desligado (aba Geral).</p>
			<?php elseif ( ! $detected ) : ?>
				<p>Nenhuma ferramenta de outro plugin ou do tema encontrada nos últimos 30 dias. A lista se atualiza conforme as páginas são visitadas.</p>
			<?php else : ?>
				<ul style="margin:0">
				<?php foreach ( $detected as $key => $info ) : ?>
					<li><strong><?php echo esc_html( isset( $catalog[ $key ] ) ? $catalog[ $key ]['name'] : $key ); ?></strong>: bloqueado até o consentimento de <?php echo esc_html( $labels[ $info['category'] ] ); ?>. Visto em <?php echo esc_html( wp_date( 'd/m/Y', $info['seen'] ) ); ?>.
					<?php if ( ! in_array( $info['category'], $enabled, true ) ) : ?>
						<br><strong style="color:#b32d2e">A categoria <?php echo esc_html( $labels[ $info['category'] ] ); ?> está desligada: este serviço nunca vai rodar. Ligue a categoria na aba Geral ou retire o serviço do site.</strong>
					<?php endif; ?></li>
				<?php endforeach; ?>
				</ul>
				<p class="description">Os cookies desses serviços entram sozinhos na lista do painel e da política.</p>
			<?php endif; ?>
			</td>
		</tr>
		<tr>
			<th scope="row">Conteúdo incorporado usado no site</th>
			<td>
				<input type="hidden" name="<?php echo esc_attr( self::field_name( 'embed_providers_sent' ) ); ?>" value="1">
				<?php foreach ( $providers as $key ) : ?>
					<p><label><input type="checkbox" name="<?php echo esc_attr( self::field_name( 'embed_providers' ) ); ?>[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $s['embed_providers'], true ) ); ?>> <?php echo esc_html( $catalog[ $key ]['name'] ); ?></label></p>
				<?php endforeach; ?>
				<p class="description">Só os marcados aparecem na lista de cookies do painel e da política. Os outros continuam bloqueados se aparecerem no site.</p>
			</td>
		</tr>
		<tr>
			<th scope="row" colspan="2"><h2 style="margin:24px 0 0">Outros serviços</h2>
			<p class="description" style="font-weight:normal">Para ferramentas que não estão na aba Integrações, ou para listar cookies de algo que outro plugin carrega. Depois de salvar, aparecem mais duas linhas em branco.</p>
			<p class="description" style="font-weight:normal"><strong>Atenção:</strong> quem recusar uma categoria tem os cookies listados nela apagados. Cookies de login, carrinho, idioma ou segurança vão sempre em "Estritamente necessários".</p></th>
		</tr>
		<?php
		$warnings = array();
		foreach ( Lets_Cookies_Health::service_warnings( $s ) as $w ) {
			$warnings[ $w[2] ][] = $w;
		}
		foreach ( $rows as $i => $row ) :
			$row     = wp_parse_args( $row, array( 'name' => '', 'category' => 'analytics', 'provider' => '', 'cookies' => array(), 'src' => '', 'code' => '' ) );
			$cookies = array();
			foreach ( (array) $row['cookies'] as $c ) {
				$cookies[] = rtrim( implode( ' | ', array_map( 'strval', (array) $c ) ), ' |' );
			}
			$script = $row['src'];
			if ( '' !== $row['code'] ) {
				$script = ( '' !== $row['src'] ? '<script src="' . $row['src'] . '"></script>' . "\n" : '' ) . $row['code'];
			}
			$name = $base . '[' . $i . ']';
			$id   = 'lc-s-' . $i;
			?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>-name"><?php echo '' === $row['name'] ? 'Novo serviço' : esc_html( $row['name'] ); ?></label></th>
			<td>
				<?php foreach ( isset( $warnings[ $i ] ) ? $warnings[ $i ] : array() as $w ) : ?>
					<p class="lc-alert lc-alert-<?php echo esc_attr( $w[0] ); ?>" style="margin:0 0 8px"><?php echo esc_html( $w[1] ); ?></p>
				<?php endforeach; ?>
				<p><input id="<?php echo esc_attr( $id ); ?>-name" type="text" class="regular-text" name="<?php echo esc_attr( $name . '[name]' ); ?>" value="<?php echo esc_attr( $row['name'] ); ?>" placeholder="Nome do serviço (ex.: Hotjar)">
				<select name="<?php echo esc_attr( $name . '[category]' ); ?>" aria-label="Categoria">
					<?php foreach ( array_merge( array( 'necessary' ), Lets_Cookies_Settings::CATEGORIES ) as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $row['category'], $cat ); ?>><?php echo esc_html( $labels[ $cat ] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[provider]' ); ?>" value="<?php echo esc_attr( $row['provider'] ); ?>" placeholder="Empresa responsável (ex.: Hotjar Ltd.)" aria-label="Empresa responsável"></p>
				<p><label for="<?php echo esc_attr( $id ); ?>-cookies"><strong>Cookies</strong>, um por linha, com as partes separadas por uma barra vertical <code>|</code>:</label><br>
				<span class="description">nome do cookie | para que serve | por quanto tempo fica | para que serve, em inglês (opcional). A lista costuma estar na página de privacidade ou de cookies da própria ferramenta. Na dúvida, abra o site, aceite tudo e veja os cookies em F12 &gt; Aplicativo &gt; Cookies.</span><br>
				<textarea id="<?php echo esc_attr( $id ); ?>-cookies" class="large-text code" rows="3" name="<?php echo esc_attr( $name . '[cookies]' ); ?>" placeholder="_hjSessionUser_123 | Identifica o visitante entre as visitas. | 1 ano&#10;_hjSession_123 | Agrupa as páginas de uma mesma visita. | 30 minutos"><?php echo esc_textarea( implode( "\n", $cookies ) ); ?></textarea></p>
				<?php if ( $can_code ) : ?>
				<p><label for="<?php echo esc_attr( $id ); ?>-script">Script (opcional): endereço <code>https://…</code> ou o código fornecido pela ferramenta</label><br>
				<textarea id="<?php echo esc_attr( $id ); ?>-script" class="large-text code" rows="3" name="<?php echo esc_attr( $name . '[script]' ); ?>"><?php echo esc_textarea( $script ); ?></textarea>
				<span class="description">Só roda depois do consentimento da categoria. Em Necessários, o script é ignorado: o serviço só aparece na lista.</span></p>
				<?php elseif ( '' !== $script ) : ?>
				<p class="description">Este serviço tem um script, que só um administrador pode ver ou alterar.</p>
				<?php endif; ?>
				<?php if ( '' !== $row['name'] ) : ?>
				<p><label><input type="checkbox" name="<?php echo esc_attr( $name . '[remove]' ); ?>" value="1"> Remover este serviço ao salvar</label></p>
				<?php endif; ?>
			</td>
		</tr>
			<?php
		endforeach;
	}

	private static function render_log() {
		$rows  = Lets_Cookies_Consent_Log::recent( 50 );
		$total = Lets_Cookies_Consent_Log::count();
		$s     = Lets_Cookies_Settings::get();
		$yes   = function ( $v ) {
			return $v ? 'Sim' : 'Não';
		};
		$acts  = array(
			'accept_all' => 'Aceitou todos',
			'reject_all' => 'Rejeitou',
			'custom'      => 'Personalizou',
			'update'      => 'Alterou',
			'revoke'      => 'Revogou',
			'embed_allow' => 'Liberou um conteúdo',
		);
		$srcs  = array(
			'banner' => 'Aviso',
			'panel'  => 'Painel',
			'embed'  => 'Conteúdo',
		);
		?>
		<p><?php echo esc_html( sprintf( '%d registros guardados. Cada registro fica guardado por %d dias (validade da escolha de %d dias + %d dias de guarda) e depois é apagado automaticamente. O registro não guarda IP nem página.', $total, Lets_Cookies_Consent_Log::keep_days(), $s['consent_days'], $s['retention_days'] ) ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px">
			<input type="hidden" name="action" value="lets_cookies_export">
			<?php wp_nonce_field( 'lets_cookies_export' ); ?>
			<?php submit_button( 'Exportar registros (CSV)', 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
			<input type="hidden" name="action" value="lets_cookies_export_notices">
			<?php wp_nonce_field( 'lets_cookies_export_notices' ); ?>
			<?php submit_button( sprintf( 'Exportar avisos apresentados (%d)', count( Lets_Cookies_Notices::all() ) ), 'secondary', 'submit', false ); ?>
		</form>
		<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'lc_verify', '1', self::page_url( 'registro' ) ), 'lets_cookies_verify' ) ); ?>">Conferir integridade</a>
		<?php
		if ( isset( $_GET['lc_verify'] ) && check_admin_referer( 'lets_cookies_verify' ) ) :
			$v = Lets_Cookies_Consent_Log::verify_chain();
			?>
			<p class="lc-alert <?php echo $v['broken'] ? 'lc-alert-error' : 'lc-alert-ok'; ?>">
				<?php
				echo esc_html(
					$v['broken']
						? sprintf( '%d registro(s) não batem com a sequência: foram alterados, ou o anterior a eles foi apagado. IDs: %s.', count( $v['broken'] ), implode( ', ', array_slice( $v['broken'], 0, 20 ) ) )
						: sprintf( '%d registro(s) conferidos, sem sinal de alteração.', $v['ok'] )
				);
				echo esc_html( sprintf( ' Não conferíveis: %d (o mais antigo, os anteriores à versão 0.9.2 e os gravados com outra chave).', $v['skipped'] ) );
				?>
			</p>
		<?php endif; ?>
		<p class="description">"Avisos apresentados" guarda o texto, as categorias, as ferramentas, os cookies, os links e o idioma de cada versão do aviso. A coluna "Aviso" de cada registro aponta para uma delas.</p>
		<?php
		$search = isset( $_GET['lc_id'] ) ? strtolower( sanitize_text_field( wp_unslash( $_GET['lc_id'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $search ) {
			$rows = Lets_Cookies_Consent_Log::by_consent_id( $search );
		}
		?>
		<form method="get" style="margin:16px 0">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>">
			<input type="hidden" name="tab" value="registro">
			<label for="lc-id"><strong>Buscar pelo código do visitante</strong></label><br>
			<input id="lc-id" type="search" class="regular-text code" name="lc_id" value="<?php echo esc_attr( $search ); ?>" placeholder="3f2a9c1e-5b7d-4e8a-9c21-7d4e5f6a8b90">
			<?php submit_button( 'Buscar', 'secondary', '', false ); ?>
			<p class="description">O visitante vê esse código em "Preferências de cookies". Use quando ele pedir a comprovação das escolhas ou exercer direitos (LGPD, arts. 18 e 19: resposta completa em até 15 dias).</p>
		</form>
		<h2><?php echo '' !== $search ? esc_html( sprintf( 'Registros do código %s (%d)', $search, count( (array) $rows ) ) ) : 'Últimos 50 registros'; ?></h2>
		<table class="widefat striped">
			<thead><tr><th>Data e hora (fuso do site)</th><th>ID do visitante</th><th>Ação</th><th>Origem</th><th>Funcionais</th><th>Analíticos</th><th>Conteúdo incorporado</th><th>Marketing</th><th>Versão</th><th>Aviso</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="10">Nenhum registro ainda.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( get_date_from_gmt( $r['created_at'], 'd/m/Y H:i:s' ) ); ?></td>
					<td><code><?php echo esc_html( $r['consent_id'] ); ?></code></td>
					<td><?php echo esc_html( isset( $acts[ $r['action'] ] ) ? $acts[ $r['action'] ] : $r['action'] ); ?><?php echo $r['provider'] ? ' (' . esc_html( $r['provider'] ) . ')' : ''; ?></td>
					<td><?php echo esc_html( isset( $srcs[ $r['source'] ] ) ? $srcs[ $r['source'] ] : $r['source'] ); ?></td>
					<td><?php echo esc_html( $yes( $r['functional'] ) ); ?></td>
					<td><?php echo esc_html( $yes( $r['analytics'] ) ); ?></td>
					<td><?php echo esc_html( $yes( $r['embedded'] ) ); ?></td>
					<td><?php echo esc_html( $yes( $r['marketing'] ) ); ?></td>
					<td><?php echo esc_html( $r['policy_version'] ); ?></td>
					<td><code><?php echo esc_html( $r['notice_id'] ); ?></code></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
