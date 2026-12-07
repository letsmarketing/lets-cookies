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
