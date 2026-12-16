<?php
require __DIR__.'/bootstrap.php';
$fails=0; function ok($c,$m){global $fails; echo ($c?"  ok   ":"  FAIL ")."$m\n"; if(!$c)$fails++;}

echo "amount helpers\n";
ok(V51SC_Checker::to_micro('29.990347')===29990347,'to_micro 6dp');
ok(V51SC_Checker::to_micro('30')===30000000,'to_micro integer');
ok(V51SC_Checker::to_micro('29.990347000000000000')===29990347,'to_micro 18dp trailing zeros (BSC)');
ok(V51SC_Checker::to_micro('29.9903471')===null,'to_micro rejects non-zero 7th decimal');
ok(V51SC_Checker::same_amount('29.99034','29.990340'),'same_amount normalises');
ok(!V51SC_Checker::same_amount('29.990348','29.990347'),'same_amount strict');

echo "exact payment completes order, API call shape\n";
$o=order_for(1,'29.990347');
reply(200,['paid'=>true,'status'=>'paid','received_amount'=>'29.990347','tx_hash'=>'tx1','explorer_url'=>'https://tronscan.org/#/transaction/tx1']);
$s=V51SC_Checker::check($o,true);
ok($s==='paid' && $o->status==='processing' && $o->paid_tx==='tx1','paid -> processing with tx');
$call=end($GLOBALS['__http']); parse_str(parse_url($call[1],PHP_URL_QUERY),$q);
ok($call[0]==='GET' && str_contains($call[1],'/v1/payment/verify') && $call[2]['headers']['Authorization']==='Bearer sk_live_test','GET paid endpoint with bearer key');
ok($q['amount']==='29.990347' && $q['tolerance']==='0' && !isset($q['reference']) && $q['chain']==='tron','exact amount, tolerance 0, no API reference');

echo "same tx can never complete a second order\n";
$o2=order_for(2,'29.990347'); // pathological duplicate amount
$s=V51SC_Checker::check($o2,true);
ok($s==='mismatch' && $o2->status==='on-hold','duplicate tx not applied');

echo "someone else's payment (overpaid vs this order) is NOT accepted\n";
$o3=order_for(3,'29.990100');
reply(200,['paid'=>true,'status'=>'overpaid','received_amount'=>'29.990812','tx_hash'=>'txB']);
$s=V51SC_Checker::check($o3,true);
ok($s==='mismatch' && $o3->status==='on-hold' && count($o3->notes)===1,'overpaid -> note only');
V51SC_Checker::check($o3,true); ok(count($o3->notes)===1,'note not repeated');

echo "underpaid is not accepted\n";
$o4=order_for(4,'50.000500');
reply(200,['paid'=>false,'status'=>'partial','received_amount'=>'49.000000','tx_hash'=>null]);
ok(V51SC_Checker::check($o4,true)==='mismatch' && $o4->status==='on-hold','partial -> on-hold + note');

echo "confirming -> waits, then paid\n";
$o5=order_for(5,'10.000123');
reply(200,['paid'=>false,'status'=>'confirming','received_amount'=>'10.000123','tx_hash'=>'tx5','confirmations'=>3,'required_confirmations'=>19]);
ok(V51SC_Checker::check($o5,true)==='confirming' && $o5->status==='on-hold' && str_contains($o5->notes[0],'3/19'),'confirming note');
reply(200,['paid'=>true,'status'=>'paid','received_amount'=>'10.000123','tx_hash'=>'tx5']);
ok(V51SC_Checker::check($o5,true)==='paid' && $o5->status==='processing','then paid');

echo "throttle avoids hammering the API\n";
$n=count($GLOBALS['__http']); $o6=order_for(6,'5.000001'); reply(200,['paid'=>false,'status'=>'pending']);
V51SC_Checker::check($o6); V51SC_Checker::check($o6); V51SC_Checker::check($o6);
ok(count($GLOBALS['__http'])===$n+1,'3 polls within 15s -> 1 API call');

echo "expiry cancels; late exact payment restores\n";
$o7=order_for(7,'12.000777',['_v51sc_expires'=>time()-10]);
reply(200,['paid'=>false,'status'=>'pending']);
ok(V51SC_Checker::check($o7,true)==='expired' && $o7->status==='cancelled' && isset($o7->meta['_v51sc_expired']),'expired -> cancelled');
reply(200,['paid'=>true,'status'=>'paid','received_amount'=>'12.000777','tx_hash'=>'tx7']);
$o7->meta['_v51sc_last_check']=time()-300; // 5 minutes later (next cron run)
V51SC_Checker::cron_sweep();
ok($o7->status==='processing' && $o7->paid_tx==='tx7' && str_contains(end($o7->notes),'restored'),'cron picks up late payment and restores order');

echo "API errors are recorded, order untouched\n";
$o8=order_for(8,'1.000001'); reply(402,['error'=>'payment_required','message'=>'Use a prepaid key']);
ok(V51SC_Checker::check($o8,true)==='error' && $o8->status==='on-hold' && str_contains(get_option('v51sc_last_error')['message'],'402'),'402 -> error state + admin notice data');
$GLOBALS['__http_reply']=new WP_Error('http_request_failed','timeout');
ok(V51SC_Checker::check($o8,true)==='error','network error handled');

echo "trial mode (no key) uses POST /preview\n";
$GLOBALS['__gw']->opts['api_key']=''; $o9=order_for(9,'2.000002'); reply(200,['paid'=>false,'status'=>'pending','preview'=>['remaining_today'=>4]]);
V51SC_Checker::check($o9,true); $call=end($GLOBALS['__http']); $b=json_decode($call[2]['body'],true);
ok($call[0]==='POST' && str_ends_with($call[1],'/preview') && $b['endpoint']==='verify' && $b['input']['amount']==='2.000002' && !isset($call[2]['headers']['Authorization']),'preview body shape, no auth header');

echo "network options\n";
ok(V51SC_Networks::parse('tron:USDT')===['tron','USDT'] && V51SC_Networks::parse('tron:USDC')===null && V51SC_Networks::parse('x')===null,'parse validates (no USDC on Tron)');

echo $fails? "\n$fails FAILED\n" : "\nALL PASSED\n"; exit($fails?1:0);
