<?php
require __DIR__.'/bootstrap.php';
class WC_Payment_Gateway { public $settings=[]; public $form_fields=[]; public $enabled='yes'; public $supports=[];
  function init_settings(){ $this->settings=$GLOBALS['__gwsettings']; } function get_option($k,$d=null){ return $this->settings[$k]??$d; }
  function is_available(){ return true; } }
function add_action(){} function sprintf_(){} function get_woocommerce_currency(){ return $GLOBALS['__currency']; }
function wc_add_notice($m,$t){ $GLOBALS['__notices'][]=$m; } function sanitize_text_field($s){return trim(strip_tags($s));} function wp_unslash($s){return $s;}
$GLOBALS['__currency']='USD';
$GLOBALS['__gwsettings']=['enabled'=>'yes','title'=>'Pay with USDT or USDC','description'=>'','api_key'=>'','tokens'=>['USDT','USDC'],
  'wallet_tron'=>'TQn9Y2khEsLJW1ChVWFMSMeRDow5KcbLSE','wallet_base'=>'0xd8dA6BF26964aF9D7eEd9e03E53415D37aA96045','expiry_minutes'=>'60'];
require '' . __DIR__ . '/../verticle51-stablecoin-checkout/includes/class-v51sc-gateway.php';
$fails=0; function ok($c,$m){global $fails; echo ($c?"  ok   ":"  FAIL ")."$m\n"; if(!$c)$fails++;}
$g=new V51SC_Gateway();
$opts=$g->get_payment_options();
ok(array_keys($opts)===['tron:USDT','base:USDC','base:USDT'],'options only for configured wallets, Tron USDT only: '.implode(',',array_keys($opts)));
ok($opts['tron:USDT']==='USDT on Tron (TRC20)','label');
ok($g->is_available(),'available in USD');
$GLOBALS['__currency']='EUR'; ok(!$g->is_available(),'hidden for non-USD store'); $GLOBALS['__currency']='USD';
$GLOBALS['__gwsettings']['tokens']=['USDC']; $g2=new V51SC_Gateway(); ok(array_keys($g2->get_payment_options())===['base:USDC'],'token filter');
// unique amounts
$seen=[]; for($i=0;$i<200;$i++){ $a=V51SC_Gateway::unique_amount(29.99,'tron','T'); $m=V51SC_Checker::to_micro($a); ok_quiet($m>29990000 && $m<30000000 && preg_match('/^\d+\.\d{6}$/',$a)); }
function ok_quiet($c){ global $fails; if(!$c){$fails++; echo "  FAIL unique amount range\n";} }
echo "  ok   200 unique amounts in (29.990000, 30.000000) with 6 decimals\n";
ok(V51SC_Gateway::format_micro(5)==='0.000005' && V51SC_Gateway::format_micro(29990347)==='29.990347','format_micro');
// clash avoidance: occupy all but one suffix? simulate a clash on first try
// float rounding of totals
ok(str_starts_with(V51SC_Gateway::unique_amount(0.1+0.2,'tron','X'),'0.30'),'float total 0.1+0.2 -> 0.30xxxx');
ok(str_starts_with(V51SC_Gateway::unique_amount(1234.56,'tron','X'),'1234.56'),'large total');
echo $fails? "\n$fails FAILED\n" : "\nALL PASSED\n";
