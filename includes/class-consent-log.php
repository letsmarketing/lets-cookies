<?php
/**
 * Registro de consentimento no banco do próprio WordPress.
 *
 * Guarda o mínimo necessário para comprovar o consentimento (LGPD, art. 8º):
 * código aleatório do visitante, data e hora, versão da política, o aviso que
 * ele viu (foto guardada em Lets_Cookies_Notices), a ação, a origem e a
 * escolha por categoria. Desde a 0.9.0, nem IP nem página entram no registro.
 *
 * @package LetsCookies
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Lets_Cookies_Consent_Log {

	const CRON_HOOK  = 'lets_cookies_cleanup';
	const RATE_VISITOR = 10;   // Registros por visitante (ID + rede)...
	const RATE_NETWORK = 300;  // ...e por rede (/24), que pode ser uma empresa inteira ou um proxy...
	const RATE_WINDOW  = 600;  // ...a cada 10 minutos.
	const ACTIONS    = array( 'accept_all', 'reject_all', 'custom', 'update', 'revoke', 'embed_allow' );
	const SOURCES    = array( 'banner', 'panel', 'embed' );

	/** Nome da tabela. */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'lets_cookies_log';
	}

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'cleanup' ) );
		add_action( 'admin_post_lets_cookies_export', array( __CLASS__, 'export_csv' ) );
		add_action( 'admin_post_lets_cookies_export_notices', array( 'Lets_Cookies_Notices', 'export_csv' ) );
	}

	/** Cria a tabela e agenda a limpeza. */
	public static function activate() {
		self::create_table();
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/** Recria a tabela quando a estrutura muda numa atualização. */
	public static function maybe_upgrade() {
		$from = (string) get_option( 'lets_cookies_db_version' );
		if ( $from !== LETS_COOKIES_DB_VERSION ) {
			self::create_table();
			if ( '' !== $from && version_compare( $from, '2', '<' ) ) {
				self::drop_legacy_columns();
				Lets_Cookies_Settings::migrate_texts();
			}
		}
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	private static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();
		$sql     = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			consent_id char(36) NOT NULL,
			created_at datetime NOT NULL,
			policy_version int(10) unsigned NOT NULL DEFAULT 1,
			notice_id char(12) NOT NULL DEFAULT '',
			action varchar(20) NOT NULL,
			source varchar(12) NOT NULL DEFAULT '',
			provider varchar(40) NOT NULL DEFAULT '',
			functional tinyint(1) NOT NULL DEFAULT 0,
			analytics tinyint(1) NOT NULL DEFAULT 0,
			embedded tinyint(1) NOT NULL DEFAULT 0,
			marketing tinyint(1) NOT NULL DEFAULT 0,
			row_hash char(64) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY consent_id (consent_id),
			KEY created_at (created_at)
		) {$charset};";
		dbDelta( $sql );
		update_option( 'lets_cookies_db_version', LETS_COOKIES_DB_VERSION, false );
	}

	/**
	 * 0.9.0: IP e página saem do registro, inclusive dos registros antigos
	 * (princípio da necessidade, LGPD art. 6º, III).
	 */
	private static function drop_legacy_columns() {
		global $wpdb;
		$table = self::table();
		foreach ( array( 'ip_hash', 'page' ) as $column ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM %i LIKE %s', $table, $column ) );
			if ( $exists ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.DirectDatabaseQuery.SchemaChange
				$wpdb->query( $wpdb->prepare( 'ALTER TABLE %i DROP COLUMN %i', $table, $column ) );
			}
		}
	}

	public static function register_routes() {
		register_rest_route(
			'lets-cookies/v1',
			'/consent',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'handle_request' ),
				// Rota pública de propósito: o visitante não tem login e as páginas
				// ficam em cache (um nonce expiraria). A proteção está na validação
				// estrita e no limite por visitante abaixo.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Recebe a escolha do visitante.
	 *
	 * @param WP_REST_Request $request Requisição.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function handle_request( $request ) {
		$data = self::validate( (array) $request->get_json_params() );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		// O IP cifrado só serve à trava contra abuso: fica 10 minutos na memória
		// temporária e nunca vai para o registro.
		$ip_hash = self::ip_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' );
		if ( ! self::within_rate_limit( $ip_hash, $data['consent_id'] ) ) {
			return new WP_Error( 'lets_cookies_rate_limited', 'Muitas requisições.', array( 'status' => 429 ) );
		}

		self::insert( $data );
		return new WP_REST_Response( array( 'ok' => true ), 201 );
	}

	/**
	 * Validação estrita do corpo da requisição. Público para os testes.
	 *
	 * @param array $body Corpo JSON.
	 * @return array|WP_Error
	 */
	public static function validate( $body ) {
		$consent_id = isset( $body['consent_id'] ) ? (string) $body['consent_id'] : '';
		if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $consent_id ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'ID inválido.', array( 'status' => 400 ) );
		}

		$action = isset( $body['action'] ) ? (string) $body['action'] : '';
		if ( ! in_array( $action, self::ACTIONS, true ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'Ação inválida.', array( 'status' => 400 ) );
		}

		$settings = Lets_Cookies_Settings::get();
		$version  = isset( $body['version'] ) ? (int) $body['version'] : 0;
		if ( $version < 1 || $version > (int) $settings['policy_version'] ) {
			return new WP_Error( 'lets_cookies_invalid', 'Versão inválida.', array( 'status' => 400 ) );
		}

		$choices = isset( $body['choices'] ) && is_array( $body['choices'] ) ? $body['choices'] : array();
		if ( count( $choices ) > count( Lets_Cookies_Settings::CATEGORIES ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'Categorias inválidas.', array( 'status' => 400 ) );
		}
		$enabled = Lets_Cookies_Settings::enabled_categories();
		$clean   = array();
		foreach ( Lets_Cookies_Settings::CATEGORIES as $cat ) {
			$value = isset( $choices[ $cat ] ) ? $choices[ $cat ] : false;
			if ( ! is_bool( $value ) ) {
				return new WP_Error( 'lets_cookies_invalid', 'Escolha inválida.', array( 'status' => 400 ) );
			}
			// Categoria desligada no site nunca é registrada como aceita.
			$clean[ $cat ] = $value && in_array( $cat, $enabled, true );
		}

		// Coerência entre a ação e as escolhas.
		if ( in_array( $action, array( 'reject_all', 'revoke' ), true ) && in_array( true, $clean, true ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'Escolhas incoerentes.', array( 'status' => 400 ) );
		}

		// O aviso que o visitante viu precisa existir entre as fotos guardadas.
		$notice = isset( $body['notice'] ) ? (string) $body['notice'] : '';
		if ( ! preg_match( '/^[0-9a-f]{12}$/', $notice ) || ! Lets_Cookies_Notices::exists( $notice ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'Aviso desconhecido.', array( 'status' => 400 ) );
		}

		$source = isset( $body['source'] ) ? (string) $body['source'] : '';
		if ( ! in_array( $source, self::SOURCES, true ) ) {
			return new WP_Error( 'lets_cookies_invalid', 'Origem inválida.', array( 'status' => 400 ) );
		}

		// Provedor só na autorização de um conteúdo específico.
		$provider = isset( $body['provider'] ) ? (string) $body['provider'] : '';
		if ( 'embed_allow' === $action ) {
			if ( 'embed' !== $source || ! preg_match( '/^[a-z0-9_-]{1,40}$/', $provider ) ) {
				return new WP_Error( 'lets_cookies_invalid', 'Provedor inválido.', array( 'status' => 400 ) );
			}
		} elseif ( 'embed' === $source || '' !== $provider ) {
			return new WP_Error( 'lets_cookies_invalid', 'Origem inválida.', array( 'status' => 400 ) );
		}

		return array(
			'consent_id' => $consent_id,
			'action'     => $action,
			'version'    => $version,
			'choices'    => $clean,
			'notice'     => $notice,
			'source'     => $source,
			'provider'   => $provider,
		);
	}

	/**
	 * Trunca o IP (IPv4 /24, IPv6 /48) e aplica HMAC com o salt do site.
	 *
	 * @param string $ip IP do visitante.
	 * @return string
	 */
	public static function ip_hash( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$parts    = explode( '.', $ip );
			$parts[3] = '0';
			$ip       = implode( '.', $parts );
		} elseif ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 ) ) {
			$packed = inet_pton( $ip );
			$ip     = inet_ntop( substr( $packed, 0, 6 ) . str_repeat( "\0", 10 ) );
		} else {
			$ip = '';
		}
		return hash_hmac( 'sha256', $ip, wp_salt( 'auth' ) );
	}

	/**
	 * Dois limites: um por visitante, para barrar repetição, e um mais alto
	 * por rede, para barrar quem gera IDs aleatórios. Assim muitos visitantes
	 * reais atrás do mesmo IP (empresa, proxy) não perdem o registro.
	 */
	public static function within_rate_limit( $ip_hash, $consent_id ) {
		$visitor_key = 'lets_ck_rv_' . substr( hash( 'sha256', $ip_hash . $consent_id ), 0, 32 );
		$network_key = 'lets_ck_rn_' . substr( $ip_hash, 0, 32 );
		$visitor     = (int) get_transient( $visitor_key );
		$network     = (int) get_transient( $network_key );
		if ( $visitor >= self::RATE_VISITOR || $network >= self::RATE_NETWORK ) {
			return false;
		}
		set_transient( $visitor_key, $visitor + 1, self::RATE_WINDOW );
		set_transient( $network_key, $network + 1, self::RATE_WINDOW );
		return true;
	}

	/**
	 * Grava o registro, encadeado ao anterior por hash (ajuda a mostrar que
	 * registros não foram alterados depois).
	 */
	private static function insert( $data ) {
		global $wpdb;
		$table      = self::table();
		$created_at = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$prev = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT row_hash FROM %i ORDER BY id DESC LIMIT 1', $table ) );

		$row = array(
			'consent_id'     => $data['consent_id'],
			'created_at'     => $created_at,
			'policy_version' => $data['version'],
			'notice_id'      => $data['notice'],
			'action'         => $data['action'],
			'source'         => $data['source'],
			'provider'       => $data['provider'],
			'functional'     => (int) $data['choices']['functional'],
			'analytics'      => (int) $data['choices']['analytics'],
			'embedded'       => (int) $data['choices']['embedded'],
			'marketing'      => (int) $data['choices']['marketing'],
		);

		$row['row_hash'] = hash( 'sha256', $prev . '|' . implode( '|', $row ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( $table, $row, array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s' ) );
	}

	/**
	 * Dias que um registro fica guardado: a validade da escolha mais o prazo
	 * de guarda das evidências. Assim nenhum registro de escolha ainda válida
	 * é apagado.
	 *
	 * @return int
	 */
	public static function keep_days() {
		$settings = Lets_Cookies_Settings::get();
		return (int) $settings['consent_days'] + (int) $settings['retention_days'];
	}

	/** Apaga registros mais antigos que a validade mais o prazo de guarda. */
	public static function cleanup() {
		global $wpdb;
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - ( DAY_IN_SECONDS * self::keep_days() ) );
		$table    = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE created_at < %s', $table, $cutoff ) );
	}

	/**
	 * Registros mais recentes, para o painel.
	 *
	 * @param int $limit Quantidade.
	 * @return array
	 */
	public static function recent( $limit = 50 ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d', $table, $limit ), ARRAY_A );
	}

	/**
	 * Todos os registros de um visitante, do mais antigo ao mais novo.
	 *
	 * @param string $consent_id Código do visitante (UUID v4).
	 * @return array
	 */
	public static function by_consent_id( $consent_id ) {
		if ( ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', (string) $consent_id ) ) {
			return array();
		}
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE consent_id = %s ORDER BY id ASC LIMIT 500', $table, $consent_id ), ARRAY_A );
	}

	/** Total de registros. */
	public static function count() {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Segunda barreira contra CSV injection: célula que começa com = + - @
	 * ou tabulação ganha um apóstrofo, para o Excel tratar como texto.
	 *
	 * @param mixed $value Valor da célula.
	 * @return string
	 */
	public static function csv_safe( $value ) {
		$value = (string) $value;
		return ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) ? "'" . $value : $value;
	}

	/** Colunas da exportação: chave no banco => cabeçalho. */
	const EXPORT_COLUMNS = array(
		'id'             => 'id',
		'consent_id'     => 'codigo_visitante',
		'created_at'     => 'data_utc',
		'policy_version' => 'versao_politica',
		'notice_id'      => 'aviso_apresentado',
		'action'         => 'acao',
		'source'         => 'origem',
		'provider'       => 'provedor',
		'functional'     => 'funcionais',
		'analytics'      => 'analiticos',
		'embedded'       => 'conteudo_incorporado',
		'marketing'      => 'marketing',
		'row_hash'       => 'row_hash',
	);

	/** Exporta todos os registros em CSV (só administradores). */
	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.', 403 );
		}
		check_admin_referer( 'lets_cookies_export' );

		global $wpdb;
		$table = self::table();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="registro-consentimento-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM para o Excel abrir acentos corretamente.
		$cols = self::EXPORT_COLUMNS;
		fputcsv( $out, array_values( $cols ), ';' );

		$offset = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id ASC LIMIT 1000 OFFSET %d', $table, $offset ), ARRAY_A );
			foreach ( $rows as $row ) {
				$line = array();
				foreach ( array_keys( $cols ) as $key ) {
					$line[] = self::csv_safe( isset( $row[ $key ] ) ? $row[ $key ] : '' );
				}
				fputcsv( $out, $line, ';' );
			}
			$offset += 1000;
		} while ( count( $rows ) === 1000 );

		fclose( $out );
		exit;
	}
}

/**
 * "Fotos" do aviso: o que foi mostrado ao visitante (textos, categorias,
 * ferramentas, cookies, links e idioma). Cada registro aponta para a foto
 * que o visitante viu, para comprovar as condições apresentadas no momento
 * da escolha (LGPD, art. 8º, § 2º). Fica neste arquivo por causa do editor
 * de plugins, que não cria arquivos novos.
 */
class Lets_Cookies_Notices {

	const OPTION = 'lets_cookies_notices';

	/**
	 * Parte da configuração do banner que o visitante vê.
	 *
	 * @param array $config Configuração entregue ao JavaScript.
	 * @return array
	 */
	public static function snapshot( $config ) {
		$categories = array();
		foreach ( (array) $config['categories'] as $cat ) {
			$cookies = array();
			foreach ( (array) $cat['cookies'] as $c ) {
				$cookies[] = array(
					'name'     => isset( $c['name'] ) ? $c['name'] : '',
					'provider' => isset( $c['provider'] ) ? $c['provider'] : '',
					'purpose'  => isset( $c['purpose'] ) ? $c['purpose'] : '',
					'duration' => isset( $c['duration'] ) ? $c['duration'] : '',
				);
			}
			$categories[] = array(
				'key'         => $cat['key'],
				'label'       => $cat['label'],
				'description' => $cat['description'],
				'required'    => ! empty( $cat['required'] ),
				'cookies'     => $cookies,
			);
		}
		return array(
			'lang'           => (string) $config['lang'],
			'policy_version' => (int) $config['version'],
			'consent_days'   => isset( $config['consentDays'] ) ? (int) $config['consentDays'] : 0,
			'texts'          => (array) $config['texts'],
			'embed_notice'   => isset( $config['ui']['embed_notice'] ) ? $config['ui']['embed_notice'] : '',
			'policy_url'     => (string) $config['policyUrl'],
			'rights_url'     => (string) $config['rightsUrl'],
			'categories'     => $categories,
		);
	}

	/**
	 * Código da foto (12 caracteres) e grava a foto se ainda não existir.
	 *
	 * @param array $config Configuração entregue ao JavaScript.
	 * @return string
	 */
	public static function id_for( $config ) {
		$snap = self::snapshot( $config );
		$id   = substr( hash( 'sha256', wp_json_encode( $snap ) ), 0, 12 );
		$all  = self::all();
		$now  = time();
		if ( ! isset( $all[ $id ] ) ) {
			$all[ $id ] = array(
				'created'   => $now,
				'last_seen' => $now,
				'notice'    => $snap,
			);
			self::save( self::prune( $all, $now ) );
		} elseif ( $all[ $id ]['last_seen'] < $now - DAY_IN_SECONDS ) {
			$all[ $id ]['last_seen'] = $now;
			self::save( $all );
		}
		return $id;
	}

	/**
	 * Tira fotos que nenhum registro guardado pode mais apontar.
	 *
	 * @param array $all Fotos.
	 * @param int   $now Agora.
	 * @return array
	 */
	public static function prune( $all, $now ) {
		$limit = $now - DAY_IN_SECONDS * ( Lets_Cookies_Consent_Log::keep_days() + 1 );
		foreach ( $all as $id => $item ) {
			if ( (int) $item['last_seen'] < $limit ) {
				unset( $all[ $id ] );
			}
		}
		return $all;
	}

	/** @return array Todas as fotos, por código. */
	public static function all() {
		$all = get_option( self::OPTION, array() );
		return is_array( $all ) ? $all : array();
	}

	/**
	 * @param string $id Código.
	 * @return bool
	 */
	public static function exists( $id ) {
		$all = self::all();
		return isset( $all[ (string) $id ] );
	}

	private static function save( $all ) {
		update_option( self::OPTION, $all, false );
	}

	/** Exporta as fotos em CSV, uma linha por aviso (só administradores). */
	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Sem permissão.', 403 );
		}
		check_admin_referer( 'lets_cookies_export_notices' );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="avisos-apresentados-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'aviso_apresentado', 'primeira_exibicao_utc', 'ultima_exibicao_utc', 'idioma', 'versao_politica', 'validade_escolha_dias', 'categorias', 'aviso_completo_json' ), ';' );
		foreach ( self::all() as $id => $item ) {
			$n    = $item['notice'];
			$cats = array();
			foreach ( $n['categories'] as $c ) {
				$cats[] = $c['label'];
			}
			fputcsv(
				$out,
				array_map(
					array( 'Lets_Cookies_Consent_Log', 'csv_safe' ),
					array( $id, gmdate( 'Y-m-d H:i:s', $item['created'] ), gmdate( 'Y-m-d H:i:s', $item['last_seen'] ), $n['lang'], $n['policy_version'], $n['consent_days'], implode( ', ', $cats ), wp_json_encode( $n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) )
				),
				';'
			);
		}
		fclose( $out );
		exit;
	}
}
