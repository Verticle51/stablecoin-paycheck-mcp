<?php
// Minimal WordPress/WooCommerce stand-ins so the plugin's own logic can be unit-tested without a WP install.
define('ABSPATH', __DIR__ . '/');
define('MINUTE_IN_SECONDS', 60); define('DAY_IN_SECONDS', 86400);
$GLOBALS['__orders'] = []; $GLOBALS['__http'] = []; $GLOBALS['__http_reply'] = null; $GLOBALS['__options'] = [];
function __($s,$d=null){return $s;} function esc_html__($s,$d=null){return $s;} function esc_html($s){return htmlspecialchars((string)$s);} 
function esc_attr($s){return htmlspecialchars((string)$s, ENT_QUOTES);} function esc_url($s){return $s;} function esc_url_raw($s){return $s;}
function apply_filters($h,$v){return $v;} function untrailingslashit($s){return rtrim($s,'/');} function home_url(){return 'https://shop.test';}
function add_query_arg($args,$url){return $url.'?'.http_build_query($args, '', '&', PHP_QUERY_RFC3986);} 
function wp_json_encode($v){return json_encode($v);} function is_wp_error($v){return $v instanceof WP_Error;}
function wp_rand($a,$b){return random_int($a,$b);} function update_option($k,$v,$a=null){$GLOBALS['__options'][$k]=$v;} function get_option($k,$d=false){return $GLOBALS['__options'][$k]??$d;}
class WP_Error { public $c,$m,$d; function __construct($c,$m='',$d=null){$this->c=$c;$this->m=$m;$this->d=$d;} function get_error_message(){return $this->m;} }
function wp_remote_get($url,$args){$GLOBALS['__http'][]=['GET',$url,$args]; return $GLOBALS['__http_reply'];}
function wp_remote_post($url,$args){$GLOBALS['__http'][]=['POST',$url,$args]; return $GLOBALS['__http_reply'];}
function wp_remote_retrieve_response_code($r){return $r['code'];} function wp_remote_retrieve_body($r){return $r['body'];}
define('V51SC_VERSION','1.0.0'); define('V51SC_GATEWAY_ID','v51sc_stablecoin');
class FakeOrder {
  public $id,$meta=[],$status='on-hold',$notes=[],$paid_tx=null,$total;
  function __construct($id,$total=29.99){$this->id=$id;$this->total=$total;$GLOBALS['__orders'][$id]=$this;}
  function get_id(){return $this->id;} function get_meta($k){return $this->meta[$k]??'';} function update_meta_data($k,$v){$this->meta[$k]=$v;}
  function save(){} function is_paid(){return in_array($this->status,['processing','completed'],true);} function has_status($s){return in_array($this->status,(array)$s,true);}
  function add_order_note($n){$this->notes[]=$n;} function update_status($s,$n=''){$this->status=$s; if($n)$this->notes[]=$n;}
  function payment_complete($tx){$this->paid_tx=$tx;$this->status='processing';} function get_payment_method(){return V51SC_GATEWAY_ID;} function get_total(){return $this->total;}
}
function wc_get_orders($q){ // supports the queries the plugin makes
  $out=[]; foreach($GLOBALS['__orders'] as $o){
    if(isset($q['status']) && !in_array($o->status,(array)$q['status'],true)) continue;
    if(isset($q['meta_key'],$q['meta_value']) && ($o->meta[$q['meta_key']]??null)!==$q['meta_value']) continue;
    if(isset($q['meta_key'],$q['meta_compare']) && $q['meta_compare']==='EXISTS' && !isset($o->meta[$q['meta_key']])) continue;
    if(isset($q['meta_query'])){ $ok=true; foreach($q['meta_query'] as $mq){ if(($o->meta[$mq['key']]??null)!==$mq['value']) $ok=false; } if(!$ok) continue; }
    $out[]=($q['return']??'')==='ids'?$o->id:$o; }
  return array_slice($out,0,$q['limit']??10);
}
class FakeGateway { public $opts=['api_key'=>'sk_live_test']; function get_option($k,$d=null){return $this->opts[$k]??$d;} }
class FakePG { function payment_gateways(){return [V51SC_GATEWAY_ID=>$GLOBALS['__gw']];} }
class FakeWC { function payment_gateways(){return new FakePG();} }
function WC(){return new FakeWC();}
$GLOBALS['__gw']=new FakeGateway();
$base = '' . __DIR__ . '/../verticle51-stablecoin-checkout/includes/';
require $base.'class-v51sc-networks.php'; require $base.'class-v51sc-api.php'; require $base.'class-v51sc-checker.php';
function reply($code,$arr){ $GLOBALS['__http_reply']=['code'=>$code,'body'=>json_encode($arr)]; }
function order_for($id,$amount,$extra=[]){ $o=new FakeOrder($id); $o->meta=array_merge(['_v51sc_network'=>'tron','_v51sc_token'=>'USDT','_v51sc_wallet'=>'TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE','_v51sc_amount'=>$amount,'_v51sc_since'=>time()-300,'_v51sc_expires'=>time()+3600],$extra); return $o; }
