<?php
// Simula o mínimo do WordPress para testar as classes isoladas.
define('ABSPATH', '/tmp/'); define('DAY_IN_SECONDS', 86400); define('HOUR_IN_SECONDS', 3600);
$GLOBALS['opts'] = array(); $GLOBALS['transients'] = array();
function get_option($k,$d=false){return $GLOBALS['opts'][$k] ?? $d;}
function update_option($k,$v){$GLOBALS['opts'][$k]=$v;return true;}
function apply_filters($h,$v){return $v;}
function site_url($p=''){return 'https://site.test/'.$p;} function wp_next_scheduled($h){return true;} function wp_schedule_single_event(){} function wp_schedule_event(){} if(!defined('MINUTE_IN_SECONDS')) define('MINUTE_IN_SECONDS',60);
$GLOBALS['lc_hooks']=array(); function add_filter($h=''){ $GLOBALS['lc_hooks'][]=$h; } function add_action(){} function add_shortcode(){}
function is_admin(){return false;} function is_feed(){return false;}
function wp_parse_url($u,$c=-1){return parse_url($u,$c);}
function esc_attr($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_html($s){return htmlspecialchars((string)$s,ENT_QUOTES);}
function esc_html__($s){return esc_html($s);} function esc_url($s){return htmlspecialchars((string)$s,ENT_QUOTES);} function esc_url_raw($s){return $s;}
function sanitize_key($s){return preg_replace('/[^a-z0-9_\-]/','',strtolower($s));}
function sanitize_text_field($s){return trim(strip_tags((string)$s));} function sanitize_textarea_field($s){return trim(strip_tags((string)$s));}
function sanitize_hex_color($c){return preg_match('/^#[0-9a-f]{6}$/i',$c)?$c:null;}
function absint($v){return abs((int)$v);} function wp_salt($s){return 'salt-test';}
function get_transient($k){return $GLOBALS['transients'][$k] ?? false;} function set_transient($k,$v){$GLOBALS['transients'][$k]=$v;}
function is_wp_error($e){return $e instanceof WP_Error;}
class WP_Error{public $code;public function __construct($c,$m='',$d=array()){$this->code=$c;}}
function wp_parse_args($a,$d){return array_merge($d,$a);}
function get_bloginfo($k=''){return 'Escritório Teste';} function home_url($p=''){return 'https://site.test'.$p;} function sanitize_email($e){return trim((string)$e);} function is_email($e){return (bool)filter_var($e,FILTER_VALIDATE_EMAIL);} function current_time($f){return '2026-12-08';}
if(!function_exists('shortcode_atts')){function shortcode_atts($d,$a){$a=(array)$a;$o=array();foreach($d as $k=>$v){$o[$k]=array_key_exists($k,$a)?$a[$k]:$v;}return $o;}}
if(!function_exists('wp_json_encode')){function wp_json_encode($v){return json_encode($v);}} if(!function_exists('rest_url')){function rest_url($p=''){return 'https://site.test/wp-json/'.$p;}}
require dirname(__DIR__) . '/includes/class-settings.php';
require dirname(__DIR__) . '/includes/class-catalog.php';
require dirname(__DIR__) . '/includes/class-consent-log.php';
require dirname(__DIR__) . '/includes/class-blocker.php';
require dirname(__DIR__) . '/includes/class-frontend.php';
require dirname(__DIR__) . '/includes/functions.php';
require dirname(__DIR__) . '/includes/class-shortcodes.php';

function qtranxf_getLanguage(){ return $GLOBALS['lc_lang'] ?? 'pt'; }
function qtranxf_convertURL($u,$l){ return str_replace('https://site.test/','https://site.test/'.$l.'/',$u); }
$fail=0; function ok($c,$m){global $fail; echo ($c?'  ok   ':'  FALHA ').$m."\n"; if(!$c)$fail++;}

echo "Bloqueio de iframes\n";
$html = '<p>x</p><iframe width="560" height="315" src="https://www.youtube.com/embed/abc123XYZ?feature=oembed" title="Video" allowfullscreen></iframe>'
      . '<iframe src="https://open.spotify.com/embed/episode/1p" width="100%" height="352"></iframe>'
      . '<iframe src="https://www.google.com/maps/embed?pb=1" width="600" height="450"></iframe>'
      . '<iframe src="https://www.google.com/recaptcha/api2/anchor"></iframe>'
      . '<iframe src="https://example.com/x"></iframe>';
$out = Lets_Cookies_Blocker::filter_content($html);
ok(substr_count($out,'class="lets-ck-embed"')===3, '3 iframes conhecidos viram aviso (YouTube, Spotify, Maps)');
ok(strpos($out,'youtube-nocookie.com/embed/abc123XYZ')!==false, 'YouTube trocado por youtube-nocookie');
ok(!preg_match('#<iframe[^>]+\ssrc="https://www\.youtube#',$out), 'nenhum iframe do YouTube com src ativo');
ok(strpos($out,'src="https://example.com/x"')!==false, 'iframe desconhecido intacto');
ok(strpos($out,'recaptcha')!==false && substr_count($out,'lets-ck-embed"')===3, 'google.com que não é mapa não é bloqueado como Maps');
ok(strpos($out,'height:352px')!==false, 'Spotify com largura % usa altura fixa');
ok(strpos($out,'padding-top:56.25%')!==false, 'YouTube mantém proporção 16:9');
ok(strpos($out,'https://www.youtube.com/watch?v=abc123XYZ')!==false, 'link "Abrir no YouTube" correto');
ok(Lets_Cookies_Blocker::filter_content($out)===$out, 'filtro é idempotente (não bloqueia duas vezes)');
$xss = Lets_Cookies_Blocker::filter_content('<iframe src="https://www.youtube.com/embed/a&quot; onload=&quot;alert(1)" title="x"></iframe>');
ok(strpos($xss,'onload="alert')===false, 'atributo injetado na URL não vira atributo');

echo "Scripts bloqueados\n";
$s = Lets_Cookies_Blocker::script('analytics','gtag(1)','https://www.googletagmanager.com/gtag/js?id=G-ABC','ga4');
ok(strpos($s,'type="text/plain"')!==false && strpos($s,'data-lets-category="analytics"')!==false, 'script sai como text/plain com categoria');
ok(lets_cookies_script('outra','x')==='', 'categoria inválida não gera script');

echo "Validação do registro\n";
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','embedded'),'policy_version'=>2);
$GLOBALS['opts']['lets_cookies_notices'] = array('a1b2c3d4e5f6'=>array('created'=>time(),'last_seen'=>time(),'notice'=>array()));
$good = array('consent_id'=>'3f2a9c1e-5b7d-4e8a-9c21-7d4e5f6a8b90','action'=>'custom','version'=>2,'notice'=>'a1b2c3d4e5f6','source'=>'panel','choices'=>array('functional'=>true,'analytics'=>true,'embedded'=>false,'marketing'=>true),'page'=>'/contato/?email=a@b.com');
$v = Lets_Cookies_Consent_Log::validate($good);
ok(is_array($v), 'corpo válido aceito');
ok(is_array($v) && $v['choices']['marketing']===false && $v['choices']['functional']===false, 'categoria desligada no site nunca registrada como aceita');
ok(is_array($v) && !isset($v['page']) && !isset($v['ip_hash']), 'registro não guarda página nem IP (0.9.0)');
ok(is_array($v) && $v['notice']==='a1b2c3d4e5f6' && $v['source']==='panel' && $v['provider']==='', 'registro aponta para o aviso apresentado e a origem');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('notice'=>'ffffffffffff')))), 'aviso que o site nunca mostrou recusado');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('source'=>'email')))), 'origem desconhecida recusada');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('provider'=>'youtube')))), 'provedor só vale para liberar um conteúdo');
$GLOBALS['opts']['lets_cookies_settings']['enabled_categories']=array('analytics','embedded');
$ea = Lets_Cookies_Consent_Log::validate(array_merge($good,array('action'=>'embed_allow','source'=>'embed','provider'=>'youtube','choices'=>array('functional'=>false,'analytics'=>false,'embedded'=>false,'marketing'=>false))));
ok(is_array($ea) && $ea['provider']==='youtube', 'liberar só o YouTube registrado com o provedor');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('action'=>'embed_allow','source'=>'panel','provider'=>'youtube')))), 'liberar conteúdo fora do aviso do conteúdo recusado');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('action'=>'embed_allow','source'=>'embed','provider'=>'You Tube!')))), 'provedor com caracteres estranhos recusado');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('consent_id'=>'abc')))), 'ID fora do formato UUID v4 recusado');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('action'=>'hack')))), 'ação desconhecida recusada');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('version'=>3)))), 'versão maior que a atual recusada');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('choices'=>array('analytics'=>'yes'))))), 'escolha não booleana recusada');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('action'=>'reject_all')))), 'rejeitar com categoria aceita recusado (incoerente)');
ok(is_wp_error(Lets_Cookies_Consent_Log::validate(array_merge($good,array('choices'=>array('a'=>false,'b'=>false,'c'=>false,'d'=>false,'e'=>false))))), 'categorias a mais recusadas');

ok(Lets_Cookies_Consent_Log::keep_days()===180+365, 'guarda = validade da escolha + prazo de guarda');
ok(Lets_Cookies_Consent_Log::csv_safe('=1+1')==="'=1+1" && Lets_Cookies_Consent_Log::csv_safe('-2')==="'-2" && Lets_Cookies_Consent_Log::csv_safe('/contato/')==='/contato/', 'exportação CSV neutraliza células que viram fórmula');

echo "Aviso apresentado e textos (0.9.0)\n";
$cfgN = array('lang'=>'pt','version'=>2,'consentDays'=>180,'texts'=>array('message'=>'m'),'ui'=>array('embed_notice'=>'e'),'policyUrl'=>'https://site.test/p','rightsUrl'=>'',
  'categories'=>array(array('key'=>'necessary','label'=>'Estritamente necessários','description'=>'d','required'=>true,'cookies'=>array(array('name'=>'lets_cookies_consent','provider'=>'Este site','purpose'=>'p','duration'=>'6 meses')))));
$GLOBALS['opts']['lets_cookies_notices']=array();
$n1 = Lets_Cookies_Notices::id_for($cfgN);
ok(preg_match('/^[0-9a-f]{12}$/',$n1) && Lets_Cookies_Notices::exists($n1), 'foto do aviso criada com código de 12 caracteres');
ok(Lets_Cookies_Notices::id_for($cfgN)===$n1 && count(Lets_Cookies_Notices::all())===1, 'mesmo aviso, mesmo código (sem duplicar)');
$cfgN2=$cfgN; $cfgN2['texts']['message']='outro texto';
ok(Lets_Cookies_Notices::id_for($cfgN2)!==$n1 && count(Lets_Cookies_Notices::all())===2, 'texto mudou: novo aviso guardado, o antigo continua');
$cfgN3=$cfgN; $cfgN3['lang']='en';
ok(Lets_Cookies_Notices::id_for($cfgN3)!==$n1, 'idioma faz parte do aviso');
$old = Lets_Cookies_Settings::OLD_DEFAULTS_PT; $k = array_key_first($old);
$GLOBALS['opts']['lets_cookies_settings'] = array('texts'=>array($k=>$old[$k],'title'=>'Título próprio'));
Lets_Cookies_Settings::migrate_texts();
$mt = Lets_Cookies_Settings::get();
ok($mt['texts'][$k]!==$old[$k] && $mt['texts']['title']==='Título próprio', 'texto padrão antigo trocado pelo novo; texto personalizado mantido');
$oldEn = Lets_Cookies_Settings::OLD_DEFAULTS_EN['message'][1];
$GLOBALS['opts']['lets_cookies_settings'] = array('texts_en'=>array('message'=>$oldEn,'reject_all'=>'Reject non-essential','title'=>'My title'));
Lets_Cookies_Settings::migrate_texts();
$mt = Lets_Cookies_Settings::get();
ok($mt['texts_en']['message']!==$oldEn && strpos($mt['texts_en']['message'],'running smoothly')!==false && $mt['texts_en']['reject_all']==='Reject non-essential cookies' && $mt['texts_en']['title']==='My title', 'textos em inglês da 0.9 trocados pelos revisados (0.9.8); título próprio mantido');
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','embedded'),'policy_version'=>2);
$GLOBALS['opts']['lets_cookies_notices'] = array('a1b2c3d4e5f6'=>array('created'=>time(),'last_seen'=>time(),'notice'=>array()));

echo "Hash do IP\n";
$h1 = Lets_Cookies_Consent_Log::ip_hash('200.150.10.25'); $h2 = Lets_Cookies_Consent_Log::ip_hash('200.150.10.99');
ok($h1===$h2 && strlen($h1)===64, 'IPv4 truncado em /24 antes do hash');
ok(strpos($h1,'200.150')===false, 'IP não aparece no hash');
ok(Lets_Cookies_Consent_Log::ip_hash('2804:14c:1:2:3:4:5:6')===Lets_Cookies_Consent_Log::ip_hash('2804:14c:1:ffff::1'), 'IPv6 truncado em /48');

echo "Limite anti-abuso\n";
$GLOBALS['transients']=array(); $ip=Lets_Cookies_Consent_Log::ip_hash('10.0.0.1'); $okc=0;
for($i=0;$i<12;$i++){ if(Lets_Cookies_Consent_Log::within_rate_limit($ip,'id-a')) $okc++; }
ok($okc===10, 'mesmo visitante limitado a 10 registros por janela');
$GLOBALS['transients']=array(); $okc=0;
for($i=0;$i<250;$i++){ if(Lets_Cookies_Consent_Log::within_rate_limit($ip,'id-'.$i)) $okc++; }
ok($okc===250, '250 visitantes diferentes na mesma rede são todos registrados');
for($i=250;$i<400;$i++){ Lets_Cookies_Consent_Log::within_rate_limit($ip,'id-'.$i); }
ok(!Lets_Cookies_Consent_Log::within_rate_limit($ip,'novo'), 'rede que gera IDs aleatórios em massa é barrada');

echo "Configurações\n";
$san = Lets_Cookies_Settings::sanitize(array('enabled_categories'=>array('analytics','root'),'integrations'=>array('ga4'=>'g-abc1234','clarity'=>'x"><script>','meta'=>'123456789'),'color_primary'=>'red','policy_version'=>'0'));
ok($san['enabled_categories']===array('analytics'), 'categoria inexistente descartada');
ok($san['integrations']['ga4']==='G-ABC1234', 'ID do GA normalizado');
ok($san['integrations']['clarity']==='', 'ID malicioso do Clarity descartado');
ok($san['color_primary']==='#55693c', 'cor inválida volta ao padrão');
$san2 = Lets_Cookies_Settings::sanitize(array('color_button_text'=>'#1f1f1f'));
ok($san2['color_button_text']==='#1f1f1f', 'cor do texto dos botões é salva');
ok($san['color_button_text']==='#ffffff', 'sem cor do texto dos botões, fica branco');
ok(abs(Lets_Cookies_Settings::contrast('#ffffff','#000000')-21)<0.01, 'contraste branco x preto = 21:1');
ok(Lets_Cookies_Settings::contrast('#ffcc05','#ffffff')<4.5 && Lets_Cookies_Settings::contrast('#ffcc05','#1f1f1f')>=4.5, 'amarelo do BVZ: branco reprova, texto escuro passa');
ok($san['policy_version']===1, 'versão mínima 1');

echo "Campos do tema (ACF)\n";
$GLOBALS['lc_hooks']=array(); Lets_Cookies_Blocker::init();
ok(in_array('acf/format_value/type=oembed',$GLOBALS['lc_hooks'],true), 'campo oEmbed do ACF passa pelo bloqueio');
ok(in_array('acf/format_value/type=wysiwyg',$GLOBALS['lc_hooks'],true), 'campo de texto rico do ACF passa pelo bloqueio');
$acf=Lets_Cookies_Blocker::filter_content('<iframe title="v" width="640" height="360" src="https://www.youtube.com/embed/MotBO_RzZmg?feature=oembed&controls=1" frameborder="0"></iframe>');
ok(strpos($acf,'lets-ck-embed')!==false && strpos($acf,' src="https://www.youtube')===false, 'vídeo do campo do tema fica bloqueado, sem src ativo');

$sc=Lets_Cookies_Blocker::filter_content('<iframe width="100%" height="166" src="https://w.soundcloud.com/player/?url=https%3A//api.soundcloud.com/tracks/123"></iframe>');
ok(strpos($sc,'lets-ck-embed')!==false && strpos($sc,'SoundCloud')!==false, 'SoundCloud também fica bloqueado');

echo "Sites bilíngues (inglês)\n";
ok(Lets_Cookies_Settings::language()==='pt', 'sem idioma definido, fica em português');
$GLOBALS['lc_lang']='en';
ok(Lets_Cookies_Settings::language()==='en', 'qTranslate em inglês: idioma en');
$t=Lets_Cookies_Settings::texts();
ok($t['title']==='Your privacy' && $t['accept_all']==='Accept all', 'textos do banner em inglês');
ok(Lets_Cookies_Settings::category_labels()['embedded']==='Embedded content', 'categorias em inglês');
$u=Lets_Cookies_Settings::ui_strings();
ok($u['close']==='Close' && $u['col_duration']==='Duration', 'textos fixos do painel em inglês');
foreach(array('6 meses'=>'6 months','1 ano'=>'1 year','2 anos'=>'2 years','1 dia'=>'1 day','24 horas'=>'24 hours','1 mês'=>'1 month','Sessão'=>'Session','3 meses'=>'3 months') as $pt=>$en){ ok(Lets_Cookies_Settings::translate_duration($pt)===$en, "prazo \"$pt\" vira \"$en\""); }
$c=Lets_Cookies_Settings::translate_cookie(array('name'=>'_ga_DYY4V2FX18','provider'=>'Google','purpose'=>'Mantém o estado da sessão.','duration'=>'2 anos'));
ok($c['purpose']==='Maintains session state.' && $c['duration']==='2 years', 'cookie _ga_<ID> traduzido');
$c2=Lets_Cookies_Settings::translate_cookie(array('name'=>'lets_cookies_consent','provider'=>'Este site','purpose'=>'x','duration'=>'6 meses'));
ok($c2['provider']==='This site', 'provedor "Este site" vira "This site"');
$c3=Lets_Cookies_Settings::translate_cookie(array('name'=>'cookie_novo','provider'=>'X','purpose'=>'Finalidade em português.','duration'=>'1 ano'));
ok($c3['purpose']==='Finalidade em português.', 'cookie sem tradução mantém a finalidade original');
ok(Lets_Cookies_Settings::localize_url('https://site.test/politica/')==='https://site.test/en/politica/', 'link da política vai para /en/');
ok(Lets_Cookies_Settings::localize_url('mailto:dpo@site.test')==='mailto:dpo@site.test', 'e-mail não muda');
$emb=Lets_Cookies_Blocker::filter_content('<iframe src="https://www.youtube.com/embed/abc123XYZ"></iframe>');
ok(strpos($emb,'Allow content from this provider')!==false && strpos($emb,'Autorizar conteúdos deste provedor')===false, 'aviso dos vídeos em inglês');
$san3=Lets_Cookies_Settings::sanitize(array('texts_en'=>array('title'=>'Privacy at BVZ','accept_all'=>'  ')));
ok($san3['texts_en']['title']==='Privacy at BVZ' && $san3['texts_en']['accept_all']==='Accept all', 'textos em inglês salvos; vazio volta ao padrão');
$GLOBALS['lc_lang']='pt';
ok(Lets_Cookies_Settings::texts()['title']==='Sua privacidade', 'de volta ao português');

echo "Serviços e cookies pelo painel (0.2.0)\n";
$GLOBALS['opts']['lets_cookies_settings'] = array();
$in = array(
  'enabled_categories'=>array('analytics','embedded','marketing'),
  'integrations'=>array('ga4'=>'g-dyy4v2fx18','gtm'=>'gtm-mqljsc9','google_ads'=>'aw-17418150135','rdstation'=>''),
  'embed_providers_sent'=>'1','embed_providers'=>array('youtube','x-falso'),
  'custom_services'=>array(
    array('name'=>'Hotjar','category'=>'analytics','provider'=>'Hotjar Ltd.','cookies'=>"_hjSessionUser_1 | Identifica o visitante entre visitas. | 1 ano | Identifies the visitor across visits.\n\n_hjSession_1 | Une as páginas da sessão. | 30 minutos",'script'=>'<!-- Hotjar --><script>(function(h){h.hj=1;})(window);</script>'),
    array('name'=>'Widget','category'=>'marketing','provider'=>'','cookies'=>'','script'=>'https://cdn.exemplo.com/w.js'),
    array('name'=>'  ','category'=>'analytics','cookies'=>'x | y | z'),
    array('name'=>'Mal','category'=>'analytics','script'=>'<script src="https://a.com/a.js"></script><script>alert("</script><img src=x>")</script>'),
  ),
);
$san = Lets_Cookies_Settings::sanitize($in);
ok($san['integrations']['gtm']==='GTM-MQLJSC9' && $san['integrations']['google_ads']==='AW-17418150135', 'IDs do Tag Manager e do Google Ads validados e em maiúsculas');
ok($san['embed_providers']===array('youtube'), 'só provedores conhecidos ficam marcados');
ok(count($san['custom_services'])===3, 'linha sem nome é descartada');
$hj=$san['custom_services'][0];
ok(count($hj['cookies'])===2 && $hj['cookies'][1][2]==='30 minutos' && $hj['cookies'][0][3]==='Identifies the visitor across visits.', 'cookies lidos linha a linha, com finalidade em inglês opcional');
ok($hj['src']==='' && strpos($hj['code'],'h.hj=1')!==false && strpos($hj['code'],'<script')===false, 'código colado com a tag <script> é limpo');
ok($san['custom_services'][1]['src']==='https://cdn.exemplo.com/w.js' && $san['custom_services'][1]['provider']==='Widget', 'endereço de script aceito; sem empresa, usa o nome');
$mal=$san['custom_services'][2];
ok($mal['src']==='https://a.com/a.js' && stripos($mal['code'],'</script')===false, 'código não consegue fechar a tag <script>');
$again = Lets_Cookies_Settings::sanitize($san);
ok($again['custom_services']===$san['custom_services'], 'sanitizar duas vezes não estraga os serviços (o WordPress faz isso ao criar a opção)');
$GLOBALS['opts']['lets_cookies_settings'] = $san;
$keep = Lets_Cookies_Settings::sanitize(array('enabled_categories'=>array('analytics')));
ok(count($keep['custom_services'])===3 && $keep['embed_providers']===array('youtube'), 'salvar outra aba não apaga serviços nem provedores');

$GLOBALS['opts']['lets_cookies_settings'] = $san;
$act = Lets_Cookies_Catalog::active_services();
ok(isset($act['gtm'],$act['google_ads'],$act['youtube']) && !isset($act['vimeo']) && !isset($act['spotify']), 'painel lista Tag Manager, Google Ads e só o YouTube entre os vídeos');
$gaNames = array_column($act['ga4']['cookies'], 0);
ok(in_array('_ga_DYY4V2FX18',$gaNames,true) && !in_array('_ga_<ID>',$gaNames,true), 'cookie _ga_<ID> mostra o ID real da propriedade');
ok(isset($act['custom_1']) && $act['custom_1']['name']==='Hotjar', 'serviço cadastrado aparece entre os ativos');
$by = Lets_Cookies_Catalog::cookies_by_category();
$names = array_column($by['analytics'],'name');
ok(in_array('_hjSession_1',$names,true), 'cookies do serviço cadastrado entram na categoria');
ok(in_array('_gcl_au',array_column($by['marketing'],'name'),true), 'cookie do Google Ads listado em Marketing');
ob_start(); Lets_Cookies_Frontend::integration_scripts(); $scripts = ob_get_clean();
ok(strpos($scripts,'data-lets-service="gtm"')!==false && strpos($scripts,"'GTM-MQLJSC9'")===false && strpos($scripts,'"GTM-MQLJSC9"')!==false, 'Tag Manager sai bloqueado em Analíticos');
ok(preg_match('#data-lets-category="marketing" data-lets-service="google_ads" data-lets-src="https://www.googletagmanager.com/gtag/js\?id=AW-17418150135"#',$scripts)===1, 'Google Ads sai bloqueado em Marketing');
ok(strpos($scripts,'data-lets-service="custom_1">(function(h){h.hj=1;})(window);</script>')!==false, 'script do serviço cadastrado sai bloqueado na categoria dele');
ok(substr_count($scripts,'data-lets-service="custom_3"')===2, 'endereço e código do mesmo serviço saem em duas tags');
ok(strpos($scripts,'type="text/javascript"')===false && substr_count($scripts,'<script ')===substr_count($scripts,'type="text/plain"'), 'nenhum script sai executável antes do consentimento');
$GLOBALS['lc_lang']='en';
$cfg = Lets_Cookies_Frontend::config();
$an = $cfg['categories'][1]['cookies'];
$hjEn = array_values(array_filter($an, function($c){return $c['name']==='_hjSessionUser_1';}))[0];
ok($hjEn['purpose']==='Identifies the visitor across visits.' && $hjEn['duration']==='1 year' && !isset($hjEn['purpose_en']), 'em inglês usa a finalidade cadastrada');
$GLOBALS['lc_lang']='pt';
$cfg = Lets_Cookies_Frontend::config();
$hjPt = array_values(array_filter($cfg['categories'][1]['cookies'], function($c){return $c['name']==='_hjSessionUser_1';}))[0];
ok($hjPt['purpose']==='Identifica o visitante entre visitas.' && !isset($hjPt['purpose_en']), 'em português, sem o campo em inglês');

echo "Bloqueio na página inteira (0.3.0)\n";
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','embedded'),'page_blocking'=>1);
unset($GLOBALS['opts']['lets_cookies_detected']);
$page = '<!doctype html><html><head>'
 . '<script id="lets-cookies-consent-mode">window.dataLayer=[];gtag("consent","default",{});</script>'
 . '<script type="text/javascript" async src="https://www.googletagmanager.com/gtag/js?id=GT-ABC123" id="google_gtagjs-js"></script>'
 . '<script id="google_gtagjs-js-after">window.dataLayer = window.dataLayer || [];function gtag(){dataLayer.push(arguments);}gtag("js", new Date());gtag("config", "GT-ABC123");</script>'
 . '<script src="https://www.youtube.com/iframe_api"></script>'
 . '<script type="application/ld+json">{"x":"https://connect.facebook.net/"}</script>'
 . '<script src="https://code.jquery.com/jquery.min.js"></script>'
 . "<script>(function(w,d,s,l,i){j.src='https://www.googletagmanager.com/gtm.js?id='+i;})(window,document,'script','dataLayer','GTM-MQLJSC9');</script>"
 . '<script id="lets-cookies-js-before">window.LetsCookiesConfig={"p":"Google (doubleclick.net)"};</script>'
 . '<script data-lets-ignore src="https://static.hotjar.com/c/hotjar-1.js"></script>'
 . '</head><body>'
 . '<script src="https://d335luupugsy2.cloudfront.net/js/loader-scripts/abc-loader.js" type="text/javascript"></script>'
 . "<script>!function(f,b,e,v){}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','123');</script>"
 . '<noscript><img height="1" width="1" src="https://www.facebook.com/tr?id=123&ev=PageView"/></noscript>'
 . '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-X"></iframe></noscript>'
 . '<noscript>Ative o JavaScript</noscript>'
 . '<script async src="https://static.addtoany.com/menu/page.js"></script>'
 . '<script type="module" src="https://snap.licdn.com/x.js"></script>'
 . '<footer><iframe src="https://www.google.com/maps/embed?pb=1" width="600" height="450"></iframe></footer>'
 . '</body></html>';
$res = Lets_Cookies_Page_Blocker::filter($page);
$cnt = function($needle) use ($res){ return substr_count($res,$needle); };
ok(strpos($res,'<script id="lets-cookies-consent-mode">')!==false, 'script do Consent Mode do plugin fica intacto');
ok(preg_match('#<script type="text/plain" data-lets-category="analytics" data-lets-service="ga4"[^>]*data-lets-src="https://www.googletagmanager.com/gtag/js\?id=GT-ABC123"#',$res)===1, 'gtag do Site Kit vira text/plain em Analíticos');
ok(preg_match('#<script type="text/plain"[^>]*data-lets-service="ga4"[^>]*\sasync[\s>]#',$res)===1, 'atributo async é mantido');
ok(preg_match('#data-lets-service="ga4" id="google_gtagjs-js-after">#',$res)===1, 'config inline do gtag (Site Kit) bloqueada em Analíticos');
ok(preg_match('#data-lets-category="embedded" data-lets-service="youtube" data-lets-src="https://www.youtube.com/iframe_api"#',$res)===1, 'iframe_api do YouTube no tema bloqueado em Conteúdo incorporado');
ok(strpos($res,'<script type="application/ld+json">')!==false, 'JSON-LD do Yoast não é mexido');
ok(strpos($res,'<script src="https://code.jquery.com/jquery.min.js"></script>')!==false, 'biblioteca comum (jQuery) não é bloqueada');
ok(preg_match('#data-lets-service="gtm">\(function\(w,d,s,l,i\)#',$res)===1, 'Tag Manager colado no tema bloqueado');
ok(strpos($res,'<script id="lets-cookies-js-before">')!==false, 'configuração do próprio banner nunca é bloqueada');
ok(strpos($res,'<script data-lets-ignore src="https://static.hotjar.com')!==false, 'data-lets-ignore deixa o script passar');
ok(preg_match('#data-lets-category="marketing" data-lets-service="rdstation" data-lets-src="https://d335luupugsy2#',$res)===1 && strpos($res,'type="text/javascript"')===false, 'loader do RD Station bloqueado em Marketing, sem type duplicado');
ok(preg_match('#data-lets-service="meta">!function#',$res)===1, 'pixel do Meta colado no tema bloqueado');
ok(strpos($res,'facebook.com/tr')===false && strpos($res,'ns.html')===false, 'pixels em <noscript> removidos');
ok(strpos($res,'<noscript>Ative o JavaScript</noscript>')!==false, '<noscript> comum fica');
ok(preg_match('#data-lets-service="addtoany"[^>]*data-lets-src="https://static.addtoany.com[^>]*\sasync[\s>]#',$res)===1, 'AddToAny bloqueado');
ok(preg_match('#data-lets-service="linkedin" data-lets-type="module" data-lets-src=#',$res)===1, 'script module guarda o tipo para ser liberado como module');
ok(strpos($res,'lets-ck-embed')!==false && strpos($res,' src="https://www.google.com/maps')===false, 'mapa no rodapé do tema vira aviso');
ok(Lets_Cookies_Page_Blocker::filter($res)===$res, 'aplicar duas vezes não muda nada');
ok(substr_count($res,'<script')===substr_count($page,'<script'), 'nenhum script some ou se duplica');
$det = Lets_Cookies_Page_Blocker::detected();
ok($det===array(), 'filter() sozinho não grava nada');
Lets_Cookies_Page_Blocker::finish($page);
$det = Lets_Cookies_Page_Blocker::detected();
ok(isset($det['ga4'],$det['gtm'],$det['rdstation'],$det['meta'],$det['youtube'],$det['addtoany'],$det['linkedin']) && !isset($det['hotjar']), 'serviços encontrados ficam registrados (menos o ignorado)');
$act = Lets_Cookies_Catalog::active_services();
ok(isset($act['ga4']) && isset($act['youtube']) && !isset($act['rdstation']), 'encontrados entram na lista se a categoria estiver ligada (Marketing desligado: RD fora)');
$t0 = $GLOBALS['opts']['lets_cookies_detected']['ga4']['seen'];
$GLOBALS['opts']['lets_cookies_detected']['ga4']['seen'] = $t0 - 100;
Lets_Cookies_Page_Blocker::finish($page);
ok($GLOBALS['opts']['lets_cookies_detected']['ga4']['seen'] === $t0 - 100, 'não regrava o banco a cada visita');
ok(Lets_Cookies_Page_Blocker::finish('{"json":"<script src=\"https://connect.facebook.net\"></script>"}')==='{"json":"<script src=\"https://connect.facebook.net\"></script>"}', 'resposta que não é HTML passa intacta');
$ads = Lets_Cookies_Page_Blocker::classify('', "gtag('config','AW-123');");
ok($ads===array('google_ads','marketing'), 'gtag só com AW- vai para Marketing');
$GLOBALS['lc_lang']='en';
ok(Lets_Cookies_Settings::translate_cookie(array('name'=>'_hjSession_<ID>','provider'=>'Hotjar','purpose'=>'x','duration'=>'30 minutos'))['duration']==='30 minutes', 'prazo em minutos traduzido');
$GLOBALS['lc_lang']='pt';

echo "Tabela da política (0.4.0)\n";
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','embedded'),'integrations'=>array('ga4'=>'G-ABC123'),'embed_providers'=>array('youtube'),'page_blocking'=>0,
  'custom_services'=>array(array('name'=>'Hotjar','category'=>'analytics','provider'=>'Hotjar Ltd.','cookies'=>array(array('_hjSession_1','Une as páginas.','30 minutos','Links pages.')),'src'=>'','code'=>'')));
$tb = Lets_Cookies_Shortcodes::table(array());
ok(strpos($tb,'<h3>Estritamente necessários</h3>')!==false && strpos($tb,'<h3>Analíticos</h3>')!==false && strpos($tb,'<h3>Conteúdo incorporado</h3>')!==false, 'tabela tem as categorias ativas');
ok(strpos($tb,'Marketing')===false, 'categoria desligada fica fora');
ok(strpos($tb,'_ga_ABC123')!==false && strpos($tb,'_hjSession_1')!==false && strpos($tb,'VISITOR_INFO1_LIVE')!==false && strpos($tb,'vuid')===false, 'mesmos cookies do painel (GA com ID, serviço cadastrado, só YouTube)');
ok(strpos($tb,'<th scope="col">Finalidade</th>')!==false && strpos($tb,'viabilizar o funcionamento adequado')!==false, 'cabeçalhos e descrição da categoria em português');
ok(strpos(Lets_Cookies_Shortcodes::table(array('descricao'=>'nao','titulo'=>'h4')),'<h4>Estritamente necessários</h4>')!==false && strpos(Lets_Cookies_Shortcodes::table(array('descricao'=>'nao')),'viabilizar o funcionamento adequado')===false, 'atributos descricao e titulo funcionam');
ok(strpos(Lets_Cookies_Shortcodes::table(array('titulo'=>'script')),'<script>')===false, 'título não aceita tag qualquer');
$GLOBALS['lc_lang']='en';
$te = Lets_Cookies_Shortcodes::table('');
ok(strpos($te,'<h3>Strictly necessary</h3>')!==false && strpos($te,'<th scope="col">Purpose</th>')!==false && strpos($te,'Links pages.')!==false && strpos($te,'2 years')!==false && strpos($te,'This site')!==false, 'tabela em inglês nas páginas /en/');
ok(strpos(Lets_Cookies_Shortcodes::preferences(''),'>Cookie preferences</a>')!==false, 'link de preferências em inglês por padrão');
$GLOBALS['lc_lang']='pt';
ok(strpos(Lets_Cookies_Shortcodes::preferences(array('texto'=>'Cookies')),'class="lets-cookies-open">Cookies</a>')!==false, 'texto do link de preferências personalizável');

echo "Link sem editar o tema (0.5.0)\n";
ok(strpos(lets_cookies_preferences_link(),'href="#lets-cookies" class="lets-cookies-open">Preferências de cookies</a>')!==false, 'função para o tema gera o link no idioma da página');
ok(Lets_Cookies_Links::editor_js()!=='' && strpos(Lets_Cookies_Links::editor_js(),"registerBlockType('lets-cookies/tabela'")!==false, 'blocos de preferências e tabela registrados no editor');
ob_start(); Lets_Cookies_Links::render_menu_box(); $mb = ob_get_clean();
ok(strpos($mb,'name="menu-item[-1][menu-item-url]" value="#lets-cookies"')!==false && strpos($mb,'value="lets-cookies-open"')!==false && strpos($mb,'[:pt]Preferências de cookies[:en]Cookie preferences[:]')!==false, 'item de menu pronto, bilíngue no qTranslate');

echo "Aviso de privacidade gerado (0.6.0)\n";
$GLOBALS['lc_lang']='pt';
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','embedded'),'integrations'=>array('ga4'=>'G-ABC123'),'embed_providers'=>array('youtube'),'page_blocking'=>0,'policy_version'=>3);
$pol = Lets_Cookies_Policy::render(array());
ok(strpos($pol,'<strong>Escritório Teste</strong>')!==false && strpos($pol,'site.test')!==false, 'sem dados no painel, usa o nome do site');
ok(count(Lets_Cookies_Policy::missing(Lets_Cookies_Settings::get()['policy']))===3, 'painel avisa os três campos obrigatórios em branco');
ok(strpos($pol,'Só administradores')===false, 'aviso de campos em branco não aparece para visitantes');
ok(strpos($pol,'Formulário de contato:')!==false && strpos($pol,'Newsletter:')===false, 'só o formulário de contato por padrão');
ok(strpos($pol,'fale conosco pelos contatos indicados neste site.')!==false, 'sem e-mail, o texto não inventa um');
$san = Lets_Cookies_Settings::sanitize(array('policy'=>array('controller_name'=>'BVZ Advogados','controller_doc'=>'00.000.000/0001-00','controller_address'=>"Rua X, 100\nSão Paulo - SP",'contact_email'=>'privacidade@bvz.test','dpo_name'=>'Maria Souza','dpo_email'=>'nao-e-email','forms'=>array('contato','newsletter','curriculos','hack'),'recaptcha'=>'1','whatsapp'=>'1','email_tool'=>'RD Station','hosting'=>'Hostinger','retention_leads'=>'500','retention_cv'=>'6','updated'=>'2026-12-01')));
$pp = $san['policy'];
ok($pp['forms']===array('contato','newsletter','curriculos') && $pp['dpo_email']==='' && $pp['retention_leads']===120 && $pp['updated']==='2026-12-01', 'campos da política validados (formulário desconhecido, e-mail inválido e prazo exagerado barrados)');
$keep = Lets_Cookies_Settings::sanitize(array('enabled_categories'=>array('analytics')));
$GLOBALS['opts']['lets_cookies_settings'] = array_merge($GLOBALS['opts']['lets_cookies_settings'], array('policy'=>$pp,'integrations'=>array('ga4'=>'G-ABC123','rdstation'=>'abcdef12'),'enabled_categories'=>array('analytics','embedded','marketing')));
ok(Lets_Cookies_Settings::sanitize(array('enabled_categories'=>array('analytics')))['policy']['controller_name']==='BVZ Advogados', 'salvar outra aba não apaga os dados da política');
$pol = Lets_Cookies_Policy::render(array());
ok(strpos($pol,'<strong>BVZ Advogados</strong> (“nós”), inscrito(a) no CPF/CNPJ sob o nº 00.000.000/0001-00, com endereço em Rua X, 100, São Paulo - SP, trata os dados')!==false, 'identificação completa do controlador');
ok(strpos($pol,'Nosso Encarregado pelo tratamento de dados pessoais é <strong>Maria Souza</strong>, que pode ser contatado pelo e-mail <a')!==false && strpos($pol,'mailto:privacidade@bvz.test')!==false, 'Encarregado com nome; sem e-mail próprio, usa o canal');
ok(strpos($pol,'Trabalhe conosco:')!==false && strpos($pol,'Currículos: até 6 meses')!==false && strpos($pol,'até 120 meses sem nenhuma interação')!==false, 'formulários e prazos do painel aparecem no texto');
ok(strpos($pol,'reCAPTCHA')!==false && strpos($pol,'WhatsApp')!==false, 'reCAPTCHA e WhatsApp citados quando marcados');
ok(strpos($pol,'Hospedagem do site: Hostinger.')!==false && strpos($pol,'<strong>Google:</strong> Google Analytics')!==false && strpos($pol,'<strong>RD Station:</strong>')!==false, 'fornecedores listados a partir das ferramentas ativas');
ok(substr_count($pol,'RD Station')>=1 && strpos($pol,'Envio de e-mails e gestão de contatos: RD Station')===false, 'ferramenta de e-mail não se repete quando já está na lista');
ok(strpos($pol,'Google (Estados Unidos)')!==false && strpos($pol,'RD Station (Brasil)')===false, 'transferência internacional só para quem está fora do Brasil');
ok(strpos($pol,'id="politica-de-cookies"')!==false && strpos($pol,'lets-ck-policy-table')!==false && strpos($pol,'_ga_ABC123')!==false, 'seção de cookies com âncora e a mesma tabela do banner');
ok(strpos($pol,'Medir campanhas e exibir anúncios')!==false && strpos($pol,'Medir a audiência')!==false, 'finalidades seguem as categorias ligadas');
ok(strpos($pol,'Última atualização: 01/12/2026 (versão 3).')!==false, 'data e versão no fim');
ok(substr_count($pol,'Legítimo interesse (art. 7º, IX, e art. 10)')>=2 && strpos($pol,'com base no legítimo interesse (art. 7º, IX, e art. 10 da LGPD)')!==false, 'cookies estritamente necessários com legítimo interesse (0.9.1)');
ok(strpos($pol,'Código gerado a partir do endereço IP, guardado por até 10 minutos')!==false && strpos($pol,'limitar envios em excesso: até 10 minutos')!==false, 'finalidade e prazo do código gerado a partir do IP (0.9.1)');
ok(strpos($pol,'Lembrar suas preferências')===false, 'sem a categoria funcional ligada, sem a finalidade dela');
ok(substr_count($pol,'<h2')===12, 'doze seções numeradas');
ok(strpos($pol,'<script')===false && strpos($pol,'nao-e-email')===false, 'nada de script nem dado inválido no texto');
$GLOBALS['lc_lang']='en';
$en = Lets_Cookies_Policy::render(array('titulo'=>'h3'));
ok(strpos($en,'<h3>1. Who we are</h3>')!==false && strpos($en,'Your rights')!==false && strpos($en,'Google (United States)')!==false, 'versão em inglês, com nível de título ajustável');
ok(strpos($en,'Last updated: December 1, 2026 (version 3).')!==false && strpos($en,'Resumes: up to 6 months')!==false, 'data e prazos em inglês');
ok(strpos($en,'Legitimate interest (Articles 7(IX) and 10)')!==false && strpos($en,'Code generated from your IP address')!==false, 'textos novos também em inglês');
ok(strpos($en,'Formulário')===false && strpos($en,'Seus direitos')===false, 'nenhum trecho em português na versão em inglês');
$GLOBALS['lc_lang']='pt';


echo "Situação do site (0.7.0)\n";
if(!defined('MINUTE_IN_SECONDS')) define('MINUTE_IN_SECONDS',60);
if(!function_exists('wp_unslash')){function wp_unslash($v){return $v;}}
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','marketing'),'page_blocking'=>1,'policy_url'=>'https://site.test/p','integrations'=>array('ga4'=>'','gtm'=>'','rdstation'=>'abc-123'));
$GLOBALS['opts']['lets_cookies_detected'] = array();
$s7 = Lets_Cookies_Settings::get();
ok(Lets_Cookies_Health::conflicts(array('akismet','cookie-law-info','complianz-gdpr'))===array('CookieYes','Complianz'), 'CookieYes e Complianz reconhecidos como outro gerenciador');
ok(Lets_Cookies_Health::conflicts(array('akismet','lets-cookies'))===array(), 'sem outro gerenciador, nenhum conflito');
$GLOBALS['opts']['googlesitekit_active_modules']=array('search-console','analytics-4');
$GLOBALS['opts']['googlesitekit_analytics-4_settings']=array('useSnippet'=>true);
$ld = Lets_Cookies_Health::plugin_loaders(array('google-site-kit','integracao-rd-station'));
ok(isset($ld['ga4']) && $ld['ga4']===array('Site Kit') && $ld['rdstation']===array('plugin RD Station'), 'Site Kit (GA4) e plugin do RD reconhecidos');
$GLOBALS['opts']['googlesitekit_analytics-4_settings']=array('useSnippet'=>false);
ok(!isset(Lets_Cookies_Health::plugin_loaders(array('google-site-kit'))['ga4']), 'Site Kit sem a tag ligada não conta');

$r = Lets_Cookies_Health::services_report($s7, array('rdstation'=>array('category'=>'marketing','seen'=>time(),'count'=>1)), array('rdstation'=>array('plugin RD Station')));
ok($r['rdstation']['status']==='error' && strpos($r['rdstation']['text'],'duas vezes')!==false, 'RD pelo plugin e pelas Integrações: aviso de instalação dupla');
$s7b=$s7; $s7b['integrations']['rdstation']='';
$r = Lets_Cookies_Health::services_report($s7b, array('rdstation'=>array('category'=>'marketing','seen'=>time(),'count'=>3)), array());
ok($r['rdstation']['status']==='error' && strpos($r['rdstation']['text'],'3 vezes')!==false, 'código do RD repetido 3 vezes na página: aviso');
$r = Lets_Cookies_Health::services_report($s7b, array('ga4'=>array('category'=>'analytics','seen'=>time(),'count'=>1)), array('ga4'=>array('Site Kit')));
ok($r['ga4']['status']==='ok' && $r['ga4']['via']===array('Site Kit'), 'GA4 só pelo Site Kit: tudo certo, bloqueado até o consentimento');
$r = Lets_Cookies_Health::services_report($s7b, array('meta'=>array('category'=>'marketing','seen'=>time(),'count'=>1)), array());
ok($r['meta']['via']===array('outro plugin ou o tema'), 'origem desconhecida descrita como outro plugin ou o tema');
$GLOBALS['opts']['lets_cookies_settings']['enabled_categories']=array('analytics');
$r = Lets_Cookies_Health::services_report(Lets_Cookies_Settings::get(), array('meta'=>array('category'=>'marketing','seen'=>time(),'count'=>1)), array());
ok($r['meta']['status']==='error' && strpos($r['meta']['text'],'desligada')!==false, 'categoria desligada: a ferramenta nunca roda');
$GLOBALS['opts']['lets_cookies_settings']['enabled_categories']=array('analytics','marketing');
$r = Lets_Cookies_Health::services_report($s7b, array(), array('gtm'=>array('GTM4WP')));
ok($r['gtm']['status']==='warning', 'plugin ativo mas ferramenta não vista: pede verificação');
$s7c=$s7b; $s7c['page_blocking']=0;
$r = Lets_Cookies_Health::services_report($s7c, array('ga4'=>array('category'=>'analytics','seen'=>time(),'count'=>1)), array());
ok($r['ga4']['status']==='error' && strpos($r['ga4']['text'],'sem pedir')!==false, 'bloqueio desligado: ferramenta de outro plugin carrega sem consentimento');
$r = Lets_Cookies_Health::services_report($s7b, array('rdstation'=>array('category'=>'marketing','seen'=>time()-10,'count'=>3)), array(), array('ok'=>true,'time'=>time(),'counts'=>array('rdstation'=>1)));
ok($r['rdstation']['status']==='ok', 'verificação mais nova vale mais que a contagem antiga');
$iss = Lets_Cookies_Health::site_issues($s7c, array('CookieYes'));
ok($iss[0][0]==='error' && strpos($iss[0][1],'CookieYes')!==false && strpos($iss[1][1],'bloqueio')!==false, 'avisos gerais: outro gerenciador e bloqueio desligado');
ok(Lets_Cookies_Health::worst(array(), array(array('status'=>'ok')))==='ok' && Lets_Cookies_Health::worst(array(array('warning','x')), array(array('status'=>'ok')))==='warning' && Lets_Cookies_Health::worst(array(), array(array('status'=>'error')))==='error', 'resumo pega o pior estado');

$pg = '<html><head><script src="https://d335luupugsy2.cloudfront.net/js/loader-scripts/a-loader.js"></script><script src="https://d335luupugsy2.cloudfront.net/js/loader-scripts/a-loader.js"></script>'
    . "<script>!function(f){f.fbq=1}(window);var s='https://connect.facebook.net/en_US/fbevents.js';</script><script>fbq('track','Lead');</script><script>fbq('track','View');</script></head><body></body></html>";
Lets_Cookies_Page_Blocker::filter($pg);
$c = Lets_Cookies_Page_Blocker::counts();
ok($c['rdstation']===2, 'carregador do RD repetido contado 2 vezes');
ok($c['meta']===1, 'chamadas fbq soltas não contam como outra instalação do Meta');

$GLOBALS['transients']['lets_cookies_scan_token']='tok123';
$_GET['lets_cookies_scan']='errado';
ok(!Lets_Cookies_Page_Blocker::scan_requested(), 'verificação com código errado recusada');
$_GET['lets_cookies_scan']='tok123';
ok(Lets_Cookies_Page_Blocker::scan_requested(), 'verificação com o código certo aceita');
$GLOBALS['transients']['lets_cookies_scan_token']=false;
ok(!Lets_Cookies_Page_Blocker::scan_requested(), 'sem código guardado, nenhuma verificação');
unset($_GET['lets_cookies_scan']);


echo "Regras da ANPD (0.8.0)\n";
$GLOBALS['opts']['lets_cookies_settings'] = array('enabled_categories'=>array('analytics','marketing'),'page_blocking'=>1,'policy_url'=>'https://site.test/p','rights_url'=>'','policy_version'=>3,'integrations'=>array('ga4'=>'G-ABC123')); $GLOBALS['opts']['lets_cookies_detected']=array();
unset($GLOBALS['opts']['lets_cookies_consent_services']);
$s8 = Lets_Cookies_Settings::get();
$rc = Lets_Cookies_Page_Blocker::filter('<html><head><script src="https://www.google.com/recaptcha/api.js"></script></head><body><noscript><iframe src="https://www.google.com/recaptcha/api/fallback"></iframe></noscript></body></html>');
ok(strpos($rc,'type="text/plain"')===false && strpos($rc,'recaptcha/api.js')!==false, 'reCAPTCHA não é bloqueado (necessário para os formulários)');
ok(strpos($rc,'recaptcha/api/fallback')!==false, 'iframe do reCAPTCHA em <noscript> fica');
ok(Lets_Cookies_Page_Blocker::counts()['recaptcha']===1, 'reCAPTCHA entra na lista do que o site usa');
$cat = Lets_Cookies_Catalog::services();
ok($cat['recaptcha']['category']==='necessary' && $cat['recaptcha']['cookies'][0][0]==='_GRECAPTCHA', 'reCAPTCHA no catálogo como necessário, com o cookie _GRECAPTCHA');
$r8 = Lets_Cookies_Health::services_report($s8, array('recaptcha'=>array('category'=>'necessary','seen'=>time(),'count'=>1)), array());
ok($r8['recaptcha']['status']==='ok' && strpos($r8['recaptcha']['text'],'Necessário')!==false, 'painel mostra o reCAPTCHA como necessário');
$iss8 = Lets_Cookies_Health::site_issues($s8, array());
ok((bool)array_filter($iss8, function($i){return strpos($i[1],'encarregado')!==false;}), 'sem canal de direitos: aviso do encarregado (Res. 18/2024)');
$cur = array('ga4'=>array('Google Analytics','analytics',array('_ga')));
ok(Lets_Cookies_Health::consent_change($s8,$cur)===array(), 'primeira leitura da versão guarda a lista sem avisar');
$cur2 = $cur + array('meta'=>array('Meta Pixel','marketing',array('_fbp')));
ok(Lets_Cookies_Health::consent_change($s8,$cur2)===array('Meta Pixel'), 'ferramenta nova depois da versão publicada: aviso para pedir consentimento de novo');
ok(Lets_Cookies_Health::consent_change($s8,array())===array(), 'ferramenta que saiu não pede consentimento novo');
$s8b=$s8; $s8b['policy_version']=4;
ok(Lets_Cookies_Health::consent_change($s8b,$cur2)===array(), 'versão aumentada: a lista nova vira a aceita');
$GLOBALS['opts']['lets_cookies_settings']['color_primary']='#ffff00'; $GLOBALS['opts']['lets_cookies_settings']['color_button_text']='#ffffff';
$iss9 = Lets_Cookies_Health::site_issues(Lets_Cookies_Settings::get(), array());
ok((bool)array_filter($iss9, function($i){return strpos($i[1],'Contraste')!==false;}), 'contraste baixo nos botões: aviso');
ok(Lets_Cookies_Consent_Log::by_consent_id("x' OR 1=1")===array(), 'busca por código recusa o que não é UUID');

echo "Ferramentas sem cookies na política e no painel (0.9.5)\n";
$GLOBALS['opts']['lets_cookies_settings']['enabled_categories']=array('embedded');
$GLOBALS['opts']['lets_cookies_settings']['embed_providers']=array();
$GLOBALS['opts']['lets_cookies_settings']['page_blocking']=1;
$GLOBALS['opts'][Lets_Cookies_Page_Blocker::DETECTED]=array('addtoany'=>array('category'=>'embedded','seen'=>time(),'count'=>1));
$tb = Lets_Cookies_Shortcodes::table(array());
ok(strpos($tb,'Conteúdo incorporado')!==false && strpos($tb,'Ferramentas: AddToAny (botões de compartilhar).')!==false, 'categoria só com ferramenta sem cookies aparece na política, com a ferramenta');
$GLOBALS['lc_lang']='en'; $tbe = Lets_Cookies_Shortcodes::table(array()); $GLOBALS['lc_lang']='pt';
ok(strpos($tbe,'Tools: AddToAny (share buttons).')!==false, 'nome da ferramenta em inglês');
$cfgT = Lets_Cookies_Frontend::config();
$emb = array_values(array_filter($cfgT['categories'],function($c){return $c['key']==='embedded';}));
ok($emb && $emb[0]['tools']===array('AddToAny (botões de compartilhar)'), 'painel recebe as ferramentas da categoria');
$wq = Lets_Cookies_Health::service_warnings(array('custom_services'=>Lets_Cookies_Settings::sanitize_services(array(array('name'=>'Idioma','category'=>'functional','cookies'=>'qtrans_front_language | Idioma | 1 ano')))));
ok(!array_filter($wq,function($x){return $x[0]==='error';}), 'cookie de idioma em funcionais não é marcado como erro');
$GLOBALS['opts'][Lets_Cookies_Page_Blocker::DETECTED]=array();

echo "Painel: avisos para a equipe (0.9.4)\n";
$GLOBALS['opts']['lets_cookies_settings']['enabled_categories']=array('analytics','marketing');
$sv = Lets_Cookies_Settings::sanitize_services(array(
  array('name'=>'Loja','category'=>'marketing','cookies'=>"woocommerce_cart_hash | Carrinho | Sessão\n_px | | 1 ano"),
  array('name'=>'Chat','category'=>'functional','cookies'=>"chat_id | Conversa | 1 dia"),
  array('name'=>'Velho','category'=>'analytics','cookies'=>'x | y | z','remove'=>'1'),
));
ok(count($sv)===2, 'serviço marcado para remover sai ao salvar');
$w = Lets_Cookies_Health::service_warnings(array('custom_services'=>$sv));
ok($w[0][0]==='error' && strpos($w[0][1],'woocommerce_cart_hash')!==false && $w[0][2]===0, 'cookie do carrinho fora de necessários: erro, apontando o serviço');
ok((bool)array_filter($w,function($x){return strpos($x[1],'_px')!==false && strpos($x[1],'sem a finalidade')!==false;}), 'cookie sem finalidade: aviso');
ok((bool)array_filter($w,function($x){return $x[2]===1 && strpos($x[1],'categoria desligada')!==false;}), 'serviço em categoria desligada: aviso');
ok(Lets_Cookies_Health::service_warnings(array('custom_services'=>Lets_Cookies_Settings::sanitize_services(array(array('name'=>'Login','category'=>'necessary','cookies'=>'wordpress_logged_in_x | Login | Sessão')))))===array(), 'cookie de login em necessários: sem aviso');
$s10 = Lets_Cookies_Settings::get(); $s10['custom_services']=$sv;
$iss10 = Lets_Cookies_Health::site_issues($s10, array());
ok($iss10 && (bool)array_filter($iss10,function($i){return $i[0]==='error' && strpos($i[1],'Serviços e cookies')!==false;}), 'situação do site resume os problemas dos serviços');
ok((bool)array_filter($iss10,function($i){return strpos($i[1],'LETS_COOKIES_LOG_KEY')!==false;}), 'sem chave dos registros: aviso com a linha do wp-config');
ok((bool)array_filter($iss10,function($i){return strpos($i[1],'DISABLE_WP_CRON')!==false && strpos($i[1],'https://site.test/wp-cron.php')!==false;}), 'tarefas dependentes de visitas: aviso com o comando de cron');
ok((bool)array_filter($iss10,function($i){return strpos($i[1],'ainda não foi verificado')!==false;}), 'site nunca verificado: aviso');

echo $fail ? "\n$fail FALHA(S)\n" : "\nTodos os testes passaram\n";
exit($fail?1:0);
