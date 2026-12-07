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
		$s = Lets_Cookies_Settings::get();
		if ( '' === $s['policy_url'] ) {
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
						<th scope="row"><label for="lc-retention">Guarda do registro (dias)</label></th>
						<td><input id="lc-retention" type="number" min="30" max="3650" class="small-text" name="<?php echo esc_attr( self::field_name( 'retention_days' ) ); ?>" value="<?php echo esc_attr( $s['retention_days'] ); ?>">
						<p class="description">Registros mais antigos são apagados automaticamente. Use o prazo definido na política do cliente.</p></td>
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
						'cat_necessary'  => 'Descrição: Necessários',
						'cat_analytics'  => 'Descrição: Analíticos',
						'cat_embedded'   => 'Descrição: Conteúdo incorporado',
						'cat_marketing'  => 'Descrição: Marketing',
					);
					foreach ( $text_labels as $key => $label ) :
						$long = in_array( $key, array( 'message', 'prefs_intro', 'browser_info', 'cat_necessary', 'cat_analytics', 'cat_embedded', 'cat_marketing' ), true );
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
						$long = in_array( $key, array( 'message', 'prefs_intro', 'browser_info', 'cat_necessary', 'cat_analytics', 'cat_embedded', 'cat_marketing' ), true );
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
					$fields = array(
						'ga4'        => array( 'Google Analytics 4', 'G-XXXXXXXXXX', 'Analíticos' ),
						'gtm'        => array( 'Google Tag Manager', 'GTM-XXXXXXX', 'Analíticos. As tags de anúncio dentro do contêiner seguem o Consent Mode e só gravam cookies com Marketing autorizado' ),
						'clarity'    => array( 'Microsoft Clarity', 'abcdefghij', 'Analíticos' ),
						'rdstation'  => array( 'RD Station (código do loader)', 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx', 'Marketing' ),
						'google_ads' => array( 'Google Ads (tag de conversão)', 'AW-123456789', 'Marketing' ),
						'meta'      => array( 'Meta Pixel', '123456789012345', 'Marketing' ),
						'linkedin'  => array( 'LinkedIn Insight (partner ID)', '1234567', 'Marketing' ),
					);
					foreach ( $fields as $key => $f ) :
						?>
					<tr>
						<th scope="row"><label for="lc-i-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $f[0] ); ?></label></th>
						<td><input id="lc-i-<?php echo esc_attr( $key ); ?>" type="text" class="regular-text code" name="<?php echo esc_attr( self::field_name( 'integrations', $key ) ); ?>" value="<?php echo esc_attr( $s['integrations'][ $key ] ); ?>" placeholder="<?php echo esc_attr( $f[1] ); ?>">
						<p class="description">Categoria: <?php echo esc_html( $f[2] ); ?>. Só carrega depois do consentimento. A categoria precisa estar ativa na aba Geral.</p></td>
					</tr>
					<?php endforeach; ?>
					<tr><td colspan="2"><p><strong>Regra da Lets:</strong> nenhum código de rastreamento colado direto no tema. Se o site já carrega uma dessas ferramentas por outro plugin (Site Kit, plugin do RD Station), desligue lá antes de preencher aqui, para não carregar duas vezes. Ferramentas que não estão na lista entram na aba <a href="<?php echo esc_url( self::page_url( 'servicos' ) ); ?>">Serviços e cookies</a>.</p></td></tr>

				<?php elseif ( 'servicos' === $tab ) : ?>
					<?php self::render_services( $s, $labels ); ?>
				<?php endif; ?>
				</table>
				<?php submit_button( 'Salvar' ); ?>
			</form>
			<?php endif; ?>
		</div>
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
			foreach ( array( 'policy_url', 'rights_url', 'policy_version', 'retention_days', 'position', 'color_primary', 'color_text', 'color_background', 'color_button_text' ) as $key ) {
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
			<p class="description" style="font-weight:normal">Para ferramentas que não estão na aba Integrações, ou para listar cookies de algo que outro plugin carrega. Para apagar um serviço, deixe o nome em branco e salve. Depois de salvar, aparecem mais duas linhas em branco.</p></th>
		</tr>
		<?php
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
				<p><input id="<?php echo esc_attr( $id ); ?>-name" type="text" class="regular-text" name="<?php echo esc_attr( $name . '[name]' ); ?>" value="<?php echo esc_attr( $row['name'] ); ?>" placeholder="Nome do serviço (ex.: Hotjar)">
				<select name="<?php echo esc_attr( $name . '[category]' ); ?>" aria-label="Categoria">
					<?php foreach ( array_merge( array( 'necessary' ), Lets_Cookies_Settings::CATEGORIES ) as $cat ) : ?>
						<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $row['category'], $cat ); ?>><?php echo esc_html( $labels[ $cat ] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[provider]' ); ?>" value="<?php echo esc_attr( $row['provider'] ); ?>" placeholder="Empresa responsável (ex.: Hotjar Ltd.)" aria-label="Empresa responsável"></p>
				<p><label for="<?php echo esc_attr( $id ); ?>-cookies">Cookies, um por linha: <code>nome | finalidade | prazo | finalidade em inglês (opcional)</code></label><br>
				<textarea id="<?php echo esc_attr( $id ); ?>-cookies" class="large-text code" rows="3" name="<?php echo esc_attr( $name . '[cookies]' ); ?>" placeholder="_hjSessionUser_123 | Identifica o visitante entre as visitas. | 1 ano"><?php echo esc_textarea( implode( "\n", $cookies ) ); ?></textarea></p>
				<?php if ( $can_code ) : ?>
				<p><label for="<?php echo esc_attr( $id ); ?>-script">Script (opcional): endereço <code>https://…</code> ou o código fornecido pela ferramenta</label><br>
				<textarea id="<?php echo esc_attr( $id ); ?>-script" class="large-text code" rows="3" name="<?php echo esc_attr( $name . '[script]' ); ?>"><?php echo esc_textarea( $script ); ?></textarea>
				<span class="description">Só roda depois do consentimento da categoria. Em Necessários, o script é ignorado: o serviço só aparece na lista.</span></p>
				<?php elseif ( '' !== $script ) : ?>
				<p class="description">Este serviço tem um script, que só um administrador pode ver ou alterar.</p>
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
			'custom'     => 'Personalizou',
			'revoke'     => 'Revogou',
		);
		?>
		<p><?php echo esc_html( sprintf( '%d registros guardados. Registros com mais de %d dias são apagados automaticamente.', $total, $s['retention_days'] ) ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="lets_cookies_export">
			<?php wp_nonce_field( 'lets_cookies_export' ); ?>
			<?php submit_button( 'Exportar CSV', 'secondary', 'submit', false ); ?>
		</form>
		<h2>Últimos 50 registros</h2>
		<table class="widefat striped">
			<thead><tr><th>Data (UTC)</th><th>ID do visitante</th><th>Ação</th><th>Analíticos</th><th>Conteúdo incorporado</th><th>Marketing</th><th>Versão</th><th>Página</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8">Nenhum registro ainda.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $r ) : ?>
				<tr>
					<td><?php echo esc_html( $r['created_at'] ); ?></td>
					<td><code><?php echo esc_html( $r['consent_id'] ); ?></code></td>
					<td><?php echo esc_html( isset( $acts[ $r['action'] ] ) ? $acts[ $r['action'] ] : $r['action'] ); ?></td>
					<td><?php echo esc_html( $yes( $r['analytics'] ) ); ?></td>
					<td><?php echo esc_html( $yes( $r['embedded'] ) ); ?></td>
					<td><?php echo esc_html( $yes( $r['marketing'] ) ); ?></td>
					<td><?php echo esc_html( $r['policy_version'] ); ?></td>
					<td><?php echo esc_html( $r['page'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}
}
