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
		$order   = array_merge( array( 'necessary' ), Lets_Cookies_Settings::enabled_categories() );
		$tag     = in_array( strtolower( $atts['titulo'] ), array( 'h2', 'h3', 'h4', 'h5', 'strong' ), true ) ? strtolower( $atts['titulo'] ) : 'h3';
		$desc    = ! in_array( strtolower( (string) $atts['descricao'] ), array( 'nao', 'não', 'no', '0', 'false' ), true );
		$html    = '<div class="lets-ck-policy-table">';

		foreach ( $order as $cat ) {
			if ( empty( $grouped[ $cat ] ) ) {
				continue;
			}
			$html .= '<' . $tag . '>' . esc_html( $labels[ $cat ] ) . '</' . $tag . '>';
			if ( $desc && ! empty( $texts[ 'cat_' . $cat ] ) ) {
				$html .= '<p>' . esc_html( $texts[ 'cat_' . $cat ] ) . '</p>';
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
		add_meta_box( 'lets-cookies-menu', 'Lets Cookies', array( __CLASS__, 'render_menu_box' ), 'nav-menus', 'side', 'low' );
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
		description: 'Link que reabre o painel do Lets Cookies.',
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

