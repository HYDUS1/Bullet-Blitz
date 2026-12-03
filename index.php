<?php
error_reporting(0);@ini_set('display_errors','0');

if(isset($_GET['api'])){
 header('Content-Type: application/json');header('Cache-Control: no-store');
 $in=json_decode(file_get_contents('php://input'),true);if(!is_array($in))$in=[];
 $dir=is_writable(__DIR__)?__DIR__.'/rooms':sys_get_temp_dir().'/bb3rooms';
 if(!is_dir($dir)){@mkdir($dir,0777,true);@file_put_contents($dir.'/.htaccess',"Require all denied\nDeny from all\n");}
 $cl=function($v,$n){return substr(preg_replace('/[^A-Za-z0-9]/','',(string)$v),0,$n);};
 $num=function($v){return is_numeric($v)?round((float)$v,2):0;};
 $a=$in['a']??'';$pid=$cl($in['pid']??'',12);$code=strtoupper($cl($in['code']??'',6));$now=(int)(microtime(true)*1000);$JF=defined('JSON_INVALID_UTF8_SUBSTITUTE')?JSON_INVALID_UTF8_SUBSTITUTE:0;
 if($pid===''){echo json_encode(['err'=>'bad request']);exit;}
 if($a==='ping'){echo json_encode(['ok'=>1]);exit;}
 if(in_array($a,['prof','search','friends','invite'],true)){
  $pf=$dir.'/profiles.json';$ph=fopen($pf,'c+');flock($ph,LOCK_EX);$PR=json_decode(stream_get_contents($ph),true);if(!is_array($PR))$PR=[];
  $key=function($n){return strtolower(substr(preg_replace('/[^A-Za-z0-9_ ]/','',(string)$n),0,12));};
  $pub=function($p) use($now){$on=($now-($p['seen']??0))<90000;return ['n'=>$p['n'],'reg'=>$p['reg']??'','rp'=>(int)($p['rp']??0),'bw'=>(int)($p['bw']??0),'tk'=>(int)($p['tk']??0),'tm'=>(int)($p['tm']??0),'ch'=>(int)($p['ch']??0),'fav'=>(int)($p['fav']??2),'pxp'=>(int)($p['pxp']??0),'oc'=>(int)($p['oc']??1),'og'=>(int)($p['og']??3),'on'=>$on?1:0,'seen'=>(int)(($p['seen']??0)/1000),'room'=>$on?($p['room']??''):''];};
  $out=['ok'=>1];
  if($a==='prof'){
   $nm=trim(substr(strip_tags((string)($in['name']??'')),0,12));$k=$key($nm);
   if(strlen($k)<2){$out=['err'=>'name too short'];}
   elseif(isset($PR[$k])&&($PR[$k]['pid']??'')!==$pid){$out=['err'=>'name taken'];}
   else{$old=$PR[$k]??[];$inv=array_values(array_filter($old['inv']??[],function($v) use($now){return $now-($v['t']??0)<300000;}));
    $PR[$k]=['n'=>$nm,'pid'=>$pid,'reg'=>substr(strip_tags((string)($in['reg']??'')),0,16),'rp'=>(int)($in['rp']??0),'bw'=>(int)($in['bw']??0),'tk'=>(int)($in['tk']??0),'tm'=>(int)($in['tm']??0),'ch'=>(int)($in['ch']??0),'fav'=>(int)($in['fav']??2),'pxp'=>(int)($in['pxp']??0),'oc'=>(int)($in['oc']??1),'og'=>(int)($in['og']??3),'seen'=>$now,'room'=>$cl($in['room']??'',6),'inv'=>[]];
    $out['inv']=$inv;}
   if(count($PR)>3000){foreach($PR as $kk=>$pp){if($now-($pp['seen']??0)>7776000000)unset($PR[$kk]);}}
  }elseif($a==='search'){
   $q=$key($in['q']??'');$res=[];
   if($q!==''){foreach($PR as $k=>$p){if(strpos($k,$q)!==false)$res[]=[$k===$q?0:1,$pub($p)];}usort($res,function($x,$y){return $x[0]<=>$y[0];});}
   $out['res']=array_map(function($r){return $r[1];},array_slice($res,0,12));
  }elseif($a==='friends'){
   $out['fr']=[];foreach(array_slice((array)($in['names']??[]),0,40) as $n){$k=$key($n);if($k!==''&&isset($PR[$k]))$out['fr'][]=$pub($PR[$k]);else $out['fr'][]=['n'=>substr(strip_tags((string)$n),0,12),'miss'=>1];}
  }else{
   $tk=$key($in['to']??'');$fromN=trim(substr(strip_tags((string)($in['name']??'')),0,12));
   if($tk!==''&&isset($PR[$tk])){$PR[$tk]['inv'][]=['from'=>$fromN,'code'=>$cl($in['code']??'',6),'t'=>$now];$PR[$tk]['inv']=array_slice($PR[$tk]['inv'],-5);}else{$out=['err'=>'player not found'];}
  }
  ftruncate($ph,0);rewind($ph);fwrite($ph,json_encode($PR,$JF));fflush($ph);flock($ph,LOCK_UN);fclose($ph);
  echo json_encode($out,$JF);exit;
 }

 if(mt_rand(0,25)===0){foreach(glob($dir.'/*.json')?:[] as $f){if(filemtime($f)<time()-7200)@unlink($f);}}
 $pl=['n'=>substr(strip_tags((string)($in['name']??'Player')),0,12),'o'=>array_map('intval',array_slice((array)($in['o']??[]),0,8))];
 if($a==='create'){
  $chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  do{$code='';for($i=0;$i<5;$i++)$code.=$chars[mt_rand(0,31)];}while(file_exists($dir."/$code.json"));
  $room=['code'=>$code,'host'=>$pid,'mode'=>in_array(($in['mode']??''),['team','squad','cs','csq'],true)?$in['mode']:'ffa','st'=>'lobby','seed'=>mt_rand(1,2000000000),'ts0'=>0,'mid'=>0,'pl'=>[$pid=>$pl+['seen'=>$now,'s'=>[],'team'=>0,'rdy'=>0,'fin'=>0]],'ev'=>[],'evn'=>0,'chat'=>[],'gh'=>[],'ban'=>[]];
  file_put_contents($dir."/$code.json",json_encode($room,$JF));
  echo json_encode(['ok'=>1,'code'=>$code]);exit;
 }
 $f=$dir."/$code.json";
 if($code===''||!is_file($f)){echo json_encode(['err'=>'Room not found']);exit;}
 $fh=fopen($f,'c+');flock($fh,LOCK_EX);
 $room=json_decode(stream_get_contents($fh),true);
 $out=['ok'=>1];
 if(!is_array($room)){flock($fh,LOCK_UN);fclose($fh);echo json_encode(['err'=>'Room error']);exit;}
 foreach(['pl','chat','gh','ban','ev'] as $kk){if(!isset($room[$kk])||!is_array($room[$kk]))$room[$kk]=[];}
 $cap=in_array($room['mode'],['squad','cs'],true)?4:($room['mode']==='csq'?8:12);
 $toLobby=function() use(&$room){$room['st']='lobby';$room['ev']=[];$room['evn']=0;unset($room['bs'],$room['meta']);foreach($room['pl'] as $k=>$p){$room['pl'][$k]['fin']=0;$room['pl'][$k]['rdy']=0;$room['pl'][$k]['s']=[];}};
 $chkFin=function() use(&$room,$toLobby){if($room['st']!=='play'||!$room['pl'])return;foreach($room['pl'] as $p){if(empty($p['fin']))return;}$toLobby();};
 if($a==='join'){
  if(isset($room['ban'][$pid])){$out=['err'=>'Removed by host'];}
  elseif(!isset($room['pl'][$pid])){
   if(isset($room['gh'][$pid])){$g=$room['gh'][$pid];unset($room['gh'][$pid]);$room['pl'][$pid]=['n'=>$g['n'],'o'=>$g['o'],'seen'=>$now,'s'=>[],'team'=>(int)$g['team'],'rdy'=>0,'fin'=>0];}
   elseif($room['st']!=='lobby')$out=['err'=>'Match already started'];
   elseif(count($room['pl'])>=$cap)$out=['err'=>'Room is full'];
   else{$c1=0;foreach($room['pl'] as $q){if(((int)($q['team']??0))%2)$c1++;}$room['pl'][$pid]=$pl+['seen'=>$now,'s'=>[],'team'=>($c1<count($room['pl'])-$c1)?1:0,'rdy'=>0,'fin'=>0];}
  }else{$room['pl'][$pid]['seen']=$now;}
 }elseif(isset($room['pl'][$pid])){
  $room['pl'][$pid]['seen']=$now;
  if($a==='sync'){
   if(isset($in['s'])&&is_array($in['s'])){$s=[];foreach(['x','y','z','yw','hp','ar','gi','mv','al','em','kl','dt','dn','sk','cl'] as $k)$s[$k]=$num($in['s'][$k]??0);$room['pl'][$pid]['s']=$s;}
   if($pid===$room['host']){
    if(isset($in['bs'])&&is_array($in['bs'])){$bs=[];foreach(array_slice($in['bs'],0,80) as $row){if(is_array($row))$bs[]=array_map($num,array_slice($row,0,9));}$room['bs']=$bs;}
    if(isset($in['meta'])&&is_array($in['meta'])){$mt=[];foreach(['rd','rw','re','pz','tm','ph','sa','sb'] as $k)$mt[$k]=$num($in['meta'][$k]??0);$room['meta']=$mt;}
   }
   foreach(array_slice((array)($in['ev']??[]),0,40) as $e){
    if(!is_array($e))continue;$c=['f'=>$pid];
    foreach($e as $k=>$v){
     if(in_array($k,['t','to','by'],true))$c[$k]=$cl($v,12);
     elseif(in_array($k,['d','hs','x','y','z','ex','ey','ez','i','w','vx','vy','vz','n','k','g','b'],true))$c[$k]=$num($v);
    }
    $room['evn']++;$c['id']=$room['evn'];$room['ev'][]=$c;
   }
   $room['ev']=array_slice($room['ev'],-250);
   foreach($room['pl'] as $k=>$p){if($now-$p['seen']>15000){$room['gh'][$k]=['n'=>$p['n'],'o'=>$p['o']??[],'team'=>(int)($p['team']??0)];unset($room['pl'][$k]);}}
   if(count($room['gh'])>16)$room['gh']=array_slice($room['gh'],-16,null,true);
   if(!isset($room['pl'][$room['host']])){$room['host']=(string)(array_key_first($room['pl'])??'');}
   $chkFin();
   $since=(int)($in['since']??0);$evs=[];
   foreach($room['ev'] as $e){if($e['id']>$since&&$e['f']!==$pid&&(!isset($e['to'])||$e['to']===$pid))$evs[]=$e;}
   $plOut=$room['pl'];if(empty($in['full'])){foreach($plOut as $k=>$p)unset($plOut[$k]['o']);}
   $out+=['st'=>$room['st'],'ts0'=>$room['ts0'],'seed'=>$room['seed'],'fmt'=>(int)($room['fmt']??0),'mode'=>$room['mode'],'host'=>$room['host'],'now'=>$now,'mid'=>(int)($room['mid']??0),'chat'=>array_slice($room['chat'],-30),'pl'=>$plOut,'ev'=>$evs,'bs'=>($pid!==$room['host']?($room['bs']??[]):[]),'meta'=>($pid!==$room['host']?($room['meta']??[]):[]),'evn'=>$room['evn']];
  }elseif($a==='start'&&$room['host']===$pid&&$room['st']==='lobby'){
   $okStart=true;$tmode=in_array($room['mode'],['team','csq'],true);
   if($tmode){
    $ts=array_map(function($p){return ((int)($p['team']??0))%2;},$room['pl']);
    $n0=count(array_filter($ts,function($v){return $v===0;}));$n1=count($ts)-$n0;
    if($n0<1||$n1<1){$okStart=false;$out=['err'=>'Both teams need at least 1 player - move someone with the switch button'];}
    elseif($room['mode']==='csq'&&($n0>4||$n1>4)){$okStart=false;$out=['err'=>'Each team can have up to 4 players'];}
   }
   if($okStart){$room['st']='play';$room['mid']=(int)($room['mid']??0)+1;$room['ts0']=$now+5000;$i=0;
    foreach($room['pl'] as $k=>$p){$room['pl'][$k]['team']=$tmode?((int)($p['team']??0))%2:(in_array($room['mode'],['squad','cs'],true)?0:$i);$room['pl'][$k]['s']=[];$room['pl'][$k]['fin']=0;$i++;}
    $room['ev']=[];$room['evn']=0;unset($room['bs'],$room['meta']);if($room['mode']==='csq'&&!in_array((int)($room['fmt']??0),[3,5,7,9,13],true))$room['fmt']=7;}
  }elseif($a==='mode'&&$room['host']===$pid&&$room['st']==='lobby'){
   $nm=in_array(($in['mode']??''),['team','squad','cs','csq'],true)?$in['mode']:'ffa';
   $nc=in_array($nm,['squad','cs'],true)?4:($nm==='csq'?8:12);
   if(count($room['pl'])>$nc){$out=['err'=>'Too many players for that mode (max '.$nc.')'];}
   else{$room['mode']=$nm;if($nm==='csq'&&!in_array((int)($room['fmt']??0),[3,5,7,9,13],true))$room['fmt']=7;}
  }elseif($a==='fmt'&&$room['host']===$pid&&$room['st']==='lobby'){
   $room['fmt']=in_array((int)($in['f']??0),[0,3,5,7,9,13],true)?(int)$in['f']:0;
  }elseif($a==='team'&&$room['st']==='lobby'){
   $tid=$cl($in['tid']??'',12);
   if(isset($room['pl'][$tid])&&($pid===$room['host']||$tid===$pid)){
    $nt=((int)($in['tm']??0))?1:0;$cnt=0;
    foreach($room['pl'] as $k=>$q){if((string)$k!==$tid&&(((int)($q['team']??0))%2)===$nt)$cnt++;}
    if($room['mode']==='csq'&&$cnt>=4)$out=['err'=>'That team is full (4 max)'];else $room['pl'][$tid]['team']=$nt;
   }
  }elseif($a==='ready'&&$room['st']==='lobby'){
   $room['pl'][$pid]['rdy']=empty($room['pl'][$pid]['rdy'])?1:0;
  }elseif($a==='kick'&&$room['host']===$pid&&$room['st']==='lobby'){
   $tid=$cl($in['tid']??'',12);
   if($tid!==''&&$tid!==$pid&&isset($room['pl'][$tid])){unset($room['pl'][$tid]);$room['ban'][$tid]=$now;if(count($room['ban'])>30)$room['ban']=array_slice($room['ban'],-30,null,true);}
  }elseif($a==='chat'){
   $m=trim(strip_tags((string)($in['m']??'')));
   $m=function_exists('mb_substr')?mb_substr($m,0,80,'UTF-8'):substr($m,0,80);
   $lc=(int)($room['pl'][$pid]['ct']??0);
   if($m!==''&&$now-$lc>600){$room['pl'][$pid]['ct']=$now;$room['chat'][]=['n'=>$room['pl'][$pid]['n'],'m'=>$m,'t'=>$now];$room['chat']=array_slice($room['chat'],-30);}
  }elseif($a==='fin'){
   $room['pl'][$pid]['fin']=1;$chkFin();
  }elseif($a==='reset'&&$room['host']===$pid){
   $toLobby();
  }elseif($a==='leave'){
   unset($room['pl'][$pid]);
  }
 }else{$out=['err'=>isset($room['ban'][$pid])?'Removed by host':'Not in room'];}
 $js=json_encode($room,$JF);
 if($js!==false){ftruncate($fh,0);rewind($fh);fwrite($fh,$js);fflush($fh);}
 flock($fh,LOCK_UN);fclose($fh);
 if($a==='leave'&&empty($room['pl']))@unlink($f);
 echo json_encode($out,$JF);exit;
}

// BULLET BLITZ PRO - single file game. Leaderboard file: scores.txt (auto-created). Format: name|kills|coins|region|mode
$file = __DIR__ . '/scores.txt';
$regions = ['Bihar','Delhi','Uttar Pradesh','Jharkhand','West Bengal','Maharashtra','Punjab','Rajasthan','Tamil Nadu','Karnataka','Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['score'])) {
    $name = preg_replace('/[^\p{L}\p{N} _\-]/u', '', (string)($_POST['name'] ?? ''));
    $name = trim(mb_substr($name, 0, 12));
    if ($name === '') $name = 'Player';
    $score = max(0, min(99, (int)$_POST['score']));
    $coins = max(0, min(5000, (int)($_POST['coins'] ?? 0)));
    $region = in_array($_POST['region'] ?? '', $regions, true) ? $_POST['region'] : 'Other';
    $mode = (($_POST['mode'] ?? '') === 'cs') ? 'cs' : 'br';
    @file_put_contents($file, "$name|$score|$coins|$region|$mode\n", FILE_APPEND | LOCK_EX);
    header('Content-Type: application/json');
    echo '{"ok":true}';
    exit;
}
$all = [];
if (is_file($file)) {
    foreach (array_slice(@file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [], -2000) as $l) {
        $p = explode('|', $l);
        if (count($p) >= 3) $all[] = [$p[0], (int)$p[1], (int)$p[2], $p[3] ?? 'Other', $p[4] ?? 'br'];
    }
    usort($all, fn($a, $b) => [$b[1], $b[2]] <=> [$a[1], $a[2]]);
    $all = array_slice($all, 0, 400);
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover">
<title>BULLET BLITZ 3D</title>
<style>
*{box-sizing:border-box;user-select:none;-webkit-user-select:none;-webkit-tap-highlight-color:transparent}
html,body{margin:0;height:100%;overflow:hidden;background:#0a0f0a;color:#e8ffe8;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;touch-action:none}
canvas{position:fixed;inset:0;width:100%;height:100%}
.hd{font-family:Impact,Arial Narrow Bold,system-ui;letter-spacing:1px}
#hud{position:fixed;inset:0;pointer-events:none;display:none}
.glass{background:#0b140bb8;border:1px solid #ffffff22;border-radius:12px;backdrop-filter:blur(4px)}
#bars{position:absolute;left:calc(10px + env(safe-area-inset-left));top:8px;width:210px;padding:6px}
.bar{height:16px;border-radius:8px;background:#0008;overflow:hidden;position:relative}.bar i{display:block;height:100%;width:100%;transition:width .15s}
#hp i{background:linear-gradient(90deg,#1b8e22,#39ff14)}#ar{height:7px;margin-top:4px}#ar i{background:#42a5f5}
.bar b{position:absolute;inset:0;text-align:center;font:700 11px/16px system-ui;text-shadow:0 0 3px #000}
#chips{display:flex;gap:6px;margin-top:5px;font:700 12px system-ui}
#top{position:absolute;left:50%;top:8px;transform:translateX(-50%);padding:5px 16px;text-align:center;color:#ffd400;font:700 13px system-ui;white-space:nowrap}#top small{display:block;color:#e8ffe8;font-weight:500}
#mm{position:absolute;right:calc(10px + env(safe-area-inset-right));top:8px;width:104px;height:104px;border-radius:50%;border:2px solid #39ff14aa;background:#0007}
#cross{position:absolute;left:50%;top:50%;width:18px;height:18px;margin:-9px;border:2px solid #fffa;border-radius:50%}
#hm{position:absolute;left:50%;top:50%;font-size:28px;color:#fff;transform:translate(-50%,-50%);opacity:0}
#flash{position:absolute;inset:0;background:radial-gradient(transparent 45%,#f00a);opacity:0;transition:opacity .3s}
#note{position:fixed;left:50%;top:64px;transform:translateX(-50%);font:20px Impact,system-ui;text-shadow:0 0 10px #39ff14,0 2px 4px #000;opacity:0;transition:opacity .4s;pointer-events:none;white-space:nowrap;z-index:5}
#slots{position:fixed;left:50%;bottom:calc(8px + env(safe-area-inset-bottom));transform:translateX(-50%);display:none;gap:6px;z-index:6}
#slots button{width:82px;height:44px;border-radius:10px;border:2px solid #cfd8dc;background:#0b140bcc;color:#e8ffe8;font:13px Impact}
#slots button.on{background:#1b3a1f;transform:translateY(-4px)}#slots small{display:block;font:11px system-ui;color:#ffd400}
.b{position:fixed;z-index:6;border-radius:50%;border:2px solid #fff8;background:#0b140baa;color:#fff;font:700 13px system-ui;display:none;touch-action:none}
#fire{right:calc(22px + env(safe-area-inset-right));bottom:calc(26px + env(safe-area-inset-bottom));width:88px;height:88px;border-color:#ff3b3b;background:#ff3b3b44;font-size:18px}
#jump{right:130px;bottom:30px;width:58px;height:58px;border-color:#00e5ff}#heal{right:128px;bottom:98px;width:48px;height:48px;border-color:#39ff14;font-size:20px}
#runb{left:calc(20px + env(safe-area-inset-left));bottom:140px;width:56px;height:56px;border-color:#ffd400}
#glooB{right:200px;bottom:30px;width:54px;height:54px;border-color:#7fd8ff;font-size:22px}#lockB{right:calc(40px + env(safe-area-inset-right));bottom:124px;width:54px;height:54px;border-color:#ff3b3b;font-size:20px}
#carB{right:200px;bottom:96px;width:54px;height:54px;border-color:#ffd400;font-size:22px}
#modal.wd{background:none;justify-content:flex-end}.wd .mbox{max-width:350px}
#scope{position:fixed;inset:0;z-index:2;display:none;pointer-events:none;background:radial-gradient(circle at 50% 50%,transparent 0,transparent 34vh,#000 34.5vh)}
#scope:before,#scope:after{content:'';position:absolute;background:#000;left:50%;top:50%;transform:translate(-50%,-50%)}#scope:before{width:2px;height:68vh}#scope:after{height:2px;width:68vh}
#scope i{position:absolute;left:50%;top:50%;width:6px;height:6px;margin:-3px;border-radius:50%;background:#f33;z-index:1}
#scopeB{right:40px;bottom:186px;width:54px;height:54px;border-color:#4fc3f7;font-size:20px}
#dn{position:fixed;inset:0;pointer-events:none;z-index:4}.dn{position:absolute;font:700 22px Impact,system-ui;color:#fff;text-shadow:0 0 4px #000,0 2px 3px #000;animation:fl .9s ease-out forwards;transform:translate(-50%,0)}.dn.hs{color:#ff2020;font-size:36px;text-shadow:0 0 10px #f00,0 0 3px #000}.dn.me{color:#ff7b7b;font-size:20px}
@keyframes fl{0%{opacity:1;margin-top:0}20%{margin-top:-18px}100%{opacity:0;margin-top:-90px}}
#muteB{position:fixed;z-index:30;left:10px;bottom:10px;width:38px;height:38px;border-radius:50%;border:1px solid #fff6;background:#0b140bcc;color:#fff;font-size:17px}
#grB{right:270px;bottom:30px;width:54px;height:54px;border-color:#ffb300;font-size:22px}
#feed{position:fixed;left:calc(10px + env(safe-area-inset-left));top:84px;z-index:4;pointer-events:none;font:600 11px system-ui;text-shadow:0 1px 3px #000;display:flex;flex-direction:column;gap:2px}#feed div{background:#0008;padding:2px 7px;border-radius:6px;width:fit-content}
#gsel{position:fixed;bottom:10px;left:50%;transform:translateX(-50%);display:flex;gap:6px;flex-wrap:wrap;justify-content:center;z-index:10;max-width:60vw}#start[style*='none']~#gsel,#start[style*='hidden']~#gsel{display:none}
#gsel button{padding:7px 11px;border-radius:10px;border:1px solid #2a4a2a;background:#0d1a0dcc;color:#e8ffe8;font:700 12px system-ui}#gsel button.on{border-color:#ffd400;color:#ffd400;background:#2a2608cc}#gsel small{display:block;font-size:10px;color:#ffd400}
#start{background:linear-gradient(90deg,#0a0f0aee 0%,#0a0f0a22 32%,#0a0f0a22 68%,#0a0f0aee 100%)}.lob{max-width:none;justify-content:space-between;align-items:flex-start;flex-wrap:nowrap;gap:10px}.lob .card{flex:0 0 min(340px,38vw);max-width:none}
#buy{position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:12;padding:12px;display:none;max-width:420px;width:92vw;max-height:88vh;overflow:auto;text-align:center}
#buyB{right:270px;bottom:96px;width:54px;height:54px;border-color:#ffd400;font-size:22px}
#start{display:flex;flex-direction:column;justify-content:space-between;align-items:stretch;padding:8px 10px;overflow:hidden;background:linear-gradient(180deg,#0a0f0acc 0%,#0a0f0a11 22%,#0a0f0a11 66%,#0a0f0aee 100%)}
#ltop{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}#prof{display:flex;gap:8px;align-items:center;padding:6px 8px}
#av{font-size:30px;width:46px;height:46px;border-radius:50%;background:#1b3a1f;display:flex;align-items:center;justify-content:center;border:2px solid #ffd400}
#prof input{width:130px;padding:4px 6px;font-size:14px;text-align:left}#prof select{width:84px;padding:4px;font-size:12px}
#prk{font:700 12px system-ui;margin-top:3px}#prk .pb{height:6px;border-radius:4px;background:#000a;margin-top:3px;overflow:hidden}#prk .pb i{display:block;height:100%;background:#ffd400}
#ltr{display:flex;gap:8px;align-items:center}#curr{display:flex;gap:12px;padding:8px 12px;font:700 14px system-ui}
.ib{padding:8px 10px;border-radius:10px;border:1px solid #fff4;background:#0b140bcc;color:#fff;font:700 12px system-ui}
#rail{position:absolute;left:10px;top:78px;display:flex;flex-direction:column;gap:7px}
.rb{width:90px;padding:7px 4px;border-radius:12px;border:1px solid #ffd40088;background:linear-gradient(180deg,#2a2408ee,#0b140bee);color:#ffd400;font:700 10px system-ui}.rb i{display:block;font-size:22px;font-style:normal}
#lbot{display:flex;justify-content:space-between;align-items:flex-end;gap:10px}#modes{display:flex;gap:8px;flex:1;max-width:780px}
.mt{flex:1;padding:9px 4px;border-radius:12px;border:2px solid #2a4a2a;background:#0b140bcc;color:#e8ffe8;text-align:center}.mt b{display:block;font:700 12px system-ui}.mt small{font-size:10px;color:#9bbf9b}
.mt.on{border-color:#ffd400;background:linear-gradient(180deg,#3a3208ee,#1b1604ee);box-shadow:0 0 14px #ffd40066}
#play.btn{padding:12px 28px;font-size:26px;white-space:nowrap}
.itabs{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:8px}.itabs button{flex:1;padding:7px 4px;border-radius:8px;border:1px solid #2a4a2a;background:#0d1a0d;color:#e8ffe8;font:700 11px system-ui}.itabs button.on{border-color:#ffd400;color:#ffd400}
.igrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:8px}
.ic{padding:8px 4px;border-radius:10px;border:2px solid #455a64;background:linear-gradient(180deg,#16222b,#0b140b);text-align:center;position:relative;color:#e8ffe8}.ic i{display:block;font-size:30px;font-style:normal}.ic b{display:block;font:700 12px system-ui}.ic small{display:block;font-size:10px;color:#9bbf9b}
.ic.r2{border-color:#1e88e5}.ic.r3{border-color:#8e24aa}.ic.r4{border-color:#ffb300;box-shadow:0 0 10px #ffb30055}.ic.lk{opacity:.5;filter:grayscale(.8)}.ic.eq{outline:2px solid #39ff14}.ic em{position:absolute;top:2px;right:4px;font-size:10px;color:#39ff14;font-style:normal}
#gsel{display:none!important}
.b{opacity:var(--bo,1)}.b.sel{outline:3px dashed #ffd400}
#ctlbar{position:fixed;left:50%;bottom:6px;transform:translateX(-50%);z-index:40;display:none;gap:8px;align-items:center;padding:6px 10px;flex-wrap:wrap;justify-content:center;max-width:96vw;font:12px system-ui}#ctlbar input[type=range]{width:86px;touch-action:auto;vertical-align:middle}
#vig{position:fixed;inset:0;pointer-events:none;z-index:1;background:radial-gradient(ellipse at center,transparent 62%,#0007 100%)}
#hbar{height:5px;margin-top:3px;border-radius:3px;background:#0008;overflow:hidden;display:none}#hbar i{display:block;height:100%;width:0;background:#39ff14}
.pc{padding:8px;border:1px solid #2a4a2a;border-radius:10px;margin-bottom:8px;text-align:left;background:#0b140bcc}.ph{display:flex;gap:8px;align-items:baseline;flex-wrap:wrap}.ph span{margin-left:auto;font-size:11px}.pg{display:grid;grid-template-columns:repeat(2,1fr);gap:2px 10px;font-size:12px;margin:6px 0}.pa{display:flex;gap:6px;flex-wrap:wrap}.pa button{padding:5px 10px;border-radius:8px;border:1px solid #ffd400;background:#16140a;color:#ffd400;font:700 12px system-ui}
#toastb{position:fixed;left:50%;top:70px;transform:translateX(-50%);z-index:45;display:none;padding:10px 14px;font:13px system-ui}#toastb button{margin-left:8px;padding:4px 10px;border-radius:8px;border:0;background:#39ff14;color:#031003;font-weight:700}
#srch{width:150px;padding:6px 8px;font-size:13px;text-align:left;align-self:flex-start;margin-top:6px}#ltop{flex-wrap:wrap}
#rot{position:fixed;inset:0;z-index:60;background:#0a0f0a;display:none;flex-direction:column;align-items:center;justify-content:center;gap:10px;font:700 24px Impact,system-ui;color:#39ff14;text-align:center}
@media (orientation:portrait) and (pointer:coarse){#rot{display:flex}}
#emb{right:calc(10px + env(safe-area-inset-right));top:120px;width:42px;height:42px;font-size:20px;border-color:#ff2bd6;display:none}
#emw{position:fixed;right:60px;top:114px;z-index:8;display:none;grid-template-columns:repeat(3,48px);gap:6px;padding:8px}
#emw button{font-size:24px;background:#0b140b;border:1px solid #2a4a2a;border-radius:10px;height:46px}
#jb{position:fixed;width:110px;height:110px;margin:-55px;border-radius:50%;border:2px solid #fff5;display:none;z-index:3;pointer-events:none}
#jk{position:absolute;left:35px;top:35px;width:40px;height:40px;border-radius:50%;background:#fff7}
.ov{position:fixed;inset:0;z-index:9;display:flex;align-items:center;justify-content:center;background:radial-gradient(circle at 50% 20%,#12301acc,#0a0f0aee 75%);padding:12px;overflow:auto}
.ov,.ov *{touch-action:pan-y}input,select{touch-action:auto}
.lob{display:flex;gap:14px;max-width:880px;width:100%;flex-wrap:wrap;justify-content:center}
.card{flex:1 1 300px;max-width:420px;padding:14px;display:flex;flex-direction:column;gap:9px;align-items:stretch;text-align:center}
h1{margin:0;font-size:clamp(30px,8vw,52px);color:#39ff14;text-shadow:0 0 18px #39ff14;line-height:1}h1 span{color:#ff2bd6;text-shadow:0 0 18px #ff2bd6}
.sub{color:#8fbf8f;font-size:12px;margin:0}
input,select{font:600 16px system-ui;padding:9px;border-radius:10px;border:1px solid #39ff1488;background:#0d1a0d;color:#fff;text-align:center;user-select:text}
.seg{display:flex;gap:6px}.seg button,.tabs button{flex:1;padding:9px 6px;border-radius:10px;border:1px solid #2a4a2a;background:#0d1a0d;color:#e8ffe8;font:700 13px system-ui}
.seg button.on,.tabs button.on{border-color:#ffd400;color:#ffd400;background:#2a2608}
.btn{font:24px Impact,system-ui;padding:10px 20px;border-radius:14px;border:0;background:#39ff14;color:#031003;box-shadow:0 0 22px #39ff1488}
.btn2{padding:8px 14px;border-radius:10px;border:1px solid #ffd400;background:#16140a;color:#ffd400;font:700 13px system-ui}
.tabs{display:flex;gap:6px}
#curr{display:flex;justify-content:space-between;font:700 14px system-ui}
#rk{padding:8px;border-radius:10px;background:#0006;font:700 14px system-ui}#rk .pb{height:8px;border-radius:5px;background:#000a;margin-top:6px;overflow:hidden}#rk .pb i{display:block;height:100%;background:#ffd400}
table{border-collapse:collapse;font-size:12px;width:100%}td,th{padding:4px 6px;border-bottom:1px solid #1e3a1e}th{color:#ffd400}td:nth-child(2){text-align:left;color:#39ff14}
#modal{display:none;z-index:20;align-items:flex-start;overflow:auto}.mbox{max-width:560px;width:100%;margin:auto;padding:14px;text-align:center}.mbox h2{font-size:20px}#modal.wd .mbox{margin:auto 0 auto auto}
.pr{display:flex;align-items:center;gap:8px;padding:6px 8px;border-bottom:1px solid #1e3a1e;font-size:12px}.pr>*{flex:1}.pr button{flex:0 0 auto;padding:5px 10px;border:0;border-radius:8px;background:#ffd400;color:#1a1400;font:700 12px system-ui}
.pr.lk{opacity:.5}
#over{display:none;z-index:10;flex-direction:column;gap:10px;text-align:center}
@media (max-height:520px){h1{font-size:30px}.card{padding:9px;gap:6px}.btn{font-size:20px;padding:7px}#hud #mm{width:84px;height:84px}#emb{top:98px}}
#sbd{position:fixed;left:50%;top:54px;transform:translateX(-50%);z-index:35;display:none;padding:8px 12px;max-width:94vw;max-height:80vh;overflow:auto;min-width:300px}
#sbd table{font-size:12px}#sbd td:nth-child(2){color:#e8ffe8}#sbd tr.me td{color:#ffd400;font-weight:700}#sbd tr.dd td{opacity:.45}
.hdir{position:fixed;left:50%;top:50%;width:0;height:0;z-index:4;pointer-events:none;animation:hdf .9s ease-out forwards}.hdir i{position:absolute;left:-16px;top:-150px;width:0;height:0;border-left:16px solid transparent;border-right:16px solid transparent;border-bottom:30px solid #ff2b2b;filter:drop-shadow(0 0 6px #f00)}
@keyframes hdf{0%{opacity:1}100%{opacity:0}}
#vig.low{animation:lowp 1.1s infinite}@keyframes lowp{0%,100%{background:radial-gradient(ellipse at center,transparent 56%,#f002 100%)}50%{background:radial-gradient(ellipse at center,transparent 38%,#f005 100%)}}
#qcw{position:fixed;right:60px;top:166px;z-index:8;display:none;grid-template-columns:repeat(2,132px);gap:6px;padding:8px}#qcw button{font:700 12px system-ui;background:#0b140b;border:1px solid #2a4a2a;border-radius:10px;height:40px;color:#e8ffe8}
#qcb{right:calc(10px + env(safe-area-inset-right));top:168px;width:42px;height:42px;font-size:18px;border-color:#4fc3f7}
#sbB{right:calc(10px + env(safe-area-inset-right));top:218px;width:42px;height:42px;font-size:18px;border-color:#ffd400}
#rcb{position:fixed;left:50%;top:108px;transform:translateX(-50%);z-index:46;display:none;padding:6px 14px;font:700 12px system-ui;color:#ffd400}
#sxe{position:fixed;left:50%;top:10px;transform:translateX(-50%);z-index:80;display:none;padding:4px;background:#000c;border-radius:10px}#sxe input{width:190px;padding:6px 8px;font-size:14px;letter-spacing:2px;background:#050805;border:1px solid #223}
.rt{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:8px 0}.rt>div{padding:6px;border-radius:10px;background:#0006;border:1px solid #2a4a2a}.rt h4{margin:0 0 4px;font:700 13px system-ui}
.sl{display:flex;align-items:center;gap:6px;padding:4px 6px;margin:3px 0;border-radius:8px;background:#0b140bcc;font-size:12px;min-height:30px;text-align:left}.sl.em{opacity:.35;justify-content:center}.sl b{flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.sl .btn2{padding:2px 8px;font-size:11px}
.rdy{font-size:11px;padding:1px 6px;border-radius:6px;background:#2a2a2a;white-space:nowrap}.rdy.on{background:#1b5e20;color:#b9f6ca}
.chat{height:90px;overflow:auto;text-align:left;font-size:12px;padding:6px;border-radius:8px;background:#0007;margin:8px 0 6px;user-select:text;-webkit-user-select:text}.chat div{margin:1px 0;word-break:break-word}.chat b{color:#ffd400}
@media (max-height:520px){#qcb{top:146px}#sbB{top:194px}#qcw{top:144px}}
/* ---- UI polish ---- */
*{scrollbar-width:thin;scrollbar-color:#2a4a2a transparent}
.glass{background:linear-gradient(180deg,#14221ccc,#0a120dcc);border:1px solid #ffffff2a;box-shadow:0 6px 22px #0008,inset 0 1px 0 #ffffff18;backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px)}
.mbox{background:linear-gradient(180deg,#14221cf2,#0a120df2);border:1px solid #39ff1433;border-radius:18px;box-shadow:0 12px 50px #000b,0 0 30px #39ff1418}
.hd{text-shadow:0 2px 0 #0008,0 0 12px #39ff1422}
.btn{background:linear-gradient(180deg,#6dff4a,#2fd813);box-shadow:0 4px 0 #1a8a0a,0 0 26px #39ff1477;transition:transform .12s,box-shadow .12s;letter-spacing:1px}.btn:active{transform:translateY(3px);box-shadow:0 1px 0 #1a8a0a,0 0 18px #39ff1499}
#play.btn{animation:pplay 2.2s ease-in-out infinite}@keyframes pplay{0%,100%{box-shadow:0 4px 0 #1a8a0a,0 0 22px #39ff1466}50%{box-shadow:0 4px 0 #1a8a0a,0 0 42px #39ff14dd}}
.btn2{background:linear-gradient(180deg,#2a2610,#16140a);box-shadow:0 2px 0 #7a6600;transition:transform .1s}.btn2:active{transform:translateY(2px);box-shadow:none}
.seg button,.itabs button,.mt,.rb,.ib,.ic,.pr button{transition:transform .12s,box-shadow .2s,border-color .2s,background .2s}
.mt:active,.rb:active,.ic:active,.seg button:active{transform:scale(.96)}
.mt{background:linear-gradient(180deg,#14221c,#0a120d)}
.pr{background:#0b140b66;border:1px solid #1e3a1e;border-radius:10px;margin:4px 0;padding:8px 10px}.pr b{color:#e8ffe8}.pr span{color:#9bbf9b}
.pr.bnd{background:linear-gradient(90deg,#2a2408aa,#0b140b88);border-color:#ffd40066}.pr.bnd b{color:#ffd400}
.bar{box-shadow:inset 0 0 0 1px #ffffff22,0 2px 6px #0008}#hp i:after{content:'';display:block;height:45%;background:#ffffff30;border-radius:8px}
#cross{border-color:#ffffffd0;box-shadow:0 0 0 1px #0007,inset 0 0 0 1px #0005}#cross:after{content:'';position:absolute;left:50%;top:50%;width:3px;height:3px;margin:-1.5px;border-radius:50%;background:#fff;box-shadow:0 0 3px #000}
#mm{box-shadow:0 0 14px #39ff1455,inset 0 0 12px #0008}
#slots button{background:linear-gradient(180deg,#16241a,#0a120d);box-shadow:0 3px 8px #0009;transition:transform .12s,box-shadow .12s}#slots button.on{border-color:#ffd400;box-shadow:0 0 14px #ffd40088}
.b{backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px);box-shadow:0 0 10px #0009,inset 0 0 12px #ffffff14}.b:active{transform:scale(.92)}
#fire{background:radial-gradient(circle,#ff6a6a66,#ff3b3b33);box-shadow:0 0 22px #ff3b3b66,inset 0 0 18px #ff3b3b55}
.b.on{background:#00e5ff55!important;box-shadow:0 0 16px #00e5ffaa}
#arB{left:calc(86px + env(safe-area-inset-left));bottom:140px;width:56px;height:56px;border-color:#00e5ff;font-size:11px}
#top{background:linear-gradient(180deg,#1a2a1ccc,#0a120dcc)}
#note{font-size:22px;letter-spacing:1px}
/* ---- artwork wiring ---- */
html{background:#0a1a10 url(assets/lobby_background.webp) center/cover no-repeat fixed}body{background:transparent!important}
#boot{position:fixed;inset:0;z-index:120;background:#06110a;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;transition:opacity .6s}#boot.out{opacity:0;pointer-events:none}
#boot>img.bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
#boot .bt{position:relative;width:min(420px,80vw);margin-bottom:6vh;text-align:center;color:#e8ffe8;font:700 13px system-ui;text-shadow:0 2px 6px #000}
#boot .lg{width:84px;height:84px;border-radius:20px;box-shadow:0 0 30px #39ff1488;margin-bottom:8px}
#boot .bb{height:8px;border-radius:6px;background:#0008;overflow:hidden;margin:8px 0;border:1px solid #39ff1455}#boot .bb i{display:block;height:100%;width:0;background:linear-gradient(90deg,#39ff14,#ffd400);transition:width .25s}#boot .bp{font-size:15px;margin:2px 0 6px}#boot .bp span:first-child{color:#ffd400;font-size:18px}
img.ai{-webkit-user-drag:none;user-select:none}
.cc,.ci{height:16px;width:16px;vertical-align:-3px}.cc{margin-right:2px}
.ic i img.ai{width:100%;height:70px;object-fit:contain}
.pr img.th{width:54px;height:54px;object-fit:contain;flex:none}
.pr img.bi{width:80px;height:104px;object-fit:cover;border-radius:8px;flex:none}
img.shb,img.bn{width:100%;border-radius:12px;margin:0 0 8px;display:block;max-height:170px;object-fit:cover}
.seg button img.wi{display:block;margin:0 auto 2px;width:44px;height:44px;object-fit:contain}
.b img.ai{position:absolute;inset:12%;width:76%;height:76%;object-fit:contain;pointer-events:none}
#av img.ai{width:100%;height:100%;object-fit:cover;object-position:top;border-radius:50%}
img.rk{height:22px;width:22px;vertical-align:middle;margin-right:4px}#prk{cursor:pointer}
img.rbig{width:120px;height:120px;object-fit:contain}
.rl.me{border-color:#ffd400}.rrow{display:flex;gap:4px;flex-wrap:wrap;flex:1}.rc img{width:34px;height:34px}.rc.off{opacity:.35;filter:grayscale(.8)}.rc.cur{filter:drop-shadow(0 0 6px #ffd400)}
.mgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px}.mcard{border-radius:10px;overflow:hidden;background:#0b140b;border:1px solid #2a4a2a}.mcard img{width:100%;height:84px;object-fit:cover;display:block}.mcard b{display:block;padding:4px 6px;font-size:12px}
#poiC{position:fixed;left:50%;top:104px;transform:translate(-50%,-20px);z-index:30;display:flex;gap:10px;align-items:center;padding:6px 14px 6px 6px;border-radius:12px;opacity:0;pointer-events:none;transition:opacity .35s,transform .35s;color:#e8ffe8;background:#0b140bd9;border:1px solid #39ff1455}#poiC.show{opacity:1;transform:translate(-50%,0)}#poiC img{width:92px;height:52px;object-fit:cover;border-radius:8px}#poiC small{display:block;font-size:9px;color:#9bbf9b;letter-spacing:1px}#poiC b{font-size:15px}
#clashS{position:fixed;left:50%;top:30%;z-index:40;opacity:0;pointer-events:none;transform:translate(-50%,-50%)}#clashS.show{animation:cpop 2.6s ease-out forwards}#clashS img{width:min(70vw,520px);display:block}
@keyframes cpop{0%{opacity:0;transform:translate(-50%,-50%) scale(.5)}12%{opacity:1;transform:translate(-50%,-50%) scale(1.06)}20%{transform:translate(-50%,-50%) scale(1)}80%{opacity:1}100%{opacity:0;transform:translate(-50%,-50%) scale(1)}}
#callout{position:fixed;left:50%;top:150px;z-index:30;display:flex;gap:10px;align-items:center;padding:6px 14px 6px 8px;border-radius:12px;opacity:0;pointer-events:none;transform:translate(-50%,-14px);transition:opacity .25s,transform .25s;background:#0b140bdd;border:1px solid #ffd40088;color:#e8ffe8}#callout.show{opacity:1;transform:translate(-50%,0)}#callout img{width:48px;height:48px;object-fit:contain}#callout b{display:block;font-size:11px;color:#ffd400}#callout span{font-size:14px;font-weight:700}
.clo{width:min(80vw,420px);display:block;margin:0 auto 6px}
#qcw button{display:flex;align-items:center;gap:6px;justify-content:flex-start;padding:0 6px;text-align:left}#qcw button img{width:30px;height:30px;object-fit:contain;flex:none}
#emw button img{width:44px;height:44px;object-fit:contain}
.gs{height:20px;width:auto;max-width:56px;object-fit:contain;display:block;margin:0 auto -2px}#gsel button img.gs{height:26px;max-width:70px}
.mt[data-m=cs],.mt[data-m=csq]{background:linear-gradient(180deg,#000a,#000d),url(assets/clash_squad_tile.webp) center/cover}
img.logo{width:56px;height:56px;border-radius:14px;display:block;margin:0 auto 6px}

/* ---- missions / revive / rail ---- */
#rail{bottom:96px;overflow-y:auto;scrollbar-width:none;padding-bottom:4px}#rail::-webkit-scrollbar{display:none}.rb{position:relative;flex:none}
.rb.dot:after{content:"";position:absolute;top:4px;right:6px;width:10px;height:10px;border-radius:50%;background:#ff3b3b;box-shadow:0 0 6px #f00}
.lgrid{display:grid;grid-template-columns:repeat(7,1fr);gap:4px;margin:6px 0}.lg{border:1px solid #2a4a2a;border-radius:8px;padding:4px 2px;text-align:center;font-size:10px;background:#0b140b88}.lg.now{border-color:#ffd400;box-shadow:0 0 10px #ffd40088}.lg.got{opacity:.5;background:#1b5e2088}.lg small{display:block;color:#9bbf9b}
.mbar{flex:1 1 90px;height:6px;border-radius:4px;background:#0008;overflow:hidden;min-width:70px}.mbar i{display:block;height:100%;background:linear-gradient(90deg,#39ff14,#ffd400)}
#reviveB{left:50%;bottom:110px;transform:translateX(-50%);width:auto;height:auto;padding:12px 18px;border-radius:14px;border-color:#39ff14;font-size:14px;color:#b9f6ca;z-index:12}
#revp{position:fixed;left:50%;bottom:92px;width:220px;height:8px;transform:translateX(-50%);background:#0009;border-radius:6px;overflow:hidden;display:none;z-index:12}#revp i{display:block;height:100%;width:0;background:#39ff14}
@media (max-height:520px){.rb{padding:3px 2px;border-radius:10px;width:84px}#rail{gap:5px}}
/* ---- settings / profile ---- */
#cross{width:var(--cs,18px);height:var(--cs,18px);margin:calc(var(--cs,18px)/-2);border-color:var(--cc,#ffffffd0)}
.pr.lk{opacity:.5}
/* ---- ability button ---- */
#abB{left:calc(152px + env(safe-area-inset-left));bottom:140px;width:60px;height:60px;border-color:#00e5ff;background:conic-gradient(#000b var(--p,0%),#0b140bcc 0)}
#abB span,#abB b{position:absolute;inset:0;display:flex;align-items:center;justify-content:center}#abB b{font-size:20px;color:#fff;text-shadow:0 0 5px #000;background:#0006;border-radius:50%}
</style><link rel="manifest" href="manifest.webmanifest"><meta name="theme-color" content="#0b140b"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><link rel="icon" type="image/webp" href="assets/app_icon_64.webp"><link rel="apple-touch-icon" href="assets/app_icon_192.webp"></head><body>
<div id="boot"><img class="bg" src="assets/loading_screen.webp" alt="" onerror="this.remove()"><div class="bt"><img class="lg" src="assets/app_icon.webp" alt="" onerror="this.remove()"><div>BULLET BLITZ 3D</div><div class="bb"><i id="bpb"></i></div><div class="bp"><span id="bpp">0%</span> · <span id="bpt">Connecting…</span></div><small>Tip: press X (or the AUTO button) to auto-run</small></div></div>
<div id="fps" style="position:fixed;left:54px;bottom:18px;z-index:30;font:11px monospace;color:#9f9;pointer-events:none"></div><button id="muteB">🔊</button><div id="hud"><div id="bars" class="glass"><div id="hp" class="bar"><i></i><b></b></div><div id="ar" class="bar"><i></i></div><div id="hbar"><i></i></div><div id="chips"><span id="ki"></span><span id="arc"></span><span id="mkc"></span></div></div>
<div id="top" class="glass"><b id="zt"></b><small id="al"></small></div><canvas id="mm" width="208" height="208"></canvas><div id="cross"></div><div id="hm">✖</div><div id="flash"></div></div>
<div id="scope"><i></i></div><div id="feed"></div><div id="buy" class="glass"><div id="buyh" class="hd" style="color:#ffd400;font-size:22px">🛒 BUY MENU · 🪙 ∞</div><div id="buyl"></div><button class="btn2" id="buyx" style="margin-top:8px">CLOSE</button></div><button id="specb" class="ib" style="position:fixed;left:50%;top:62px;transform:translateX(-50%);z-index:7;display:none">👁 Spectating</button><div id="ctlbar" class="glass"><span id="ctlname">Tap a button · drag to move</span><label>Size <input type="range" id="ctlsz" min="60" max="200" value="100"></label><label>Opacity <input type="range" id="ctlop" min="30" max="100" value="100"></label><label>Look speed <input type="range" id="ctlse" min="50" max="200" value="100"></label><label>Aim assist <select id="ctlaim"><option value="0">Light</option><option value="1" selected>Normal</option><option value="2">Strong</option></select></label><button class="btn2" id="ctlrs">Reset</button><button class="btn2" id="ctlsv">Save</button></div><div id="vig"></div><div id="toastb" class="glass"></div><div id="dn"></div><div id="note"></div><div id="poiC"></div><button class="b" id="reviveB">💚 HOLD TO REVIVE (Y)</button><div id="revp"><i></i></div><div id="clashS"></div><div id="callout"></div><div id="slots"></div><div id="jb"><div id="jk"></div></div><div id="emw" class="glass"></div><div id="qcw" class="glass"></div><div id="sbd" class="glass"></div><div id="rcb" class="glass">📡 Reconnecting…</div><div id="sxe"><input id="sxi" type="password" autocomplete="off" spellcheck="false" maxlength="48"></div>
<button class="b" id="fire">FIRE</button><button class="b" id="jump">JUMP</button><button class="b" id="runb">RUN</button><button class="b" id="arB">AUTO</button><button class="b" id="abB"></button><button class="b" id="heal">🩹</button><button class="b" id="emb">😀</button><button class="b" id="qcb">💬</button><button class="b" id="sbB">📊</button><button class="b" id="carB">🚗</button><button class="b" id="scopeB">🔭</button><button class="b" id="grB">💣</button><button class="b" id="buyB">🛒</button><button class="b" id="glooB">🧊</button><button class="b" id="lockB">🎯</button><div id="rot"><div style="font-size:60px">📱↻</div>Rotate your phone<br>to LANDSCAPE</div>
<div id="start" class="ov">
 <div id="ltop"><div id="prof" class="glass"><div id="av">🧑</div><div><input id="nm" maxlength="12" placeholder="Your name" autocomplete="off"><div id="prk"></div><div id="nmwarn" style="color:#ff8a80;font:11px system-ui"></div></div><select id="rg"></select></div>
  <input id="srch" placeholder="🔍 Search player…" autocomplete="off" maxlength="12">
  <div id="ltr"><span id="curr" class="glass"></span><button id="bDiff" class="ib">☠ Normal</button><button id="bCtl" class="ib">🎮 Controls</button><button id="bGfx" class="ib">⚙ Auto</button><button id="bHelp" class="ib">❓</button><button id="musB" class="ib">🎵 Music</button><button id="setB" class="ib">🛠 Settings</button><button id="installB" class="ib" style="display:none">📲 Install</button></div></div>
 <div id="rail"><button class="rb" id="bPass"><i>🎫</i>ELITE PASS</button><button class="rb" id="bShop"><i>🛒</i>SHOP</button><button class="rb" id="bInv"><i>🎒</i>INVENTORY</button><button class="rb" id="bLead"><i>🏆</i>RANKING</button><button class="rb" id="bFriends"><i>👥</i>FRIENDS</button><button class="rb" id="bPro"><i>🏅</i>PROFILE</button><button class="rb" id="bMis"><i>🎯</i>MISSIONS</button><button class="rb" id="bMap"><i>🗺</i>MAPS</button></div>
 <div id="lbot"><div style="flex:1;max-width:780px"><button id="partyT" class="ib" style="margin-bottom:6px">👥 Party: OFF</button><div id="modes">
  <button class="mt on" data-m="br"><b>🏆 RANKED</b><small>Solo · 48 players</small></button>
  <button class="mt" data-m="squad"><b>🛡 RANKED SQUAD</b><small>You + 3 teammates</small></button>
  <button class="mt" data-m="cs"><b>⚔ CLASH SQUAD</b><small>4v4 rounds</small></button>
  <button class="mt" data-m="csq"><b>⚔ CS CUSTOM</b><small>4v4 · real players only</small></button>
  <button class="mt" data-m="custom"><b>🎮 CUSTOM</b><small>Rooms with friends</small></button></div></div>
  <button id="play" class="btn">START</button></div>
</div>
<div id="gsel"></div>
<div id="modal" class="ov"><div class="mbox glass"><h2 id="mt" class="hd" style="margin:0 0 6px;color:#ffd400">🎫 ELITE PASS</h2><div id="mbody"></div><button class="btn2" id="mx" style="margin-top:10px">CLOSE</button></div></div>
<div id="over" class="ov"><h1 id="ot" class="hd">BOOYAH!</h1><p id="os" style="font-size:17px;line-height:1.6;margin:0"></p><div class="seg" style="max-width:340px;width:100%"><button class="btn2" id="again" style="flex:2">▶ PLAY AGAIN</button><button class="btn2" id="toMenu">MENU</button></div></div>
<script>
window.onerror=function(m,u,l){if(!l||/^Script error/i.test(String(m)))return;var d=document.getElementById("err");if(!d){d=document.createElement("div");d.id="err";d.style.cssText="position:fixed;left:0;right:0;bottom:0;z-index:99;background:#400;color:#fff;font:12px monospace;padding:6px;white-space:pre-wrap";document.body.appendChild(d)}d.textContent+="JS error: "+m+" (line "+l+")\n"};
(function(){var U=["assets/three.min.js","https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js","https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js","https://unpkg.com/three@0.128.0/build/three.min.js"],i=0,started=false;
var bar=document.getElementById("bpb"),txt=document.getElementById("bpt"),pct=document.getElementById("bpp");window.__bpv=0;
window.__bp=function(p,t){p=Math.max(window.__bpv,Math.min(100,Math.round(p)));window.__bpv=p;if(bar)bar.style.width=p+"%";if(pct)pct.textContent=p+"%";if(t&&txt)txt.textContent=t};
function go(){if(started)return;started=true;__bp(94,"Starting game…");setTimeout(function(){window.__main()},30)}
function preload(cb){var CH=["rookie","nova","viper","titan","ghost","pulse","blaze","frost","samurai","cyber","zombie","golden"],ci=0;try{ci=parseInt(localStorage.getItem("bb3_char")||"0",10)||0}catch(e){}
 var L=["lobby_background","clash_squad_tile","app_icon","char_"+(CH[ci]||"rookie"),"item_gloo_wall","hud_coin","hud_diamond","hud_run","hud_auto_run","hud_medkit","hud_armor_plate","hud_grenade","hud_scope","hud_aim_lock","hud_scoreboard","hud_quick_chat","hud_buy_menu","emote_happy"],n=0,t=L.length,done=false;
 function fin(){if(!done){done=true;cb()}}setTimeout(fin,6000);
 function step(){n++;__bp(60+n/t*32,"Loading artwork… "+n+"/"+t);if(n>=t)fin()}
 L.forEach(function(f){var im=new Image();im.onload=im.onerror=step;im.src="assets/"+f+".webp"})}
function tags(k){if(k>=U.length){var e=document.getElementById("bpt");if(e)e.textContent="Could not load the game engine. Check your internet and reload.";return}var s=document.createElement("script");s.src=U[k];s.onload=function(){preload(go)};s.onerror=function(){tags(k+1)};document.head.appendChild(s)}
function load(){if(i>=U.length){tags(0);return}var u=U[i++],x;try{x=new XMLHttpRequest();x.open("GET",u);x.responseType="blob";x.timeout=25000}catch(e){load();return}
 x.onprogress=function(e){if(e.lengthComputable)__bp(e.loaded/e.total*55,"Downloading game engine…");else __bp(Math.min(50,window.__bpv+2),"Downloading game engine…")};
 x.onerror=x.ontimeout=function(){load()};
 x.onload=function(){if(x.status!==200){load();return}var s=document.createElement("script");s.src=URL.createObjectURL(x.response);s.onload=function(){__bp(58,"Loading artwork…");preload(go)};s.onerror=function(){load()};document.head.appendChild(s)};x.send()}
window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();window.__dip=e;var b=document.getElementById("installB");if(b)b.style.display=""});
if("serviceWorker"in navigator&&location.protocol.indexOf("http")===0)window.addEventListener("load",function(){navigator.serviceWorker.register("sw.js").catch(function(){})});
window.__nx=load})();
window.__main=function(){
(()=>{"use strict";
let seeded=true,_s=20240601;const rnd=()=>{if(!seeded)return Math.random();_s=(_s*1664525+1013904223)>>>0;return _s/4294967296};
const $=id=>document.getElementById(id),R=(a,b)=>a+rnd()*(b-a),cl=(v,a,b)=>Math.max(a,Math.min(b,v));
const AS="assets/",IMG={"bnd":{"starter":"bundle_starter.webp","sniper":"bundle_sniper.webp","rush":"bundle_rush.webp","cyber":"bundle_cyber.webp","royal":"bundle_royal.webp"},"app":{"shop":"bundle_banner_shop.webp","icon":"app_icon.webp","icon192":"app_icon_192.webp","icon64":"app_icon_64.webp","loading":"loading_screen.webp","lobby":"lobby_background.webp"},"ch":{"0":"char_rookie.webp","1":"char_nova.webp","2":"char_viper.webp","3":"char_titan.webp","4":"char_ghost.webp","5":"char_pulse.webp","6":"char_blaze.webp","7":"char_frost.webp","8":"char_samurai.webp","9":"char_cyber.webp","10":"char_zombie.webp","11":"char_golden.webp"},"item":{"gloo":"item_gloo_wall.webp"},"hud":{"medkit":"hud_medkit.webp","armor":"hud_armor.webp","grenade":"hud_grenade.webp","scope":"hud_scope.webp","lock":"hud_lock.webp","score":"hud_score.webp","coin":"hud_coin.webp","diamond":"hud_diamond.webp","auto":"hud_auto.webp","run":"hud_run.webp","chat":"hud_chat.webp","buy":"hud_buy.webp"},"gun":{"0":"weapon_g18.webp","1":"weapon_mp5.webp","2":"weapon_ak47.webp","3":"weapon_awm.webp","4":"weapon_woodpecker.webp","5":"weapon_ump.webp","6":"weapon_m1887.webp","7":"weapon_scar.webp","8":"weapon_kar98k.webp","9":"weapon_desert_eagle.webp","10":"weapon_m249.webp","11":"weapon_p90.webp","12":"weapon_vector.webp","13":"weapon_m4a1.webp","14":"weapon_groza.webp","15":"weapon_sks.webp","16":"weapon_m82b.webp","17":"weapon_spas12.webp","18":"weapon_revolver.webp"},"skin":{"7":"skin_inferno.webp","8":"skin_toxic.webp","9":"skin_sakura.webp","14":"skin_galaxy.webp","13":"skin_chrome.webp","15":"skin_emerald.webp","10":"skin_void.webp","11":"skin_aqua.webp","12":"skin_blood_moon.webp","1":"skin_gold.webp","2":"skin_neon.webp","3":"skin_crimson.webp","4":"skin_ice.webp","5":"skin_royal.webp","6":"skin_carbon.webp","16":"skin_rose_gold.webp"},"tier":{"bronze":"tier_bronze.webp","silver":"tier_silver.webp","gold":"tier_gold.webp","platinum":"tier_platinum.webp","diamond":"tier_diamond.webp","grandmaster":"tier_grandmaster.webp"},"rank":{"0":"rank_bronze_1.webp","1":"rank_bronze_2.webp","2":"rank_bronze_3.webp","3":"rank_silver_1.webp","4":"rank_silver_2.webp","5":"rank_silver_3.webp","6":"rank_gold_1.webp","7":"rank_gold_2.webp","8":"rank_gold_3.webp","9":"rank_gold_4.webp","10":"rank_platinum_1.webp","11":"rank_platinum_2.webp","12":"rank_platinum_3.webp","13":"rank_platinum_4.webp","14":"rank_diamond_1.webp","15":"rank_diamond_2.webp","16":"rank_diamond_3.webp","17":"rank_diamond_4.webp","18":"rank_heroic.webp","19":"rank_grandmaster.webp"},"top":{"12":"outfit_top_cyber.webp","5":"outfit_top_gold.webp","13":"outfit_top_lava.webp","14":"outfit_top_sakura.webp","15":"outfit_top_midnight.webp","16":"outfit_top_emerald.webp","17":"outfit_top_ghost.webp","9":"outfit_top_camo.webp","10":"outfit_top_neon.webp","11":"outfit_top_royal.webp"},"hat":{"4":"acc_crown.webp","9":"acc_halo.webp","7":"acc_horns.webp","8":"acc_ninja_mask.webp","6":"acc_cowboy_hat.webp"},"back":{"3":"acc_wings.webp","4":"acc_jetpack.webp","2":"acc_cape.webp","5":"acc_flag.webp"},"bot":{"8":"outfit_pants_cyber.webp","9":"outfit_pants_navy.webp","10":"outfit_pants_lava.webp","4":"outfit_pants_camo.webp","7":"outfit_pants_gold.webp"},"mode":{"pass":"elite_pass_banner.webp","cs":"clash_squad_tile.webp"},"clash":{"win":"clash_win.webp","lose":"clash_lose.webp"},"map":{"Clock Tower":"map_clock_tower.webp","Factory":"map_factory.webp","Shipyard":"map_shipyard.webp","Peak":"map_peak.webp","Mill":"map_mill.webp","Pochinok":"map_pochinok.webp","Rim Nam":"map_rim_nam.webp","Bimasakti":"map_bimasakti.webp","Sentosa":"map_sentosa.webp","Cape Town":"map_cape_town.webp","Hospital":"map_hospital.webp","Military Base":"map_military_base.webp","Airport":"map_airport.webp","Stadium":"map_stadium.webp"},"emo":{"0":"emote_happy.webp","1":"emote_cool.webp","3":"emote_fire.webp","4":"emote_thumbsup.webp","2":"emote_laugh.webp","5":"emote_dance.webp"},"qc":{"0":"callout_enemy_spotted.webp","1":"callout_need_help.webp","2":"callout_rush.webp","3":"callout_hold_position.webp","4":"callout_nice_shot.webp","5":"callout_wait_for_me.webp"}};
const im=(g,k,c)=>{const f=(IMG[g]||{})[k];return f?"<img class='ai "+(c||"")+"' src='"+AS+f+"' alt='' decoding='async' draggable='false' onerror=\"this.remove()\">":""};
const iuL=(g,k)=>{const f=(IMG[g]||{})[k];return f?AS+f:""};
const ICO={coin:im("hud","coin","cc"),dia:im("hud","diamond","cc")};
const TKEY=i=>i<3?"bronze":i<6?"silver":i<10?"gold":i<14?"platinum":i<18?"diamond":i===19?"grandmaster":"";
const SKT={"7":{"f":"skintex_inferno.webp","a":"b35920"},"8":{"f":"skintex_toxic.webp","a":"60702f"},"9":{"f":"skintex_sakura.webp","a":"edafbf"},"14":{"f":"skintex_galaxy.webp","a":"4f5846"},"13":{"f":"skintex_chrome.webp","a":"797e7a"},"15":{"f":"skintex_emerald.webp","a":"1e8a3a"},"10":{"f":"skintex_void.webp","a":"1d1d1b"},"11":{"f":"skintex_aqua.webp","a":"25b6b7"},"12":{"f":"skintex_blood_moon.webp","a":"602014"},"1":{"f":"skintex_gold.webp","a":"b2a02e"},"2":{"f":"skintex_neon.webp","a":"615e2f"},"3":{"f":"skintex_crimson.webp","a":"663516"},"4":{"f":"skintex_ice.webp","a":"5095a8"},"5":{"f":"skintex_royal.webp","a":"a5883d"},"6":{"f":"skintex_carbon.webp","a":"2f2f29"},"16":{"f":"skintex_rose_gold.webp","a":"793c31"}};
const SKP={1:[0xffe082,90,0],2:[0x88ff88,50,.45],3:[0xffffff,40,0],4:[0xe0f7fa,100,.35],5:[0xffe082,90,0],6:[0x444444,30,0],7:[0xffcc80,60,.5],8:[0x88ff88,40,.55],9:[0xffffff,30,0],10:[0x9c27b0,40,.25],11:[0xb2ebf2,90,.35],12:[0xff8a80,50,.2],13:[0xffffff,150,0],14:[0x82b1ff,70,.4],15:[0xa5d6a7,100,.15],16:[0xffccbc,90,0]};
const skM={};
function skinMat(si){if(skM[si])return skM[si];const t=SKT[si],p=SKP[si]||[0xffffff,40,0],m=new THREE.MeshPhongMaterial({vertexColors:true,color:parseInt(t.a,16),specular:p[0],shininess:p[1]});
 const img=new Image();img.onload=()=>{const tx=new THREE.Texture(img);tx.wrapS=tx.wrapT=THREE.MirroredRepeatWrapping;tx.needsUpdate=true;m.map=tx;m.color.set(0xffffff);if(p[2]){m.emissive.set(0xffffff);m.emissiveMap=tx;m.emissiveIntensity=p[2]}m.needsUpdate=true};img.src=AS+t.f;return skM[si]=m}
function applySkinTex(mm,si){const g=mm.geometry,pos=g.attributes.position,col=g.attributes.color.array,uv=new Float32Array(pos.count*2);
 for(let i=0;i<pos.count;i++){const x=pos.getX(i),y=pos.getY(i),z=pos.getZ(i);uv[i*2]=x*1.6+z*.9;uv[i*2+1]=y*3.2+z*.7;const l=.3*col[i*3]+.59*col[i*3+1]+.11*col[i*3+2];if(l>.2){col[i*3]=col[i*3+1]=col[i*3+2]=1}else{col[i*3]*=1.4;col[i*3+1]*=1.4;col[i*3+2]*=1.4}}
 g.setAttribute("uv",new THREE.BufferAttribute(uv,2));g.attributes.color.needsUpdate=true;mm.material=skinMat(si)}
const LB=<?= json_encode(array_slice($all,0,300), JSON_HEX_TAG|JSON_HEX_AMP) ?>,REGS=<?= json_encode($regions) ?>;
const ls={get(k,d){try{const v=localStorage.getItem(k);return v===null?d:v}catch(e){return d}},set(k,v){try{localStorage.setItem(k,v)}catch(e){}}};
if(typeof THREE==="undefined"){$("start").innerHTML="<div class='card glass'><h1 class='hd'>Needs internet</h1><p class='sub'>Three.js could not load.</p></div>";return}
const num=(k,d)=>+ls.get(k,d)||0,jl=(k,d)=>{try{const v=JSON.parse(ls.get(k,""));return Array.isArray(v)?v:d}catch(e){return d}};
let wallet=num("bb3_coins",0),dia=num("bb3_dia",0),rp=num("bb3_st",0),pxp=num("bb3_pxp",0),pElite=ls.get("bb3_el","0")==="1",cF=jl("bb3_cf",[]),cE=jl("bb3_ce",[]),bw=num("bb3_bw",0),mode="br",lbTab="r",pv=true,modalType="",squad=false,lobMode=ls.get("bb3_lm","br"),partyOn=ls.get("bb3_party","0")==="1";
let dwn=false,dwnT=0,reviving=false,revT=0,revTgt="",autoRun=false,SPR=0,ECO={cash:0,kAt:0},deaths=0,streak=0,lastK=0,SXU=false,CHT={};
const sv=()=>{ls.set("bb3_coins",wallet);ls.set("bb3_dia",dia);ls.set("bb3_st",rp);ls.set("bb3_pxp",pxp);ls.set("bb3_el",pElite?"1":"0");ls.set("bb3_cf",JSON.stringify(cF));ls.set("bb3_ce",JSON.stringify(cE));ls.set("bb3_bw",bw)};
const RANKS=["🥉 Bronze I","🥉 Bronze II","🥉 Bronze III","🥈 Silver I","🥈 Silver II","🥈 Silver III","🥇 Gold I","🥇 Gold II","🥇 Gold III","🥇 Gold IV","💠 Platinum I","💠 Platinum II","💠 Platinum III","💠 Platinum IV","💎 Diamond I","💎 Diamond II","💎 Diamond III","💎 Diamond IV","🔥 Heroic","👑 Grandmaster"],TIERS=RANKS.map((n,i)=>[n,i*5]);
const rank=()=>Math.min(RANKS.length-1,rp/5|0);
$("rg").innerHTML=REGS.map(r=>"<option>"+r+"</option>").join("");$("rg").value=ls.get("bb3_reg","Bihar");$("nm").value=ls.get("bb3_name","");
function lobby(){const i=rank(),nx=TIERS[i+1],pc=nx?(rp-TIERS[i][1])/(nx[1]-TIERS[i][1])*100:100;
 $("curr").innerHTML="<span>"+ICO.coin+wallet+"</span><span>"+ICO.dia+dia+"</span>";try{avUpd();msDot()}catch(e){}
 $("prk").innerHTML=im("rank",i,"rk")+TIERS[i][0]+(ls.get("bb3_title","")?" · 【"+String(ls.get("bb3_title","")).replace(/[<>&"']/g,"")+"】":"")+" · "+(nx?"⭐".repeat(rp%5)+"☆".repeat(5-rp%5):"⭐ ×"+(rp-i*5))+"<div class='pb'><i style='width:"+pc+"%'></i></div>"}
$("rg").onchange=lobby;
function modeUI(){document.querySelectorAll("#modes .mt").forEach(b=>b.classList.toggle("on",b.dataset.m===lobMode));const pm2=lobMode==="squad"||lobMode==="cs";$("partyT").style.display=pm2?"":"none";$("partyT").textContent="👥 Party with friends: "+(partyOn?"ON":"OFF");$("play").textContent=(lobMode==="custom"||lobMode==="csq"||(pm2&&partyOn))?"CREATE / JOIN ROOM":lobMode==="cs"?"START MATCH":"START"}
$("modes").addEventListener("click",e=>{const t=e.target.closest(".mt");if(!t)return;lobMode=t.dataset.m;ls.set("bb3_lm",lobMode);modeUI()});
$("partyT").onclick=()=>{partyOn=!partyOn;ls.set("bb3_party",partyOn?"1":"0");modeUI()};
// elite pass
const PF=[{c:50},{c:75},{c:100},{c:125},{d:2},{c:150},{c:200},{c:250},{d:3},{c:400}],PE=[{c:100,d:1},{c:150},{c:200,d:1},{c:300},{d:5},{c:400},{c:500,d:2},{c:600},{d:6},{c:1000,d:10}];
const rw=r=>(r.c?ICO.coin+r.c+" ":"")+(r.d?ICO.dia+r.d:"");
function pass(){
 const lv=Math.min(10,1+(pxp/100|0));let h=im("mode","pass","bn")+"<div class='sub' style='font-size:13px'>Level "+lv+" · "+pxp+" XP · play matches to earn XP (100 per level)</div><div class='bar' style='margin:6px 0'><i style='background:#ffd400;width:"+Math.min(100,pxp%100*(lv>=10?0:1)+(lv>=10?100:0))+"%'></i></div>";
 h+=pElite?"<div class='sub' style='color:#ff2bd6'>✔ ELITE PASS ACTIVE</div>":"<button class='btn2' data-a='buy'>Unlock Elite Pass — 💎 60</button>";
 h+="<div class='pr hd' style='color:#ffd400'><span>Level</span><span>Free</span><span>Elite</span></div>";
 for(let i=0;i<10;i++){const ok=lv>=i+1;h+="<div class='pr"+(ok?"":" lk")+"'><b>"+(i+1)+"</b><span>"+rw(PF[i])+(cF.includes(i)?" ✔":ok?"<br><button data-a='f' data-i='"+i+"'>CLAIM</button>":" 🔒")+"</span><span>"+rw(PE[i])+(cE.includes(i)?" ✔":ok&&pElite?"<br><button data-a='e' data-i='"+i+"'>CLAIM</button>":" 🔒")+"</span></div>"}
 $("mbody").innerHTML=h}
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-a]");if(!t)return;const a=t.dataset.a,i=+t.dataset.i,give=r=>{wallet+=r.c||0;dia+=r.d||0};
 if(a==="buy"){if(pElite)return;if(dia<60){t.textContent="Need 💎60 — win matches!";return}dia-=60;pElite=true}
 else if(a==="f"&&!cF.includes(i))cF.push(i),give(PF[i]);else if(a==="e"&&pElite&&!cE.includes(i))cE.push(i),give(PE[i]);else return;
 sv();pass();lobby()});
$("bPass").onclick=()=>{modalType="pass";$("mt").textContent="🎫 ELITE PASS";$("modal").classList.remove("wd");pass();$("modal").style.display="flex"};$("mx").onclick=()=>{$("modal").style.display="none";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true};
lobby();modeUI();
// ---------- renderer ----------
const LOWDEV=("ontouchstart" in window)||navigator.maxTouchPoints>0;const M=500,sc=new THREE.Scene(),SKY=0x8fd3ff;sc.background=new THREE.Color(SKY);const BG0=sc.background;sc.fog=new THREE.Fog(SKY,90,300);
const cam=new THREE.PerspectiveCamera(65,1,.1,420),ren=new THREE.WebGLRenderer({alpha:true,antialias:!LOWDEV,powerPreference:"high-performance"});
ren.setPixelRatio(Math.min(devicePixelRatio||1,LOWDEV?1:1.5));ren.shadowMap.enabled=true;ren.shadowMap.type=LOWDEV?THREE.BasicShadowMap:THREE.PCFSoftShadowMap;ren.toneMapping=THREE.ACESFilmicToneMapping;ren.toneMappingExposure=1.25;document.body.prepend(ren.domElement);
const rs=()=>{ren.setSize(innerWidth,innerHeight);cam.aspect=innerWidth/innerHeight;cam.updateProjectionMatrix()};addEventListener("resize",rs);rs();
sc.add(new THREE.HemisphereLight(0xcfe8ff,0x55733a,.8));
const sun=new THREE.DirectionalLight(0xffe6b8,1.15);sun.position.set(40,70,25);sun.castShadow=true;sun.shadow.mapSize.set(LOWDEV?1024:2048,LOWDEV?1024:2048);
Object.assign(sun.shadow.camera,{left:-45,right:45,top:45,bottom:-45,near:1,far:200});sc.add(sun,sun.target);
const mat=(c,o)=>new THREE.MeshLambertMaterial(Object.assign({color:c},o||{}));
const box=(w,h,d,c)=>{const m=new THREE.Mesh(new THREE.BoxGeometry(w,h,d),mat(c));m.castShadow=m.receiveShadow=true;return m};
// ground with grass texture
{const c=document.createElement("canvas");c.width=c.height=128;const g=c.getContext("2d");g.fillStyle="#5c8f3c";g.fillRect(0,0,128,128);
for(let i=0;i<500;i++){g.fillStyle=["#4f8232","#6aa044","#588a39"][i%3];g.fillRect(Math.random()*128,Math.random()*128,3,3)}for(let i=0;i<40;i++){g.fillStyle=["#7a6a3c55","#9ccc6533","#3f6b2a55"][i%3];g.beginPath();g.arc(Math.random()*128,Math.random()*128,6+Math.random()*10,0,6.3);g.fill()}
const t=new THREE.CanvasTexture(c);t.wrapS=t.wrapT=THREE.RepeatWrapping;t.repeat.set(220,220);
const gr=new THREE.Mesh(new THREE.PlaneGeometry(2*M+300,2*M+300),new THREE.MeshLambertMaterial({map:t}));gr.rotation.x=-Math.PI/2;gr.receiveShadow=true;sc.add(gr);
const sea=new THREE.Mesh(new THREE.PlaneGeometry(3000,3000),mat(0x2a7fbf));sea.rotation.x=-Math.PI/2;sea.position.y=-.3;sc.add(sea)}
// ---------- world ----------
const col=[],towns=[];
const GLW=[],CSZ=40,grid={},gk=(x,z)=>(((x+M+30)/CSZ)|0)*100+(((z+M+30)/CSZ)|0);
function pushC(x,z,w,d,h,y0){const c={x0:x-w/2,x1:x+w/2,z0:z-d/2,z1:z+d/2,h,y0:y0||0};col.push(c);for(let i=((c.x0+M+30)/CSZ)|0;i<=((c.x1+M+30)/CSZ)|0;i++)for(let j=((c.z0+M+30)/CSZ)|0;j<=((c.z1+M+30)/CSZ)|0;j++){const k=i*100+j;(grid[k]=grid[k]||[]).push(c)}}
function addGloo(o){o.y0=0;col.push(o);GLW.push(o)}
const inG=(c,x,y,z)=>c.rad?((x-c.cx)*(x-c.cx)+(z-c.cz)*(z-c.cz)<c.rad*c.rad&&y<c.h&&y>=c.y0):(x>c.x0&&x<c.x1&&z>c.z0&&z<c.z1&&y<c.h&&y>=c.y0);
const SG={};
function addSurf(q){for(let i=((q.x0+M+30)/CSZ)|0;i<=((q.x1+M+30)/CSZ)|0;i++)for(let j=((q.z0+M+30)/CSZ)|0;j<=((q.z1+M+30)/CSZ)|0;j++){const k=i*100+j;(SG[k]=SG[k]||[]).push(q)}}
function groundH(x,z,yr){let best=0;const a=SG[gk(x,z)];if(a)for(const q of a){if(x<q.x0||x>q.x1||z<q.z0||z>q.z1)continue;let h=q.y0;if(q.ax==="x")h=q.y0+(q.y1-q.y0)*(x-q.x0)/(q.x1-q.x0);else if(q.ax==="z")h=q.y0+(q.y1-q.y0)*(z-q.z0)/(q.z1-q.z0);if(h<=yr+.75&&h>best)best=h}return best}
function free(x,z,r){for(let i=((x-r+M+30)/CSZ)|0;i<=((x+r+M+30)/CSZ)|0;i++)for(let j=((z-r+M+30)/CSZ)|0;j<=((z+r+M+30)/CSZ)|0;j++){const a=grid[i*100+j];if(a)for(const c of a)if(x>c.x0-r&&x<c.x1+r&&z>c.z0-r&&z<c.z1+r)return false}return true}

const WALL=[0xe8d9b5,0xd9a066,0xb5c7d3,0xe0b0a0,0xc9c9c9],ROOF=[0x9c2f2f,0x3b5f8a,0x5d4037,0x2e7d32],houseSpots=[],mills=[];
function wallSeg(cx,cz,w,d,h,c){const m=box(w,h,d,c);m.position.set(cx,h/2,cz);sc.add(m);pushC(cx,cz,w,d,h)}
function house(x,z,w,d,h,wc,rc){const t=.6,gl=(w-3.6)/2;
 wallSeg(x,z-d/2+t/2,w,t,h,wc);wallSeg(x-w/2+t/2,z,t,d,h,wc);wallSeg(x+w/2-t/2,z,t,d,h,wc);wallSeg(x-w/2+gl/2,z+d/2-t/2,gl,t,h,wc);wallSeg(x+w/2-gl/2,z+d/2-t/2,gl,t,h,wc);
 const lt=box(3.6,h-3,t,wc);lt.position.set(x,3+(h-3)/2,z+d/2-t/2);sc.add(lt);
 const fl=box(w-.4,.1,d-.4,0x8d6e63);fl.position.set(x,.05,z);fl.castShadow=false;fl.receiveShadow=true;sc.add(fl);
 if(R(0,1)<.5&&free(x+w/2+Math.round((h+.2)*1.7)/2+.3,z,3))flatRoof(x,z,w,d,h,rc);else{const r=new THREE.Mesh(new THREE.ConeGeometry(Math.max(w,d)*.78,3.2,4),mat(rc));r.rotation.y=Math.PI/4;r.position.set(x,h+1.6,z);r.scale.set(w/Math.max(w,d),1,d/Math.max(w,d));r.castShadow=true;sc.add(r)}
 const wn=box(2,1.6,.2,0x90caf9);wn.position.set(x,h*.55,z-d/2-.05);sc.add(wn);for(const sx of[-1,1])for(const dz of[-d/4,d/4]){const w2=box(.15,1.5,2,0x90caf9);w2.position.set(x+sx*(w/2+.05),h*.55,z+dz);w2.castShadow=false;sc.add(w2)}
 houseSpots.push({x:x-w/4,z:z-d/4},{x:x+w/4,z:z-d/4+1});if(w>12)houseSpots.push({x:x,z:z+1})}
function scatter(tx,tz,n,rg,hmin,hmax,sd){for(let j=0;j<n;j++){const w=R(10,16),d=R(10,15),h=R(hmin,hmax);let x,z,k=0;do{x=tx+R(-rg,rg);z=tz+R(-rg,rg)}while(!free(x,z,Math.max(w,d)/2+4)&&++k<25);if(k>=25)continue;house(x,z,w,d,h,WALL[(j+sd)%5],ROOF[(j+sd)%4])}}
function label(t,x,z,y){const c=document.createElement("canvas");c.width=256;c.height=64;const g=c.getContext("2d");g.font="bold 34px Impact,sans-serif";g.textAlign="center";g.fillStyle="#fff";g.strokeStyle="#000";g.lineWidth=6;g.strokeText(t,128,44);g.fillText(t,128,44);
 const sp=new THREE.Sprite(new THREE.SpriteMaterial({map:new THREE.CanvasTexture(c),fog:false,depthWrite:false}));sp.scale.set(32,8,1);sp.position.set(x,y,z);sc.add(sp)}
const LM={
 tower(x,z){const b=box(6,30,6,0xb0a89a);b.position.set(x,15,z);sc.add(b);const c=box(9,9,2,0xf5f5f5);c.position.set(x,32,z);sc.add(c);const cn=new THREE.Mesh(new THREE.ConeGeometry(5,8,4),mat(0x5d4037));cn.position.set(x,40,z);sc.add(cn);pushC(x,z,6,6,30);scatter(x,z,4,50,5,8,0);scatterM(x,z,2,50,2,3,0)},
 peak(x,z){const m=new THREE.Mesh(new THREE.ConeGeometry(34,48,9),mat(0x7a7a7a));m.position.set(x,24,z);m.castShadow=true;sc.add(m);const sn=new THREE.Mesh(new THREE.ConeGeometry(11,14,9),mat(0xffffff));sn.position.set(x,43,z);sc.add(sn);pushC(x,z,36,36,60);scatter(x,z,3,75,5,7,1)},
 mill(x,z){const b=box(6,12,6,0xefe6d0);b.position.set(x,6,z);const r=new THREE.Mesh(new THREE.ConeGeometry(5,5,8),mat(0x8d2f2f));r.position.set(x,14.5,z);sc.add(b,r);const hub=new THREE.Group();hub.position.set(x,11,z-3.3);for(let i=0;i<4;i++){const bl=box(.6,16,.25,0xffffff);bl.rotation.z=i*Math.PI/2;hub.add(bl)}sc.add(hub);mills.push(hub);pushC(x,z,6,6,16);scatter(x,z,5,55,5,7,2)},
 factory(x,z){mbuild(x,z,44,26,2,0x78909c,0x546e7a,{door:7,fh:6});for(let i=0;i<4;i++){const mx=x-6+i*6;bx(4,2.4,3,0xf9a825,mx,1.2,z-5);pushC(mx,z-5,4,3,2.4)}bx(26,.6,2,0x37474f,x,.3,z+3);for(let i=0;i<5;i++){const cx=x+6+i*2.4;bx(1.6,1.6,1.6,0x8d6e63,cx,.8,z+8);pushC(cx,z+8,1.6,1.6,1.6)}for(const dx of[-12,12]){const c=new THREE.Mesh(new THREE.CylinderGeometry(2,2.4,28,10),mat(0x8d6e63));c.position.set(x+dx,14,z+20);c.castShadow=true;sc.add(c);pushC(x+dx,z+20,4,4,28)}scatter(x,z,4,75,5,7,3)},
 ship(x,z){for(let i=0;i<16;i++){const cx=x+(i%4)*15-22+R(-2,2),cz=z+(i/4|0)*8-14+R(-1,1),b=box(12,3.2,3,[0xd32f2f,0x1976d2,0xf9a825,0x2e7d32][i%4]);b.position.set(cx,1.6,cz);sc.add(b);pushC(cx,cz,12,3,3.2)}const cr=box(2,26,2,0xf9a825);cr.position.set(x+34,13,z);sc.add(cr);pushC(x+34,z,2,2,26);scatter(x,z,3,80,5,7,4)},
 strip(x,z){for(let i=0;i<6;i++){const w=R(11,15),d=R(10,13),hx=x-50+i*20;if(free(hx,z,10))house(hx,z,w,d,R(5,8),WALL[i%5],ROOF[i%4]);if(free(hx,z+34,10))house(hx,z+34,w,d,R(5,8),WALL[(i+2)%5],ROOF[(i+1)%4])}},
 beach(x,z){const sd=new THREE.Mesh(new THREE.CylinderGeometry(80,80,.12,28),mat(0xe8d08a));sd.position.set(x,.05,z);sd.receiveShadow=true;sc.add(sd);for(let i=0;i<14;i++){const px=x+R(-70,70),pz=z+R(-70,70);if(!free(px,pz,3))continue;const t=box(.5,6,.5,0x8d6e63);t.position.set(px,3,pz);const l=new THREE.Mesh(new THREE.ConeGeometry(3,2,6),mat(0x2e9e4a));l.position.set(px,6.6,pz);sc.add(t,l);pushC(px,pz,.8,.8,6)}scatter(x,z,5,55,5,6,0)},
 city(x,z){scatterM(x,z,8,75,3,5,1)},town(x,z){scatter(x,z,5,50,5,8,2);scatterM(x,z,2,50,2,3,2)}};
LM.hospital=function(x,z){mbuild(x,z,26,16,3,0xf5f5f5,0xd32f2f,{door:5});const ty=13.2;bx(6,1,.3,0xd32f2f,x,ty-2.4,z+8.35);bx(1,6,.3,0xd32f2f,x,ty-2.4,z+8.35);cyl(4,4,.1,0x424242,x-6,ty+.05,z);bx(.5,.11,3,0xffffff,x-7.2,ty+.12,z);bx(.5,.11,3,0xffffff,x-4.8,ty+.12,z);bx(2.4,.11,.5,0xffffff,x-6,ty+.12,z);
 for(const q of[[-14,12],[-18,12]]){bx(2.4,1.6,5,0xffffff,x+q[0],.8,z+q[1]);bx(2.41,.25,5.01,0xd32f2f,x+q[0],.9,z+q[1]);pushC(x+q[0],z+q[1],2.4,5,1.6)}scatter(x,z,3,60,5,7,2)};
LM.base=function(x,z){const S=40;for(let i=-S;i<S;i+=8){bx(8,2.4,.3,0x6d6d6d,x+i+4,1.2,z-S);pushC(x+i+4,z-S,8,.3,2.4);bx(.3,2.4,8,0x6d6d6d,x-S,1.2,z+i+4);pushC(x-S,z+i+4,.3,8,2.4);bx(.3,2.4,8,0x6d6d6d,x+S,1.2,z+i+4);pushC(x+S,z+i+4,.3,8,2.4);if(Math.abs(i+4)>8){bx(8,2.4,.3,0x6d6d6d,x+i+4,1.2,z+S);pushC(x+i+4,z+S,8,.3,2.4)}}
 mbuild(x-18,z-18,20,13,2,0x7a8450,0x4b5320,{door:4});mbuild(x+18,z-18,20,13,2,0x7a8450,0x4b5320,{door:4});
 for(const q of[[-1,-1],[1,-1],[1,1],[-1,1]])mbuild(x+q[0]*31,z+q[1]*31,12,12,3,0x8a8f7a,0x4b5320,{door:3});
 bx(5,1.4,8,0x556b2f,x,.9,z+10);bx(3,1,3.4,0x556b2f,x,2,z+9);bx(.4,.4,6,0x3d4a22,x,2.2,z+5);pushC(x,z+10,5,8,2.4);
 for(let i=0;i<8;i++){const cx=x-20+R(0,40),cz=z+R(2,22);if(!free(cx,cz,2))continue;bx(2,1.4,2,0x6b5b3a,cx,.7,cz);pushC(cx,cz,2,2,1.4)}
 for(let i=0;i<6;i++){bx(3,.9,1,0xc2b280,x-12+i*5,.45,z+30);pushC(x-12+i*5,z+30,3,1,.9)}};
LM.airport=function(x,z){bx(170,.12,16,0x2b2b2b,x,.08,z);for(let i=-80;i<80;i+=10)bx(5,.13,.5,0xffffff,x+i,.1,z);
 mbuild(x-45,z+26,36,20,1,0x90a4ae,0x546e7a,{door:14,fh:7});mbuild(x+35,z+28,13,13,4,0xcfd8dc,0x455a64,{door:3});bx(15,3,15,0x4dd0e1,x+35,4*4.4+1.6,z+28);
 for(const q of[[-20,-14],[15,-16]]){const px=x+q[0],pz=z+q[1];bx(3,3,16,0xeceff1,px,2.2,pz);bx(20,.4,3,0xb0bec5,px,2,pz+1);bx(.5,4,3,0xb0bec5,px,4.4,pz+7);pushC(px,pz,20,16,4)}scatter(x,z,2,90,5,7,1)};
LM.stadium=function(x,z){const st=(a,b,c,d,h)=>{bx(b-a,h,d-c,0x9e9e9e,(a+b)/2,h/2,(c+d)/2);pushC((a+b)/2,(c+d)/2,b-a,d-c,h);addSurf({x0:a,x1:b,z0:c,z1:d,y0:h,y1:h,ax:""})};
 bx(64,.1,44,0x2e7d32,x,.07,z);for(let i=-3;i<=3;i++)bx(.3,.11,44,0xffffff,x+i*9,.09,z);
 for(let k=0;k<4;k++){const h=1+k*.9,off=26+k*3;st(x-35,x+35,z-off-1.5,z-off+1.5,h);st(x-35,x+35,z+off-1.5,z+off+1.5,h)}
 for(let k=0;k<3;k++){const h=1+k*.9,off=38+k*3;st(x-off-1.5,x-off+1.5,z-25,z+25,h);st(x+off-1.5,x+off+1.5,z-25,z+25,h)}
 for(const q of[[-40,-30],[40,-30],[40,30],[-40,30]]){bx(.6,16,.6,0x757575,x+q[0],8,z+q[1]);bx(3,.8,2,0xfff59d,x+q[0],16.2,z+q[1]);pushC(x+q[0],z+q[1],.6,.6,16)}
 mbuild(x+62,z,14,12,2,0xe0e0e0,0x546e7a,{door:3});scatter(x,z,2,95,5,7,3)};
const PL=[["Clock Tower",0,0,"tower"],["Peak",-300,-280,"peak"],["Mill",260,-120,"mill"],["Factory",150,300,"factory"],["Shipyard",-120,360,"ship"],["Pochinok",-360,60,"town"],["Rim Nam",320,230,"town"],["Bimasakti",-90,-110,"strip"],["Sentosa",380,-330,"beach"],["Cape Town",30,-340,"city"],["Hospital",-340,165,"hospital"],["Military Base",420,50,"base"],["Airport",-110,-455,"airport"],["Stadium",170,60,"stadium"]];
for(const p of PL){towns.push({x:p[1],z:p[2]});LM[p[3]](p[1],p[2]);label(p[0],p[1],p[2],p[3]==="peak"?66:48)}
for(const p of PL.slice(1)){const L=Math.hypot(p[1],p[2]),a=Math.atan2(p[2],p[1]),m=new THREE.Mesh(new THREE.PlaneGeometry(L,5),mat(0x4b5057));m.rotation.order="YXZ";m.rotation.x=-Math.PI/2;m.rotation.y=-a;m.position.set(p[1]/2,.03,p[2]/2);m.receiveShadow=true;sc.add(m)}
const lakes=[[-220,210,40],[250,-410,34],[-400,-140,34],[120,120,28]];
for(const l of lakes){const m=new THREE.Mesh(new THREE.CylinderGeometry(l[2],l[2],.2,28),mat(0x3b8fd1));m.position.set(l[0],.04,l[1]);sc.add(m)}
for(let i=0;i<190;i++){const x=R(-M,M),z=R(-M,M);if(!free(x,z,3)||lakes.some(l=>Math.hypot(x-l[0],z-l[1])<l[2]+3))continue;const s=R(.8,1.5);
 const t=box(.7*s,3*s,.7*s,0x6d4c41);t.position.set(x,1.5*s,z);const l=new THREE.Mesh(new THREE.ConeGeometry(2.4*s,6*s,7),mat(i%3?0x2e7d32:0x388e3c));l.position.set(x,5.5*s,z);l.castShadow=true;sc.add(t,l);pushC(x,z,1,1,6)}
for(let i=0;i<30;i++){const x=R(-M,M),z=R(-M,M);if(!free(x,z,3)||lakes.some(l=>Math.hypot(x-l[0],z-l[1])<l[2]+3))continue;const s=R(3,5),r=new THREE.Mesh(new THREE.DodecahedronGeometry(s,0),mat(0x8d8d8d));r.position.set(x,s*.6,z);r.castShadow=true;sc.add(r);pushC(x,z,s*1.4,s*1.4,s)}
function wseg(cx,cz,w,d,y0,y1,c){if(w<.05||d<.05)return;const m=box(w,y1-y0,d,c);m.position.set(cx,(y0+y1)/2,cz);sc.add(m);pushC(cx,cz,w,d,y1,y0)}
function slabP(x0,x1,z0,z1,y,c){if(x1-x0<.15||z1-z0<.15)return;const m=box(x1-x0,.3,z1-z0,c);m.position.set((x0+x1)/2,y-.15,(z0+z1)/2);m.castShadow=false;sc.add(m);addSurf({x0,x1,z0,z1,y0:y,y1:y,ax:""});pushC((x0+x1)/2,(z0+z1)/2,x1-x0,z1-z0,y-.15,y-.6)}
function slabHole(x0,x1,z0,z1,y,c,a,b,e,f){slabP(x0,a,z0,z1,y,c);slabP(b,x1,z0,z1,y,c);slabP(a,b,z0,e,y,c);slabP(a,b,f,z1,y,c)}
function sideCols(x0,x1,z0,z1,yLo,yHi,ax){const yb=Math.min(yLo,yHi),ye=Math.max(yLo,yHi),L=ax==="x"?x1-x0:z1-z0,n=Math.max(1,Math.ceil(L/4)),hAt=u=>yLo+(yHi-yLo)*u;
 for(let i=0;i<n;i++){const u0=i/n,u1=(i+1)/n,top=Math.max(hAt(u0),hAt(u1));if(top-yb<.5)continue;
  if(ax==="x"){const xa=x0+(x1-x0)*u0,xb=x0+(x1-x0)*u1,cx=(xa+xb)/2;pushC(cx,z0-.15,xb-xa,.3,top-.05,yb);pushC(cx,z1+.15,xb-xa,.3,top-.05,yb)}
  else{const za=z0+(z1-z0)*u0,zb=z0+(z1-z0)*u1,cz=(za+zb)/2;pushC(x0-.15,cz,.3,zb-za,top-.05,yb);pushC(x1+.15,cz,.3,zb-za,top-.05,yb)}}
 if(ye-yb>.5){const hi=yHi>=yLo;if(ax==="x")pushC(hi?x1+.15:x0-.15,(z0+z1)/2,.3,z1-z0,ye-.05,yb);else pushC((x0+x1)/2,hi?z1+.15:z0-.15,x1-x0,.3,ye-.05,yb)}}
function stair(x0,x1,zA,yA,zB,yB,c){const zl=Math.min(zA,zB),zh=Math.max(zA,zB),yl=zA<zB?yA:yB,yh=zA<zB?yB:yA;addSurf({x0,x1,z0:zl,z1:zh,y0:yl,y1:yh,ax:"z"});sideCols(x0,x1,zl,zh,yl,yh,"z");
 const N=Math.max(2,Math.round(Math.abs(yB-yA)/.4)),lo=Math.min(yA,yB);for(let i=0;i<N;i++){const t0=i/N,t1=(i+1)/N,za=zA+(zB-zA)*t0,zb=zA+(zB-zA)*t1,top=Math.max(yA+(yB-yA)*t0,yA+(yB-yA)*t1),m=box(x1-x0,top-lo,Math.abs(zb-za),c);m.position.set((x0+x1)/2,(lo+top)/2,(za+zb)/2);m.castShadow=false;sc.add(m)}}
function ramp(x0,x1,z0,z1,ya,yb,ax,c){const lx=Math.min(x0,x1),hx=Math.max(x0,x1),lz=Math.min(z0,z1),hz=Math.max(z0,z1);addSurf({x0:lx,x1:hx,z0:lz,z1:hz,y0:ya,y1:yb,ax});sideCols(lx,hx,lz,hz,ya,yb,ax);const th=.4,c0=c||0x9e9e9e;
 if(ax==="x"){const dx=hx-lx,dy=yb-ya,an=Math.atan2(dy,dx),m=box(Math.hypot(dx,dy),th,hz-lz,c0);m.position.set((lx+hx)/2,(ya+yb)/2-th/2*Math.cos(an),(lz+hz)/2);m.rotation.z=an;m.castShadow=false;sc.add(m)}
 else{const dz=hz-lz,dy=yb-ya,an=Math.atan2(dy,dz),m=box(hx-lx,th,Math.hypot(dz,dy),c0);m.position.set((lx+hx)/2,(ya+yb)/2-th/2*Math.cos(an),(lz+hz)/2);m.rotation.x=-an;m.castShadow=false;sc.add(m)}}
function mbuild(x,z,w,d,nf,wc,rc,o){o=o||{};const fh=o.fh||4.4,t=.6,dw=o.door||3.6,sw=3,sl=fh>5?9:8,ix0=x-w/2+t,ix1=x+w/2-t,iz0=z-d/2+t,iz1=z+d/2-t,top=nf*fh;
 const f0=box(w-.2,.1,d-.2,0x757575);f0.position.set(x,.05,z);f0.castShadow=false;sc.add(f0);
 for(let k=0;k<nf;k++){const yb=k*fh,yt=yb+fh;wseg(x,z-d/2+t/2,w,t,yb,yt,wc);
  for(const sx of[-1,1]){const cx=x+sx*(w/2-t/2);if(k===0)wseg(cx,z,t,d,yb,yt,wc);else{const gw=3,a=z-d/2,b=z+d/2,m=z;wseg(cx,(a+(m-gw/2))/2,t,(m-gw/2)-a,yb,yt,wc);wseg(cx,((m+gw/2)+b)/2,t,b-(m+gw/2),yb,yt,wc);wseg(cx,m,t,gw,yb,yb+1,wc)}}
  if(k===0){const gl=(w-dw)/2;wseg(x-w/2+gl/2,z+d/2-t/2,gl,t,yb,yt,wc);wseg(x+w/2-gl/2,z+d/2-t/2,gl,t,yb,yt,wc);const lt=box(dw,fh-3,t,wc);lt.position.set(x,3+(fh-3)/2,z+d/2-t/2);sc.add(lt)}else{wseg(x,z+d/2-t/2,w,t,yb,yt,wc);const gl=box(2.4,1.4,.15,0x90caf9);gl.position.set(x-w/4,yb+2.2,z+d/2+.05);sc.add(gl)}
  const hx=k%2===0?ix0+.3:ix1-.3-sw;houseSpots.push({x:x+(k%2===0?w/4:-w/4),z:z-d/5,y:yb},{x:x+(k%2===0?w/4:-w/4),z:z+d/5,y:yb})}
 const holes=[];
 for(let k=0;k<nf;k++){const yb=k*fh,yt=yb+fh;let a,b,e,f;
  if(k%2===0){a=ix0+.3;b=a+sw;f=iz1-2.2;e=f-sl;stair(a,b,f,yb,e,yt,0xa8a8a8)}else{b=ix1-.3;a=b-sw;e=iz0+2.2;f=e+sl;stair(a,b,e,yb,f,yt,0xa8a8a8)}holes.push([a,b,e,f])}
 for(let k=1;k<=nf;k++){const h=holes[k-1];slabHole(ix0,ix1,iz0,iz1,k*fh,0x6d6d6d,h[0]-.15,h[1]+.15,h[2]-.1,h[3]+.1)}
 for(const q of[[x-w/2,x+w/2,z-d/2,iz0],[x-w/2,x+w/2,iz1,z+d/2],[x-w/2,ix0,iz0,iz1],[ix1,x+w/2,iz0,iz1]])addSurf({x0:q[0],x1:q[1],z0:q[2],z1:q[3],y0:top,y1:top,ax:""});
 wseg(x,z-d/2+.15,w,.3,top,top+1.1,rc);wseg(x,z+d/2-.15,w,.3,top,top+1.1,rc);wseg(x-w/2+.15,z,.3,d,top,top+1.1,rc);wseg(x+w/2-.15,z,.3,d,top,top+1.1,rc);
 const ac=box(2.2,1,2,0x9e9e9e);ac.position.set(x+w/4,top+.5,z-d/4);sc.add(ac);pushC(x+w/4,z-d/4,2.2,2,top+1,top);houseSpots.push({x,z:z+d/4,y:top})}
function scatterM(tx,tz,n,rg,fmin,fmax,sd){for(let j=0;j<n;j++){const w=R(15,21),d=R(13,18),nf=Math.round(R(fmin,fmax));let x,z,k=0;do{x=tx+R(-rg,rg);z=tz+R(-rg,rg)}while(!free(x,z,Math.max(w,d)/2+4)&&++k<30);if(k>=30)continue;mbuild(x,z,w,d,nf,WALL[(j+sd)%5],ROOF[(j+sd)%4])}}
function flatRoof(x,z,w,d,h,rc){const ry=h+.2,L=Math.round(ry*1.7),rx0=x+w/2,m=box(w,.4,d,rc);m.position.set(x,h+.1,z);sc.add(m);addSurf({x0:x-w/2,x1:x+w/2,z0:z-d/2,z1:z+d/2,y0:ry,y1:ry,ax:""});ramp(rx0,rx0+L,z-1.6,z+1.6,ry,0,"x");
 wseg(x,z-d/2+.15,w,.3,ry,ry+1,rc);wseg(x,z+d/2-.15,w,.3,ry,ry+1,rc);wseg(x-w/2+.15,z,.3,d,ry,ry+1,rc);const a=z-d/2,b=z+d/2;wseg(x+w/2-.15,(a+z-2)/2,.3,z-2-a,ry,ry+1,rc);wseg(x+w/2-.15,(z+2+b)/2,.3,b-z-2,ry,ry+1,rc);houseSpots.push({x,z,y:ry})}
function detail2(){const tg=new THREE.ConeGeometry(.2,.7,4),bg=new THREE.IcosahedronGeometry(1,0);
 for(let i=0;i<600;i++){const x=R(-M,M),z=R(-M,M);if(inWater(x,z)||!free(x,z,1.2))continue;const m=new THREE.Mesh(tg,mat([0x3f7d2c,0x4f8f34,0x6aa044][i%3]));m.position.set(x,.3,z);m.rotation.y=R(0,3);sc.add(m)}
 for(let i=0;i<140;i++){const x=R(-M,M),z=R(-M,M);if(inWater(x,z)||!free(x,z,1.5))continue;const m=new THREE.Mesh(bg,mat(i%2?0x2e7d32:0x3a8f3a)),sz=R(.6,1.2);m.scale.set(sz,sz*.8,sz);m.position.set(x,.5*sz,z);m.castShadow=true;sc.add(m)}
 for(let i=0;i<200;i++){const x=R(-M,M),z=R(-M,M);if(inWater(x,z)||!free(x,z,1))continue;const m=box(.18,.18,.18,[0xffeb3b,0xff7043,0xffffff,0xec407a][i%4]);m.castShadow=false;m.position.set(x,.3,z);sc.add(m)}
 for(let i=0;i<110;i++){const x=R(-M,M),z=R(-M,M);if(inWater(x,z)||!free(x,z,3))continue;const sz=R(.9,1.5),tr=box(.5*sz,2.4*sz,.5*sz,0x6d4c41);tr.position.set(x,1.2*sz,z);sc.add(tr);for(const q of[[0,3.4,0,1.7],[.9,3,.4,1.3],[-.8,3.1,-.3,1.3]]){const m=new THREE.Mesh(bg,mat(i%2?0x43a047:0x2e9e4a));m.scale.set(q[3]*sz,q[3]*sz*.9,q[3]*sz);m.position.set(x+q[0]*sz,q[1]*sz,z+q[2]*sz);m.castShadow=true;sc.add(m)}pushC(x,z,.8,.8,6)}
 for(const p of PL.slice(1)){const L=Math.hypot(p[1],p[2]),ux=p[1]/L,uz=p[2]/L,ry=Math.atan2(ux,uz);for(let t=12;t<L-12;t+=7){const m=box(.22,.03,2.6,0xf5f5f5);m.castShadow=false;m.position.set(ux*t,.06,uz*t);m.rotation.y=ry;sc.add(m)}}}
const BAYS=[[-120,505,115],[400,-455,110],[-475,330,70]],RV={x0:-232,z0:-500,dx:24,dz:1000};RV.L=Math.hypot(RV.dx,RV.dz);
function inWater(x,z){if(Math.abs((x-RV.x0)*RV.dz/RV.L-(z-RV.z0)*RV.dx/RV.L)<17)return true;for(const b of BAYS)if(Math.hypot(x-b[0],z-b[1])<b[2]-2)return true;for(const l of lakes)if(Math.hypot(x-l[0],z-l[1])<l[2]-1)return true;return false}
const zips=[];
function cyl(r1,r2,h,c,x,y,z){const m=new THREE.Mesh(new THREE.CylinderGeometry(r1,r2,h,12),mat(c));m.position.set(x,y,z);m.castShadow=true;sc.add(m);return m}
function bx(w,h,d,c,x,y,z,ry){const m=box(w,h,d,c);m.position.set(x,y,z);if(ry)m.rotation.y=ry;sc.add(m);return m}
function rbx(cx,cz,ry,w,h,d,c,ox,oy,oz){const sn=Math.sin(ry),co=Math.cos(ry);bx(w,h,d,c,cx+ox*co+oz*sn,oy,cz-ox*sn+oz*co,ry)}
function boat(x,z,ry,c){rbx(x,z,ry,4.6,1.5,11,c,0,.8,0);rbx(x,z,ry,3,1.2,3.5,c,0,.8,-6.2);rbx(x,z,ry,3.2,1.8,3.4,0xeeeeee,0,2.2,1.5);rbx(x,z,ry,3.5,.3,3.8,0x1565c0,0,3.2,1.5);rbx(x,z,ry,.25,6,.25,0x757575,0,4,-1.5);rbx(x,z,ry,.1,3,2.4,0xffffff,0,4.2,-2.8)}
function zipline(ax,az,ay,bx2,bz2,by){const L=Math.hypot(bx2-ax,bz2-az,by-ay);for(const q of[[ax,az,ay],[bx2,bz2,by]]){cyl(.3,.4,q[2],0x5d4037,q[0],q[2]/2,q[1]);bx(2.4,.25,.25,0x5d4037,q[0],q[2],q[1]);bx(1,.3,1,0xffc107,q[0],q[2]+.4,q[1]);pushC(q[0],q[1],.8,.8,q[2])}
 const m=box(.07,.07,L,0x212121);m.castShadow=false;m.position.set((ax+bx2)/2,(ay+by)/2,(az+bz2)/2);m.lookAt(bx2,by,bz2);sc.add(m);zips.push({ax,az,ay,bx:bx2,bz:bz2,by,L})}
function ferris(x,z){const hub=new THREE.Group();hub.position.set(x,12,z);hub.add(new THREE.Mesh(new THREE.TorusGeometry(10,.35,6,28),mat(0xeeeeee)));
 for(let i=0;i<4;i++){const sp=box(.2,20,.2,0xbdbdbd);sp.rotation.z=i*Math.PI/4;hub.add(sp)}
 for(let i=0;i<12;i++){const a=i/12*6.283,g=box(1.6,1.4,1.6,[0xe53935,0x1e88e5,0xfdd835,0x43a047][i%4]);g.position.set(Math.cos(a)*10,Math.sin(a)*10-1,0);hub.add(g)}
 sc.add(hub);mills.push(hub);bx(.8,13,.8,0x78909c,x,6.5,z-3,0);bx(.8,13,.8,0x78909c,x,6.5,z+3,0);bx(1.2,.6,7,0x546e7a,x,.3,z);pushC(x,z,3,8,13)}
function details(){
 bx(34,.2,1100,0x2f86c8,RV.x0+RV.dx/2,.09,0,Math.atan2(RV.dx,RV.dz));bx(9,.5,3,0x8d6e63,-205,.35,-250);bx(9,.5,3,0x8d6e63,-205,.35,250);bx(.4,2,.4,0x5d4037,-209,1,-251.5);bx(.4,2,.4,0x5d4037,-209,1,-248.5);
 for(const b of BAYS){const m=new THREE.Mesh(new THREE.CylinderGeometry(b[2],b[2],.25,40),mat(0x2f86c8));m.position.set(b[0],.09,b[1]);sc.add(m)}
 // FACTORY
 {const fx=150,fz=300;for(let i=0;i<3;i++){const tz=fz-16+i*16;cyl(4,4,12,0xcfd8dc,fx-42,6,tz);cyl(4.2,4.2,.6,0x90a4ae,fx-42,12.3,tz);pushC(fx-42,tz,8,8,12)}
  bx(1,1,36,0x607d8b,fx-36,9,fz);bx(30,1,1,0x607d8b,fx-20,9,fz-16);bx(26,.6,2.4,0x37474f,fx,1.4,fz+34);for(let i=0;i<7;i++)bx(.6,1.2,2.4,0x263238,fx-12+i*4,.6,fz+34);
  for(let i=0;i<10;i++){const cx=fx+32+R(0,22),cz=fz+30+R(0,18);if(!free(cx,cz,2))continue;const sz=R(1.8,2.8);bx(sz,sz,sz,[0x8d6e63,0xa1887f,0xd7a86e][i%3],cx,sz/2,cz);pushC(cx,cz,sz,sz,sz)}
  bx(1,16,1,0xf9a825,fx+45,8,fz-30);bx(1,16,1,0xf9a825,fx+45,8,fz-10);bx(1.4,1.4,24,0xf9a825,fx+45,16.5,fz-20);bx(.15,6,.15,0x424242,fx+45,13,fz-20);bx(1.2,.6,1.2,0xd32f2f,fx+45,9.8,fz-20);pushC(fx+45,fz-30,1,1,16);pushC(fx+45,fz-10,1,1,16);
  for(let i=0;i<9;i++){bx(.15,2.6,9,0x9e9e9e,fx-60,1.3,fz-40+i*9.5);pushC(fx-60,fz-40+i*9.5,.4,9,2.6)}}
 // SHIPYARD
 {const sx=-120;bx(5,.5,52,0x8d6e63,sx,.35,418);for(let i=0;i<8;i++){bx(.4,1.4,.4,0x5d4037,sx-2.4,.6,396+i*7);bx(.4,1.4,.4,0x5d4037,sx+2.4,.6,396+i*7)}
  boat(-150,440,.2,0xd32f2f);boat(-92,452,-.3,0x1976d2);boat(-122,480,1.4,0xf9a825);boat(-60,490,.6,0x2e7d32);boat(-175,495,0,0xeeeeee);
  rbx(-60,325,.3,10,5,34,0x546e7a,0,3,0);rbx(-60,325,.3,8,1,30,0x8d6e63,0,6,0);rbx(-60,325,.3,6,3,8,0xeceff1,0,8,6);for(let i=0;i<5;i++)rbx(-60,325,.3,1,2,1,0x6d4c41,0,1,-12+i*6);pushC(-60,325,16,38,7);
  for(const cz of[345,360]){bx(2,34,2,0xf57c00,-170,17,cz);pushC(-170,cz,2,2,34)}bx(2,2,40,0xf57c00,-170,34,352);bx(.2,10,.2,0x424242,-170,28,372);
  cyl(2.6,3.2,22,0xffffff,-40,11,395);cyl(2.7,3.1,4,0xd32f2f,-40,6,395);cyl(2.7,3.1,4,0xd32f2f,-40,14,395);cyl(3.2,3.2,1.2,0x37474f,-40,22.6,395);bx(2,2,2,0xffee58,-40,24,395);cyl(0,3,2.5,0xd32f2f,-40,26.2,395);pushC(-40,395,6,6,24)}
 // SENTOSA
 {const bxx=380,bzz=-330;bx(5,.5,70,0x8d6e63,400,.4,-385);for(let i=0;i<10;i++){bx(.4,1.4,.4,0x5d4037,397.6,.6,-352-i*7);bx(.4,1.4,.4,0x5d4037,402.4,.6,-352-i*7)}
  boat(430,-415,.3,0xd32f2f);boat(370,-430,-.2,0x1976d2);boat(405,-445,1.2,0xffffff);boat(455,-440,.5,0xf9a825);
  for(let i=0;i<12;i++){const ux=bxx+R(-50,50),uz=bzz+R(-35,30);if(!free(ux,uz,2))continue;cyl(.06,.06,2.6,0xeeeeee,ux,1.3,uz);cyl(0,1.7,.7,[0xe53935,0x1e88e5,0xfdd835,0xff7043][i%4],ux,2.8,uz);bx(.9,.3,2,0xfafafa,ux+1.4,.2,uz)}
  for(const q of[[-1,-1],[1,-1],[-1,1],[1,1]])bx(.2,3,.2,0x8d6e63,410+q[0]*1.2,1.5,-345+q[1]*1.2);bx(2.8,.2,2.8,0x8d6e63,410,3,-345);bx(2.2,1.8,2.2,0xff7043,410,4,-345);bx(2.8,.2,2.8,0xd84315,410,5,-345);pushC(410,-345,3,3,5);
  bx(3,1.2,3,0xe0c080,360,.6,-300);cyl(.5,.5,2.4,0xe0c080,358.6,1.2,-301.4);cyl(.5,.5,2.4,0xe0c080,361.4,1.2,-298.6);pushC(360,-300,3,3,1.5);
  bx(.15,2.6,.15,0xeeeeee,392,1.3,-300);bx(.15,2.6,.15,0xeeeeee,402,1.3,-300);bx(10,.9,.05,0xffffff,397,2.2,-300);
  ferris(442,-288)}
 // PEAK / MILL / POCHINOK
 for(let i=0;i<6;i++){const tx=-300+R(-45,45),tz=-280+R(-45,45);if(!free(tx,tz,3))continue;cyl(0,2.4,2.4,[0xe53935,0x43a047,0xfdd835][i%3],tx,1.2,tz);pushC(tx,tz,3,3,2.4)}
 bx(.15,10,.15,0x424242,-300,53,-280);bx(2.4,1.4,.1,0xd32f2f,-298.8,56,-280);
 for(let i=0;i<10;i++){const fx=260+R(-75,75),fz=-120+R(-75,75);if(free(fx,fz,6))bx(18,.15,6,i%2?0xc9b04a:0x7cb342,fx,.1,fz)}
 for(let i=0;i<4;i++){const hx=260+R(-40,40),hz=-120+R(-40,40);if(!free(hx,hz,3))continue;cyl(1.4,1.4,2,0xd4b44a,hx,1,hz);cyl(0,1.5,1.2,0xc9a227,hx,2.6,hz);pushC(hx,hz,3,3,3)}
 {let wx=-325,wz=100;for(let k=0;k<20&&!free(wx,wz,6);k++){wx+=7;wz+=5}for(const q of[[-1,-1],[1,-1],[-1,1],[1,1]])bx(.4,14,.4,0x757575,wx+q[0]*2,7,wz+q[1]*2);cyl(4,4,5,0x90a4ae,wx,16.5,wz);cyl(0,4.4,2,0x607d8b,wx,20,wz);pushC(wx,wz,5,5,14)}
 // street lamps + billboards
 for(const p of PL.slice(1)){const L=Math.hypot(p[1],p[2]),ux=p[1]/L,uz=p[2]/L,an=Math.atan2(-uz,ux);for(let t=40;t<L-40;t+=48){const lx=ux*t-uz*4.5,lz=uz*t+ux*4.5;if(!free(lx,lz,1.2))continue;bx(.2,5,.2,0x424242,lx,2.5,lz);bx(1.2,.2,.5,0xfff59d,lx,5.1,lz,an)}}
 for(let i=1;i<9;i++){const p=PL[i],L=Math.hypot(p[1],p[2]),ux=p[1]/L,uz=p[2]/L,lx=ux*L*.55+uz*9,lz=uz*L*.55-ux*9;if(!free(lx,lz,4))continue;bx(.4,5,.4,0x424242,lx-2.5,2.5,lz);bx(.4,5,.4,0x424242,lx+2.5,2.5,lz);bx(7,3.4,.4,[0xe53935,0x1e88e5,0xfdd835,0x43a047][i%4],lx,6,lz,Math.atan2(-uz,ux)+1.57);pushC(lx,lz,6,1,5)}
 {const sx=170,sz=-250;label("Stunt Park",sx,sz,20);
  ramp(108,126,sz-5,sz+5,0,4.6,"x");ramp(150,172,sz-5,sz+5,4.6,0,"x");
  ramp(108,126,sz+9,sz+19,0,3.2,"x");ramp(146,164,sz+9,sz+19,3.2,0,"x");
  ramp(188,208,sz-6,sz+6,0,9,"x");ramp(250,274,sz-6,sz+6,9,0,"x");
  ramp(196,210,sz+24,sz+32,0,3,"x");slabP(210,224,sz+24,sz+32,3,0x8d8d8d);ramp(224,238,sz+24,sz+32,3,0,"x");
  for(let i=0;i<8;i++){cyl(.7,.7,.6,0x212121,100+i*1.6,.3,sz+30);cyl(.7,.7,.6,0xd32f2f,100+i*1.6,.9,sz+30)}
  bx(.2,6,.2,0x424242,104,3,sz-8);bx(2.6,1.4,.1,0xffeb3b,105,6,sz-8)}
 zipline(185,300,16,305,235,8);zipline(-255,-235,24,-125,-125,9);zipline(345,-255,14,280,-160,8);zipline(-150,340,18,-250,150,8);detail2()}
details();
function nearZip(){if(zip||drv)return null;for(const z of zips){if(Math.hypot(P.x-z.ax,P.z-z.az)<4)return{z,dir:1};if(Math.hypot(P.x-z.bx,P.z-z.bz)<4)return{z,dir:-1}}return null}
function zipStep(dt){const z=zip.z;zip.u+=zip.dir*(30/z.L)*dt;if(zip.u>=1||zip.u<=0){zip=null;P.vy=0;note("Arrived");return}P.x=z.ax+(z.bx-z.ax)*zip.u;P.z=z.az+(z.bz-z.az)*zip.u;P.y=Math.max(0,z.ay+(z.by-z.ay)*zip.u-1.9);P.mx=P.mz=0;P.moving=false}
function mergeStatic(){const groups={},rm=[];
 for(const o of sc.children){if(!o.isMesh||!o.material||o.material.map||o.material.transparent||o.material.isMeshBasicMaterial)continue;const k=o.material.color.getHex()+(o.castShadow?"c":"n");(groups[k]=groups[k]||{mat:o.material,cs:o.castShadow,list:[]}).list.push(o);rm.push(o)}
 for(const k in groups){const G2=groups[k],pos=[],nor=[];for(const o of G2.list){o.updateMatrix();const g=o.geometry.index?o.geometry.toNonIndexed():o.geometry.clone();g.applyMatrix4(o.matrix);pos.push(g.attributes.position.array);nor.push(g.attributes.normal.array);g.dispose()}
  const tp=pos.reduce((a,b)=>a+b.length,0),P2=new Float32Array(tp),N2=new Float32Array(tp);let off=0;for(let i=0;i<pos.length;i++){P2.set(pos[i],off);N2.set(nor[i],off);off+=pos[i].length}
  const bg=new THREE.BufferGeometry();bg.setAttribute("position",new THREE.BufferAttribute(P2,3));bg.setAttribute("normal",new THREE.BufferAttribute(N2,3));const m=new THREE.Mesh(bg,G2.mat);m.castShadow=G2.cs;m.receiveShadow=true;m.matrixAutoUpdate=false;sc.add(m)}
 for(const o of rm){sc.remove(o);o.geometry.dispose()}}
try{mergeStatic()}catch(e){console.warn('merge skipped',e)}
seeded=false;
// zone wall
const zoneM=new THREE.Mesh(new THREE.CylinderGeometry(1,1,70,64,1,true),new THREE.MeshBasicMaterial({color:0xff3030,transparent:true,opacity:.22,side:THREE.DoubleSide,depthWrite:false}));sc.add(zoneM);
// ---------- helpers ----------
const clampMap=o=>{o.x=cl(o.x,-M,M);o.z=cl(o.z,-M,M)};
function resolve(o,r){const one=c=>{if(o.y>=c.h-.4||o.y+1.7<=c.y0)return;const nx=cl(o.x,c.x0,c.x1),nz=cl(o.z,c.z0,c.z1),dx=o.x-nx,dz=o.z-nz,d2=dx*dx+dz*dz;
 if(d2<r*r){if(d2>1e-6){const d=Math.sqrt(d2);o.x+=dx/d*(r-d);o.z+=dz/d*(r-d)}else o.x=c.x0-r}};
 for(let i=((o.x-r+M+30)/CSZ)|0;i<=((o.x+r+M+30)/CSZ)|0;i++)for(let j=((o.z-r+M+30)/CSZ)|0;j<=((o.z+r+M+30)/CSZ)|0;j++){const a=grid[i*100+j];if(a)for(const c of a)one(c)}
 for(const c of GLW){if(c.rad){if(o.y>=c.h-.4)continue;const dx=o.x-c.cx,dz=o.z-c.cz,d=Math.hypot(dx,dz),rr=c.rad+r;if(d<rr){if(d>1e-6){o.x+=dx/d*(rr-d);o.z+=dz/d*(rr-d)}else o.x+=rr}}else one(c)}clampMap(o)}
function blockC(x,y,z){const a=grid[gk(x,z)];if(a)for(const c of a)if(x>c.x0&&x<c.x1&&z>c.z0&&z<c.z1&&y<c.h&&y>=c.y0)return c;for(const c of GLW)if(inG(c,x,y,z))return c;return null}
function rayStop(ax,ay,az,bx2,by,bz){const d=Math.hypot(bx2-ax,by-ay,bz-az);for(let i=1.2;i<d;i+=.4){const k=i/d,x=ax+(bx2-ax)*k,y=ay+(by-ay)*k,z=az+(bz-az)*k,c=blockC(x,y,z);if(c)return{x,y,z,c}}return null}
function blocked(x,y,z){const a=grid[gk(x,z)];if(a)for(const c of a)if(x>c.x0&&x<c.x1&&z>c.z0&&z<c.z1&&y<c.h&&y>=c.y0)return true;for(const c of GLW)if(inG(c,x,y,z))return true;return false}
const vcMat=new THREE.MeshLambertMaterial({vertexColors:true});
function mergeMeshes(ms){const pos=[],nor=[],col=[];let n=0;for(const m of ms){m.updateMatrix();const g=m.geometry.index?m.geometry.toNonIndexed():m.geometry.clone();g.applyMatrix4(m.matrix);const pp=g.attributes.position.array,nn=g.attributes.normal.array,c=m.material.color,cc=new Float32Array(pp.length);for(let i=0;i<pp.length;i+=3){cc[i]=c.r;cc[i+1]=c.g;cc[i+2]=c.b}pos.push(pp);nor.push(nn);col.push(cc);n+=pp.length;g.dispose()}
 const P2=new Float32Array(n),N2=new Float32Array(n),C2=new Float32Array(n);let o=0;for(let i=0;i<pos.length;i++){P2.set(pos[i],o);N2.set(nor[i],o);C2.set(col[i],o);o+=pos[i].length}
 const bg=new THREE.BufferGeometry();bg.setAttribute("position",new THREE.BufferAttribute(P2,3));bg.setAttribute("normal",new THREE.BufferAttribute(N2,3));bg.setAttribute("color",new THREE.BufferAttribute(C2,3));const m=new THREE.Mesh(bg,vcMat);m.castShadow=true;m.receiveShadow=true;return m}
function tintMesh(m,hex,k){const c=new THREE.Color(hex),a=m.geometry.attributes.color.array;for(let i=0;i<a.length;i+=3){a[i]=a[i]*(1-k)+c.r*k;a[i+1]=a[i+1]*(1-k)+c.g*k;a[i+2]=a[i+2]*(1-k)+c.b*k}m.geometry.attributes.color.needsUpdate=true}
const HG={sph:null,cyl:null,cylT:null,box:null};
function human(shirt,pants,skin,o){o=o||{};if(!HG.sph){HG.sph=new THREE.SphereGeometry(1,10,8);HG.cyl=new THREE.CylinderGeometry(1,1,1,10);HG.cylT=new THREE.CylinderGeometry(1,.82,1,10);HG.box=new THREE.BoxGeometry(1,1,1)}
 const g=new THREE.Group(),parts=[],ch=o.ch===undefined?-1:o.ch,dk=(c,f)=>new THREE.Color(c).multiplyScalar(f).getHex(),hr=o.hr===undefined?0x3e2723:o.hr;
 const M2=(geo,c,x,y,z,sx,sy,sz,rx,ry,rz)=>{const m=new THREE.Mesh(geo,mat(c));m.position.set(x,y,z);m.scale.set(sx,sy,sz);if(rx)m.rotation.x=rx;if(ry)m.rotation.y=ry;if(rz)m.rotation.z=rz;m.castShadow=true;parts.push(m);return m};
 const Sp=(c,x,y,z,a,b,d,rx,ry,rz)=>M2(HG.sph,c,x,y,z,a,b===undefined?a:b,d===undefined?a:d,rx,ry,rz),Cy=(c,x,y,z,a,h,d,rx,ry,rz)=>M2(HG.cyl,c,x,y,z,a,h,d===undefined?a:d,rx,ry,rz),Ct=(c,x,y,z,a,h,d,rx,ry,rz)=>M2(HG.cylT,c,x,y,z,a,h,d===undefined?a:d,rx,ry,rz),Bx=(c,x,y,z,a,b,d,rx,ry,rz)=>M2(HG.box,c,x,y,z,a,b,d,rx,ry,rz);
 const mkLeg=px=>{const l=M2(HG.cylT,pants,0,-.4,0,.15,.8,.15);parts.pop();const sh=M2(HG.box,0x1b1b1b,0,-.78,-.05,.19,.14,.36);parts.pop();const kn=M2(HG.sph,dk(pants,.8),0,-.38,-.1,.12,.1,.1);parts.pop();const lm=mergeMeshes([l,sh,kn]);lm.position.set(px,.88,0);g.add(lm);return lm};
 const L=mkLeg(-.17),Rr=mkLeg(.17);
 // torso, belt, shoulders, neck, head
 Cy(shirt,0,1.28,0,.33,.78,.2);Cy(0x222222,0,.9,0,.335,.07,.215);Bx(0xffd54f,0,.9,-.215,.07,.06,.02);
 const sh2=dk(shirt,.78);Bx(sh2,-.15,1.32,-.205,.12,.1,.02);Bx(sh2,.15,1.32,-.205,.12,.1,.02);
 Sp(shirt,-.38,1.6,0,.13);Sp(shirt,.38,1.6,0,.13);
 Ct(shirt,-.43,1.27,0,.095,.64,.095);Ct(shirt,.43,1.38,-.22,.095,.64,.095,-1.25);
 Sp(skin,-.43,.93,0,.088);Sp(skin,.43,1.49,-.52,.088);
 Cy(skin,0,1.66,0,.085,.14);
 Sp(skin,0,1.88,0,.22,.25,.23);
 Bx(0xffffff,-.085,1.9,-.215,.075,.05,.02);Bx(0xffffff,.085,1.9,-.215,.075,.05,.02);Bx(0x111111,-.085,1.9,-.228,.035,.04,.02);Bx(0x111111,.085,1.9,-.228,.035,.04,.02);
 Bx(0x2b1b12,-.085,1.96,-.222,.09,.02,.02);Bx(0x2b1b12,.085,1.96,-.222,.09,.02,.02);Bx(dk(skin,.85),0,1.84,-.238,.045,.06,.04);Bx(0x7a2b2b,0,1.78,-.226,.09,.018,.02);
 const ht=o.hat||0;
 const HX=(w,h,d,c,x,y,z,rx,rz)=>Bx(c,x,y+.07,z,w,h,d,rx,0,rz);
 if(ht===0||ht===1||ht===5||ht===7||ht===9)Sp(hr,0,1.96,.03,.235,.2,.24);
 if(ht===1){HX(.45,.1,.45,0xd32f2f,0,2.1,0);HX(.4,.04,.25,0xb71c1c,0,2.06,-.3)}
 if(ht===2)HX(.46,.28,.46,0x1976d2,0,2.08,0);
 if(ht===3){HX(.5,.3,.5,0x4b5320,0,2.07,0);HX(.38,.1,.05,0x111111,0,1.95,-.26)}
 if(ht===4){HX(.46,.16,.46,0xffc107,0,2.1,0);for(const dx of[-.17,0,.17])HX(.08,.14,.08,0xffc107,dx,2.25,0)}
 if(ht===5)HX(.46,.08,.46,0xd32f2f,0,1.96,0);
 if(ht===6){HX(.9,.05,.9,0x6d4c41,0,2.0,0);HX(.42,.24,.42,0x6d4c41,0,2.14,0)}
 if(ht===7){HX(.1,.3,.1,0xd32f2f,-.18,2.25,0,0,.3);HX(.1,.3,.1,0xd32f2f,.18,2.25,0,0,-.3)}
 if(ht===8){HX(.44,.2,.44,0x111111,0,1.74,-.01);HX(.46,.1,.46,0x111111,0,1.98,0)}
 if(ht===9)HX(.5,.04,.5,0xffe082,0,2.4,0);
 const pk=o.pk||0;
 if(pk===1)Bx(0x5d4037,0,1.28,.3,.5,.7,.25);
 if(pk===2)Bx(0xb71c1c,0,1.12,.26,.7,1.1,.08,.12);
 if(pk===3){Bx(0xffffff,-.55,1.55,.28,.9,.06,.5,0,0,.5);Bx(0xffffff,.55,1.55,.28,.9,.06,.5,0,0,-.5)}
 if(pk===4){Bx(0x607d8b,0,1.28,.32,.5,.7,.3);Bx(0xff7043,-.15,.82,.32,.12,.3,.12);Bx(0xff7043,.15,.82,.32,.12,.3,.12)}
 if(pk===5){Bx(0x5d4037,.55,1.2,.3,.08,1.2,.08);Bx(0x1565c0,.85,1.6,.3,.6,.4,.05)}
 const gl=o.gl||0;
 if(gl===1)Bx(0x111111,0,1.9,-.235,.46,.1,.04);
 if(gl===2)Bx(0x4dd0e1,0,1.9,-.235,.46,.1,.04);
 if(gl===3){Bx(0xff9800,-.1,1.9,-.235,.16,.12,.04);Bx(0xff9800,.1,1.9,-.235,.16,.12,.04)}
 // character signatures
 if(ch===1){Bx(0x00e5ff,0,2.2,0,.52,.04,.04);Bx(0x00e5ff,-.26,1.9,0,.1,.16,.1);Bx(0x00e5ff,.26,1.9,0,.1,.16,.1)}
 if(ch===2)for(let i=0;i<3;i++)Bx(0x1b5e20,0,1.45-i*.14,-.2,.62,.06,.02);
 if(ch===3){Bx(0x90a4ae,0,1.36,-.215,.5,.45,.05);Sp(0x90a4ae,-.4,1.62,0,.17);Sp(0x90a4ae,.4,1.62,0,.17)}
 if(ch===4){Sp(0x37474f,0,1.9,.05,.28,.27,.27);Bx(0x111111,0,1.78,-.23,.4,.14,.04)}
 if(ch===5){Bx(0xff4081,0,1.36,-.21,.13,.13,.02,0,0,.785);Sp(0xff4081,-.04,1.4,-.21,.045);Sp(0xff4081,.04,1.4,-.21,.045)}
 if(ch===6)for(let i=-2;i<=2;i++)Bx(i%2?0xff6d00:0xffeb3b,i*.13,.98,-.2,.1,.16,.02,0,0,i%2?.4:-.4);
 if(ch===7){Sp(0xffffff,0,1.63,0,.3,.08,.22);Bx(0xffffff,-.43,.96,0,.14,.08,.14);Bx(0xffffff,.43,1.34,-.5,.14,.08,.14)}
 if(ch===8){Bx(0x8b1a1a,-.4,1.64,0,.28,.07,.28,0,0,.2);Bx(0x8b1a1a,.4,1.64,0,.28,.07,.28,0,0,-.2);for(let i=0;i<3;i++)Bx(0x8b1a1a,0,1.45-i*.12,-.205,.52,.09,.03);Bx(0xcfd8dc,.2,1.3,.3,.05,1.2,.05,0,0,.5)}
 if(ch===9){Bx(0x00e5ff,-.12,1.3,-.21,.03,.5,.02);Bx(0x00e5ff,.12,1.3,-.21,.03,.5,.02);Bx(0x00e5ff,-.43,1.2,0,.12,.05,.12);Bx(0x00e5ff,.43,1.4,-.28,.12,.05,.12)}
 if(ch===10){Bx(0x212121,-.14,1.4,-.206,.16,.14,.02);Bx(0x212121,.12,1.12,-.206,.14,.12,.02);Bx(0xeeeeee,-.43,1.1,-.05,.05,.18,.02);Sp(0x3a4a1c,.02,1.94,.04,.2,.12,.2)}
 if(ch===11){Sp(0xffd54f,-.4,1.62,0,.16);Sp(0xffd54f,.4,1.62,0,.16);Bx(0xffd54f,0,1.36,-.215,.5,.5,.04);Bx(0xfff59d,0,1.36,-.24,.14,.14,.02,0,0,.785)}
 g.add(mergeMeshes(parts));
 const gun=box(.1,.14,.6,0x222222);gun.position.set(.46,1.28,-.6);g.add(gun);
 g.L=L;g.R=Rr;g.gun=gun;return g}
// ---------- game data ----------
const G=[{n:"G18",d:20,r:.28,s:.012,mag:15,c:0xcfd8dc,L:.4},{n:"MP5",d:12,r:.085,s:.05,mag:40,c:0x66bb6a,L:.6},{n:"AK47",d:25,r:.12,s:.035,mag:30,c:0xab47bc,L:.8},{n:"AWM",d:90,r:1.1,s:0,mag:8,c:0xffca28,L:1.1,z:6},{n:"Woodpecker",d:55,r:.55,s:.003,mag:10,c:0x8d6e63,L:1,z:4},
 {n:"UMP",d:13,r:.095,s:.045,mag:30,c:0x4dd0e1,L:.6},{n:"M1887",d:10,pel:8,rg:42,r:.9,s:.09,mag:4,c:0xff8a65,L:.9},{n:"SCAR",d:23,r:.11,s:.028,mag:30,c:0xff7043,L:.85},
 {n:"Kar98k",d:70,r:.95,s:0,mag:5,c:0x8d6e63,L:1.1,z:4},{n:"Desert Eagle",d:34,r:.38,s:.012,mag:7,c:0xffd54f,L:.45},{n:"M249",d:15,r:.065,s:.07,mag:100,c:0x78909c,L:.9},
 {n:"P90",d:11,r:.06,s:.055,mag:50,c:0x90a4ae,L:.6},{n:"Vector",d:14,r:.07,s:.05,mag:33,c:0x26c6da,L:.55},{n:"M4A1",d:24,r:.1,s:.026,mag:30,c:0x607d8b,L:.8},{n:"Groza",d:27,r:.105,s:.03,mag:30,c:0xaed581,L:.85},
 {n:"SKS",d:38,r:.3,s:.008,mag:10,c:0xa1887f,L:1,z:3},{n:"M82B",d:110,r:1.4,s:0,mag:5,c:0xe53935,L:1.2,z:8},{n:"SPAS-12",d:9,pel:10,rg:38,r:.75,s:.1,mag:6,c:0xffab40,L:.9},{n:"Revolver",d:42,r:.5,s:.01,mag:6,c:0xbcaaa4,L:.45}];
const DIFF=[{n:"Normal",sk:0,dmg:1,hp:1,zone:1,see:1},{n:"Hard",sk:.12,dmg:1.25,hp:1.25,zone:1.25,see:1.2},{n:"Insane",sk:.22,dmg:1.5,hp:1.6,zone:1.5,see:1.4}];
const SKINS=[["Default",0,0],["Gold",0xffc107,600],["Neon",0x39ff14,400],["Crimson",0xd32f2f,400],["Ice",0x7fd8ff,500],["Royal",0x7e57c2,500],["Carbon",0x263238,350],["Inferno",0xff6d00,700],["Toxic",0x76ff03,450],["Sakura",0xf48fb1,550],["Void",0x6a1b9a,800],["Aqua",0x00e5ff,500],["Blood Moon",0xb71c1c,900],["Chrome",0xeceff1,650],["Galaxy",0x3d5afe,850],["Emerald",0x00c853,600],["Rose Gold",0xe8a87c,1000]];
const ZS=[[45,330,35],[40,200,30],[35,100,25],[30,30,25]],TEAM={e:[0xc62828,0xef6c00,0x7b1fa2,0x455a64,0x00838f],a:[0x1976d2,0x0288d1,0x00897b]},EMO=["😀","😎","😂","🔥","👍","💃"];
let P,bots=[],loot=[],tracers=[],phase="menu",plane={vx:60},zn={x:0,z:0,r:M,st:-1,ph:"wait",t:0,wait:30,dur:0},kills=0,cash=0,runOn=false,heal=0,t0=0,last=0,yaw=0,pitch=-.15,tyaw=0,tpitch=-.15,inv=[],ci=0,mk=0,fcd=0,over=true,cs=null,grace=0,em={i:0,t:0},camSnap=true,gloo=0,aimLock=true,gcd=0,lockT=null,veh=[],drv=null,nearCar=false,lootId=0,scoped=false,diff=num("bb3_diff",0),editMode=false,healT0=0,stepT=0,spec=null,lastW="",ST={dmg:0,hs:0,shots:0,hits:0,taken:0,log:[]},laneZ=0,botClock=0,zip=null,gren=0,ggcd=0,shk=0,grs=[],fxs=[],CH={speed:1,dmg:1,hp:200,heal:1,stealth:1};
const keys={},joy={id:null,x:0,y:0,ox:0,oy:0},touch=("ontouchstart" in window)||navigator.maxTouchPoints>0;let fireOn=false,lookId=null,lx=0,ly=0,jumpReq=false;
const TOPS=[["Blue",0x3a7bd5,0],["Red",0xd32f2f,0],["Green",0x2e7d32,0],["Black",0x212121,0],["Pink",0xec407a,0],["Gold",0xffc107,300],["Orange",0xff7043,150],["Purple",0x8e24aa,150],["White",0xf5f5f5,100],["Camo",0x556b2f,250],["Neon",0x39ff14,400],["Royal",0x283593,300],["Cyber",0x00e5ff,350],["Lava",0xff3d00,300],["Sakura",0xf48fb1,250],["Midnight",0x1a237e,200],["Emerald",0x00c853,300],["Ghost",0xb0bec5,250]],BOTS=[["Gray",0x37474f,0],["Jeans",0x1e4fa3,0],["Khaki",0xa1887f,0],["Black",0x111111,0],["Camo",0x4b5320,150],["Red",0xb71c1c,150],["White",0xe0e0e0,100],["Gold",0xffc107,300],["Cyber",0x00bcd4,250],["Navy",0x0d1b4a,150],["Lava",0xd84315,250]],HATS=[["None",0,0],["Cap",0,0],["Beanie",0,100],["Helmet",0,200],["Crown",0,500],["Headband",0,150],["Cowboy",0,250],["Horns",0,300],["Ninja",0,350],["Halo",0,600]],BACK=[["None",0,0],["Backpack",0,0],["Cape",0,300],["Wings",0,500],["Jetpack",0,450],["Flag",0,200]],GL=[["Off",0,0],["Shades",0,100],["Visor",0,150],["Goggles",0,200]];
const CHARS=[{n:"Rookie",pr:0,ab:"Balanced fighter",skin:0xffcc99,top:0,bot:1,hat:1,pk:0,gl:0,st:{}},
 {n:"Nova",pr:800,ab:"+15% move speed",skin:0xe0ac69,top:4,bot:3,hat:2,pk:1,gl:1,st:{speed:1.15}},
 {n:"Viper",pr:1200,ab:"+12% weapon damage",skin:0xc68642,top:2,bot:3,hat:3,pk:0,gl:1,st:{dmg:1.12}},
 {n:"Titan",pr:1600,ab:"+30 max HP",skin:0xf1c27d,top:5,bot:2,hat:3,pk:2,gl:0,st:{hp:230}},
 {n:"Ghost",pr:2200,ab:"Bots spot you from half distance",skin:0xffdbac,top:3,bot:3,hat:2,pk:2,gl:1,st:{stealth:.55}},
 {n:"Pulse",pr:60,cur:"d",ab:"Heals 60% faster",skin:0x8d5524,top:1,bot:1,hat:4,pk:0,gl:1,st:{heal:1.6}},
 {n:"Blaze",pr:2500,ab:"+10% damage · +8% speed",skin:0xe0ac69,top:6,bot:5,hat:7,pk:4,gl:3,st:{dmg:1.1,speed:1.08}},
 {n:"Frost",pr:2800,ab:"Heals 30% faster · starts with 30 armor",skin:0xffdbac,top:8,bot:6,hat:2,pk:1,gl:2,st:{heal:1.3,ar:30}},
 {n:"Samurai",pr:3000,ab:"+20% damage · 180 HP",skin:0xf1c27d,top:11,bot:3,hat:8,pk:2,gl:0,st:{dmg:1.2,hp:180}},
 {n:"Cyber",pr:3200,ab:"+25% move speed",skin:0x8d5524,top:3,bot:3,hat:3,pk:4,gl:2,st:{speed:1.25}},
 {n:"Zombie",pr:3500,ab:"Regenerates 1 HP every second",skin:0x7cb342,top:9,bot:4,hat:5,pk:0,gl:0,st:{regen:1}},
 {n:"Golden",pr:150,cur:"d",ab:"+25% damage · +20 armor · +10% speed",skin:0xffd54f,top:5,bot:7,hat:4,pk:3,gl:1,st:{dmg:1.25,ar:20,speed:1.1}}];
let selChar=num("bb3_char",0);if(!jl("bb3_chars",[0]).includes(selChar)||!CHARS[selChar])selChar=0;
let OUT={top:0,bot:1,hat:1,pk:0,gl:0};try{Object.assign(OUT,JSON.parse(ls.get("bb3_out","{}")))}catch(e){}
let pm;function applyOutfit(){if(pm)sc.remove(pm);pm=human(TOPS[OUT.top][1],BOTS[OUT.bot][1],CHARS[selChar].skin,{hat:OUT.hat,pk:OUT.pk,gl:OUT.gl,ch:selChar});sc.add(pm)}applyOutfit();
function wardrobeHTML(){const own=jl("bb3_own",[]),row=(t,arr,k,g)=>"<div class='sub' style='margin:8px 0 3px;color:#ffd400'>"+t+"</div><div class='seg' style='flex-wrap:wrap'>"+arr.map((a,i)=>"<button data-w='"+k+"' data-i='"+i+"' class='"+(OUT[k]===i?"on":"")+"'>"+(g?im(g,i,"wi"):"")+a[0]+(!a[2]||own.includes(k+i)?"":"<br>"+ICO.coin+a[2])+"</button>").join("")+"</div>";
 return "<div class='sub'>Your "+ICO.coin+wallet+" — tap to wear / buy</div>"+row("👕 Top",TOPS,"top","top")+row("👖 Pants",BOTS,"bot","bot")+row("🎩 Headgear",HATS,"hat","hat")+row("🎒 Back",BACK,"pk","back")+row("🕶 Glasses",GL,"gl","")}
function wardrobe(){$("mbody").innerHTML=wardrobeHTML()}
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-w]");if(!t)return;const k=t.dataset.w,i=+t.dataset.i,a={top:TOPS,bot:BOTS,hat:HATS,pk:BACK,gl:GL}[k][i],own=jl("bb3_own",[]);
 if(a[2]&&!own.includes(k+i)){if(wallet<a[2]){t.textContent="Need 🪙"+a[2];return}wallet-=a[2];own.push(k+i);ls.set("bb3_own",JSON.stringify(own));sv()}OUT[k]=i;ls.set("bb3_out",JSON.stringify(OUT));applyOutfit();refreshModal();lobby()});

const chute=new THREE.Mesh(new THREE.SphereGeometry(3,14,8,0,6.283,0,1.57),mat(0xff7043,{side:THREE.DoubleSide}));sc.add(chute);
const planeM=new THREE.Group();planeM.props=[];{
 const M3=(geo,c)=>new THREE.Mesh(geo,mat(c)),add=(m,x,y,z)=>{m.position.set(x,y,z);planeM.add(m);return m};
 const body=add(M3(new THREE.CylinderGeometry(1.7,1.7,17,14),0xeceff1),0,0,0);body.rotation.x=Math.PI/2;
 const nose=add(M3(new THREE.ConeGeometry(1.7,4.6,14),0xcfd8dc),0,0,-10.8);nose.rotation.x=-Math.PI/2;
 const tail=add(M3(new THREE.ConeGeometry(1.7,6,14),0xcfd8dc),0,.3,11.5);tail.rotation.x=Math.PI/2;
 for(const z of[-2,4.5]){const st=add(M3(new THREE.CylinderGeometry(1.74,1.74,1.6,14),0x1565c0),0,0,z);st.rotation.x=Math.PI/2}
 for(const sx of[-1,1]){add(box(.3,.5,1.5,0x263238),sx*1.1,.75,-8.7);for(let i=0;i<7;i++)add(box(.06,.4,.6,0x263238),sx*1.72,.55,-5+i*1.7);
  const wing=add(box(14,.35,4.6,0xb0bec5),sx*8.5,-.7,.4);wing.rotation.y=-sx*.1;
  const eng=add(M3(new THREE.CylinderGeometry(.6,.6,2.6,10),0x78909c),sx*7,-1.2,-.7);eng.rotation.x=Math.PI/2;
  const pr=new THREE.Group();pr.position.set(sx*7,-1.2,-2.1);for(let k=0;k<3;k++){const b=box(.18,2.2,.05,0x37474f);b.rotation.z=k*2.094;pr.add(b)}planeM.add(pr);planeM.props.push(pr);
  add(box(8,.25,2.2,0xb0bec5),sx*3.6,.5,11.2)}
 add(box(.08,2,1.7,0x455a64),1.74,0,2);add(box(.3,4.2,3.4,0xd32f2f),0,2.6,10.6);
 const belly=add(box(2.4,.4,10,0xb0bec5),0,-1.6,0)}
planeM.scale.setScalar(1.25);sc.add(planeM);
const mflash=new THREE.Mesh(new THREE.SphereGeometry(.18,6,4),new THREE.MeshBasicMaterial({color:0xffe9a0,transparent:true,opacity:.9}));mflash.visible=false;sc.add(mflash);let mfT=0;
const etex={};const spr=new THREE.Sprite(new THREE.SpriteMaterial({depthTest:false,transparent:true}));spr.scale.set(1.6,1.6,1);spr.visible=false;sc.add(spr);
const lockS=(()=>{const c=document.createElement('canvas');c.width=c.height=64;const g=c.getContext('2d');g.strokeStyle='#ff3b3b';g.lineWidth=5;g.beginPath();g.arc(32,32,22,0,6.3);g.moveTo(32,2);g.lineTo(32,14);g.moveTo(32,50);g.lineTo(32,62);g.moveTo(2,32);g.lineTo(14,32);g.moveTo(50,32);g.lineTo(62,32);g.stroke();const sp=new THREE.Sprite(new THREE.SpriteMaterial({map:new THREE.CanvasTexture(c),depthTest:false,transparent:true}));sp.scale.set(1.5,1.5,1);sp.visible=false;sc.add(sp);return sp})();
function emTex(i){if(etex[i])return etex[i];const c=document.createElement("canvas");c.width=c.height=128;const g=c.getContext("2d");g.font="96px sans-serif";g.textAlign="center";g.textBaseline="middle";g.fillText(EMO[i],64,72);const t=new THREE.CanvasTexture(c),u=iuL("emo",i);if(u){const m=new Image();m.onload=()=>{g.clearRect(0,0,128,128);g.drawImage(m,0,0,128,128);t.needsUpdate=true};m.src=u}return etex[i]=t}
$("emw").innerHTML=EMO.map((e,i)=>"<button data-e='"+i+"'>"+(im("emo",i)||e)+"</button>").join("");
$("emw").addEventListener("click",e=>{const t=e.target.closest("[data-e]");if(!t||over)return;em={i:+t.dataset.e,t:2.6};sfxEmote(+t.dataset.e);spr.material.map=emTex(em.i);spr.material.needsUpdate=true;$("emw").style.display="none"});
const togEm=()=>{const w=$("emw");w.style.display=w.style.display==="grid"?"none":"grid"};$("emb").onclick=togEm;
const note=(t,c)=>{const e=$("note");e.textContent=t;e.style.color=c||"";e.style.textShadow=c?"0 0 12px "+c+",0 2px 4px #000":"";e.style.opacity=1;clearTimeout(note.h);note.h=setTimeout(()=>e.style.opacity=0,2400)};
const fmt=t=>{t=Math.max(0,Math.ceil(t));return (t/60|0)+":"+("0"+t%60).slice(-2)};
const zd=()=>(3+Math.max(0,zn.st)*2.5)*DIFF[diff].zone;
const gcache={},mcache={},mdl={},ringG=new THREE.CylinderGeometry(.6,.6,.05,16),ringM={};
function pb(w,h,d,c){const k=w+"_"+h+"_"+d;if(!gcache[k])gcache[k]=new THREE.BoxGeometry(w,h,d);if(!mcache[c])mcache[c]=mat(c);return new THREE.Mesh(gcache[k],mcache[c])}
function part(g,w,h,d,c,x,y,z,rz){const m=pb(w,h,d,c);m.position.set(x,y,z);if(rz)m.rotation.z=rz;g.add(m);return m}
function model(type,gi,sk){const key=type+gi+(sk||"");if(mdl[key])return mdl[key].clone();const g=new THREE.Group(),dk=0x222222,W=0x6d4c41;
 if(type==="gun"){const c=G[gi].c;
  if(gi===0){part(g,.5,.12,.14,c,0,.1,0);part(g,.13,.3,.12,dk,-.12,-.08,0,.2);part(g,.2,.06,.06,dk,.3,.1,0)}
  else if(gi===1){part(g,.7,.15,.13,c,0,.08,0);part(g,.1,.32,.1,dk,.05,-.12,0);part(g,.3,.05,.05,dk,.5,.1,0);part(g,.28,.1,.08,dk,-.45,.1,0);part(g,.12,.2,.1,dk,-.2,-.1,0,.2)}
  else if(gi===2){part(g,.95,.13,.12,c,0,.08,0);part(g,.3,.1,.14,W,.35,.05,0);part(g,.1,.34,.1,dk,0,-.14,0,.35);part(g,.4,.14,.1,W,-.62,.04,0);part(g,.4,.05,.05,dk,.65,.1,0);part(g,.12,.2,.1,dk,-.25,-.1,0,.2)}
  else if(gi===3){part(g,.9,.15,.12,c,0,.08,0);part(g,1.3,.06,.06,dk,.95,.1,0);part(g,.45,.14,.1,dk,-.65,.05,0);part(g,.4,.1,.1,0x111111,.1,.24,0);part(g,.06,.08,.12,0x4fc3f7,.32,.24,0);part(g,.06,.08,.12,0x4fc3f7,-.12,.24,0);part(g,.08,.22,.08,dk,.5,-.1,0,.3)}
  else if(gi===4){part(g,1.1,.1,.1,W,0,.08,0);part(g,.3,.1,.1,dk,.2,.2,0);part(g,.06,.08,.12,0x4fc3f7,.35,.2,0);part(g,.5,.05,.05,dk,.8,.1,0);part(g,.08,.2,.08,dk,.1,-.1,0)}
  else if(gi===5){part(g,.75,.15,.12,c,0,.08,0);part(g,.1,.3,.1,dk,.1,-.12,0);part(g,.3,.06,.06,dk,-.5,.1,0);part(g,.2,.05,.05,dk,.45,.1,0);part(g,.3,.04,.06,0x111111,0,.18,0)}
  else if(gi===6){part(g,1,.08,.08,dk,.5,.1,0);part(g,.3,.1,.12,W,.35,.04,0);part(g,.5,.14,.1,W,-.55,.04,0);part(g,.4,.14,.12,c,0,.08,0)}
  else if(gi===7){part(g,.95,.14,.12,c,0,.08,0);part(g,.1,.32,.1,dk,0,-.15,0,.2);part(g,.4,.14,.1,dk,-.65,.05,0);part(g,.45,.05,.05,dk,.7,.1,0);part(g,.3,.06,.06,0x111111,.1,.2,0);part(g,.35,.1,.12,0x3e2723,.4,.04,0)}
  else if(gi===8){part(g,1.35,.1,.1,W,0,.08,0);part(g,.6,.04,.04,dk,.9,.1,0);part(g,.1,.08,.14,0xbdbdbd,-.1,.14,0);part(g,.4,.09,.09,0x111111,.1,.22,0);part(g,.06,.08,.12,0x4fc3f7,.3,.22,0)}
  else if(gi===9){part(g,.6,.14,.13,0xd7d7d7,0,.1,0);part(g,.14,.32,.12,dk,-.18,-.1,0,.25);part(g,.3,.1,.1,0xffd54f,.4,.1,0)}
  else if(gi===10){part(g,.9,.18,.16,c,0,.08,0);part(g,.35,.3,.2,0x33691e,0,-.2,0);part(g,.7,.07,.07,dk,.75,.1,0);part(g,.4,.14,.1,dk,-.65,.05,0);part(g,.3,.06,.1,dk,.2,.22,0);part(g,.04,.3,.04,dk,.6,-.12,0)}
  else if(gi===11){part(g,.7,.16,.13,c,0,.08,0);part(g,.5,.06,.1,0x333333,0,.19,0);part(g,.1,.26,.1,dk,.15,-.12,0,.1);part(g,.25,.05,.05,dk,.5,.1,0)}
  else if(gi===12){part(g,.6,.15,.13,c,0,.08,0);part(g,.1,.34,.1,dk,.12,-.16,0,.1);part(g,.25,.06,.06,dk,.42,.1,0);part(g,.32,.06,.06,dk,-.45,.12,0)}
  else if(gi===13){part(g,.9,.13,.12,c,0,.08,0);part(g,.35,.1,.13,dk,.38,.06,0);part(g,.1,.3,.1,dk,0,-.14,0,.15);part(g,.4,.12,.1,dk,-.62,.04,0);part(g,.35,.05,.05,dk,.7,.1,0);part(g,.15,.06,.06,dk,.05,.2,0)}
  else if(gi===14){part(g,1,.14,.13,c,0,.08,0);part(g,.1,.32,.1,dk,.05,-.15,0,.15);part(g,.38,.13,.1,dk,-.65,.04,0);part(g,.45,.05,.05,dk,.75,.1,0);part(g,.22,.1,.1,dk,.42,-.08,0);part(g,.3,.07,.07,0x111111,.05,.2,0)}
  else if(gi===15){part(g,1.15,.1,.1,W,0,.08,0);part(g,.5,.04,.04,dk,.8,.1,0);part(g,.25,.08,.08,dk,.05,-.07,0);part(g,.4,.12,.09,W,-.65,.04,0);part(g,.06,.06,.06,dk,.5,.17,0)}
  else if(gi===16){part(g,1,.16,.14,c,0,.08,0);part(g,1.4,.07,.07,dk,1,.1,0);part(g,.2,.1,.1,dk,1.7,.1,0);part(g,.6,.12,.12,0x111111,.05,.27,0);part(g,.06,.09,.13,0x4fc3f7,.35,.27,0);part(g,.3,.12,.1,dk,.1,-.1,0);part(g,.4,.14,.1,dk,-.7,.05,0)}
  else if(gi===17){part(g,.9,.08,.08,dk,.45,.12,0);part(g,.8,.07,.07,dk,.4,.03,0);part(g,.45,.14,.12,c,0,.08,0);part(g,.45,.14,.1,dk,-.55,.05,0);part(g,.2,.1,.12,W,.55,.03,0)}
  else if(gi===18){part(g,.45,.13,.12,0xcfcfcf,0,.1,0);part(g,.35,.07,.07,0xcfcfcf,.38,.12,0);part(g,.15,.17,.15,dk,.05,.1,0);part(g,.12,.3,.1,W,-.15,-.1,0,.25)}
  else{part(g,.5,.12,.14,c,0,.1,0);part(g,.13,.3,.12,dk,-.12,-.08,0,.2)}
 }else if(type==="ammo"){part(g,.55,.3,.4,0xa1887f,0,0,0);part(g,.56,.06,.41,0x6d4c41,0,.15,0);for(const dx of[-.15,0,.15]){part(g,.08,.28,.08,0xffc107,dx,.3,0);part(g,.08,.08,.08,0xb71c1c,dx,.48,0)}}
 else if(type==="med"){part(g,.6,.4,.4,0xffffff,0,0,0);for(const z of[.21,-.21]){part(g,.34,.1,.03,0xe53935,0,0,z);part(g,.1,.34,.03,0xe53935,0,0,z)}part(g,.2,.08,.1,0x9e9e9e,0,.24,0)}
 else if(type==="armor"){part(g,.6,.7,.22,0x1e88e5,0,0,0);part(g,.18,.14,.24,0x1565c0,-.22,.4,0);part(g,.18,.14,.24,0x1565c0,.22,.4,0);part(g,.4,.4,.06,0x0d47a1,0,0,.13);part(g,.5,.06,.24,0x90caf9,0,-.2,0)}
 else if(type==="gloo"){g.add(new THREE.Mesh(new THREE.CylinderGeometry(.2,.22,.5,10),mat(0x7fd8ff)));const cap=new THREE.Mesh(new THREE.CylinderGeometry(.1,.1,.14,8),mat(0x263238));cap.position.y=.32;g.add(cap);const ice=new THREE.Mesh(new THREE.OctahedronGeometry(.18),new THREE.MeshLambertMaterial({color:0xe1f5fe,transparent:true,opacity:.8}));ice.position.set(.3,-.1,0);g.add(ice)}
 else if(type==="gren"){g.add(new THREE.Mesh(new THREE.SphereGeometry(.22,10,8),mat(0x4b6b2a)));const lv=new THREE.Mesh(new THREE.BoxGeometry(.07,.3,.12),mat(0x9e9e9e));lv.position.set(.1,.2,0);g.add(lv);const tp=new THREE.Mesh(new THREE.CylinderGeometry(.07,.07,.1,8),mat(0x555555));tp.position.y=.24;g.add(tp);const rg=new THREE.Mesh(new THREE.TorusGeometry(.09,.02,6,10),mat(0xffd54f));rg.position.set(-.1,.3,0);g.add(rg)}
 else{const c=new THREE.Mesh(new THREE.CylinderGeometry(.35,.35,.07,16),mat(0xffd400));c.rotation.x=Math.PI/2;g.add(c);const c2=new THREE.Mesh(new THREE.CylinderGeometry(.22,.22,.09,16),mat(0xffb300));c2.rotation.x=Math.PI/2;g.add(c2)}
 const out=(type==="gun"||type==="ammo"||type==="med"||type==="armor")?(()=>{const mm=mergeMeshes(g.children.filter(c=>c.isMesh));mm.castShadow=false;if(type==="gun"&&sk){const si=SKINS.findIndex(q=>q[1]===sk);if(si>0&&SKT[si])applySkinTex(mm,si);else tintMesh(mm,sk,.7)}const g2=new THREE.Group();g2.add(mm);return g2})():g;out.scale.setScalar(type==="gun"?1.3:1.2);mdl[key]=out;return out.clone()}
function newLoot(type,x,z,g,id,y0){const m=model(type,g||0);m.position.set(x,.9+(y0||0),z);
 if(type!=="coin"){const cc=type==="gun"?G[g].c:type==="armor"?0x42a5f5:type==="gloo"?0x7fd8ff:type==="gren"?0x66bb6a:0xffffff;if(!ringM[cc])ringM[cc]=new THREE.MeshBasicMaterial({color:cc,transparent:true,opacity:.5});const l=new THREE.Mesh(ringG,ringM[cc]);l.position.y=-.85;m.add(l)}
 sc.add(m);loot.push({m,type,g,x,z,y:y0||0,id:id===undefined?lootId++:id})}
function pickGun(){const r=rnd();const T=[[.05,0],[.11,1],[.17,11],[.23,5],[.29,12],[.36,2],[.42,13],[.47,7],[.52,14],[.57,6],[.62,17],[.66,9],[.70,18],[.74,10],[.79,15],[.84,4],[.89,3],[.94,8],[1,16]];for(const q of T)if(r<q[0])return q[1];return 1}
function spawnLoot(){if(net.on){seeded=true;_s=net.seed}
 for(const h of houseSpots)if(rnd()<.6){const r=rnd();if(r<.5)newLoot("gun",h.x,h.z,pickGun(),undefined,h.y);else if(r<.7)newLoot("armor",h.x,h.z,0,undefined,h.y);else if(r<.85)newLoot("med",h.x,h.z,0,undefined,h.y);else newLoot("ammo",h.x,h.z,0,undefined,h.y)}
 for(let i=0;i<170;i++){const p=spot(true);newLoot("gun",p.x,p.z,pickGun())}
 for(const q of[["ammo",90],["med",60],["armor",45],["gloo",70],["gren",55]].filter(q=>!(net.custom&&(q[0]==="gren"||q[0]==="gloo"))))for(let i=0;i<q[1];i++){const p=spot(true);newLoot(q[0],p.x,p.z)}
 for(let i=0;i<80;i++){const p=spot(false);newLoot("coin",p.x,p.z)}
 seeded=false;if(!net.on)for(const z of[-420,-300,-150,0,130,260,420]){const v=mkCar(RV.x0+(z+500)*RV.dx/RV.dz,z,"boat");v.h=Math.atan2(-RV.dx,-RV.dz);v.m.rotation.y=v.h}
 if(!net.on){for(const q of[[400,-420],[-130,470]]){const v=mkCar(q[0],q[1],"boat");v.h=1.2;v.m.rotation.y=v.h}}
 if(!net.on)for(const q of[[96,-262,"bike"],[96,-256,"bike"],[96,-250,"lambo"],[96,-244,"bike"],[96,-238,"car"]])mkCar(q[0],q[1],q[2]);
 if(!net.on)for(let i=0;i<24;i++){const p=spot(true);mkCar(p.x,p.z,["car","car","jeep","jeep","bike","bike","lambo"][i%7])}}
function spot(near){let x,z,k=0;do{if(near){const t=towns[rnd()*towns.length|0];x=t.x+R(-52,52);z=t.z+R(-52,52)}else{x=R(-M,M);z=R(-M,M)}}while(!free(x,z,1.5)&&++k<30);return{x,z}}
function clearAll(){for(const g of grs)sc.remove(g.m);for(const f of fxs)sc.remove(f.m);grs=[];fxs=[];lootId=0;GLW.length=0;for(const v of veh)sc.remove(v.m);veh=[];drv=null;for(let i=col.length-1;i>=0;i--)if(col[i].gloo){sc.remove(col[i].mesh);col.splice(i,1)}for(const b of bots){sc.remove(b.m,b.bar);if(b.ch)sc.remove(b.ch)}zip=null;for(const l of loot)sc.remove(l.m);for(const t of tracers)sc.remove(t.l);bots=[];loot=[];tracers=[]}
function mkBot(team,x,z,i,hp){const m=human(TEAM[team][i%TEAM[team].length],[0x263238,0x37474f,0x4e342e][i%3],[0xe0ac69,0xc68642,0xf1c27d][i%3],{hr:[0x3e2723,0x1a1a1a,0x6d4c41,0xd7b56d,0x8d3b1a][Math.random()*5|0],hat:Math.random()*10|0,pk:Math.random()<.4?(Math.random()<.5?1:2):0,gl:Math.random()<.4?1:0}),bar=new THREE.Mesh(new THREE.PlaneGeometry(1.2,.12),new THREE.MeshBasicMaterial({color:team==="a"?0x39ff14:0xff3b3b}));
 m.position.set(x,0,z);sc.add(m,bar);const b={m,bar,team,x,y:0,z,hp:hp*(team==="e"?DIFF[diff].hp:1),mh:hp*(team==="e"?DIFF[diff].hp:1),yaw:R(0,6.28),hx:x,hz:z,tx:x,tz:z,cd:R(.5,2),t:R(0,9),acc:R(.2,.5),aggro:0,g:cs?2:(Math.random()<.45?0:Math.random()<.8?1:2),skill:Math.min(.95,R(.4,.8)+(team==="e"?DIFF[diff].sk:0)),ar:Math.random()<.35?50:0,mk:Math.random()*3|0,gr:Math.random()*3|0,gl:Math.random()*2|0,name:BNAMES[Math.random()*BNAMES.length|0]+(10+(Math.random()*89|0)),seed:R(0,6.28),tt:0,f:null,losT:0,los:false,burst:0,gcd:R(3,9),gcd2:0,heal:0,scan:R(0,2),vx:0,vz:0,lt:null};holdGun(m,b.g);bots.push(b);return b}
function start(){
 ls.set("bb3_name",$("nm").value.trim()||"Player");ls.set("bb3_reg",$("rg").value);clearAll();
 CH=Object.assign({speed:1,dmg:1,hp:200,heal:1,stealth:1},CHARS[selChar].st);if(cheat("os"))CH.dmg*=40;if(cheat("spd"))CH.speed*=1.5;sc.background=BG0;BG0.setHex(SKY);poiCur="";dwn=false;reviving=false;abClear();pv=false;P={x:0,y:0,z:0,mx:0,mz:0,vy:0,dv:11,hp:CH.hp,mh:CH.hp,ar:CH.ar||0,moving:false};kills=0;cash=0;mk=0;heal=0;ST={dmg:0,hs:0,shots:0,hits:0,taken:0,log:[]};spec=null;runOn=false;autoRun=false;$("arB").classList.remove("on");fcd=0;grace=0;over=false;em.t=0;inv=[{g:0,a:1e9}];ci=0;cs=null;camSnap=true;gloo=2;gren=net.custom?0:1;if(touch)try{const de=document.documentElement;(de.requestFullscreen?de.requestFullscreen():Promise.resolve()).then(()=>screen.orientation&&screen.orientation.lock&&screen.orientation.lock('landscape')).catch(()=>{})}catch(e){}
 if(mode==="cs"){cs={rw:0,re:0,rd:0,t:120,pause:0};zn={x:0,z:0,r:1e5,st:-1,ph:"final",t:0,wait:0,dur:0};nextRound()}
 else{
  setFlight(net.on?seedR(0,6.2832,11):R(0,6.2832),net.on?seedR(-150,150,12):R(-150,150));planeT=0;{const q0=planePos(0);P.x=q0.x;P.z=q0.z}P.y=130;laneZ=P.z;botClock=0;phase="plane";yaw=tyaw=Math.atan2(-fl.dx,-fl.dz);pitch=tpitch=-.35;zn={x:0,z:0,r:M*1.05,st:-1,ph:"wait",t:0,wait:45,dur:0};if(net.on)zoneInit();else planZones();
  const pts=[];let k=0;while((!net.on||net.hostBots)&&pts.length<(squad?44:47)&&k++<2500){const a=R(0,6.28),d=Math.sqrt(Math.random())*460,x=Math.cos(a)*d,z=Math.sin(a)*d;if(!free(x,z,2)||pts.some(p=>Math.hypot(p.x-x,p.z-z)<62))continue;pts.push({x,z})}
  pts.forEach((p,i)=>{const b=mkBot("e",p.x,p.z,i,200);const sT=p.x*fl.dx+p.z*fl.dz,pT=-p.x*fl.dz+p.z*fl.dx,pc=cl(pT,fl.off-280,fl.off+280);b.lx=cl(fl.dx*sT-fl.dz*pc,-M+10,M-10);b.lz=cl(fl.dz*sT+fl.dx*pc,-M+10,M-10);b.hx=b.lx;b.hz=b.lz;b.tx=b.lx;b.tz=b.lz;b.tj=Math.max(.3,(sT+R(-80,80)-S0)/plane.vx);b.air="plane";b.sq=squad?(i>>2):i;b.y=130;b.m.visible=false;b.bar.visible=false});
  if(squad&&(!net.on||net.hostBots))for(let i=0;i<allyN();i++){const a=mkBot("a",0,0,i,200);a.sq=-1;a.air="plane";a.y=130;a.m.visible=false;a.bar.visible=false}
  spawnLoot();
  note("Press JUMP / Space to leave the plane!")}
 $("start").style.display=$("over").style.display="none";$("hud").style.display="block";$("slots").style.display="flex";showBtns(true);t0=performance.now();hudSlots()}
function nextRound(){cs.rd++;cs.t=120;cs.pause=0;clearAll();Object.assign(P,{x:-38,y:0,z:net.on?(myIdx()-1.5)*6:0,mx:0,mz:0,vy:0,hp:CH.hp,ar:Math.max(50,CH.ar||0),dead:false});mk=2;gloo=4;gren=3;heal=0;yaw=tyaw=-Math.PI/2;pitch=tpitch=-.1;{const fg=FAV===0?2:FAV;inv=[{g:0,a:1e9},{g:fg,a:Math.max(60,G[fg].mag*4)}];ci=1}phase="play";resolve(P,.6);
 if(!(net.party&&!net.amHost)){for(let i=0;i<allyN();i++){const b=mkBot("a",net.on?-48:-42,(i-1)*6,i,250);resolve(b,.6)}for(let i=0;i<4;i++){const b=mkBot("e",38,(i-1.5)*6,i,Math.round(200*(1+.08*cs.rd)));resolve(b,.6)}}hudSlots();note("ROUND "+cs.rd+" — FIGHT!")}
function roundEnd(win){if(cs.pause>0)return;win?cs.rw++:cs.re++;note(win?"ROUND WON!":"ROUND LOST");if(cs.rw>=3||cs.re>=3){end(cs.rw>=3);return}cs.pause=2.6}
function showBtns(on){for(const i of["fire","jump","runb","arB","heal","emb","glooB","lockB","grB"])$(i).style.display=on&&touch?"block":"none";if(on&&!touch)$("emb").style.display="block";$("qcb").style.display=$("sbB").style.display=(on&&net.on)?"block":"none";$("abB").style.display=on?"block":"none"}
function hudSlots(){const e=$("slots");e.innerHTML="";inv.forEach((it,i)=>{const b=document.createElement("button");b.style.borderColor="#"+G[it.g].c.toString(16).padStart(6,"0");b.className=i===ci?"on":"";b.innerHTML=im("gun",it.g,"gs")+G[it.g].n+"<small>"+(it.a>1e8?"∞":it.a)+"</small>";b.onpointerdown=ev=>{ev.preventDefault();ev.stopPropagation();ci=i;hudSlots()};e.appendChild(b)})}
function dmgP(d,sx,sz){if(over||phase!=="play"||P.hp<=0||(cs&&cs.pause>0)||(net.rounds&&rm.ph!==1))return;if(cheat("god"))return;if(ab.dr>0)d*=1-ab.dr;if(d>=1){dmgMe(d);sfxHurt(d);ST.taken+=d;vib(25);if(sx!==undefined&&sx===sx)showDir(sx,sz)}if(heal>0&&d>=2){heal=0;healT0=0;note("Healing interrupted!")}if(P.ar>0){const a=Math.min(P.ar,d*.6);P.ar-=a;d-=a}P.hp-=d;const f=$("flash");f.style.opacity=1;setTimeout(()=>f.style.opacity=0,120);if(P.hp<=0&&ab.und>0){P.hp=30;ab.und=0;note("🧟 Undying — you survive!","#39ff14");return}if(P.hp<=0&&canDown()){P.hp=45;P.ar=0;dwn=true;dwnT=0;heal=0;healT0=0;fireOn=false;scoped=false;togAuto(false);net.evq.push({t:'dn'});note("🆘 You are down! A teammate can revive you","#ff6b6b");sfxDown();vib(150);return}if(P.hp<=0){P.hp=0;dwn=false;deaths++;vib(120);if(net.on)net.evq.push({t:'kl',by:net.lastHit||''});if(net.on&&goSpectate()){}else if(net.rounds){P.dead=true;spec=null;note("💀 Eliminated — wait for the next round")}else if(net.party&&cs){P.dead=true;note("💀 You are down — wait for the next round")}else{cs?roundEnd(false):end(false)}}}
function die(b,byP,kb,wn){if(b.dead)return;b.dead=1;if(b.ch){sc.remove(b.ch);b.ch=null}b.air="ground";b.hp=0;b.m.rotation.x=-1.5;b.m.position.y=.3;b.bar.visible=false;
 feed("🔫 "+(byP?"You":kb?kb.name:"Zone")+" ➜ "+b.name);
 if(byP){kills++;cash+=10;ST.log.push({n:b.name,w:wn||"Gun"});sfxKill();note("💀 Eliminated "+b.name+" +10🪙");killFx()}
 if(!cs&&b.team==="e"){const gg=b.g>0?b.g:1;newLoot("gun",b.x,b.z,gg);if(net.party)net.evq.push({t:"ld",x:b.x,z:b.z,k:0,g:gg});else newLoot("ammo",b.x+1,b.z);if(b.ar>0||Math.random()<.4){newLoot("armor",b.x-1,b.z);if(net.party)net.evq.push({t:"ld",x:b.x-1,z:b.z,k:2,g:0})}if(!net.party&&b.gr>0)newLoot("gren",b.x,b.z+1)}}
const trPool=[];let trI=0;for(let i=0;i<40;i++){const gm=new THREE.BufferGeometry();gm.setAttribute("position",new THREE.BufferAttribute(new Float32Array(6),3));const ln=new THREE.Line(gm,new THREE.LineBasicMaterial({color:0xffe066}));ln.visible=false;ln.frustumCulled=false;sc.add(ln);trPool.push({l:ln,t:0})}
function trace(a,b,c){const o=trPool[trI++%40],pp=o.l.geometry.attributes.position;pp.array[0]=a.x;pp.array[1]=a.y;pp.array[2]=a.z;pp.array[3]=b.x;pp.array[4]=b.y;pp.array[5]=b.z;pp.needsUpdate=true;o.l.material.color.setHex(c);o.l.visible=true;o.t=.07}
const dir=new THREE.Vector3(),org=new THREE.Vector3();
const VT={car:{max:28,turn:3.2,r:1.7,acc:1.6,hp:450},jeep:{max:23,turn:2.8,r:1.9,acc:1.8,hp:650},bike:{max:36,turn:5,r:.9,acc:2.4,hp:260},lambo:{max:46,turn:2.6,r:1.7,acc:2.1,hp:380},boat:{max:30,turn:2.4,r:2.1,acc:1.4,hp:450}},GLS=0x6fb7e8;
function whl(r,w,x,y,z,rim){const g=new THREE.Group(),t=new THREE.Mesh(new THREE.CylinderGeometry(r,r,w,14),mat(0x151515)),m=new THREE.Mesh(new THREE.CylinderGeometry(r*.55,r*.55,w+.04,10),mat(rim||0xc0c0c0));t.rotation.z=m.rotation.z=Math.PI/2;t.castShadow=true;g.add(t,m);g.position.set(x,y,z);return g}
function mkCar(x,z,type){type=type||"car";const g=new THREE.Group(),wh=[],add=(m,px,py,pz)=>{m.position.set(px,py,pz);g.add(m);return m},B=(w,h,d,c,px,py,pz)=>add(box(w,h,d,c),px,py,pz),W=(r,w,px,py,pz,rim)=>{const q=whl(r,w,px,py,pz,rim);g.add(q);wh.push(q)};
 const col=[0xd32f2f,0x1976d2,0xeeeeee,0x2e7d32,0xf57c00][Math.random()*5|0];let seatY=1.4,seatZ=.2;
 if(type==="car"){B(2.1,.7,4.4,col,0,.75,0);B(1.9,.25,1.4,col,0,1.12,-1.3);B(1.8,.62,2,0x2b3a4a,0,1.32,.35);B(1.7,.1,1.7,col,0,1.7,.4);B(1.74,.4,.05,GLS,0,1.34,-.62);
  B(2.2,.28,.22,0x222222,0,.55,-2.2);B(2.2,.28,.22,0x222222,0,.55,2.2);B(.4,.15,.08,0xfff9c4,-.7,.85,-2.22);B(.4,.15,.08,0xfff9c4,.7,.85,-2.22);B(.4,.15,.08,0xe53935,-.7,.85,2.22);B(.4,.15,.08,0xe53935,.7,.85,2.22);B(.2,.12,.3,col,-1.1,1.15,-.55);B(.2,.12,.3,col,1.1,1.15,-.55);
  W(.45,.3,-1.05,.45,-1.4);W(.45,.3,1.05,.45,-1.4);W(.45,.3,-1.05,.45,1.4);W(.45,.3,1.05,.45,1.4);seatY=1.2;seatZ=.3}
 else if(type==="jeep"){const jc=[0x556b2f,0x8d6e63,0xb71c1c][Math.random()*3|0];
  B(2.2,.9,3.8,jc,0,1.05,0);B(2,.5,1.3,jc,0,1.45,-1.5);B(1.9,.08,1.3,0x222222,0,1.72,-1.5);B(2,.75,.1,0x222222,0,1.9,-.55);B(1.8,.55,.05,GLS,0,1.9,-.56);
  B(.1,1,.1,0x222222,-.95,2,1.1);B(.1,1,.1,0x222222,.95,2,1.1);B(2,.1,.1,0x222222,0,2.5,1.1);B(2.3,.3,.25,0x333333,0,.7,-2);B(2.3,.3,.25,0x333333,0,.7,2);
  const sp=new THREE.Mesh(new THREE.CylinderGeometry(.5,.5,.3,12),mat(0x151515));sp.rotation.x=Math.PI/2;add(sp,0,1.25,2.1);
  for(const sx of[-.7,.7]){const hl=new THREE.Mesh(new THREE.CylinderGeometry(.2,.2,.1,10),mat(0xfff59d));hl.rotation.x=Math.PI/2;add(hl,sx,1.45,-2.16)}
  B(.5,.2,.1,0xe53935,-.8,1.05,1.95);B(.5,.2,.1,0xe53935,.8,1.05,1.95);
  W(.62,.4,-1.15,.62,-1.3,0x888888);W(.62,.4,1.15,.62,-1.3,0x888888);W(.62,.4,-1.15,.62,1.3,0x888888);W(.62,.4,1.15,.62,1.3,0x888888);seatY=1.55;seatZ=.1}
 else if(type==="lambo"){const lc=[0xffc400,0xff6f00,0x76ff03,0xd50000][Math.random()*4|0];
  B(2.1,.45,4.6,lc,0,.6,0);const nose=B(1.9,.18,1.5,lc,0,.52,-2.1);nose.rotation.x=.1;B(1.5,.4,1.7,0x111111,0,.98,.5);const ws=B(1.5,.05,1.3,GLS,0,.98,-.35);ws.rotation.x=.5;B(1.4,.1,1.5,lc,0,1.2,.6);
  B(.08,.25,1.2,0x111111,-1.07,.65,.3);B(.08,.25,1.2,0x111111,1.07,.65,.3);B(2.1,.08,.55,0x111111,0,1.2,2.15);B(.08,.4,.1,0x111111,-.7,1,2.1);B(.08,.4,.1,0x111111,.7,1,2.1);
  B(.8,.06,.06,0xeeeeee,-.55,.65,-2.3);B(.8,.06,.06,0xeeeeee,.55,.65,-2.3);B(1.6,.07,.08,0xe53935,0,.7,2.32);B(1.2,.04,.9,0x222222,0,.84,1.4);
  W(.42,.45,-1.1,.42,-1.5,0xffd600);W(.42,.45,1.1,.42,-1.5,0xffd600);W(.42,.5,-1.1,.42,1.5,0xffd600);W(.42,.5,1.1,.42,1.5,0xffd600);seatY=.9;seatZ=.45}
 else if(type==="boat"){B(3.2,1,8,0xeeeeee,0,.5,0);B(2.4,.8,3,0xeeeeee,0,.5,-4.8);B(3.4,.3,8.2,0x1565c0,0,1.05,0);B(2.6,1.2,2.2,0x263238,0,1.6,-1);B(2.4,.1,2.4,0xeeeeee,0,2.3,-1);B(1.6,.4,.5,0xfff9c4,0,1.2,-3.6);B(.5,1.4,.5,0x424242,0,.8,4.2);B(.3,.3,.8,0x212121,0,.3,4.6);seatY=1;seatZ=1.2}
 else{W(.5,.22,0,.5,-1,0xbdbdbd);W(.5,.26,0,.5,1,0xbdbdbd);B(.22,.25,1.7,0x424242,0,.85,0);B(.36,.32,.7,col,0,1.12,-.35);B(.3,.12,.75,0x111111,0,1.05,.5);
  const fk=B(.08,.95,.08,0x9e9e9e,0,.95,-.95);fk.rotation.x=.3;B(.95,.08,.08,0x222222,0,1.4,-.95);B(.22,.2,.14,0xfff59d,0,1.2,-1.12);B(.12,.12,.5,0x888888,.2,.55,.7);B(.18,.1,.05,0xe53935,0,1,.95);seatY=1.25;seatZ=.4}
 const rider=new THREE.Group(),tor=box(.5,.6,.3,TOPS[OUT.top][1]),hd=box(.32,.32,.32,0xffcc99),hat=box(.34,.1,.34,0x222222);tor.position.y=.3;hd.position.y=.78;hat.position.y=.97;
 for(const sx of[-.3,.3]){const a=box(.14,.14,.6,TOPS[OUT.top][1]);a.position.set(sx,.4,-.3);rider.add(a)}rider.add(tor,hd,hat);rider.position.set(0,seatY,seatZ);if(type==="bike")rider.rotation.x=-.35;rider.visible=false;g.add(rider);
 g.position.set(x,0,z);sc.add(g);const v={m:g,x,z,y:0,h:R(0,6.28),sp:0,t:type,wheels:wh,rider,hp:VT[type].hp,air:false,vy:0,pvy:0,burn:0,dead:false};g.rotation.order="YXZ";g.rotation.y=v.h;veh.push(v);return v}
function useCar(){if(over||phase!=="play"||cs||P.dead)return;if(zip){zip=null;P.vy=0;note("Dropped from zipline");return}if(drv){const v=drv;drv=null;P.x=v.x+Math.cos(v.h)*2.8;P.z=v.z-Math.sin(v.h)*2.8;resolve(P,.6);P.mx=P.mz=0;note("Exited vehicle");return}
 let b=null,bd=5;for(const v of veh){if(v.dead)continue;const d=Math.hypot(v.x-P.x,v.z-P.z);if(d<bd){bd=d;b=v}}if(!b){const nz=nearZip();if(nz){zip={z:nz.z,dir:nz.dir,u:nz.dir===1?0:1};sfxClick();note("🧗 Riding zipline — E / button to drop");return}return note("No vehicle or zipline nearby")}drv=b;note("🚗 Driving — stick to steer · E / 🚗 to exit")}
function carStep(dt,wx,wz,len){const v=drv,T=VT[v.t];let dh0=0;
 if(len>.15){let dh=Math.atan2(-wx,-wz)-v.h;dh=Math.atan2(Math.sin(dh),Math.cos(dh));dh0=dh;v.h+=dh*(1-Math.exp(-dt*(T.turn+Math.abs(v.sp)*.05)));v.sp+=((Math.abs(dh)>2?8:T.max)*Math.min(1,len)-v.sp)*(1-Math.exp(-dt*T.acc))}else v.sp*=Math.exp(-dt*2.2);
 const ox=v.x,oz=v.z;v.x+=-Math.sin(v.h)*v.sp*dt;v.z+=-Math.cos(v.h)*v.sp*dt;resolve(v,T.r);{const w2=inWater(v.x,v.z);if(v.t==="boat"?!w2:(w2&&!inWater(ox,oz))){v.x=ox;v.z=oz;v.sp*=-.15}}if(Math.hypot(v.x-ox,v.z-oz)<Math.abs(v.sp)*dt*.5){if(Math.abs(v.sp)>14)damageVeh(v,(Math.abs(v.sp)-12)*9);v.sp*=.5}
 for(const b of bots){if(b.hp<=0||b.team!=="e")continue;if(Math.hypot(b.x-v.x,b.z-v.z)<2.5&&v.sp>9){b.hp-=80;sfxThud();if(b.hp<=0)die(b,true,null,"Vehicle")}}
 for(const w of v.wheels)w.rotation.x-=v.sp*dt*2;if(v.t==="bike")v.m.rotation.z=cl(-dh0*.35*Math.abs(v.sp)/T.max,-.5,.5);if(v.t!=="boat"){const gh=groundH(v.x,v.z,v.y+.6);if(v.air){v.vy-=24*dt;v.y+=v.vy*dt;if(v.y<=gh){if(v.vy<-9)damageVeh(v,(-v.vy-8)*14);v.y=gh;v.vy=0;v.air=false;sfxThud()}}else{if(gh<v.y-.35){v.air=true;v.vy=Math.max(0,v.pvy||0)}else{v.pvy=(gh-v.y)/Math.max(dt,.001);v.y=gh}}}
 v.m.position.set(v.x,v.y,v.z);v.m.rotation.y=v.h;v.m.rotation.x=cl(v.air?v.vy*.03:Math.atan2(v.pvy||0,Math.max(8,Math.abs(v.sp))),-.5,.5);P.x=v.x;P.z=v.z;P.y=v.y;P.moving=false;P.mx=P.mz=0}
function placeGloo(){if(over||phase!=="play"||drv||dwn||P.dead)return;if(gloo<=0&&!net.inf)return note("No Gloo walls!");if(gcd>0)return;if(!net.inf)gloo--;gcd=.8;
 const fx=-Math.sin(yaw),fz=-Math.cos(yaw),x=P.x+fx*3.9,z=P.z+fz*3.9;
 addGloo(glooCol(x,z,glooMesh(x,z)));mAdd("g");note("🧊 Gloo Wall!");sfxGloo(0);if(net.on)net.evq.push({t:'gl',x,z,w:3,d:3})}
function toggleLock(){aimLock=!aimLock;$("lockB").style.background=aimLock?"#ff3b3b55":"#0b140baa";note(aimLock?"🎯 Aim Lock ON":"Aim Lock OFF")}
function aimAssist(dt){lockT=null;if(!aimLock||phase!=="play"||over||drv)return;
 const pvx=P.x+Math.cos(yaw)*RO(),pvy=P.y+1.8,pvz=P.z-Math.sin(yaw)*RO(),fx=-Math.sin(yaw),fz=-Math.cos(yaw),cone=fireOn?.8:.22;let best=null,bs=1e9;
 for(const b of cand()){if(b.hp<=0||b.team!=="e")continue;const dx=b.x-pvx,dz=b.z-pvz,d=Math.hypot(dx,dz);if(d<2||d>85)continue;const ang=Math.abs(Math.atan2(fx*dz-fz*dx,fx*dx+fz*dz));if(ang>cone)continue;
  let clear=true;for(let i=2;i<d;i+=.5)if(blocked(pvx+dx*i/d,1.4,pvz+dz*i/d)){clear=false;break}if(!clear)continue;const sc2=ang+d*.002;if(sc2<bs){bs=sc2;best=b}}
 if(!best)return;lockT=best;const dx=best.x-pvx,dz=best.z-pvz,d=Math.hypot(dx,dz);let dy=Math.atan2(-dx,-dz)-tyaw;dy=Math.atan2(Math.sin(dy),Math.cos(dy));
 const dp=Math.atan2(1.45-pvy,d)-tpitch,k=1-Math.exp(-dt*(fireOn?16:5)*AIMK);tyaw+=dy*k;tpitch+=dp*k}
function fire(){
 const it=inv[ci],g=G[it.g];if(drv||dwn||fcd>0||(it.a<=0&&!cheat("ammo"))||phase!=="play"||(net.rounds&&rm.ph!==1))return;fcd=g.r*(ab.rate||1);if(it.a<1e8&&!cheat("ammo")){it.a--;hudSlots()}sfxShot(it.g);ST.shots++;
 cam.getWorldDirection(dir);const sp=g.s*(scoped?.3:1);dir.x+=(Math.random()-.5)*sp;dir.y+=(Math.random()-.5)*sp;dir.z+=(Math.random()-.5)*sp;dir.normalize();org.copy(cam.position);tpitch+=.004+g.d/9000;
 let hit=null,ep=null,vh=null,hitD=0,fall=1;for(let i=4;i<(g.pel?g.rg:220);i+=.4){const x=org.x+dir.x*i,y=org.y+dir.y*i,z=org.z+dir.z*i;(ep||(ep=new THREE.Vector3())).set(x,y,z);if(y<0||blocked(x,y,z))break;
  for(const b of bots){if(b.hp<=0||b.team==="a"||b.air==="plane")continue;const dx=x-b.x,dz=z-b.z;if(dx*dx+dz*dz<(g.pel?.4+i*.025:.4)&&y>b.y&&y<b.y+2.2){hit=[b,y>b.y+1.55];break}}if(!hit&&net.on)for(const id in rem){const r=rem[id];if(!r.init||r.al<=0||(isAlly(r)))continue;const dx=x-r.x,dz=z-r.z;if(dx*dx+dz*dz<(g.pel?.4+i*.025:.4)&&y>r.y&&y<r.y+2.2){hit=[{net:id,r},y>r.y+1.55];break}}if(!hit)for(const v of veh){if(v.dead||v===drv)continue;const dx=x-v.x,dz=z-v.z;if(dx*dx+dz*dz<3&&y>v.y&&y<v.y+2.4){vh=v;break}}if(hit||vh){hitD=i;break}}
 fall=g.pel?Math.max(.12,1-hitD/g.rg)*g.pel:1;mflash.position.set(P.x+Math.cos(yaw)*.5+dir.x*.9,P.y+1.3+dir.y*.9,P.z-Math.sin(yaw)*.5+dir.z*.9);mflash.scale.setScalar(.8+Math.random()*.9);mflash.visible=true;mfT=.045;trace(new THREE.Vector3(P.x+Math.cos(yaw)*.5,P.y+1.3,P.z-Math.sin(yaw)*.5),ep,0xffe066);if(net.on)net.evq.push({t:'sh',x:P.x+Math.cos(yaw)*.5,y:P.y+1.3,z:P.z-Math.sin(yaw)*.5,ex:ep.x,ey:ep.y,ez:ep.z});
 if(vh){const dv=g.d*CH.dmg*fall;damageVeh(vh,dv);dmgNum(vh.x,2,vh.z,dv,false);return}
 if(!hit&&ep&&!vh&&(ep.y<.1||blocked(ep.x,ep.y,ep.z)))puff(ep.x,ep.y,ep.z,"dust");
 if(!hit&&ep){const c=col.find(c=>c.gloo&&ep.x>c.x0&&ep.x<c.x1&&ep.z>c.z0&&ep.z<c.z1&&ep.y<c.h);if(c){c.hp-=g.d;c.mesh.material.opacity=.2+.4*Math.max(0,c.hp)/150}}
 if(hit){const[b,hs]=hit;if(b.net){net.evq.push({t:'ht',to:b.net,d:g.d*CH.dmg*fall*(hs?2:1)});ST.hits++;ST.dmg+=g.d*CH.dmg*fall*(hs?2:1);if(hs){ST.hs++;mAdd("hs")}dmgNum(b.r.x,b.r.y+(hs?2.1:1.5),b.r.z,g.d*CH.dmg*fall*(hs?2:1),hs);sfxHit(hs);const h=$("hm");h.style.opacity=1;h.style.color=hs?"#ff3b3b":"#fff";setTimeout(()=>h.style.opacity=0,110);if(hs)note("HEADSHOT!","#ff2b2b");return}if(net.party&&!net.amHost){net.evq.push({t:'hb',to:net.host,n:bots.indexOf(b),d:g.d*CH.dmg*fall*(hs?2:1)})}else{hurtBot(b,g.d*CH.dmg*fall*(hs?2:1));b.aggro=5;b.tt=0}ST.hits++;ST.dmg+=g.d*CH.dmg*fall*(hs?2:1);if(hs){ST.hs++;mAdd("hs")}dmgNum(b.x,hs?2.1:1.5,b.z,g.d*CH.dmg*fall*(hs?2:1),hs);sfxHit(hs);const h=$("hm");h.style.opacity=1;h.style.color=hs?"#ff3b3b":"#fff";setTimeout(()=>h.style.opacity=0,110);if(hs)note("HEADSHOT!","#ff2b2b");if(b.hp<=0)die(b,true,null,g.n)}}
function end(win){if(over)return;over=true;phase="menu";document.exitPointerLock&&document.exitPointerLock();fireOn=false;sfxEnd(win);
 const cm=!!cs,el=(performance.now()-t0)/1000,g=((net.on&&!net.party)||!win)?0:1,old=rank();rp+=g;const nw=rank();
 let dg=0;if(win&&!net.custom){dg=cm?5:10;dia+=dg;if(!cm)bw++}const xp=20+kills*8+(win?60:0);pxp+=xp;const total=Math.round((cash+(win?100:0))*[1,1.5,2][diff]);wallet+=total;ls.set("bb3_tk",num("bb3_tk",0)+kills);ls.set("bb3_tm",num("bb3_tm",0)+1);sv();setTimeout(profSync,1500);
 $("ot").textContent=win?(cm?"VICTORY!":"BOOYAH!"):(cm?"DEFEAT":"ELIMINATED");$("ot").style.color=win?"#39ff14":"#ff3b3b";
 $("os").innerHTML="💀 "+kills+" kills · 🪙 +"+total+" · 💎 +"+dg+"<br>"+(g?"⭐ +1 star (BOOYAH!) · ":"❌ No star — win a Booyah to earn one · ")+(nw>old?"RANK UP → ":"")+TIERS[nw][0]+" "+(nw<RANKS.length-1?"⭐".repeat(rp%5)+"☆".repeat(5-rp%5):"")+"<br>🎫 +"+xp+" Elite XP · ⏱ "+fmt(el);mAdd("m");if(win)mAdd("w");histAdd(win);dwn=false;abEnd();$("reviveB").style.display=$("revp").style.display="none";const sbEnd=net.on?sbHTML(true):"",rrM=cm||net.rounds;if(net.on){if(!net.party)$("os").innerHTML="💀 "+kills+" kills · 🪙 +"+total+"<br>🎮 Custom match — rank unchanged"+(net.eco?" · ⚔ Rounds "+rm.sa+" – "+rm.sb:"")+"<br>⏱ "+fmt(el);netEnd()}
 $("os").innerHTML=(rrM?im("clash",win?"win":"lose","clo"):"")+$("os").innerHTML+statsHTML()+sbEnd;$("again").textContent=net.code?"↩ BACK TO ROOM":"▶ PLAY AGAIN";$("over").style.display="flex";$("hud").style.display=$("slots").style.display=$("emw").style.display=$("qcw").style.display=$("sbd").style.display="none";showBtns(false);$("carB").style.display="none";$("scopeB").style.display="none";$("buyB").style.display="none";$("buy").style.display="none";
 if(net.on)return;const fd=new FormData();fd.append("name",ls.get("bb3_name","Player"));fd.append("score",kills);fd.append("coins",total);fd.append("region",ls.get("bb3_reg","Bihar"));fd.append("mode",cm?"cs":"br");try{fetch(location.pathname,{method:"POST",body:fd}).then(()=>{LB.push([ls.get("bb3_name","Player"),kills,total,ls.get("bb3_reg","Bihar"),cm?"cs":"br"]);LB.sort((a,b)=>b[1]-a[1])}).catch(()=>{})}catch(e){}}
function healTick(dt){if(heal>0){heal-=dt;P.hp=Math.min(P.mh,P.hp+8*dt*CH.heal);if(heal<=0){mk=Math.max(0,mk-1);healT0=0;note("🩹 +40 HP")}}}
function useMed(){if(over||phase!=="play"||P.dead||dwn)return;if(mk<=0)return note("No medkits!");if(P.hp>=P.mh)return note("Health is full");if(heal>0)return;heal=healT0=5/CH.heal;sfxHeal();mAdd("h");note("🩹 Healing 5 sec — stay hidden!")}
$("play").onclick=startSel;$("again").onclick=()=>{if(net.code)backToRoom();else start()};$("toMenu").onclick=()=>{if(net.code)netLeave();pv=true;gunSel();$("over").style.display="none";$("start").style.display="flex";lobby()};
// ---------- sound (WebAudio, no files) ----------
const AC=window.AudioContext||window.webkitAudioContext;let ac=null,mg=null,nb=null,rv=null,rvIn=null,muted=ls.get("bb3_mute","0")==="1",lastHurt=0;
function aInit(){if(ac||!AC)return;try{ac=new AC();mg=ac.createGain();mg.gain.value=muted?0:.55;mg.connect(ac.destination);nb=ac.createBuffer(1,ac.sampleRate,ac.sampleRate);const d=nb.getChannelData(0);for(let i=0;i<d.length;i++)d[i]=Math.random()*2-1;const L=Math.floor(ac.sampleRate*1.3),ir=ac.createBuffer(2,L,ac.sampleRate);for(let c=0;c<2;c++){const dd=ir.getChannelData(c);for(let i=0;i<L;i++)dd[i]=(Math.random()*2-1)*Math.pow(1-i/L,2.6)}rv=ac.createConvolver();rv.buffer=ir;rvIn=ac.createGain();rvIn.connect(rv);rv.connect(mg)}catch(e){ac=null}}
const aOK=()=>{if(!ac||muted)return false;if(ac.state==="suspended")ac.resume();return true};
function outNode(pan){const g=ac.createGain();g.gain.value=0;let n=g;if(pan&&ac.createStereoPanner){const p=ac.createStereoPanner();p.pan.value=cl(pan,-1,1);g.connect(p);n=p}n.connect(mg);return g}
function tone(f,dur,vol,type,f2,pan,delay){if(!aOK())return;const t=ac.currentTime+(delay||0),o=ac.createOscillator(),g=outNode(pan);o.type=type||"sine";o.frequency.setValueAtTime(f,t);if(f2)o.frequency.exponentialRampToValueAtTime(Math.max(20,f2),t+dur);g.gain.setValueAtTime(vol,t);g.gain.exponentialRampToValueAtTime(.001,t+dur);o.connect(g);o.start(t);o.stop(t+dur+.02)}
function noise(dur,vol,fc,q,pan,delay,type,fc2){if(!aOK())return;const t=ac.currentTime+(delay||0),s=ac.createBufferSource(),f=ac.createBiquadFilter(),g=outNode(pan);s.buffer=nb;f.type=type||"bandpass";f.frequency.setValueAtTime(fc,t);if(fc2)f.frequency.exponentialRampToValueAtTime(fc2,t+dur);f.Q.value=q||1;g.gain.setValueAtTime(vol,t);g.gain.exponentialRampToValueAtTime(.001,t+dur);s.connect(f);f.connect(g);s.start(t,Math.random()*.5);s.stop(t+dur+.02)}
let sndT=0,sndC=0;function sndOK(){const n=performance.now();if(n-sndT>250){sndT=n;sndC=0}return ++sndC<=18}
function rvNoise(vol,dur,fc,delay){if(!aOK()||!rvIn||vol<.01)return;const t=ac.currentTime+(delay||0),s=ac.createBufferSource(),f=ac.createBiquadFilter(),g=ac.createGain();s.buffer=nb;f.type="bandpass";f.frequency.value=fc;g.gain.setValueAtTime(vol,t);g.gain.exponentialRampToValueAtTime(.001,t+dur);s.connect(f);f.connect(g);g.connect(rvIn);s.start(t,Math.random()*.5);s.stop(t+dur+.02)}
// [crackFc,crackDur,crackVol, bodyFc,bodyDur,bodyVol, thumpF0,thumpF1,thumpDur,thumpVol, reverb]
const GSND=[[3200,.05,.55,1100,.09,.45,150,70,.1,.4,.1],[4300,.03,.4,1900,.055,.4,210,110,.06,.3,.07],[2200,.07,.65,700,.14,.6,110,50,.16,.6,.22],[1500,.12,.8,380,.35,.9,80,28,.5,.95,.65],[2000,.09,.7,650,.2,.7,100,45,.25,.7,.35],[3800,.035,.4,1500,.06,.38,190,100,.06,.3,.08],[1400,.1,.85,420,.28,.95,90,35,.35,.95,.4],[2500,.06,.62,850,.12,.58,115,55,.14,.55,.2],[1700,.1,.75,420,.3,.85,85,30,.45,.85,.55],[1900,.07,.7,520,.16,.75,120,45,.2,.8,.3],[2000,.06,.6,650,.13,.65,100,48,.14,.6,.25]];
const SNDB=[0,1,2,3,4,1,2,2,3,0,2];
function sfxShot(gi,v,pan,far){v=v===undefined?1:v;if(v<.03||!aOK()||(v<.99&&!sndOK()))return;const g=GSND[gi]||GSND[2],gb=SNDB[gi]===undefined?2:SNDB[gi],fm=1-(far||0)*.65;
 noise(g[1],g[2]*v,g[0]*fm,.9,pan,0,"highpass");noise(g[4],g[5]*v,g[3]*fm+150,.8,pan,0,"bandpass");tone(g[6],g[8],g[9]*v,"sine",g[7],pan);
 if(gb===0){noise(.02,.3*v,5000,1,pan,.06,"highpass");tone(900,.04,.15*v,"square",500,pan)}
 if(gb===1)noise(.02,.25*v,6000,1,pan,.035,"highpass");
 if(gb===2){tone(95,.13,.4*v,"sawtooth",55,pan);noise(.05,.3*v,2800*fm,1.5,pan,.07,"bandpass")}
 if(gb===3){noise(.9,.4*v,900*fm+100,.5,pan,.05,"lowpass",120*fm+60);tone(55,.7,.5*v,"sine",25,pan,.05);noise(.03,.5*v,3500,2,pan,.55,"highpass");noise(.04,.4*v,2500,2,pan,.68,"highpass");tone(300,.08,.2*v,"square",150,pan,.6)}
 if(gb===4){tone(1900,.14,.22*v,"sine",1500,pan,.05);noise(.04,.35*v,3000,2,pan,.3,"highpass");noise(.04,.3*v,2200,2,pan,.36,"highpass")}
 if(gi===6){noise(.25,.9*v,500,.5,pan,0,"lowpass",150);tone(60,.4,.9*v,"sine",30,pan)}
 rvNoise(g[10]*v,.9+g[10],900*fm+200,.02)}
function sfxAt(x,z,gi){const dx=x-P.x,dz=z-P.z,d=Math.hypot(dx,dz);if(d>140)return;sfxShot(gi,Math.pow(1-d/140,1.6)*.9,(dx*Math.cos(yaw)-dz*Math.sin(yaw))/Math.max(d,1),d/140)}
function sfxWhiz(pan){tone(2600,.13,.22,"sawtooth",800,pan);noise(.1,.18,3200,2,pan,0,"bandpass",1000)}
const sfxHit=hs=>{if(hs){tone(1900,.14,.55,"triangle",2600);tone(2600,.2,.4,"sine",3200,0,.07);noise(.05,.25,3000,2)}else tone(1300,.05,.4,"square",900)};
const sfxHurt=()=>{const n=performance.now();if(n-lastHurt<140)return;lastHurt=n;tone(110,.18,.55,"sine",55);noise(.12,.35,400,.8,0,0,"lowpass")};
const sfxKill=()=>{tone(520,.1,.4,"square");tone(780,.14,.4,"square",null,0,.1);tone(1040,.2,.4,"square",null,0,.2)};
const sfxClick=()=>tone(700,.04,.18,"square",500);
const sfxPick=t=>{if(t==="gun"){noise(.03,.5,3500,3);noise(.05,.5,2500,3,0,.09);tone(300,.08,.2,"square",150,0,.05)}else if(t==="coin"){tone(1200,.08,.3,"square");tone(1700,.14,.3,"square",null,0,.07)}else if(t==="med")tone(500,.2,.35,"sine",900);else if(t==="armor"){tone(160,.15,.5,"triangle",90);noise(.1,.3,800,1)}else if(t==="gloo"){tone(1500,.12,.3,"sine",2300);tone(2300,.2,.2,"sine",3000,0,.06)}else{noise(.04,.4,2000,2);tone(260,.1,.3,"square",180)}};
const sfxHeal=()=>{tone(400,.5,.3,"sine",800);tone(600,.5,.25,"sine",1200,0,.2)};
const sfxGloo=pan=>{noise(.25,.5,3000,1.5,pan,0,"highpass",6000);tone(900,.3,.3,"triangle",300,pan)};
const sfxZone=()=>{tone(440,.2,.35,"square");tone(440,.2,.35,"square",null,0,.28);tone(330,.35,.4,"square",null,0,.56)};
const sfxStep=()=>noise(.06,.18,500+Math.random()*200,1,(Math.random()-.5)*.2,0,"lowpass");
const sfxLand=()=>{noise(.2,.45,300,.8,0,0,"lowpass");tone(80,.2,.5,"sine",40)};
const sfxThud=()=>{tone(90,.2,.7,"sawtooth",40);noise(.15,.5,600,.8)};
const sfxEnd=w=>{(w?[523,659,784,1047]:[392,330,262,196]).forEach((f,i)=>tone(f,.28,.45,w?"triangle":"sawtooth",null,0,i*.16))};
const EMS=[()=>{[523,659,784].forEach((f,i)=>tone(f,.12,.35,"triangle",null,0,i*.09))},()=>tone(900,.5,.4,"sawtooth",250),()=>{for(let i=0;i<5;i++)tone(480+(i%2)*90,.07,.35,"square",null,0,i*.1)},()=>{noise(.7,.55,400,1.2,0,0,"bandpass",3500);tone(120,.7,.3,"sawtooth",300)},()=>{tone(660,.08,.35,"square");tone(880,.16,.35,"square",null,0,.1)},()=>{[392,494,392,587,494,659].forEach((f,i)=>tone(f,.1,.33,"triangle",null,0,i*.08))}];
const sfxEmote=i=>{try{EMS[i]()}catch(e){}};
const loops={};
function stopLoop(n){const l=loops[n];if(!l)return;try{l.g.gain.setTargetAtTime(0,ac.currentTime,.1);l.nodes.forEach(x=>x.stop(ac.currentTime+.4))}catch(e){}delete loops[n]}
function loop(name,mk,on,setp){if(!aOK()){if(loops[name])stopLoop(name);return}if(on&&!loops[name])loops[name]=mk();if(!on&&loops[name])stopLoop(name);if(on&&loops[name]&&setp)setp(loops[name])}
function mkEngine(){const o=ac.createOscillator(),o2=ac.createOscillator(),f=ac.createBiquadFilter(),g=ac.createGain();o.type="sawtooth";o2.type="square";f.type="lowpass";f.frequency.value=600;g.gain.value=0;o.connect(f);o2.connect(f);f.connect(g);g.connect(mg);o.start();o2.start();return{o,o2,f,g,nodes:[o,o2]}}
function mkWind(){const s=ac.createBufferSource(),f=ac.createBiquadFilter(),g=ac.createGain();s.buffer=nb;s.loop=true;f.type="bandpass";f.frequency.value=900;g.gain.value=0;s.connect(f);f.connect(g);g.connect(mg);s.start();return{s,g,f,nodes:[s]}}
function mkDrone(){const o=ac.createOscillator(),f=ac.createBiquadFilter(),g=ac.createGain();o.type="sawtooth";o.frequency.value=58;f.type="lowpass";f.frequency.value=260;g.gain.value=0;o.connect(f);f.connect(g);g.connect(mg);o.start();return{o,f,g,nodes:[o]}}
function soundLoops(){if(!ac)return;const pl=phase==="plane"&&!over,fl=phase==="fall"&&!over,dr=!!drv&&!over&&phase==="play";
 loop("drone",mkDrone,pl,l=>l.g.gain.setTargetAtTime(.12,ac.currentTime,.2));
 loop("wind",mkWind,fl,l=>{l.g.gain.setTargetAtTime(.1+Math.min(.3,P.dv/60),ac.currentTime,.2);l.f.frequency.setTargetAtTime(500+P.dv*40,ac.currentTime,.2)});
 loop("eng",mkEngine,dr,l=>{const T=VT[drv.t],k=Math.abs(drv.sp)/T.max,base={car:60,jeep:48,bike:85,lambo:95,boat:55}[drv.t],f=base*(1+k*(drv.t==="lambo"?3.2:2.4));l.o.frequency.setTargetAtTime(f,ac.currentTime,.08);l.o2.frequency.setTargetAtTime(f*.5,ac.currentTime,.08);l.f.frequency.setTargetAtTime(350+k*1400,ac.currentTime,.1);l.g.gain.setTargetAtTime(.12+k*.14,ac.currentTime,.1)})}
function setMute(m){muted=m;ls.set("bb3_mute",m?"1":"0");if(mg)mg.gain.value=m?0:.55;$("muteB").textContent=m?"🔇":"🔊"}
$("muteB").textContent=muted?"🔇":"🔊";$("muteB").onclick=()=>{aInit();setMute(!muted)};
document.addEventListener("pointerdown",e=>{aInit();if(ac&&ac.state==="suspended")ac.resume();if(e.target.closest&&e.target.closest("button")&&e.target.id!=="muteB")sfxClick()},true);
addEventListener("keydown",e=>{aInit();if(e.code==="KeyM")setMute(!muted)});
// ---------- floating damage numbers ----------
const dnEl=$("dn"),pv3=new THREE.Vector3();
function dnAdd(d,x,y){if(!SET.dn)return;d.style.left=x+"px";d.style.top=y+"px";dnEl.appendChild(d);setTimeout(()=>d.remove(),900);while(dnEl.childNodes.length>14)dnEl.firstChild.remove()}
function dmgNum(x,y,z,val,hs){pv3.set(x,y,z).project(cam);if(pv3.z>1)return;const d=document.createElement("div");d.className="dn"+(hs?" hs":"");d.textContent=(hs?"💥 ":"")+Math.round(val);dnAdd(d,(pv3.x*.5+.5)*innerWidth+(Math.random()-.5)*28,(-pv3.y*.5+.5)*innerHeight)}
function dmgMe(val){const d=document.createElement("div");d.className="dn me";d.textContent="-"+Math.round(val);dnAdd(d,innerWidth/2+(Math.random()-.5)*120,innerHeight*.62)}
const RO=()=>scoped?0:.9,sn=()=>scoped&&inv[ci]&&G[inv[ci].g].z?1/(G[inv[ci].g].z*.6):1;
function toggleScope(){if(over||phase!=="play"||drv||!inv[ci]||!G[inv[ci].g].z){return}scoped=!scoped}
const cand=()=>{const a=bots.filter(b=>b.hp>0&&b.team==="e"&&(!b.air||b.air==="ground"));if(net.on)for(const id in rem){const r=rem[id];if(r.init&&r.al>0&&!(isAlly(r)))a.push({x:r.x,z:r.z,hp:1,team:"e"})}return a};
function mkGloo(x,z){addGloo(glooCol(x,z,glooMesh(x,z)))}
// ---------- online (PHP room server) ----------
const net={on:false,pid:(()=>{let q=ls.get("bb3_pid","");if(!q){q=Math.random().toString(36).slice(2,10)+Math.random().toString(36).slice(2,6);ls.set("bb3_pid",q)}return q.slice(0,12)})(),code:"",host:"",st:"",mode:"ffa",seed:0,ts0:0,off:0,since:0,team:0,pl:{},busy:false,timer:0,evq:[],lastHit:"",hadEn:false,zt:[],loopId:0,first:true,party:false,hostBots:false,rounds:false,fmt:0,mid:0,lastMid:-1,chat:[],fail:0,ping:0,sig:"",msg:"",msgT:0},rem={};
Object.defineProperty(net,"custom",{get(){return this.on&&!this.party}});Object.defineProperty(net,"amHost",{get(){return this.pid===this.host}});
const isTm=()=>net.mode==="team"||net.mode==="csq";
Object.defineProperty(net,"eco",{get(){return this.on&&this.mode==="csq"}});
Object.defineProperty(net,"inf",{get(){return this.on&&!this.party&&this.mode!=="csq"}});
const roomCap=()=>net.mode==="squad"||net.mode==="cs"?4:net.mode==="csq"?8:12;
const esc=s=>String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"})[c]);
const vib=ms=>{if(LOWDEV)try{navigator.vibrate&&navigator.vibrate(ms)}catch(e){}};
const QC=["🎯 Enemy spotted!","🆘 Need help!","🏃 Rush!","🛡 Hold position","👍 Nice shot!","⏳ Wait for me"];
function sendQC(i){if(!net.on||over)return;net.evq.push({t:"qc",k:i});feed("💬 You: "+QC[i]);calloutShow(i,"You");$("qcw").style.display="none"}
$("qcw").innerHTML=QC.map((q,i)=>"<button data-q='"+i+"'>"+im("qc",i)+"<span>"+q.replace(/^\S+\s/,"")+"</span></button>").join("");
$("qcw").addEventListener("click",e=>{const t=e.target.closest("[data-q]");if(t)sendQC(+t.dataset.q)});
const togQc=()=>{if(!net.on)return;const w=$("qcw");w.style.display=w.style.display==="grid"?"none":"grid"};$("qcb").onclick=togQc;
// --- scoreboard ---
function sbRows(){const out=[],ids=Object.keys(net.pl);if(!ids.includes(net.pid))ids.push(net.pid);
 for(const id of ids){const p=net.pl[id]||{n:ls.get("bb3_name","Player"),team:net.team},s=p.s||{},me=id===net.pid;
  out.push({id,me,n:cleanN(p.n||"Player"),t:(p.team||0)%2,k:me?kills:(s.kl|0),d:me?deaths:(s.dt|0),al:me?((P.hp>0&&!P.dead&&!over)?1:0):(s.al>0?1:0),host:id===net.host})}return out}
function sbHTML(fin){const rows=sbRows(),tm=isTm(),rr=net.rounds;rows.sort((a,b)=>(tm?a.t-b.t:0)||b.k-a.k||a.d-b.d||(a.n<b.n?-1:1));
 return "<div style='text-align:center'><div class='hd' style='color:#ffd400;font-size:16px;margin:8px 0 4px'>"+(fin?"FINAL SCOREBOARD":"SCOREBOARD")+(rr&&tm?" · 🔴 "+rm.sa+" – "+rm.sb+" 🔵":"")+"</div><table><tr><th></th><th>Player</th><th>K</th><th>D</th>"+(rr&&!tm?"<th>🏆</th>":"")+(fin?"":"<th></th>")+"</tr>"+
  rows.map(r=>"<tr class='"+(r.me?"me":"")+(r.al||fin?"":" dd")+"'><td>"+(tm?(r.t?"🔵":"🔴"):"")+"</td><td>"+esc(r.n)+(r.host?" 👑":"")+"</td><td>"+r.k+"</td><td>"+r.d+"</td>"+(rr&&!tm?"<td>"+(rm.sc[r.id]||0)+"</td>":"")+(fin?"":"<td>"+(r.al?"❤":"💀")+"</td>")+"</tr>").join("")+"</table></div>"}
function sbShow(on){const e=$("sbd");if(on&&net.on&&!over){e.innerHTML=sbHTML();e.style.display="block"}else e.style.display="none"}
$("sbB").onclick=()=>sbShow($("sbd").style.display!=="block");
// --- hit direction, kill streaks, low-hp pulse ---
function showDir(sx,sz){const dx=sx-P.x,dz=sz-P.z;if(Math.hypot(dx,dz)<1.5)return;const fx=-Math.sin(yaw),fz=-Math.cos(yaw),rx=Math.cos(yaw),rz=-Math.sin(yaw),a=Math.atan2(dx*rx+dz*rz,dx*fx+dz*fz),e=document.createElement("div");
 e.className="hdir";e.style.transform="rotate("+a+"rad)";e.innerHTML="<i></i>";document.body.appendChild(e);setTimeout(()=>e.remove(),900);const all=document.querySelectorAll(".hdir");if(all.length>5)all[0].remove()}
function killFx(){mAdd("k");mastAdd();const n=performance.now();streak=(n-lastK<6000)?streak+1:1;lastK=n;vib(40);if(streak>=2)note(["","","DOUBLE KILL!","TRIPLE KILL!","QUAD KILL!"][streak]||"🔥 RAMPAGE ×"+streak,"#ffd400")}
function hudExtra(){abHud();$("vig").classList.toggle("low",P.hp>0&&P.hp<P.mh*.3&&phase==="play"&&!over);if($("sbd").style.display==="block")$("sbd").innerHTML=sbHTML()}
// --- Clash Squad custom economy ---
function ecoRound(rd){if(!net.eco)return;if(rd<=1)ECO={cash:800,kAt:kills};else{const gk=Math.max(0,kills-ECO.kAt);ECO.cash=Math.min(6000,ECO.cash+500+(rm.lw?250:0)+gk*150);ECO.kAt=kills}rm.lw=null;feed("🪙 Round income — you have "+ECO.cash)}
// --- auto-run ---
function togAuto(v){autoRun=(v===undefined)?!autoRun:!!v;$("arB").classList.toggle("on",autoRun);if(v===undefined)note(autoRun?"⏩ Auto-run ON — tap again to stop":"Auto-run OFF","#00e5ff")}
$("arB").addEventListener("pointerdown",e=>{e.preventDefault()});
// --- spherical gloo wall ---
const GLR=2.1;
function glooMesh(x,z){const s=new THREE.Mesh(new THREE.SphereGeometry(GLR,28,18),new THREE.MeshPhongMaterial({color:0x7fd8ff,transparent:true,opacity:.6,shininess:100,specular:0xffffff,emissive:0x06324a,depthWrite:false}));
 s.add(new THREE.LineSegments(new THREE.WireframeGeometry(new THREE.IcosahedronGeometry(GLR*1.01,1)),new THREE.LineBasicMaterial({color:0xe1f5fe,transparent:true,opacity:.4})));s.scale.y=.9;s.position.set(x,1.55,z);sc.add(s);return s}
const glooCol=(x,z,m)=>({x0:x-1.5,x1:x+1.5,z0:z-1.5,z1:z+1.5,h:3.4,gloo:1,hp:150,life:25,mesh:m,cx:x,cz:z,rad:GLR});
// --- bundles ---
const BUNDLES=[
 {id:"starter",n:"🎁 Starter Pack",d:"P90 + Vector + Neon skin + 🪙2000 bonus",p:1500,g:[11,12],w:[2],c:2000},
 {id:"sniper",n:"🎯 Sniper Elite",d:"M82B + Kar98k + SKS + Chrome skin",p:4200,g:[16,8,15],w:[13]},
 {id:"rush",n:"💥 Rush Squad",d:"SPAS-12 + Groza + M4A1 + Inferno skin",p:3600,g:[17,14,13],w:[7]},
 {id:"cyber",n:"🤖 Cyber Pack",d:"Cyber outfit + Galaxy skin + Revolver",p:2400,g:[18],w:[14],own:["top12","bot8"]},
 {id:"royal",n:"👑 Royal Bundle",d:"Crown + Gold outfit + Wings + Gold & Rose Gold skins",p:80,cur:"d",w:[1,16],own:["hat4","top5","bot7","pk3"]}];
function bundleHTML(){const bo=jl("bb3_bnd",[]);return "<div class='sub' style='margin:8px 0 3px;color:#ffd400'>🎁 BUNDLES</div>"+BUNDLES.map((b,i)=>"<div class='pr bnd'>"+im("bnd",b.id,"bi")+"<b>"+b.n+"</b><span>"+b.d+"</span>"+(bo.includes(b.id)?"<span>✔ OWNED</span>":"<button data-sh='bn"+i+"'>"+(b.cur==="d"?ICO.dia:ICO.coin)+b.p+"</button>")+"</div>").join("")}
function buyBundle(i,t){const b=BUNDLES[i],bo=jl("bb3_bnd",[]);if(bo.includes(b.id))return;
 if(b.cur==="d"){if(dia<b.p){t.textContent="Need 💎"+b.p;return}dia-=b.p}else{if(wallet<b.p){t.textContent="Need 🪙"+b.p;return}wallet-=b.p}
 const og=ownedG();(b.g||[]).forEach(g=>{if(!og.includes(g))og.push(g)});ls.set("bb3_guns",JSON.stringify(og));
 const ow=jl("bb3_wsks",[0]);(b.w||[]).forEach(w=>{if(!ow.includes(w))ow.push(w)});ls.set("bb3_wsks",JSON.stringify(ow));
 const own=jl("bb3_own",[]);(b.own||[]).forEach(o=>{if(!own.includes(o))own.push(o)});ls.set("bb3_own",JSON.stringify(own));
 wallet+=b.c||0;bo.push(b.id);ls.set("bb3_bnd",JSON.stringify(bo));note("🎁 "+b.n+" unlocked!");sv();lobby();gunSel()}
// ---------- artwork wiring ----------
const BTNIMG={runb:["hud","run"],arB:["hud","auto"],heal:["hud","medkit"],qcb:["hud","chat"],sbB:["hud","score"],scopeB:["hud","scope"],grB:["hud","grenade"],buyB:["hud","buy"],glooB:["item","gloo"],lockB:["hud","lock"],emb:["emo","0"]};
for(const id in BTNIMG){const h=im(BTNIMG[id][0],BTNIMG[id][1]);if(h)$(id).innerHTML=h}
const setH=(el,h)=>{if(el._h!==h){el._h=h;el.innerHTML=h}};
const bimg=b=>b[0]==="gun"?im("gun",b[1],"th"):b[0]==="armor"?im("hud","armor","th"):b[0]==="med"?im("hud","medkit","th"):b[0]==="gloo"?im("item","gloo","th"):im("hud","grenade","th");
function tierBar(){const k=TKEY(rank());return "<div class='pr'>"+(k?im("tier",k,"th"):im("rank",rank(),"th"))+"<b>Your rank</b><span>"+TIERS[rank()][0]+" · ⭐ "+rp+"</span></div>"}
function rankUI(){const r=rank(),GR=[["Bronze",0,2,"bronze"],["Silver",3,5,"silver"],["Gold",6,9,"gold"],["Platinum",10,13,"platinum"],["Diamond",14,17,"diamond"],["Heroic",18,18,""],["Grandmaster",19,19,"grandmaster"]];
 let h="<div style='text-align:center'>"+im("rank",r,"rbig")+"<div class='hd' style='font-size:18px;color:#ffd400'>"+TIERS[r][0]+"</div><div class='sub'>⭐ "+rp+" stars · 5 ⭐ per level</div></div>";
 for(const t of GR){h+="<div class='pr rl"+(r<t[1]?" lk":"")+(r>=t[1]&&r<=t[2]?" me":"")+"'>"+(t[3]?im("tier",t[3],"th"):im("rank",t[1],"th"))+"<b>"+t[0]+"</b><span class='rrow'>";for(let i=t[1];i<=t[2];i++)h+="<span class='rc"+(i===r?" cur":i>r?" off":"")+"'>"+im("rank",i)+"</span>";h+="</span></div>"}
 $("mbody").innerHTML=h}
function openRank(){modalType="rank";$("mt").textContent="🏅 RANK LADDER";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true;rankUI();$("modal").style.display="flex"}
$("prk").onclick=openRank;
function mapUI(){$("mbody").innerHTML="<div class='sub'>"+PL.length+" drop zones — a card appears when you enter one</div><div class='mgrid'>"+PL.map(p=>"<div class='mcard'>"+im("map",p[0])+"<b>📍 "+p[0]+"</b></div>").join("")+"</div>"}
$("bMap").onclick=()=>{modalType="map";$("mt").textContent="🗺 MAPS";$("modal").classList.add("wd");$("start").style.visibility="hidden";mapUI();pv=true;$("modal").style.display="flex"};
let poiCur="",poiT=0;
function poiCard(n){const e=$("poiC");e.innerHTML=im("map",n)+"<div><small>📍 NOW ENTERING</small><b>"+esc(n)+"</b></div>";e.classList.remove("show");void e.offsetWidth;e.classList.add("show");clearTimeout(poiCard.h);poiCard.h=setTimeout(()=>e.classList.remove("show"),3200)}
function poiTick(dt){if(phase!=="play"&&phase!=="fall")return;poiT-=dt;if(poiT>0)return;poiT=.5;let b="",bd=95;for(const p of PL){const d=Math.hypot(p[1]-P.x,p[2]-P.z);if(d<bd){bd=d;b=p[0]}}if(b!==poiCur){poiCur=b;if(b)poiCard(b)}}
function clashS(win){if(win)mAdd("rw");const e=$("clashS");e.innerHTML=im("clash",win?"win":"lose");e.classList.remove("show");void e.offsetWidth;e.classList.add("show");clearTimeout(clashS.h);clashS.h=setTimeout(()=>e.classList.remove("show"),2600)}
function calloutShow(i,who){const e=$("callout");e.innerHTML=im("qc",i)+"<div><b>"+esc(who)+"</b><span>"+esc(QC[i].replace(/^\S+\s/,""))+"</span></div>";e.classList.remove("show");void e.offsetWidth;e.classList.add("show");clearTimeout(calloutShow.h);calloutShow.h=setTimeout(()=>e.classList.remove("show"),2600)}

function avUpd(){$("av").innerHTML=im("ch",selChar)||"🧑"}
// ---------- missions & daily login ----------
const todayS=()=>{const d=new Date();return d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0")};
const ydayS=()=>{const d=new Date(Date.now()-864e5);return d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0")};
const jo=(k,d)=>{try{const v=JSON.parse(ls.get(k,""));return v&&typeof v==="object"?v:d}catch(e){return d}};
const MPOOL=[{id:"k",t:"Eliminate {n} players",n:[5,8,12],c:250},{id:"m",t:"Play {n} matches",n:[2,3],c:200},{id:"w",t:"Win {n} match",n:[1],d:3},{id:"rw",t:"Win {n} Clash Squad rounds",n:[2,3],c:300},{id:"h",t:"Use {n} medkits",n:[2,3],c:150},{id:"g",t:"Place {n} gloo walls",n:[3,5],c:150},{id:"hs",t:"Land {n} headshots",n:[3,5],c:300},{id:"rev",t:"Revive {n} teammate",n:[1],d:2}];
const LOGIN=[{c:200},{c:300},{d:2},{c:500},{c:600},{d:5},{c:1500,d:10}];
function msLoad(){let m=jo("bb3_ms",null);if(!m||m.day!==todayS()||!Array.isArray(m.m)){let a=+todayS().replace(/-/g,"");const r=()=>(a=(a*1664525+1013904223)>>>0)/4294967296,pool=MPOOL.slice(),pick=[];
 while(pick.length<3){const q=pool.splice(Math.floor(r()*pool.length),1)[0],n=q.n[Math.floor(r()*q.n.length)];pick.push({id:q.id,t:q.t.replace("{n}",n),n,p:0,c:q.c||0,d:q.d||0,done:0,claimed:0})}
 m={day:todayS(),m:pick};ls.set("bb3_ms",JSON.stringify(m))}return m}
function mAdd(id,v){ltAdd(id,v||1);const m=msLoad();let ch=false;for(const q of m.m)if(q.id===id&&!q.done){q.p=Math.min(q.n,q.p+(v||1));ch=true;if(q.p>=q.n){q.done=1;note("🎯 Mission complete: "+q.t,"#ffd400");try{sfxMission()}catch(e){}}}if(ch)ls.set("bb3_ms",JSON.stringify(m))}
function lgInfo(){const lg=jo("bb3_lg",{last:"",streak:0}),avail=lg.last!==todayS(),ns=lg.last===ydayS()?lg.streak+1:avail?1:lg.streak;return{lg,avail,ns}}
function msDot(){const m=msLoad(),L=lgInfo();$("bMis").classList.toggle("dot",L.avail||m.m.some(q=>q.done&&!q.claimed))}
const rwS=r=>(r.c?ICO.coin+r.c+" ":"")+(r.d?ICO.dia+r.d:"");
function missionsUI(){const m=msLoad(),L=lgInfo(),cur=(Math.max(1,L.ns)-1)%7;
 let h="<div class='sub' style='color:#ffd400'>📅 DAILY LOGIN · day "+Math.max(1,L.ns)+" streak</div><div class='lgrid'>"+LOGIN.map((r,i)=>"<div class='lg"+(i<cur||(!L.avail&&i===cur)?" got":"")+(L.avail&&i===cur?" now":"")+"'><small>Day "+(i+1)+"</small><span>"+rwS(r)+"</span></div>").join("")+"</div>"+(L.avail?"<button class='btn2' data-ms='login' style='width:100%'>🎁 CLAIM DAY "+(cur+1)+" REWARD</button>":"<div class='sub'>✔ Today's login reward is claimed — come back tomorrow</div>")+spinHTML()+"<div class='sub' style='margin:12px 0 4px;color:#ffd400'>🎯 TODAY'S MISSIONS</div>";
 m.m.forEach((q,i)=>{h+="<div class='pr'><b>"+q.t+"</b><span>"+rwS(q)+"</span><div class='mbar'><i style='width:"+Math.round(q.p/q.n*100)+"%'></i></div><span>"+q.p+"/"+q.n+"</span>"+(q.claimed?"<span>✔</span>":q.done?"<button data-ms='m"+i+"'>CLAIM</button>":"")+"</div>"});
 $("mbody").innerHTML=h+"<div class='sub' style='margin-top:6px'>Missions reset every day.</div>"}
$("bMis").onclick=()=>{modalType="mis";$("mt").textContent="🎯 MISSIONS & DAILY REWARDS";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true;missionsUI();$("modal").style.display="flex"};
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-ms]");if(!t)return;const k=t.dataset.ms;
 if(k==="login"){const L=lgInfo();if(!L.avail)return;const r=LOGIN[(L.ns-1)%7];wallet+=r.c||0;dia+=r.d||0;ls.set("bb3_lg",JSON.stringify({last:todayS(),streak:L.ns}))}
 else if(k==="spin"){const sp=jo("bb3_spin",{});if(sp.day===todayS())return;const ri=Math.floor(Math.random()*SPINS.length),rw=SPINS[ri];wallet+=rw.c||0;dia+=rw.d||0;ls.set("bb3_spin",JSON.stringify({day:todayS(),r:ri}));note("🎰 You won "+(rw.c?rw.c+" coins":rw.d+" diamonds")+"!","#ffd400")}else{const m=msLoad(),q=m.m[+k.slice(1)];if(!q||!q.done||q.claimed)return;q.claimed=1;wallet+=q.c;dia+=q.d;ls.set("bb3_ms",JSON.stringify(m))}
 try{sfxClaim()}catch(er){}sv();lobby();msDot();missionsUI()});
// ---------- knock-down & revive ----------
const canDown=()=>net.on&&!net.rounds&&!dwn&&(isTm()||net.party)&&Object.keys(rem).some(id=>{const r=rem[id];return r.init&&r.al>0&&!(r.dn>0)&&isAlly(r)});
const REVT=3.5;let dwn_hb=0;
function downStep(dt){if(!dwn)return;if(over||phase!=="play"||P.dead){dwn=false;return}dwnT+=dt;dwn_hb-=dt;if(dwn_hb<=0){dwn_hb=.9;tone(60,.14,.6,"sine");tone(60,.14,.5,"sine",null,0,.18)}P.hp-=dt*2.2;if(P.hp<=.5){P.hp=.6;dmgP(1)}}
function reviveStep(dt){const B=$("reviveB"),pb=$("revp");let tgt="",bd=3.6;
 if(net.on&&!P.dead&&!dwn&&phase==="play"&&!over)for(const id in rem){const r=rem[id];if(r.init&&r.al>0&&r.dn>0&&isAlly(r)){const d=Math.hypot(r.x-P.x,r.z-P.z);if(d<bd){bd=d;tgt=id}}}
 if(!tgt){revT=0;revTgt="";B.style.display="none";pb.style.display="none";return}
 B.style.display="block";if(reviving||keys.KeyY){if(revTgt!==tgt){revTgt=tgt;revT=0}revT+=dt;pb.style.display="block";pb.firstChild.style.width=Math.min(100,revT/REVT*100)+"%";
  if(revT>=REVT){net.evq.push({t:"rv",to:tgt});const nm=cleanN(rem[tgt].n);feed("💚 You revived "+nm);note("💚 Revived "+nm+"!","#39ff14");sfxRevive();mAdd("rev");rem[tgt].dn=0;revT=0;revTgt=""}}else{revT=0;pb.style.display="none"}}
// ---------- sound pack ----------
const sfxDown=()=>{tone(180,.5,.5,"sawtooth",60);noise(.3,.4,300,.8,0,0,"lowpass")};
const sfxRevive=()=>{[392,523,659,784].forEach((f,i)=>tone(f,.25,.35,"triangle",null,0,i*.09))};
const sfxMission=()=>{tone(784,.12,.35,"triangle");tone(1047,.2,.35,"triangle",null,0,.12);tone(1319,.3,.3,"triangle",null,0,.24)};
const sfxClaim=()=>{for(let i=0;i<5;i++)tone(1200+i*150,.08,.3,"square",null,0,i*.06)};
function remFoot(r,dt,al){r.stT=(r.stT||0)-dt;if(!(al&&r.mv&&!(r.dn>0))||r.stT>0)return;r.stT=.36;const dx=r.x-P.x,dz=r.z-P.z,d=Math.hypot(dx,dz);if(d>34||Math.abs(r.y-P.y)>7||phase!=="play")return;
 noise(.07,.3*Math.pow(1-d/34,2),450+Math.random()*250,1,(dx*Math.cos(yaw)-dz*Math.sin(yaw))/Math.max(d,1),0,"lowpass")}
const MCH=[[110,130.8,164.8],[87.3,110,130.8],[98,123.5,146.8],[82.4,103.8,123.5]];let musB=0,musT0=0,musOn=ls.get("bb3_mus","1")==="1";
function musicTick(){if(!ac||muted||!musOn||ac.state!=="running")return;const menu=$("start").style.display!=="none",fin=phase==="play"&&!over&&!net.rounds&&zn&&zn.r<70&&zn.r>1,mode=menu?1:fin?2:0;if(!mode){musT0=0;return}
 const now=ac.currentTime,beat=mode===1?.5:Math.max(.32,.46-(70-zn.r)*.002);if(!musT0||musT0<now-1)musT0=now+.05;
 while(musT0<now+.45){const ch=MCH[Math.floor(musB/4)%4],t=musT0-now,k=musB%4;
  if(mode===1){tone(ch[0],beat*.9,.09,"sine",null,0,t);tone(ch[musB%3]*4,.3,.035,"triangle",null,0,t);if(k===0){tone(ch[0]*2,beat*4,.03,"sawtooth",null,0,t);tone(ch[2]*2,beat*4,.025,"sine",null,0,t)}}
  else{tone(95,.14,.5,"sine",40,0,t);if(k%2)noise(.05,.12,6000,1,0,t,"highpass");if(k===0)tone(ch[0]*.5,beat*3.5,.08,"sawtooth",null,0,t)}
  musT0+=beat;musB++}}
setInterval(musicTick,150);
$("musB").textContent=musOn?"🎵 Music":"🎵 Off";$("musB").onclick=()=>{musOn=!musOn;ls.set("bb3_mus",musOn?"1":"0");$("musB").textContent=musOn?"🎵 Music":"🎵 Off";musT0=0};
// ---------- installable app ----------
if(window.__dip)$("installB").style.display="";
$("installB").onclick=async()=>{const d=window.__dip;if(!d)return;d.prompt();try{await d.userChoice}catch(e){}window.__dip=null;$("installB").style.display="none"};
window.addEventListener("appinstalled",()=>{$("installB").style.display="none"});
// ---------- settings ----------
const SET=Object.assign({fov:65,cc:"#ffffffd0",cs:18,dn:1,gy:0,gi:0},jo("bb3_set",{}));
function saveSET(){ls.set("bb3_set",JSON.stringify(SET));document.documentElement.style.setProperty("--cc",SET.cc);document.documentElement.style.setProperty("--cs",SET.cs+"px")}
function setUI(){const CC=["#ffffffd0","#39ff14","#ffd400","#ff3b3b","#00e5ff","#ff4dff"];
 $("mbody").innerHTML="<div class='sub'>Look sensitivity</div><input type='range' data-set='sens' min='30' max='200' value='"+Math.round(SENS*100)+"' style='width:100%'><div class='sub'>Field of view: <b>"+SET.fov+"°</b></div><input type='range' data-set='fov' min='55' max='90' value='"+SET.fov+"' style='width:100%'><div class='sub'>Crosshair color</div><div class='seg'>"+CC.map(c=>"<button data-set='cc:"+c+"' class='"+(SET.cc===c?"on":"")+"' style='color:"+c.slice(0,7)+"'>●</button>").join("")+"</div><div class='sub'>Crosshair size</div><div class='seg'>"+[12,18,26].map((v,i)=>"<button data-set='cs:"+v+"' class='"+(SET.cs===v?"on":"")+"'>"+["Small","Medium","Large"][i]+"</button>").join("")+"</div><div class='seg' style='margin-top:8px;flex-wrap:wrap'><button data-set='dn' class='"+(SET.dn?"on":"")+"'>Damage numbers "+(SET.dn?"ON":"OFF")+"</button><button data-set='gy' class='"+(SET.gy?"on":"")+"'>📱 Gyro aim "+(SET.gy?"ON":"OFF")+"</button>"+(SET.gy?"<button data-set='gi' class='"+(SET.gi?"on":"")+"'>Invert gyro</button>":"")+"</div><div class='sub' style='margin-top:6px'>Gyro aim needs a phone with motion sensors (experimental).</div>"}
$("modal").addEventListener("input",e=>{const k=e.target.dataset&&e.target.dataset.set;if(!k)return;if(k==="sens"){SENS=e.target.value/100;ls.set("bb3_sens",SENS)}else if(k==="fov"){SET.fov=+e.target.value;saveSET();e.target.previousElementSibling.querySelector("b").textContent=SET.fov+"°"}});
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-set]");if(!t||t.tagName==="INPUT")return;const k=t.dataset.set;
 if(k.startsWith("cc:"))SET.cc=k.slice(3);else if(k.startsWith("cs:"))SET.cs=+k.slice(3);else if(k==="dn")SET.dn=SET.dn?0:1;else if(k==="gi")SET.gi=SET.gi?0:1;else if(k==="gy"){SET.gy=SET.gy?0:1;gyroSet(!!SET.gy)}
 saveSET();setUI()});
$("setB").onclick=()=>{modalType="set";$("mt").textContent="🛠 SETTINGS";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true;setUI();$("modal").style.display="flex"};
function gyH(e){if(phase!=="play"||over||P.dead||dwn)return;const r=e.rotationRate;if(!r)return;const ang=(screen.orientation&&screen.orientation.angle)||window.orientation||90,sg=((ang===270||ang===-90)?-1:1)*(SET.gi?-1:1),dt=Math.min(.05,(e.interval>1?e.interval/1000:e.interval)||.016),k=dt*Math.PI/180*SENS*1.2;
 tyaw+=sg*(r.beta||0)*k;tpitch=cl(tpitch-sg*(r.gamma||0)*k,-1.1,.9)}
function gyroSet(on){window.removeEventListener("devicemotion",gyH);if(!on)return;const go=()=>window.addEventListener("devicemotion",gyH);
 if(typeof DeviceMotionEvent!=="undefined"&&typeof DeviceMotionEvent.requestPermission==="function")DeviceMotionEvent.requestPermission().then(r=>{if(r==="granted")go()}).catch(()=>{});else go()}
saveSET();if(SET.gy)gyroSet(true);
// ---------- achievements, history, mastery ----------
const LT=()=>jo("bb3_lt",{k:0,hs:0,w:0,m:0,rev:0,g:0,rw:0,h:0,shots:0,hits:0,dmg:0});
const MLV=[10,30,60,100,160,240,340,460,600,800],mastLv=k=>{let l=0;while(l<MLV.length&&k>=MLV[l])l++;return l};
const ACH=[{id:"a1",n:"First Blood",d:"Eliminate 1 player",f:t=>t.k>=1,ti:"Rookie"},{id:"a2",n:"Exterminator",d:"100 eliminations",f:t=>t.k>=100,ti:"Exterminator"},{id:"a3",n:"Sharpshooter",d:"25 headshots",f:t=>t.hs>=25,ti:"Sharpshooter"},{id:"a4",n:"Champion",d:"Win a match",f:t=>t.w>=1,ti:"Champion"},{id:"a5",n:"Veteran",d:"Play 10 matches",f:t=>t.m>=10,ti:"Veteran"},{id:"a6",n:"Field Medic",d:"Revive 5 teammates",f:t=>t.rev>=5,ti:"Medic"},{id:"a7",n:"Builder",d:"Place 30 gloo walls",f:t=>t.g>=30,ti:"Builder"},{id:"a8",n:"Clash Master",d:"Win 10 Clash Squad rounds",f:t=>t.rw>=10,ti:"Clash Master"},{id:"a9",n:"Patched Up",d:"Use 25 medkits",f:t=>t.h>=25,ti:"Survivor"},{id:"a10",n:"Collector",d:"Own 8 guns",f:t=>ownedG().length>=8,ti:"Collector"},{id:"a11",n:"Legend",d:"Win 10 matches",f:t=>t.w>=10,ti:"Legend"},{id:"a12",n:"Gun Master",d:"Reach mastery level 5 with any gun",f:t=>Object.values(jo("bb3_mast",{})).some(k=>mastLv(k)>=5),ti:"Gun Master"}];
function achCheck(t){const got=jo("bb3_ach",{});let ch=false;t=t||LT();for(const a of ACH)if(!got[a.id]&&a.f(t)){got[a.id]=1;ch=true;wallet+=150;note("🏅 Achievement: "+a.n+" · title “"+a.ti+"” unlocked +150🪙","#ffd400");try{sfxMission()}catch(e){}}if(ch){ls.set("bb3_ach",JSON.stringify(got));sv()}}
function ltAdd(id,v){const t=LT();t[id]=(t[id]||0)+(v||1);ls.set("bb3_lt",JSON.stringify(t));achCheck(t)}
function mastAdd(){const gi=inv[ci]?inv[ci].g:0,m=jo("bb3_mast",{}),o=mastLv(m[gi]||0);m[gi]=(m[gi]||0)+1;const nl=mastLv(m[gi]);ls.set("bb3_mast",JSON.stringify(m));if(nl>o){wallet+=100*nl;note("🔫 "+G[gi].n+" mastery Lv."+nl+"! +"+100*nl+" coins","#ffd400");sv();achCheck()}}
function histAdd(win){const h=jo("bb3_hist",[]),arr=Array.isArray(h)?h:[],md=net.on?(MODEN[net.mode]||"Room").split(" · ")[0]:(cs?"Clash Squad":squad?"Squad":"Solo");
 arr.unshift({t:Date.now(),m:md,w:win?1:0,k:kills,a:ST.shots?Math.round(ST.hits/ST.shots*100):0,d:Math.round(ST.dmg)});ls.set("bb3_hist",JSON.stringify(arr.slice(0,20)));const t=LT();t.shots+=ST.shots;t.hits+=ST.hits;t.dmg+=Math.round(ST.dmg);ls.set("bb3_lt",JSON.stringify(t))}
let proTab="ach";
function profUI2(){const tabs=[["ach","🏅 Achievements"],["hist","📜 History"],["mas","🔫 Mastery"],["stat","📊 Totals"]],t=LT();
 let h="<div class='seg' style='flex-wrap:wrap;margin-bottom:8px'>"+tabs.map(x=>"<button data-pt='"+x[0]+"' class='"+(proTab===x[0]?"on":"")+"'>"+x[1]+"</button>").join("")+"</div>";
 if(proTab==="ach"){const got=jo("bb3_ach",{}),ti=ls.get("bb3_title","");h+="<div class='sub'>Titles show on your lobby card. Current: <b>"+esc(ti||"none")+"</b>"+(ti?" <button class='btn2' data-pt='untitle'>Remove</button>":"")+"</div>";
  ACH.forEach(a=>{h+="<div class='pr"+(got[a.id]?"":" lk")+"'><b>"+a.n+"</b><span>"+a.d+"</span>"+(got[a.id]?(ti===a.ti?"<span style='color:#39ff14'>✔ TITLE ON</span>":"<button data-pt='ti:"+a.id+"'>USE “"+a.ti+"”</button>"):"<span>🔒</span>")+"</div>"})}
 else if(proTab==="hist"){const hs=jo("bb3_hist",[]);h+=(Array.isArray(hs)&&hs.length)?hs.map(x=>"<div class='pr'><b>"+(x.w?"🏆 Win":"💀 Loss")+"</b><span>"+esc(x.m)+" · "+new Date(x.t).toLocaleDateString()+"</span><span>💀 "+x.k+"</span><span>🎯 "+x.a+"%</span><span>🩸 "+x.d+"</span></div>").join(""):"<div class='sub'>No matches yet — go play!</div>"}
 else if(proTab==="mas"){const m=jo("bb3_mast",{});h+="<div class='sub'>Eliminate with a gun to level it up. Each level pays coins.</div>";ownedG().forEach(g=>{const k=m[g]||0,l=mastLv(k),nx=MLV[l]||MLV[MLV.length-1],pv=l?MLV[l-1]:0;h+="<div class='pr'>"+im("gun",g,"th")+"<b>"+G[g].n+"</b><span>Lv."+l+"</span><div class='mbar'><i style='width:"+(l>=MLV.length?100:Math.round((k-pv)/(nx-pv)*100))+"%'></i></div><span>"+k+(l>=MLV.length?"":"/"+nx)+"</span></div>"})}
 else{const fg=Object.entries(jo("bb3_mast",{})).sort((a,b)=>b[1]-a[1])[0];h+="<table><tr><td>Matches</td><td>"+(t.m||0)+"</td></tr><tr><td>Wins</td><td>"+(t.w||0)+"</td></tr><tr><td>Eliminations</td><td>"+(t.k||0)+"</td></tr><tr><td>Headshots</td><td>"+(t.hs||0)+"</td></tr><tr><td>Accuracy</td><td>"+(t.shots?Math.round(t.hits/t.shots*100):0)+"%</td></tr><tr><td>Damage dealt</td><td>"+(t.dmg||0)+"</td></tr><tr><td>Revives</td><td>"+(t.rev||0)+"</td></tr><tr><td>Favorite gun</td><td>"+(fg?G[fg[0]].n:"—")+"</td></tr></table>"}
 $("mbody").innerHTML=h}
$("bPro").onclick=()=>{modalType="pro";$("mt").textContent="🏅 PROFILE";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true;profUI2();$("modal").style.display="flex"};
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-pt]");if(!t)return;const k=t.dataset.pt;if(k==="untitle")ls.set("bb3_title","");else if(k.startsWith("ti:")){const a=ACH.find(x=>x.id===k.slice(3));if(a&&jo("bb3_ach",{})[a.id])ls.set("bb3_title",a.ti)}else proTab=k;lobby();profUI2()});
// ---------- daily deals & spin ----------
function dealsToday(){let a=+todayS().replace(/-/g,"")+7;const r=()=>(a=(a*1664525+1013904223)>>>0)/4294967296,aG=Object.keys(GP).map(Number),aS=SKINS.map((s,i)=>i).filter(i=>i),g1=aG[Math.floor(r()*aG.length)];let g2=aG[Math.floor(r()*aG.length)];if(g2===g1)g2=aG[(aG.indexOf(g1)+1)%aG.length];const s1=aS[Math.floor(r()*aS.length)];
 return[{t:"g",id:g1,p:Math.round(GP[g1]*.7)},{t:"g",id:g2,p:Math.round(GP[g2]*.7)},{t:"w",id:s1,p:Math.round(SKINS[s1][2]*.7)}]}
function dealsHTML(){const og=ownedG(),ow=jl("bb3_wsks",[0]);return "<div class='sub' style='margin:8px 0 3px;color:#ffd400'>🔥 DAILY DEALS · −30% · changes every day</div>"+dealsToday().map((d,i)=>{const own=d.t==="g"?og.includes(d.id):ow.includes(d.id);return "<div class='pr bnd'>"+im(d.t==="g"?"gun":"skin",d.id,"th")+"<b>"+(d.t==="g"?G[d.id].n:SKINS[d.id][0]+" skin")+"</b><span>was "+(d.t==="g"?GP[d.id]:SKINS[d.id][2])+"</span>"+(own?"<span>✔ OWNED</span>":"<button data-sh='dl"+i+"'>"+ICO.coin+d.p+"</button>")+"</div>"}).join("")}
const SPINS=[{c:100},{c:150},{c:200},{c:300},{c:500},{d:1},{d:2},{d:5},{c:150},{c:250}];
const spinHTML=()=>{const sp=jo("bb3_spin",{});return sp.day===todayS()?"<div class='sub' style='margin:8px 0'>🎰 Daily spin used — you won "+rwS(SPINS[sp.r]||{})+"</div>":"<button class='btn2' data-ms='spin' style='width:100%;margin:8px 0'>🎰 FREE DAILY SPIN</button>"};
// ---------- character abilities ----------
const ABD=[{n:"Second Wind",ic:"🩹",cd:45,d:"Instantly heal 60 HP and gain 15 armor."},{n:"Dash",ic:"💨",cd:10,d:"Burst forward in the direction you move."},{n:"Venom Rounds",ic:"☠️",cd:30,d:"+40% damage for 6 seconds."},{n:"Bulwark",ic:"🛡",cd:45,d:"+40 armor and 60% less damage for 4 seconds."},{n:"Cloak",ic:"👻",cd:35,d:"Nearly invisible to bots and far-away players for 6 seconds."},{n:"Pulse Heal",ic:"💓",cd:40,d:"Heal yourself 60 HP and teammates within 14 m for 40 HP."},{n:"Overdrive",ic:"🔥",cd:30,d:"+45% fire rate for 6 seconds."},{n:"Ice Wall",ic:"🧊",cd:30,d:"Raise three gloo walls in front of you."},{n:"Bushido",ic:"⚔️",cd:30,d:"+25% speed, +20% damage and strong aim assist for 5 seconds."},{n:"Radar Ping",ic:"📡",cd:35,d:"Marks every enemy within 90 m for 6 seconds."},{n:"Undying",ic:"🧟",cd:60,d:"For 8 seconds a killing blow leaves you alive with 30 HP."},{n:"Golden Guard",ic:"👑",cd:50,d:"+60 armor and +15% speed for 5 seconds."}];
let ab={cd:5,t:0,mods:[],dr:0,rate:0,dash:0,dx:0,dz:0,und:0,cl:0,rd:[],am:0};
const rdTex=new THREE.CanvasTexture((()=>{const c=document.createElement("canvas");c.width=c.height=64;const g=c.getContext("2d");g.strokeStyle="#ff3b3b";g.lineWidth=7;g.beginPath();g.arc(32,32,24,0,7);g.stroke();g.fillStyle="#ff3b3b";g.beginPath();g.arc(32,32,7,0,7);g.fill();return c})());
const sfxAbility=()=>{tone(300,.12,.35,"sawtooth",600);tone(900,.2,.3,"triangle",null,0,.1)};
function abClear(){if(ab.am)AIMK/=ab.am;for(const r of ab.rd)sc.remove(r.s);ab={cd:5,t:0,mods:[],dr:0,rate:0,dash:0,dx:0,dz:0,und:0,cl:0,rd:[],am:0};try{abHud()}catch(e){}}
function abEnd(){for(const m of ab.mods)CH[m[0]]/=m[1];ab.mods=[];if(ab.am){AIMK/=ab.am;ab.am=0}for(const r of ab.rd)sc.remove(r.s);ab.rd=[];ab.dr=0;ab.rate=0;ab.und=0;ab.cl=0;ab.t=0}
function abMod(k,m,dur){CH[k]*=m;ab.mods.push([k,m]);ab.t=Math.max(ab.t,dur)}
function radarOn(){const add=get=>{const s=new THREE.Sprite(new THREE.SpriteMaterial({map:rdTex,depthTest:false,transparent:true,fog:false}));s.renderOrder=999;sc.add(s);ab.rd.push({s,get})};
 for(const b of bots)if(b.team==="e"&&!b.dead&&Math.hypot(b.x-P.x,b.z-P.z)<90)add(()=>b.dead?null:{x:b.x,y:b.y,z:b.z});
 for(const id in rem){const r=rem[id];if(r.init&&r.al>0&&!isAlly(r)&&Math.hypot(r.x-P.x,r.z-P.z)<90)add(()=>r.al>0?{x:r.x,y:r.y,z:r.z}:null)}ab.t=6}
function useAbility(){if(over||phase!=="play"||P.dead||dwn||ab.cd>0||(net.rounds&&rm.ph!==1))return;const i=selChar,D=ABD[i]||ABD[0];ab.cd=D.cd;sfxAbility();note("⚡ "+D.n+"!","#00e5ff");vib(40);
 switch(i){
 case 0:P.hp=Math.min(P.mh,P.hp+60);P.ar=Math.min(100,P.ar+15);break;
 case 1:{const fw=(keys.KeyW?1:0)-(keys.KeyS?1:0)-joy.y,rt=(keys.KeyD?1:0)-(keys.KeyA?1:0)+joy.x,sy=Math.sin(yaw),cy=Math.cos(yaw);let wx=-sy*fw+cy*rt,wz=-cy*fw-sy*rt,l=Math.hypot(wx,wz);if(l<.1){wx=-sy;wz=-cy;l=1}ab.dx=wx/l;ab.dz=wz/l;ab.dash=.28;break}
 case 2:abMod("dmg",1.4,6);break;
 case 3:P.ar=Math.min(100,P.ar+40);ab.dr=.6;ab.t=4;break;
 case 4:ab.cl=1;abMod("stealth",.25,6);break;
 case 5:P.hp=Math.min(P.mh,P.hp+60);for(const id in rem){const r=rem[id];if(r.init&&r.al>0&&isAlly(r)&&Math.hypot(r.x-P.x,r.z-P.z)<14&&net.on)net.evq.push({t:"hl",to:id,d:40})}for(const b of bots)if(b.team==="a"&&!b.dead&&Math.hypot(b.x-P.x,b.z-P.z)<14)b.hp=Math.min(250,b.hp+40);break;
 case 6:ab.rate=1/1.45;ab.t=6;break;
 case 7:for(const a of[-.6,0,.6]){const x=P.x-Math.sin(yaw+a)*4.4,z=P.z-Math.cos(yaw+a)*4.4;addGloo(glooCol(x,z,glooMesh(x,z)));if(net.on)net.evq.push({t:'gl',x,z,w:3,d:3})}break;
 case 8:abMod("dmg",1.2,5);abMod("speed",1.25,5);ab.am=2.5;AIMK*=2.5;break;
 case 9:radarOn();break;
 case 10:ab.und=8;ab.t=8;break;
 case 11:P.ar=Math.min(100,P.ar+60);abMod("speed",1.15,5);break}}
function abStep(dt){if(ab.cd>0)ab.cd=Math.max(0,ab.cd-dt);if(ab.t>0){ab.t-=dt;if(ab.t<=0)abEnd()}
 if(ab.dash>0&&!P.dead&&!drv){ab.dash-=dt;P.x+=ab.dx*28*dt;P.z+=ab.dz*28*dt;resolve(P,.6)}
 for(const r of ab.rd){const p=r.get();if(!p){r.s.visible=false;continue}r.s.visible=true;r.s.position.set(p.x,p.y+2.6,p.z);r.s.scale.setScalar(Math.max(1.2,Math.hypot(p.x-P.x,p.z-P.z)*.06))}}
function abHud(){const b=$("abB");if(!b)return;const D=ABD[selChar]||ABD[0];setH(b,"<span style='font-size:26px'>"+D.ic+"</span>"+(ab.cd>0?"<b>"+Math.ceil(ab.cd)+"</b>":(ab.t>0?"<b style='font-size:12px;color:#00e5ff'>ON</b>":"")));b.style.setProperty("--p",ab.cd>0?(ab.cd/D.cd*100)+"%":"0%");b.title=D.n+" — "+D.d}
const isAlly=r=>(isTm()||net.party)&&r.team===net.team,myIdx=()=>Math.max(0,Object.keys(net.pl).sort().indexOf(net.pid)),allyN=()=>net.on?Math.max(0,4-Object.keys(net.pl).length):3;
let solving=null;
function solveChallenge(base){if(solving)return solving;solving=new Promise(res=>{const f=document.createElement("iframe");f.style.cssText="position:fixed;width:1px;height:1px;opacity:0;pointer-events:none;border:0";let n=0;const done=()=>{try{f.remove()}catch(e){}solving=null;res()};f.onload=()=>{n++;if(n>=2)setTimeout(done,400)};setTimeout(done,8000);f.src=base+"?api=1&_="+Date.now();document.body.appendChild(f)});return solving}
async function api(a,body,retry){const base=/\.html?$/i.test(location.pathname)?"index.php":location.pathname;
 try{const r=await fetch(base+"?api=1",{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json"},body:JSON.stringify(Object.assign({a,pid:net.pid,code:net.code},(a==="sync"||a==="leave")?{}:{name:ls.get("bb3_name","Player"),o:[OUT.top,OUT.bot,OUT.hat,OUT.pk,OUT.gl,selChar,WSK]},body||{}))});
  const t=await r.text();try{return JSON.parse(t)}catch(e){
   if(/aes\.js|slowAES|__test|document\.cookie/i.test(t)){if(!retry){await solveChallenge(base);return api(a,body,true)}return{err:"Host bot-protection still blocking. Open the game from index.php (not index.html), refresh once, and try again."}}
   if(r.status===404)return{err:"index.php was not found next to this page (HTTP 404). Upload index.php into the same folder (htdocs)."};
   if(r.status===403)return{err:"Server refused the request (HTTP 403). Check that index.php is in htdocs and folder permissions are 755."};
   return{err:"Server did not return data (HTTP "+r.status+"). Open yourdomain/index.php?api=1 in the browser — it should show {\"err\":\"bad request\"}."}}}
 catch(e){return{err:"Cannot reach the server ("+(e&&e.message||"network")+"). Check your internet."}}}
const netNow=()=>Date.now()+net.off,netEl=()=>(netNow()-net.ts0)/1000;
function seedR(a,b,k){seeded=true;_s=net.seed+k;const v=R(a,b);seeded=false;return v}
let fl={dx:1,dz:0,ox:0,oz:0,off:0},planeT=0;const S0=-(M+80);
function setFlight(a,off){fl.dx=Math.cos(a);fl.dz=Math.sin(a);fl.off=off;fl.ox=-fl.dz*off;fl.oz=fl.dx*off}
function planePos(t){const q=S0+plane.vx*t;return{x:fl.ox+fl.dx*q,z:fl.oz+fl.dz*q}}
let zPlan=[];
function planZones(){const R0=M*1.05,ang=R(0,6.2832),dist=Math.sqrt(R(0,1))*430,F={x:Math.cos(ang)*dist,z:Math.sin(ang)*dist};let cx=0,cz=0,pr=R0;zPlan=[];
 for(let k=0;k<ZS.length;k++){const rk=ZS[k][1],mm=pr-rk;let cap=0;for(let j=k+1;j<ZS.length;j++)cap+=ZS[j-1][1]-ZS[j][1];
  const D=Math.hypot(F.x-cx,F.z-cz),lo=Math.max(0,D-cap),hi=Math.min(mm,D),stp=lo+(hi-lo)*(k===ZS.length-1?1:R(.55,1)),ux=D>0?(F.x-cx)/D:0,uz=D>0?(F.z-cz)/D:0;cx+=ux*stp;cz+=uz*stp;zPlan.push({x:cx,z:cz});pr=rk}}
function zoneInit(){seeded=true;_s=net.seed+99;planZones();seeded=false;net.zt=zPlan}
function zoneSync(el){let t=Math.max(0,el),x=0,z=0,r=M*1.05,st=-1,ph="wait",tm=t,wait=ZS[0][0];
 for(let i=0;i<ZS.length;i++){const S=ZS[i],g=net.zt[i];if(t<S[0]){st=i-1;ph="wait";tm=t;wait=S[0];break}t-=S[0];
  if(t<S[2]){const k=t/S[2];zn.x=x+(g.x-x)*k;zn.z=z+(g.z-z)*k;zn.r=r+(S[1]-r)*k;zn.st=i;zn.ph="shrink";zn.t=t;zn.dur=S[2];return}
  t-=S[2];x=g.x;z=g.z;r=S[1];st=i;ph="wait";tm=t;wait=ZS[i+1]?ZS[i+1][0]:1e9}
 zn.x=x;zn.z=z;zn.r=r;zn.st=st;zn.ph=ph;zn.t=tm;zn.wait=wait}
function mkRemote(id,p){const o=p.o||[0,1,1,0,0],m=human(TOPS[o[0]]?TOPS[o[0]][1]:0x3a7bd5,BOTS[o[1]]?BOTS[o[1]][1]:0x37474f,(CHARS[o[5]]||CHARS[0]).skin,{hat:o[2],pk:o[3],gl:o[4],ch:o[5]});sc.add(m);
 const lc=document.createElement("canvas");lc.width=256;lc.height=48;const g=lc.getContext("2d");g.font="bold 30px sans-serif";g.textAlign="center";g.fillStyle="#fff";g.strokeStyle="#000";g.lineWidth=5;g.strokeText(p.n,128,34);g.fillText(p.n,128,34);
 const lb=new THREE.Sprite(new THREE.SpriteMaterial({map:new THREE.CanvasTexture(lc),depthTest:false,transparent:true}));lb.scale.set(3,.56,1);sc.add(lb);
 const ch=new THREE.Mesh(new THREE.SphereGeometry(3,10,6,0,6.283,0,1.57),mat(0xff7043,{side:THREE.DoubleSide}));sc.add(ch);
 const es=new THREE.Sprite(new THREE.SpriteMaterial({depthTest:false,transparent:true}));es.scale.set(1.4,1.4,1);es.visible=false;sc.add(es);
 return rem[id]={skh:(SKINS[o[6]]||[0,0])[1],m,lb,ch,es,x:0,y:0,z:0,yaw:0,tx:0,ty:0,tz:0,tyw:0,hp:100,al:1,team:p.team||0,mv:0,em:-1,init:false,n:p.n}}
function rmRemote(id){const r=rem[id];if(!r)return;sc.remove(r.m,r.lb,r.ch,r.es);delete rem[id]}
function syncRemotes(){for(const id in net.pl){if(id===net.pid)continue;const p=net.pl[id],s=p.s||{},r=rem[id]||mkRemote(id,p);r.team=p.team||0;
  if(s.x!==undefined){const nt=performance.now(),dts=(nt-(r.ts||nt))/1000;if(r.init&&dts>.02&&dts<1){r.vx=cl((s.x-r.tx)/dts,-30,30);r.vz=cl((s.z-r.tz)/dts,-30,30)}else{r.vx=0;r.vz=0}r.ts=nt;r.tx=s.x;r.ty=s.y;r.tz=s.z;r.tyw=s.yw;r.hp=s.hp;r.al=s.al;r.dn=s.dn;r.cl=s.cl;r.skh=(SKINS[s.sk|0]||[0,0])[1]||0;if(r.sk0!==s.sk){r.sk0=s.sk;r.m.gi=-1}r.mv=s.mv;r.em=s.em;r.gi=s.gi;if(!r.init){r.x=s.x;r.y=s.y;r.z=s.z;r.yaw=s.yw;r.init=true}}}
 for(const id in rem)if(!net.pl[id])rmRemote(id)}
function drawRemotes(dt,now){const k=1-Math.exp(-dt*12);for(const id in rem){const r=rem[id];if(!r.init)continue;const ex=Math.min(.25,(performance.now()-(r.ts||0))/1000);r.x+=(r.tx+(r.vx||0)*ex-r.x)*k;r.y+=(r.ty-r.y)*k;r.z+=(r.tz+(r.vz||0)*ex-r.z)*k;let dy=r.tyw-r.yaw;dy=Math.atan2(Math.sin(dy),Math.cos(dy));r.yaw+=dy*k;
 if(r.gi!==undefined&&r.m.gi!==r.gi)holdGun(r.m,r.gi|0,r.skh||0);if(r.em>=0&&r.lastEm!==r.em)sfxEmote(r.em|0);r.lastEm=r.em;const al=r.al>0;r.m.position.set(r.x,r.y+(al?(r.dn>0?-.35:0):.3),r.z);r.m.rotation.y=r.yaw;r.m.rotation.x=al?(r.dn>0?-1.25:0):-1.5;const sw=Math.sin(now/110)*(r.mv&&al?.7:0);r.m.L.rotation.x=sw;r.m.R.rotation.x=-sw;
 remFoot(r,dt,al);r.ch.visible=al&&r.y>3&&r.y<125;r.ch.position.set(r.x,r.y+4.5,r.z);{const gh=r.cl>0&&!isAlly(r)&&Math.hypot(r.x-P.x,r.z-P.z)>10;r.m.visible=!gh;r.lb.visible=al&&!gh}r.lb.position.set(r.x,r.y+2.7,r.z);r.lb.material.color.set((r.dn>0)?0xff5555:(isAlly(r))?0x66ff66:0xffffff);
 r.es.visible=al&&r.em>=0;if(r.es.visible){if(r.esI!==r.em){r.esI=r.em;r.es.material.map=emTex(r.em|0);r.es.material.needsUpdate=true}r.es.position.set(r.x,r.y+3.3,r.z)}}}
const myState=()=>({x:P.x,y:P.y,z:P.z,yw:yaw,hp:P.hp,ar:P.ar,gi:inv[ci]?inv[ci].g:0,mv:P.moving?1:0,al:(P.hp>0&&!over)?1:0,em:em.t>0?em.i:-1,kl:kills,dt:deaths,dn:dwn?1:0,sk:WSK,cl:ab.cl?1:0});
function applySync(r){net.off=r.now-Date.now();net.host=r.host;net.mode=r.mode;net.fmt=r.fmt||0;net.seed=r.seed;net.ts0=r.ts0;net.pl=r.pl;net.st=r.st;net.mid=r.mid||0;net.chat=r.chat||[];net.team=(r.pl[net.pid]||{}).team||0}
function handleEvents(evs){for(const e of evs){
 if(e.t==="ht"){net.lastHit=e.f;const so=rem[e.f];dmgP(e.d,so?so.x:undefined,so?so.z:undefined)}
 else if(e.t==="sh"){sfxAt(e.x,e.z,2);trace(new THREE.Vector3(e.x,e.y,e.z),new THREE.Vector3(e.ex,e.ey,e.ez),0xffa040)}
 else if(e.t==="gl"){mkGloo(e.x,e.z,e.w,e.d);sfxGloo(0)}else if(e.t==="gr"){const ot=(net.pl[e.f]||{}).team;spawnGren(e.x,e.y,e.z,e.vx,e.vy,e.vz,{own:e.f,noMe:!e.b&&(isTm()||net.party)&&ot===net.team,team:net.party?"a":""})}
 else if(e.t==="pk"){const i=loot.findIndex(l=>l.id===e.i);if(i>=0){sc.remove(loot[i].m);loot.splice(i,1)}}
 else if(e.t==="hb"){if(net.hostBots){const b=bots[e.n];if(b&&b.hp>0){hurtBot(b,e.d);b.aggro=5;b.tt=0;if(b.hp<=0){die(b,false,{name:(net.pl[e.f]||{}).n||"Friend"});net.evq.push({t:"kb",to:e.f,n:e.n})}}}}
 else if(e.t==="kb"){kills++;cash+=10;ST.log.push({n:bots[e.n]?bots[e.n].name:"bot",w:"Shot"});sfxKill();note("💀 Eliminated "+(bots[e.n]?bots[e.n].name:"bot")+" +10🪙");killFx()}
 else if(e.t==="ld"){newLoot(e.k===0?"gun":"armor",e.x,e.z,e.g)}
 else if(e.t==="win"){if(!over)end(true)}
 else if(e.t==="hl"&&e.to===net.pid){P.hp=Math.min(P.mh,P.hp+(e.d||40));note("💓 Healed by a teammate!","#39ff14");sfxRevive()}else if(e.t==="dn"){const v=net.pl[e.f],r2=rem[e.f];if(r2)r2.dn=1;if(v&&r2&&isAlly(r2)){feed("🆘 "+cleanN(v.n)+" is down — go revive!");note("🆘 "+cleanN(v.n)+" is down!","#ff6b6b");sfxZone()}}else if(e.t==="rv"&&e.to===net.pid){if(dwn){dwn=false;P.hp=Math.max(P.hp,50);note("💚 You were revived!","#39ff14");sfxRevive();feed("💚 "+cleanN((net.pl[e.f]||{}).n||"Teammate")+" revived you")}}else if(e.t==="qc"){const v=net.pl[e.f],r2=rem[e.f];if(v&&r2&&((!isTm()&&!net.party)||isAlly(r2))){feed("💬 "+cleanN(v.n)+": "+(QC[e.k|0]||"…"));if(QC[e.k|0])calloutShow(e.k|0,cleanN(v.n))}}
 else if(e.t==="rw"){if(e.by)rm.sc[e.by]=(rm.sc[e.by]||0)+1;const me=isTm()?(e.w===net.team%2):(e.by===net.pid),dr=isTm()?e.w===-1:!e.by;rm.lw=dr?null:me;vib(60);if(!dr)clashS(me);note(dr?"ROUND DRAW":me?"ROUND WON!":"ROUND LOST",me?"#39ff14":"#ff6b6b")}
 else if(e.t==="rfin"){if(!over)end(isTm()?(e.w===net.team%2):(e.by===net.pid))}
 else if(e.t==="kl"){const v=net.pl[e.f],nm=v?v.n:"Player";if(e.by===net.pid){kills++;cash+=15;sfxKill();note("💀 You eliminated "+nm);killFx()}else note("💀 "+nm+" was eliminated")}}}
let pupAlive=0;
function packBots(){const q=v=>Math.round(v*10)/10;return bots.map((b,i)=>[i,q(b.x),q(b.z),q(b.y||0),q(b.yaw),Math.max(0,Math.round(b.hp)),b.g,b.air==="plane"?1:b.air==="fall"?2:0,b.team==="a"?1:0])}
function applyBots(bs){for(const e of bs){const i=e[0];let b=bots[i];if(!b){if(bots.length!==i)continue;b=mkBot(e[8]?"a":"e",e[1],e[2],i,Math.max(200,e[5]));b.puppet=true;b.air="ground";b.x=e[1];b.z=e[2];b.y=e[3];b.yaw=e[4];b.sq=e[8]?-1:i}
 b.tx=e[1];b.tz=e[2];b.ty=e[3];b.tyaw=e[4];
 if(e[5]<=0){if(b.hp>0){b.hp=0;b.dead=1;b.m.rotation.x=-1.5;b.m.position.y=.3;b.bar.visible=false;if(b.ch){sc.remove(b.ch);b.ch=null}}}else{b.hp=e[5];if(e[5]>b.mh)b.mh=e[5]}
 if(e[6]!==b.g){b.g=e[6];holdGun(b.m,b.g)}
 const a=e[7];if(a===1){b.air="plane";b.m.visible=false}else if(a===2){if(b.air!=="fall"){b.air="fall";b.m.visible=true;if(!b.ch){b.ch=new THREE.Mesh(chG,chM);sc.add(b.ch)}}}else if(b.air!=="ground"){b.air="ground";if(b.ch){sc.remove(b.ch);b.ch=null}}}}
function applyMeta(m){cs.rw=m.rw;cs.re=m.re;cs.pause=m.pz;cs.t=m.tm;if(m.rd>cs.rd){cs.rd=m.rd-1;nextRound()}if(cs.rw>=3||cs.re>=3)end(cs.rw>=3)}
function puppetStep(dt){let alive=0;const k=1-Math.exp(-dt*12);for(const b of bots){if(b.hp<=0)continue;if(b.team==="e")alive++;if(b.air==="plane"){b.m.visible=false;continue}
 const px=b.x,pz=b.z;b.x+=(b.tx-b.x)*k;b.z+=(b.tz-b.z)*k;b.y+=((b.ty||0)-b.y)*k;let dy=(b.tyaw||0)-b.yaw;dy=Math.atan2(Math.sin(dy),Math.cos(dy));b.yaw+=dy*k;
 const sp=Math.hypot(b.x-px,b.z-pz)/Math.max(dt,.001);b.t+=dt;const yy=Math.max(0,b.y);b.m.position.set(b.x,yy,b.z);b.m.rotation.y=b.yaw;const sw=Math.sin(b.t*9)*(sp>.5&&b.air!=="fall"?.6:0);b.m.L.rotation.x=sw;b.m.R.rotation.x=-sw;
 if(b.ch)b.ch.position.set(b.x,yy+4.5,b.z);const dpl=Math.hypot(b.x-P.x,b.z-P.z);b.bar.position.set(b.x,2.5+yy,b.z);b.bar.quaternion.copy(cam.quaternion);b.bar.scale.x=Math.max(.01,b.hp/b.mh);b.bar.visible=dpl<60&&b.air!=="fall";b.m.visible=dpl<170||b.air==="fall"}
 pupAlive=alive}
async function netTick(){if(!net.on||net.busy)return;net.busy=true;const ev=net.evq.splice(0,40),tp=performance.now(),r=await api("sync",{s:myState(),ev,since:net.since,full:net.first?1:0,bs:net.hostBots?packBots():undefined,meta:(net.hostBots&&cs)?{rd:cs.rd,rw:cs.rw,re:cs.re,pz:cs.pause,tm:cs.t}:(net.rounds&&net.amHost?{rd:rm.rd,ph:rm.ph,tm:rm.t,sa:rm.sa,sb:rm.sb}:undefined)});net.busy=false;if(!net.on)return;if(r.err){net.fail++;if(r.err==="Not in room"){net.evq.unshift(...ev);const j=await api("join");if(j&&!j.err)net.fail=0}$("rcb").style.display=net.fail>=3?"block":"none";return}net.fail=0;net.first=false;net.ping=Math.round(performance.now()-tp);$("rcb").style.display="none";applySync(r);syncRemotes();handleEvents(r.ev||[]);if(net.party&&!net.amHost){if(r.bs&&r.bs.length)applyBots(r.bs);if(r.meta&&cs&&r.meta.rd)applyMeta(r.meta)}if(net.rounds&&!net.amHost&&r.meta&&r.meta.rd)applyRM(r.meta);net.since=r.evn}
function netEnd(){const c=net.code,ev=net.evq.splice(0,40),st=Object.assign(myState(),{al:0});net.on=false;net.party=false;net.hostBots=false;net.rounds=false;clearInterval(net.timer);net.lastMid=net.mid;
 api("sync",{s:st,ev,since:net.since,code:c}).then(()=>api("fin",{code:c})).then(()=>{if(net.code===c&&!net.on)lobbyPoll()});for(const k in rem)rmRemote(k)}
async function netLoop(){const id=++net.loopId;while(net.on&&id===net.loopId){const t=performance.now();await netTick();await new Promise(r=>setTimeout(r,Math.max(0,130-(performance.now()-t))))}}
function startOnline(){net.party=net.mode==="squad"||net.mode==="cs";net.lastMid=net.mid;net.fail=0;deaths=0;streak=0;ECO={cash:0,kAt:0};if(net.mode==="csq"&&!(net.fmt>0))net.fmt=7;net.hostBots=net.party&&net.pid===net.host;squad=net.mode==="squad";clearInterval(net.timer);net.on=true;net.hadEn=false;net.since=0;net.evq=[];for(const k in rem)rmRemote(k);mode=net.mode==="cs"?"cs":"br";$("modal").style.display="none";$("modal").classList.remove("wd");$("start").style.visibility="";start();net.rounds=(net.fmt>0||net.mode==="csq")&&!net.party;if(net.rounds)startRounds();syncRemotes();net.first=true;netLoop()}
function statsHTML(){const acc=ST.shots?Math.round(ST.hits/ST.shots*100):0;return "<div style='margin-top:10px;display:grid;grid-template-columns:1fr auto;gap:3px 18px;font-size:13px;text-align:left;max-width:320px;margin-left:auto;margin-right:auto'><span>🎯 Damage dealt</span><b>"+Math.round(ST.dmg)+"</b><span>🤯 Headshots</span><b>"+ST.hs+"</b><span>🔫 Accuracy</span><b>"+acc+"% ("+ST.hits+"/"+ST.shots+")</b><span>🩸 Damage taken</span><b>"+Math.round(ST.taken)+"</b></div>"+(ST.log.length?"<div style='margin-top:8px;font-size:12px;text-align:left;max-width:320px;margin-left:auto;margin-right:auto'><b style='color:#ffd400'>KILL LIST</b><br>"+ST.log.slice(0,12).map((k,i)=>(i+1)+". "+String(k.n).replace(/[<>&]/g,"")+" — "+k.w).join("<br>")+"</div>":"")}
const specCands=()=>Object.keys(rem).filter(id=>{const r=rem[id];return r.init&&r.al>0&&(net.mode==="ffa"||isAlly(r))});
function goSpectate(){const c=specCands();if(!c.length)return false;P.dead=true;spec=c[0];note("💀 You are down — spectating "+(net.pl[spec]?net.pl[spec].n:"a friend"));return true}
function specNext(){const c=specCands();if(!c.length)return;spec=c[(Math.max(0,c.indexOf(spec))+1)%c.length]}
function specStep(){if(!P.dead||!net.on)return;if(!spec||!rem[spec]||rem[spec].al<=0){const c=specCands();if(c.length)spec=c[0];else{spec=null;if(!cs&&!net.rounds)end(false);return}}const r=rem[spec];P.x=r.x;P.y=r.y;P.z=r.z}
$("specb").onclick=specNext;
function shareRoom(){const url=location.origin+location.pathname.replace(/[^\/]*$/,"")+"index.php?room="+net.code,txt="Join my Bullet Blitz room "+net.code;
 if(navigator.share){navigator.share({title:"Bullet Blitz",text:txt,url}).catch(()=>{})}else if(navigator.clipboard){navigator.clipboard.writeText(url).then(()=>roomUI("🔗 Link copied — send it to your friends")).catch(()=>prompt("Copy this link",url))}else prompt("Copy this link",url)}
// ---------- multi-round custom matches (buy phase, small arenas) ----------
let rm={rd:0,ph:0,t:0,fa:0,sa:0,sb:0,sc:{},prev:-1,pi:0,cx:0,cz:0,n:0,over:false,target:5};
const RMT=()=>Math.ceil((net.fmt>0?net.fmt:7)/2);
function fmtSel(){const csq=net.mode==="csq";if(net.mode!=="ffa"&&net.mode!=="team"&&!csq)return"";const on=f=>net.fmt===f?"on":"";return "<div class='sub' style='margin-top:6px'>🔁 Rounds per match</div><div class='seg' style='margin:4px 0;flex-wrap:wrap'>"+(csq?"":"<button data-n='f0' class='"+on(0)+"'>Single match</button>")+[3,5,7,9,13].map(f=>"<button data-n='f"+f+"' class='"+on(f)+"'>Best of "+f+"</button>").join("")+"</div>"}
function rmPlace(rd){seeded=true;_s=net.seed+700+rd*13;let pi=Math.floor(R(0,PL.length));seeded=false;if(pi===rm.prev)pi=(pi+1)%PL.length;rm.prev=pi;return pi}
function rmNewRound(rd){rm.rd=rd;rm.ph=0;rm.t=15;rm.fa=0;rm.over=false;const pi=rmPlace(rd),pl=PL[pi];rm.pi=pi;rm.cx=pl[1];rm.cz=pl[2];poiCur=pl[0];poiCard(pl[0]);
 for(let i=col.length-1;i>=0;i--)if(col[i].gloo){sc.remove(col[i].mesh);col.splice(i,1)}GLW.length=0;for(const g of grs)sc.remove(g.m);grs=[];
 P.hp=P.mh;P.ar=0;P.dead=false;spec=null;heal=0;healT0=0;mk=0;gloo=net.eco?0:999;gren=0;inv=[{g:0,a:1e9}];ci=0;fireOn=false;scoped=false;abEnd();ab.cd=0;ecoRound(rd);
 const ids=Object.keys(net.pl).sort(),n=ids.length||1,me=Math.max(0,ids.indexOf(net.pid));let x,z;
 if(isTm()){const tm=net.team%2,mates=ids.filter(id=>(net.pl[id].team%2)===tm),k=Math.max(0,mates.indexOf(net.pid)),cnt=mates.length||1;x=rm.cx+(tm?38:-38);z=rm.cz+(k-(cnt-1)/2)*4}
 else{const a=me/n*6.2832;x=rm.cx+Math.cos(a)*34;z=rm.cz+Math.sin(a)*34}
 P.x=x;P.z=z;P.y=0;P.mx=P.mz=0;P.vy=0;resolve(P,.6);P.y=groundH(P.x,P.z,5);rm.sx=P.x;rm.sz=P.z;yaw=tyaw=Math.atan2(-(rm.cx-P.x),-(rm.cz-P.z));pitch=tpitch=-.1;camSnap=true;
 rm.n=Math.max(1,Object.keys(rem).length+1);hudSlots();note("ROUND "+rd+" · "+pl[0]+" — buy time 15s");buyUI(true)}
function startRounds(){clearAll();phase="play";mode="br";cs=null;rm={rd:0,ph:0,t:0,fa:0,sa:0,sb:0,sc:{},prev:-1,pi:0,cx:0,cz:0,n:0,over:false,target:RMT(),lw:null,sx:0,sz:0,cd:0};ECO={cash:0,kAt:kills};zn={x:0,z:0,r:78,st:3,ph:"final",t:0,wait:0,dur:0};rmNewRound(1);rm.t=15+Math.max(0,-netEl())}
function rmAlive(){const o={a:0,b:0,l:[]},add=(id,tm,al)=>{if(al){o.l.push(id);if(tm%2)o.b++;else o.a++}};add(net.pid,net.team,P.hp>0&&!P.dead);for(const id in rem){const r=rem[id];if(r.init)add(id,r.team,r.al>0)}return o}
function rmTick(dt){rm.t-=dt;if(rm.ph===1)rm.fa+=dt;{const c=Math.ceil(rm.t);if(rm.ph===0&&c>0&&c<=3&&rm.cd!==c){rm.cd=c;note(""+c,"#ffd400");sfxClick()}}if(net.amHost)rmHost(dt)}
function rmHost(dt){
 if(rm.ph===0&&rm.t<=0){rm.ph=1;rm.t=95;rm.fa=0;$("buy").style.display="none";note("⚔ FIGHT!")}
 else if(rm.ph===1){let w=null,done=false;const al=rmAlive();
  if(rm.fa>2&&rm.n>1){if(isTm()){if(al.a===0||al.b===0){done=true;w=(al.a===0&&al.b===0)?-1:(al.a===0?1:0)}}else if(al.l.length<=1){done=true;w=al.l.length?al.l[0]:-1}}
  if(!done&&rm.t<=0){done=true;if(isTm())w=al.a===al.b?-1:(al.a>al.b?0:1);else w=-1}
  if(done)rmEnd(w)}
 else if(rm.ph===2&&rm.t<=0){if(rm.over)rmFinish();else rmNewRound(rm.rd+1)}}
function rmEnd(w){rm.ph=2;rm.t=5;if(isTm()){if(w===0)rm.sa++;else if(w===1)rm.sb++}else if(w!==-1&&w)rm.sc[w]=(rm.sc[w]||0)+1;
 const T=rm.target,mx=Math.max(rm.sa,rm.sb,0,...Object.values(rm.sc));if(mx>=T)rm.over=true;
 const me=isTm()?(w===net.team%2):(w===net.pid);net.evq.push(isTm()?{t:"rw",w:w}:{t:"rw",by:w===-1?"":w});
 rm.lw=w===-1?null:me;vib(60);if(w!==-1)clashS(me);note(w===-1?"ROUND DRAW":me?"ROUND WON!":"ROUND LOST",me?"#39ff14":"#ff6b6b")}
function rmFinish(){const T=rm.target;let win;if(isTm()){const wt=rm.sa>=T?0:1;win=(net.team%2)===wt;net.evq.push({t:"rfin",w:wt})}else{let best=null,bs=-1;for(const k in rm.sc)if(rm.sc[k]>bs){bs=rm.sc[k];best=k}win=best===net.pid;net.evq.push({t:"rfin",by:best||""})}end(win)}
function rmZone(){zn.x=rm.cx;zn.z=rm.cz;zn.st=3;zn.ph="final";zn.r=(rm.ph===1&&rm.fa>45)?Math.max(32,78-(rm.fa-45)*1.1):78}
const rmText=()=>"Round "+rm.rd+" · "+(isTm()?"🔴 "+rm.sa+" – "+rm.sb+" 🔵":"You "+(rm.sc[net.pid]||0))+" · "+(rm.ph===0?"🛒 Buy "+fmt(rm.t):rm.ph===1?"⚔ "+fmt(rm.t):"Next "+fmt(rm.t));
const rmAliveText=()=>{const a=rmAlive();return isTm()?"🔴 "+a.a+" alive vs 🔵 "+a.b+" · first to "+rm.target:"👥 "+a.l.length+" alive · first to "+rm.target}
function applyRM(m){rm.sa=m.sa||0;rm.sb=m.sb||0;if(m.rd>rm.rd)rmNewRound(m.rd);if(m.ph!==rm.ph){rm.ph=m.ph;rm.t=m.tm;if(m.ph===1){rm.fa=0;note("⚔ FIGHT!");$("buy").style.display="none"}}else if(Math.abs(rm.t-m.tm)>1.2)rm.t=m.tm}
const MODEN={ffa:"Free For All",team:"2 Teams",csq:"⚔ CLASH SQUAD CUSTOM · real players only",cs:"⚔ CLASH SQUAD + bots",squad:"🛡 RANKED SQUAD + bots"};
function modeSel(){const on=m=>net.mode===m?"on":"";return "<div class='seg' style='margin:8px 0;flex-wrap:wrap'><button data-n='mffa' class='"+on("ffa")+"'>Custom FFA</button><button data-n='mteam' class='"+on("team")+"'>Custom 2 Teams</button><button data-n='mcsq' class='"+on("csq")+"'>⚔ CS Custom · real players</button><button data-n='mcs' class='"+on("cs")+"'>⚔ Clash Squad + bots</button><button data-n='msquad' class='"+on("squad")+"'>🛡 Ranked Squad + bots</button></div>"}
function roomUI(msg){if(msg){net.msg=msg;net.msgT=Date.now()+4500}if(modalType!=="room")return;if(roomUI0()!==false)$("mbody").insertAdjacentHTML("afterbegin",stTabs("room"))}
function roomUI0(){const m=$("mbody"),mg=Date.now()<net.msgT?net.msg:"",err=mg?"<div style='color:#ffd400;margin:6px 0'>"+esc(mg)+"</div>":"";
 if(!net.code){net.sig="";m.innerHTML="<div class='sub'>Play online with friends using a room code</div>"+err+modeSel()+"<button class='btn2' style='width:100%' data-n='quick'>⚡ QUICK ROOM — create + share link</button><button class='btn2' style='width:100%;margin-top:6px' data-n='create'>➕ CREATE ROOM</button><div class='sub' style='margin:12px 0 4px'>or join a friend's room</div><div class='seg'><input id='jc' maxlength='6' placeholder='ROOM CODE' style='flex:1;text-transform:uppercase;min-width:0'><button class='btn2' data-n='join'>JOIN</button></div>";return true}
 const ps=Object.entries(net.pl),host=net.pid===net.host,mm=net.mode,party=mm==="squad"||mm==="cs",csq=mm==="csq",tm=isTm(),cap=roomCap(),inPlay=net.st==="play",chat=net.chat||[];
 const sig=JSON.stringify([net.code,net.st,mm,net.fmt,net.host,net.pid,ps.map(q=>[q[0],q[1].n,q[1].team,q[1].rdy?1:0,q[1].fin?1:0]),chat.length,mg]);
 if(sig===net.sig&&m.querySelector("[data-room]"))return false;net.sig=sig;
 const ci=$("chi"),keep=ci?ci.value:"",foc=!!ci&&document.activeElement===ci;
 const rdyN=ps.filter(q=>q[0]===net.host||q[1].rdy).length,playing=ps.filter(q=>!q[1].fin).length,me=net.pl[net.pid]||{};
 const nA=ps.filter(q=>!(q[1].team%2)).length,nB=ps.length-nA;
 const pRow=(k,p)=>{const you=k===net.pid;return "<div class='sl'><span>"+(k===net.host?"👑":"👤")+"</span><b>"+esc(p.n)+(you?" (you)":"")+"</b>"+(k===net.host?"":"<span class='rdy"+(p.rdy?" on":"")+"'>"+(p.rdy?"✔ READY":"…")+"</span>")+(tm&&(host||you)&&!inPlay?"<button class='btn2' data-n='tm' data-t='"+k+"' data-v='"+(p.team%2?0:1)+"'>⇄</button>":"")+(host&&!you&&!inPlay?"<button class='btn2' data-n='kick' data-t='"+k+"'>✕</button>":"")+"</div>"};
 let body;
 if(tm){const col=(t,title,ic)=>{const L=ps.filter(q=>(q[1].team%2)===t);let h="<div><h4>"+ic+" "+title+" · "+L.length+(csq?"/4":"")+"</h4>"+L.map(q=>pRow(q[0],q[1])).join("");if(csq)for(let i=L.length;i<4;i++)h+="<div class='sl em'>empty slot</div>";return h+"</div>"};body="<div class='rt'>"+col(0,"ALPHA","🔴")+col(1,"BRAVO","🔵")+"</div>"}
 else body="<div class='rt' style='grid-template-columns:1fr'><div>"+ps.map(q=>pRow(q[0],q[1])).join("")+"</div></div>";
 const info=party?"Bots fill your team and the enemy. Friends fight together — a win gives ⭐":csq?"⚔ <b>CLASH SQUAD CUSTOM</b> — real players only, <b>no bots</b> · up to 4v4 · you pick the number of rounds · 🛒 buy phase every round with round income (start 🪙800) · ⇄ switch team":"Custom rules: no bots · ∞ Gloo walls · no grenades · 🛒 buy guns (B) with unlimited coins"+(mm==="team"?"<br>Any team size works (3v3, 4v3, 2v4…) — use ⇄ to move players":"");
 const fmtT=((csq||mm==="ffa"||mm==="team")&&(net.fmt>0||csq))?" · 🔁 Best of "+(net.fmt||7)+" (first to "+Math.ceil((net.fmt||7)/2)+")":"";
 const chatH="<div class='chat' id='chl'>"+(chat.map(c=>"<div><b>"+esc(c.n)+"</b>: "+esc(c.m)+"</div>").join("")||"<div style='opacity:.5'>Room chat — say hi 👋</div>")+"</div><div class='seg'><input id='chi' maxlength='80' placeholder='Message…' autocomplete='off' style='flex:1;min-width:0;text-align:left'><button class='btn2' data-n='say'>SEND</button></div>";
 let ctl;
 if(inPlay)ctl="<div class='sub' style='margin:10px 0;color:#ffd400'>⏳ Match in progress — "+playing+" still playing. The room opens again when everyone finishes.</div>"+(host?"<button class='btn2' data-n='reset'>🔄 FORCE BACK TO LOBBY</button>":"");
 else if(host)ctl=modeSel()+fmtSel()+"<button class='btn' style='width:100%' data-n='start'>▶ START MATCH · "+rdyN+"/"+ps.length+" ready</button>";
 else ctl="<div class='sub' style='margin:8px 0;color:#ffd400'>"+(MODEN[mm]||"")+"</div><button class='btn2' style='width:100%;margin:4px 0' data-n='rdy'>"+(me.rdy?"✔ READY — tap to cancel":"⬜ I'M READY")+"</button><div class='sub' style='margin:6px 0'>Waiting for the host to start…</div>";
 m.innerHTML=((csq||mm==="cs")?im("mode","cs","bn"):"")+"<div class='sub' data-room='1'>ROOM CODE — share with friends</div><div class='hd' style='font-size:44px;color:#39ff14;letter-spacing:6px'>"+esc(net.code)+"</div>"+err+"<div class='sub'>"+ps.length+"/"+cap+" players"+fmtT+(tm?" · 🔴 "+nA+" vs 🔵 "+nB:"")+"</div><div class='sub' style='margin:4px 0'>"+info+"</div>"+body+chatH+ctl+"<button class='btn2' style='margin-top:8px' data-n='share'>📤 SHARE LINK</button> <button class='btn2' style='margin-top:8px' data-n='leave'>LEAVE ROOM</button>";
 const c2=$("chi");if(c2){c2.value=keep;if(foc)c2.focus()}const cl2=$("chl");if(cl2)cl2.scrollTop=cl2.scrollHeight;return true}
async function lobbyTick(){if(!net.code||net.on)return;const r=await api("sync",{since:net.since,full:1});if(!net.code||net.on)return;
 if(r.err){if(r.err==="Not in room"){const j=await api("join");if(j&&!j.err){net.fail=0;return}}
  if(/Not in room|Room not found|Room error|Removed by host|Match already|Room is full/.test(r.err)){netLeave();roomUI(r.err==="Not in room"?"You are no longer in that room":r.err);return}
  net.fail++;if(net.fail>2)roomUI("📡 Connection problem — retrying…");return}
 net.fail=0;applySync(r);roomUI();if(r.st==="play"&&r.mid!==net.lastMid)startOnline()}
function lobbyPoll(){clearInterval(net.timer);net.timer=setInterval(lobbyTick,1000);lobbyTick()}
function netLeave(){clearInterval(net.timer);if(net.code)api("leave");net.code="";net.pl={};net.st="";net.sig="";net.chat=[];$("again").textContent="▶ PLAY AGAIN"}
function backToRoom(){if(!net.code){start();return}pv=true;gunSel();$("over").style.display="none";$("start").style.display="flex";lobby();modalType="room";$("mt").textContent="👥 CUSTOM ROOM — PLAY WITH FRIENDS";$("modal").classList.remove("wd");$("start").style.visibility="";$("modal").style.display="flex";net.sig="";roomUI();lobbyPoll()}
async function sendChat(){const i=$("chi");if(!i)return;const v=i.value.trim();if(!v)return;i.value="";await api("chat",{m:v});net.sig="";lobbyTick()}
$("modal").addEventListener("click",async e=>{const t=e.target.closest("[data-n]");if(!t)return;const n=t.dataset.n;
 if(/^m(ffa|team|squad|cs|csq)$/.test(n)){const nm=({mffa:"ffa",mteam:"team",msquad:"squad",mcs:"cs",mcsq:"csq"})[n];if(!net.code){net.mode=nm;net.sig="";roomUI();return}if(net.pid!==net.host)return;const r=await api("mode",{mode:nm});if(r&&r.err){roomUI(r.err);return}net.mode=nm;net.sig="";lobbyTick();return}
 if(n==="create"||n==="quick"){const r=await api("create",{mode:net.mode});if(r.err)return roomUI(r.err);net.code=r.code;net.host=net.pid;net.pl={};net.since=0;net.lastMid=-1;net.sig="";roomUI();lobbyPoll();if(n==="quick")shareRoom();return}
 if(n==="share"){shareRoom();return}
 if(n==="join"){const c=($("jc").value||"").trim().toUpperCase();if(!c)return;net.code=c;const r=await api("join");if(r.err){net.code="";return roomUI(r.err)}net.since=0;net.lastMid=-1;net.sig="";roomUI();lobbyPoll();return}
 if(n==="tm"){const r=await api("team",{tid:t.dataset.t,tm:+t.dataset.v});if(r&&r.err)roomUI(r.err);net.sig="";lobbyTick();return}
 if(n==="rdy"){await api("ready");net.sig="";lobbyTick();return}
 if(n==="kick"){await api("kick",{tid:t.dataset.t});net.sig="";lobbyTick();return}
 if(n==="reset"){await api("reset");net.sig="";lobbyTick();return}
 if(n==="say"){sendChat();return}
 if(/^f(0|3|5|7|9|13)$/.test(n)){net.fmt=+n.slice(1);if(net.pid===net.host)await api("fmt",{f:net.fmt});net.sig="";roomUI();return}
 if(n==="start"){if(isTm()){const ts=Object.values(net.pl).map(q=>q.team%2);if(!ts.includes(0)||!ts.includes(1)){roomUI("Both teams need at least 1 player — use ⇄ to move players");return}}const r=await api("start");if(r.err)roomUI(r.err);return}
 if(n==="leave"){netLeave();roomUI()}});
$("modal").addEventListener("keydown",e=>{if(e.key==="Enter"&&e.target.id==="chi")sendChat()});
async function openRooms(){ls.set("bb3_name",$("nm").value.trim()||"Player");modalType="room";$("mt").textContent="👥 CUSTOM ROOM — PLAY WITH FRIENDS";$("modal").classList.remove("wd");$("start").style.visibility="";$("modal").style.display="flex";roomUI();if(!net.code){const r=await api("ping");if(r.err)roomUI(r.err)}}
$("bFriends").onclick=()=>openSocial("friends");
{const rc=(new URLSearchParams(location.search).get("room")||"").toUpperCase().replace(/[^A-Z0-9]/g,"").slice(0,6);if(rc)setTimeout(async()=>{net.code=rc;modalType="room";$("mt").textContent="👥 JOINING ROOM "+rc;$("modal").classList.remove("wd");$("modal").style.display="flex";const r=await api("join");if(r.err){net.code="";roomUI(r.err);return}net.since=0;roomUI();lobbyPoll()},700)}

const sky=new THREE.Mesh(new THREE.SphereGeometry(200,20,12),new THREE.ShaderMaterial({side:THREE.BackSide,depthWrite:false,depthTest:false,fog:false,vertexShader:"varying vec3 vP;void main(){vP=normalize(position);gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.);}",fragmentShader:"varying vec3 vP;void main(){float h=clamp(vP.y,0.,1.);vec3 c=mix(vec3(.80,.91,1.),vec3(.24,.52,.86),pow(h,.55));float sn=pow(max(dot(vP,normalize(vec3(.5,.45,.3))),0.),48.);c+=vec3(1.,.85,.55)*sn*.9;gl_FragColor=vec4(c,1.);}"}));sky.renderOrder=-10;sky.frustumCulled=false;sc.add(sky);
const cloudM=new THREE.MeshBasicMaterial({color:0xffffff,transparent:true,opacity:.9,fog:false,depthWrite:false}),cloudG=new THREE.SphereGeometry(1,8,6),clouds=[];
for(let i=0;i<16;i++){const g=new THREE.Group();for(let j=0;j<4;j++){const m=new THREE.Mesh(cloudG,cloudM);m.scale.set(R(14,26),R(5,8),R(10,18));m.position.set(j*14-20,R(-2,2),R(-6,6));g.add(m)}g.position.set(R(-450,450),R(110,170),R(-450,450));sc.add(g);clouds.push(g)}
let scopedLast=false;const errSeen={};function errOnce(e){const k=String(e&&e.message);if(errSeen[k])return;errSeen[k]=1;console.error(e);if(window.onerror)window.onerror(k,"",1)}
let fpsN=0,fpsT=0,gfx=ls.get("bb3_gfx","auto"),lowMode=false;
function applyGfx(low){lowMode=low;for(const c of clouds)c.visible=!low;sun.castShadow=!low;ren.setPixelRatio(low?1:Math.min(devicePixelRatio||1,LOWDEV?1:1.5));rs();cam.far=low?300:420;cam.updateProjectionMatrix();sc.fog.far=low?220:300}
function fpsStep(r){fpsN++;fpsT+=r;if(fpsT>=2){const f=fpsN/fpsT;$("fps").textContent=Math.round(f)+" FPS"+(net.on?" · "+net.ping+" ms":"");if(gfx==="auto"&&!lowMode&&f<38&&phase!=="menu"&&!over)applyGfx(true);fpsN=0;fpsT=0}}
const gl2=()=>{$("bGfx").textContent="⚙ "+({auto:"Auto",high:"High",low:"Low"})[gfx]};
$("bGfx").onclick=()=>{gfx=gfx==="auto"?"high":gfx==="high"?"low":"auto";ls.set("bb3_gfx",gfx);applyGfx(gfx==="low");gl2()};gl2();if(gfx==="low")applyGfx(true);
function hurtBot(b,d){if(b.ar>0){const a=Math.min(b.ar,d*.6);b.ar-=a;d-=a}b.hp-=d}
function feed(t){const e=document.createElement("div");e.textContent=t;$("feed").appendChild(e);setTimeout(()=>e.remove(),5000);while($("feed").childNodes.length>5)$("feed").firstChild.remove()}
const BNAMES=["Rahul","Aman","Zoya","Vikram","Neha","Sam","Kabir","Riya","Arjun","Dev","Mira","Ishaan","Tara","Yash","Pooja","Rohan","Sana","Karan","Anya","Veer","Nikhil","Diya","Aarav","Meera","Raj","Simran","Ayaan","Kiara","Ravi","Tanya"],BRANK=[0,2,3,4,3.5,2.2,2.6,3.2,3.8,1.5,3.4],BRANGE=[40,48,72,135,115,52,26,78,125,45,90],BBURST=[2,6,4,1,2,6,1,4,1,2,10],pTg={isP:1,x:0,y:0,z:0};
function holdGun(p,gi,sk){if(sk===undefined)sk=(p===pm?WSKH:0);if(p.gm)p.remove(p.gm);const m=model("gun",gi,sk);p.sk=sk;m.rotation.y=Math.PI/2;m.scale.setScalar(.55);m.position.set(.46,1.3,-.5);p.add(m);p.gm=m;if(p.gun)p.gun.visible=false;p.gi=gi}
function los(ax,az,bx,bz,y){const d=Math.hypot(bx-ax,bz-az);for(let i=2;i<d;i+=.45){const k=i/d;if(blocked(ax+(bx-ax)*k,y,az+(bz-az)*k))return false}return true}
const tgDead=f=>f===pTg?(P.hp<=0||P.dead):f.isH?!(rem[f.isH]&&rem[f.isH].al>0):f.hp<=0;
function pickTarget(b){let best=null,bd=1e9;const t=o=>{const d=Math.hypot(o.x-b.x,o.z-b.z);if(d<bd){bd=d;best=o}};
 if(b.team==="e"){if(P.hp>0&&phase==="play"&&!P.dead)t(pTg);if(net.hostBots)for(const id in rem){const r=rem[id];if(r.init&&r.al>0&&r.y<6){const tg=r.tg||(r.tg={isH:id,hp:1});tg.x=r.x;tg.y=r.y;tg.z=r.z;t(tg)}}for(const o of bots){if(o===b||o.hp<=0||(o.air&&o.air!=="ground")||(o.sq!==undefined&&o.sq===b.sq))continue;if(cs){if(o.team==="a")t(o)}else t(o)}}
 else for(const o of bots)if(o.hp>0&&o.team==="e"&&(!o.air||o.air==="ground"))t(o);
 if(b.aggro>0&&P.hp>0&&b.team==="e"&&Math.hypot(P.x-b.x,P.z-b.z)<BRANGE[b.g])best=pTg;b.f=best}
function lootNear(b){let best=null,bd=3600;for(const l of loot){if(!l.m.parent||(l.y||0)>1)continue;const t=l.type;let ok=false;if(t==="gun")ok=BRANK[l.g]>BRANK[b.g];else if(t==="armor")ok=b.ar<=0;else if(t==="med")ok=b.mk<2;else if(t==="gren")ok=b.gr<2;else if(t==="gloo")ok=b.gl<1;if(!ok)continue;const d=(l.x-b.x)**2+(l.z-b.z)**2;if(d<bd){bd=d;best=l}}return best}
function botPick(b,l){const i=loot.indexOf(l);if(i<0)return;sc.remove(l.m);loot.splice(i,1);if(net.party)net.evq.push({t:'pk',i:l.id});if(l.type==="gun"){b.g=l.g;holdGun(b.m,b.g)}else if(l.type==="armor")b.ar=50;else if(l.type==="med")b.mk++;else if(l.type==="gren")b.gr++;else if(l.type==="gloo")b.gl++;b.lt=null}
function botShoot(b,f,d,gun,range){if(f===pTg&&Math.random()<.2)sfxWhiz((b.x-P.x)*Math.cos(yaw)-(b.z-P.z)*Math.sin(yaw)>0?.6:-.6);const mv=Math.hypot(b.vx,b.vz)>1,p=cl(b.skill*(1.12-d/(range*1.25)),.04,.8)*(mv?.82:1.05),hit=Math.random()<p;let ex=f.x,ez=f.z;const ey=(f===pTg||f.isH)?f.y+1.2:1.2;if(!hit){ex+=R(-2.5,2.5);ez+=R(-2.5,2.5)}
 const st=rayStop(b.x,1.5,b.z,ex,ey,ez);if(st){if(st.c.gloo){st.c.hp-=gun.d*.45;st.c.mesh.material.opacity=.2+.4*Math.max(0,st.c.hp)/150}ex=st.x;ez=st.z}
 trace(new THREE.Vector3(b.x,1.5,b.z),new THREE.Vector3(ex,st?st.y:ey,ez),b.team==="a"?0x66ccff:0xff8a50);if(net.party&&net.evq.length<30)net.evq.push({t:'sh',x:b.x,y:1.5,z:b.z,ex,ey:st?st.y:ey,ez});sfxAt(b.x,b.z,b.g===3?3:b.g===4?4:b.g===2?2:1);
 if(hit&&!st){const dm=gun.d*(gun.pel?gun.pel*.3*Math.max(.15,1-d/gun.rg):(b.g===3||b.g===8?.6:.45))*(Math.random()<.1?1.6:1)*(b.team==="a"?1.15:1)*(b.team==="e"?DIFF[diff].dmg:1);if(f===pTg){dmgP(dm,b.x,b.z);if(drv)damageVeh(drv,dm*1.3)}else if(f.isH)net.evq.push({t:'ht',to:f.isH,d:dm});else{hurtBot(f,dm);f.aggro=4.5;f.f=b;f.tt=1;if(f.hp<=0)die(f,false,b)}}}
function botGloo(b,f){const dx=f.x-b.x,dz=f.z-b.z,l=Math.hypot(dx,dz)||1,fx=dx/l,fz=dz/l,x=b.x+fx*3.4,z=b.z+fz*3.4,ax=Math.abs(fx)>Math.abs(fz);mkGloo(x,z,ax?.7:5,ax?5:.7)}
function throwBot(b,f,d){const dx=f.x-b.x,dz=f.z-b.z,vx=dx/1.0+R(-1.5,1.5),vz=dz/1.0+R(-1.5,1.5);spawnGren(b.x,1.6,b.z,vx,11,vz,{own:"bot",bot:b,team:b.team,noMe:cs&&b.team==="a"});if(net.party)net.evq.push({t:'gr',b:1,x:b.x,y:1.6,z:b.z,vx,vy:11,vz})}
const chG=new THREE.SphereGeometry(3,10,6,0,6.283,0,1.57),chM=new THREE.MeshLambertMaterial({color:0xff7043,side:THREE.DoubleSide});
function botsAir(dt){if(cs||(net.on&&!net.hostBots))return;botClock=net.on?Math.max(0,netEl()):botClock+dt;
 for(const b of bots){if(b.hp<=0||!b.air||b.air==="ground")continue;
  if(b.air==="plane"){if(b.team==="a"){if(phase==="plane")continue;b.x=P.x+R(-5,5);b.z=P.z+R(-5,5);b.y=Math.max(P.y,20)}else{if(botClock<b.tj)continue;{const q=planePos(botClock);b.x=q.x;b.z=q.z}b.y=130}b.air="fall";b.m.visible=true;b.ch=new THREE.Mesh(chG,chM);sc.add(b.ch)}
  if(b.team==="a"){b.lx=P.x+Math.cos(b.seed)*5;b.lz=P.z+Math.sin(b.seed)*5}const dx=b.lx-b.x,dz=b.lz-b.z,dist=Math.hypot(dx,dz),tr=Math.max(.3,b.y/12),sp=Math.min(32,dist/tr),st=Math.min(dist,sp*dt);
  if(dist>.01){b.x+=dx/dist*st;b.z+=dz/dist*st;b.yaw=Math.atan2(-dx,-dz)}
  b.y-=(dist/tr>26?22:12)*dt;const yy=Math.max(0,b.y);b.m.position.set(b.x,yy,b.z);b.m.rotation.y=b.yaw;b.ch.position.set(b.x,yy+4.5,b.z);
  if(b.y<=0){b.y=0;b.air="ground";sc.remove(b.ch);b.ch=null;resolve(b,.6);b.m.position.set(b.x,0,b.z);b.t=0}}}
let alA=0;function botsStep(dt){let alive=0;alA=0;pTg.x=P.x;pTg.y=P.y;pTg.z=P.z;
 for(const b of bots){if(b.hp<=0)continue;if(b.team==="e")alive++;else if(!cs)alA++;if(b.air&&b.air!=="ground")continue;
  b.t+=dt;b.cd-=dt;b.aggro-=dt;b.gcd-=dt;b.gcd2-=dt;b.tt-=dt;b.scan-=dt;b.losT-=dt;
  const outZ=!cs&&Math.hypot(b.x-zn.x,b.z-zn.z)>zn.r-3;if(outZ){hurtBot(b,zd()*dt*.6);if(b.hp<=0){die(b,false);continue}}
  if(b.tt<=0||!b.f||tgDead(b.f)){b.tt=R(.25,.5);pickTarget(b)}
  const f=b.f,d=f?Math.hypot(f.x-b.x,f.z-b.z):1e9,gun=G[b.g],range=BRANGE[b.g],see=((f===pTg||(f&&f.isH))?(cs?90:(grace<30?24:55))*CH.stealth:(cs?90:60))*(b.team==="e"?DIFF[diff].see:1);
  let eng=!!f&&(f!==pTg||phase==="play")&&(d<Math.min(see,range*1.15)||(b.aggro>0&&d<range)),mvx=0,mvz=0,sp=3.6;if(eng&&!b.engP)b.cd=Math.max(b.cd,R(.3,.7)*(1.25-b.skill));b.engP=eng;
  if(b.heal>0){b.heal-=dt;b.hp=Math.min(b.mh,b.hp+8*dt);sp=1.4;eng=false}
  if(eng){sp=4.8;b.yaw=Math.atan2(-(f.x-b.x),-(f.z-b.z));const s=Math.sin(b.t*.9+b.seed)>0?1:-1,ideal=Math.min(45,Math.max(10,range*.4));
   mvx=-Math.cos(b.yaw)*s*.7;mvz=Math.sin(b.yaw)*s*.7;if(d>ideal*1.3){mvx-=Math.sin(b.yaw);mvz-=Math.cos(b.yaw)}else if(d<ideal*.6){mvx+=Math.sin(b.yaw);mvz+=Math.cos(b.yaw)}
   if(b.losT<=0){b.losT=.35;b.los=los(b.x,b.z,f.x,f.z,1.4)}
   if(b.hp<40){mvx+=Math.sin(b.yaw)*1.4;mvz+=Math.cos(b.yaw)*1.4;if(b.mk>0&&!b.los&&b.heal<=0){b.mk--;b.heal=5}if(b.gl>0&&b.los&&d<45&&b.gcd2<=0){b.gl--;b.gcd2=8;botGloo(b,f)}}
   if(b.gr>0&&b.gcd<=0&&d>12&&d<40){b.gcd=R(5,11);if(Math.random()<.55){b.gr--;throwBot(b,f,d)}}
   if(b.los&&b.heal<=0){if(b.burst>0){if(b.cd<=0){botShoot(b,f,d,gun,range);b.burst--;b.cd=b.burst>0?gun.r:R(.5,1.3)*(1.2-b.skill*.4)}}else if(b.cd<=0)b.burst=BBURST[b.g]}}
  else{
   if(b.hp<b.mh*.7&&b.mk>0&&b.heal<=0){b.mk--;b.heal=5}
   let tx=b.tx,tz=b.tz;
   if(cs&&f){tx=f.x;tz=f.z;sp=4.4}
   else{
    if(b.scan<=0){b.scan=R(1.5,3);b.lt=lootNear(b)}
    if(b.lt&&b.lt.m.parent){tx=b.lt.x;tz=b.lt.z;sp=4.4;if(Math.hypot(tx-b.x,tz-b.z)<1.8)botPick(b,b.lt)}else b.lt=null;
    const far=Math.hypot(b.x-zn.x,b.z-zn.z)>zn.r*.82;
    if(outZ||far){tx=zn.x;tz=zn.z;sp=5.4;b.hx=zn.x+R(-25,25);b.hz=zn.z+R(-25,25)}
    else if(b.team==="a"&&!b.lt){const dp=Math.hypot(P.x-b.x,P.z-b.z);if(dp>9){tx=P.x+Math.cos(b.seed)*5;tz=P.z+Math.sin(b.seed)*5;sp=dp>25?6.2:4.2}else{tx=b.x;tz=b.z}}
    else if(!b.lt&&(b.t>10||Math.hypot(tx-b.x,tz-b.z)<3)){b.t=0;tx=cl(b.hx+R(-45,45),-M,M);tz=cl(b.hz+R(-45,45),-M,M);if(!free(tx,tz,2)){tx=b.hx;tz=b.hz}}
    b.tx=tx;b.tz=tz}
   const wx2=tx-b.x,wz2=tz-b.z,wd=Math.hypot(wx2,wz2);if(wd>1.5){mvx=wx2/wd;mvz=wz2/wd;b.yaw=Math.atan2(-wx2,-wz2)}}
  const ml=Math.hypot(mvx,mvz);b.vx=ml>.01?mvx/ml*sp:0;b.vz=ml>.01?mvz/ml*sp:0;{const ox=b.x,oz=b.z;b.x+=b.vx*dt;b.z+=b.vz*dt;if(inWater(b.x,b.z)&&!inWater(ox,oz)){b.x=ox;b.z=oz;b.t=11}}resolve(b,.6);
  b.m.position.set(b.x,0,b.z);b.m.rotation.y=b.yaw;const sw=Math.sin(b.t*9)*(ml>.01?.6:0);b.m.L.rotation.x=sw;b.m.R.rotation.x=-sw;
  const dpl=Math.hypot(b.x-P.x,b.z-P.z);b.bar.position.set(b.x,2.5,b.z);b.bar.quaternion.copy(cam.quaternion);b.bar.scale.x=Math.max(.01,b.hp/b.mh);b.bar.visible=dpl<60;b.m.visible=dpl<170}
 return alive}
// ---------- grenades ----------
const sphG=new THREE.SphereGeometry(1,12,8),grG=new THREE.SphereGeometry(.22,8,6),grM=new THREE.MeshLambertMaterial({color:0x4b6b2a});
function spawnGren(x,y,z,vx,vy,vz,o){const m=new THREE.Mesh(grG,grM);m.position.set(x,y,z);sc.add(m);grs.push({m,x,y,z,vx,vy,vz,t:2.3,own:o.own,bot:o.bot||null,team:o.team||"",noMe:!!o.noMe,warn:false})}
function throwGren(){if(P.dead)return;if(net.inf&&!over&&phase==="play"){note("💣 Grenades are off in custom rooms");return}if(over||phase!=="play"||drv||dwn||gren<=0||ggcd>0||(net.rounds&&rm.ph!==1))return;gren--;ggcd=.8;cam.getWorldDirection(dir);const vx=dir.x*19,vy=dir.y*19+5,vz=dir.z*19,x=P.x+dir.x*.8,y=P.y+1.7,z=P.z+dir.z*.8;
 spawnGren(x,y,z,vx,vy,vz,{own:"me",team:cs?"a":""});sfxThrow();if(net.on)net.evq.push({t:'gr',x,y,z,vx,vy,vz})}
function boom(g){const RR=8,dp0=Math.hypot(P.x-g.x,P.z-g.z),m=new THREE.Mesh(sphG,new THREE.MeshBasicMaterial({color:0xffa726,transparent:true,opacity:.85,depthWrite:false}));m.position.set(g.x,Math.max(g.y,.6),g.z);sc.add(m);fxs.push({m,t:0});
 sfxBoom(dp0);if(dp0<26)shk=Math.max(shk,.6*(1-dp0/26));
 if(phase==="play"&&P.hp>0&&!g.noMe){const d=Math.hypot(P.x-g.x,P.y+1-g.y,P.z-g.z);if(d<RR){const wl=rayStop(g.x,Math.max(g.y,.9),g.z,P.x,P.y+1,P.z)?.15:1,dm=Math.round(100*(1-d/RR)*(g.own==="me"?.7:1)*wl);if(dm>0){if(g.own!=="me"&&g.own!=="bot")net.lastHit=g.own;dmgP(dm,g.x,g.z)}}}
 for(const b of bots){if(b.hp<=0||b===g.bot||(net.party&&!net.amHost))continue;if((cs||squad)&&g.team&&b.team===g.team)continue;const d=Math.hypot(b.x-g.x,1-g.y,b.z-g.z);if(d<RR){const dm=100*(1-d/RR)*(rayStop(g.x,Math.max(g.y,.9),g.z,b.x,1,b.z)?.15:1);hurtBot(b,dm);if(g.own==="me"){dmgNum(b.x,2,b.z,dm,false);ST.dmg+=dm}b.aggro=4;if(b.hp<=0)die(b,g.own==="me",g.bot,"Grenade")}}
 if(g.own==="me"&&net.on)for(const id in rem){const r=rem[id];if(!r.init)continue;const d=Math.hypot(r.x-g.x,r.z-g.z);if(d<RR&&!(isAlly(r)))dmgNum(r.x,r.y+2,r.z,100*(1-d/RR),false)}
 for(const c of GLW){if(Math.hypot((c.x0+c.x1)/2-g.x,(c.z0+c.z1)/2-g.z)<RR)c.hp-=150}
 for(const v of veh){if(v.dead)continue;const d=Math.hypot(v.x-g.x,v.z-g.z);if(d<RR)damageVeh(v,160*(1-d/RR))}}
function updateGren(dt){
 for(let i=grs.length-1;i>=0;i--){const g=grs[i];g.t-=dt;g.vy-=22*dt;let nx=g.x+g.vx*dt,nz=g.z+g.vz*dt,ny=g.y+g.vy*dt;
  if(blocked(nx,ny,nz)){g.vx*=-.35;g.vz*=-.35;nx=g.x;nz=g.z}
  if(ny<.2){ny=.2;g.vy=Math.abs(g.vy)>3?-g.vy*.35:0;g.vx*=.75;g.vz*=.75}
  g.x=nx;g.y=ny;g.z=nz;g.m.position.set(nx,ny,nz);g.m.rotation.x+=dt*8;
  if(!g.warn&&g.own!=="me"&&Math.hypot(g.x-P.x,g.z-P.z)<22){g.warn=true;note("💣 GRENADE!","#ffb300")}
  if(g.t<=0){boom(g);sc.remove(g.m);grs.splice(i,1)}}
 for(let i=fxs.length-1;i>=0;i--){const f=fxs[i];f.t+=dt;const k=f.t/.35;f.m.scale.setScalar(1+k*6);f.m.material.opacity=Math.max(0,.85*(1-k));if(f.t>=.35){sc.remove(f.m);f.m.material.dispose();fxs.splice(i,1)}}}
const FXN=44,fxp=[];for(let i=0;i<FXN;i++){const m=new THREE.Mesh(sphG,new THREE.MeshBasicMaterial({color:0x555555,transparent:true,opacity:0,depthWrite:false}));m.visible=false;sc.add(m);fxp.push({m,t:0,life:1,vx:0,vy:0,vz:0,s:1,k:""})}
let fxi=0;function puff(x,y,z,kind){const p=fxp[fxi++%FXN];p.t=0;p.life=kind==="fire"?.5:kind==="dust"?.4:1.4;p.vx=R(-.6,.6);p.vy=kind==="fire"?2.2:kind==="dust"?R(.3,.9):R(1.5,2.6);p.vz=R(-.6,.6);p.s=kind==="fire"?.45:kind==="dust"?.2:.55;p.k=kind;p.m.material.color.setHex(kind==="fire"?0xff6d00:kind==="black"?0x1a1a1a:kind==="dust"?0xb8a98a:0x808080);p.m.position.set(x,y,z);p.m.scale.setScalar(p.s);p.m.visible=true;p.m.material.opacity=.75}
function damageVeh(v,d){if(v.dead||v.burn>0)return;v.hp-=d;if(v.hp<=0){v.hp=0;v.burn=6;sfxZone()}}
function explodeVeh(v){v.dead=true;v.burn=0;boom({x:v.x,y:(v.y||0)+1,z:v.z,own:"veh",bot:null,team:"",noMe:false});v.m.traverse(o=>{if(o.isMesh&&o.material&&o.material.color)o.material.color.setHex(0x1b1b1b)});if(v.rider)v.rider.visible=false;if(drv===v){drv=null;note("💥 Vehicle exploded!")}for(let i=0;i<8;i++)puff(v.x+R(-1,1),(v.y||0)+1.5,v.z+R(-1,1),"fire")}
function updateVeh(dt){for(const p of fxp){if(!p.m.visible)continue;p.t+=dt;if(p.t>=p.life){p.m.visible=false;continue}const k=p.t/p.life;p.m.position.x+=p.vx*dt;p.m.position.y+=p.vy*dt;p.m.position.z+=p.vz*dt;p.m.scale.setScalar(p.s*(1+k*(p.k==="fire"?-.3:p.k==="dust"?1.5:3)));p.m.material.opacity=.75*(1-k)}
 for(const v of veh){if(v.dead)continue;const T=VT[v.t];
  if(v.burn>0){v.burn-=dt;v.fx=(v.fx||0)-dt;if(v.fx<=0){v.fx=.06;puff(v.x+R(-.5,.5),(v.y||0)+1.6,v.z+R(-.5,.5),Math.random()<.5?"fire":"black")}if(drv===v){dmgP(7*dt);if(!v.warned){v.warned=true;note("🔥 Vehicle on fire — jump out! (E)")}}if(v.burn<=0)explodeVeh(v)}
  else if(v.hp<T.hp*.45){v.fx=(v.fx||0)-dt;if(v.fx<=0){v.fx=v.hp<T.hp*.25?.1:.22;puff(v.x-Math.sin(v.h)*1.4,(v.y||0)+1.5,v.z-Math.cos(v.h)*1.4,"smoke")}}}}
const sfxThrow=()=>noise(.1,.2,1200,1,0,0,"bandpass",400);
function sfxBoom(d){const v=Math.max(.15,1-d/90);noise(.7,.9*v,300,.6,0,0,"lowpass",80);tone(70,.5,.9*v,"sine",30);noise(.25,.6*v,1500,.5)}
const GP={3:1500,4:1200,5:700,6:900,7:1100,8:1400,9:600,10:1800,11:900,12:1000,13:1200,14:1300,15:1000,16:2200,17:1100,18:700};let WSK=num("bb3_wsk",0),WSKH=0;if(!jl("bb3_wsks",[0]).includes(WSK)||!SKINS[WSK])WSK=0;WSKH=SKINS[WSK][1];let FAV=num("bb3_fav",2);const ownedG=()=>jl("bb3_guns",[0,1,2]);if(!ownedG().includes(FAV))FAV=2;
const lobRing=new THREE.Mesh(new THREE.TorusGeometry(1.55,.045,6,48),new THREE.MeshBasicMaterial({color:0xffd400}));lobRing.rotation.x=Math.PI/2;lobRing.position.set(0,200.03,0);sc.add(lobRing);
const pedestal=new THREE.Mesh(new THREE.CylinderGeometry(1.2,1.4,.2,24),mat(0x263238));pedestal.position.set(0,199.9,0);sc.add(pedestal);
function gunSel(){const og=ownedG();$("gsel").innerHTML="<div class='sub' style='width:100%;text-align:center'>Lobby weapon · also your Clash Squad main gun</div>"+G.map((g,i)=>"<button data-gs='"+i+"' class='"+(FAV===i?"on":"")+"'>"+im("gun",i,"gs")+g.n+(og.includes(i)?"":"<small>🔒 🪙"+GP[i]+"</small>")+"</button>").join("")}
$("gsel").addEventListener("click",e=>{const t=e.target.closest("[data-gs]");if(!t)return;const i=+t.dataset.gs,og=ownedG();
 if(!og.includes(i)){if(wallet<GP[i]){t.innerHTML=G[i].n+"<small>Need 🪙"+GP[i]+"</small>";return}wallet-=GP[i];og.push(i);ls.set("bb3_guns",JSON.stringify(og));sv();lobby()}FAV=i;ls.set("bb3_fav",i);gunSel()});
gunSel();
function equip(i){selChar=i;const c=CHARS[i];Object.assign(OUT,{top:c.top,bot:c.bot,hat:c.hat,pk:c.pk,gl:c.gl});ls.set("bb3_char",i);ls.set("bb3_out",JSON.stringify(OUT));applyOutfit();avUpd()}
function shop(){const oc=jl("bb3_chars",[0]),og=ownedG();let h=im("app","shop","shb")+"<div class='sub'>"+ICO.coin+wallet+" · "+ICO.dia+dia+"</div>"+dealsHTML()+bundleHTML()+"<div class='sub' style='margin:8px 0 3px;color:#ffd400'>CHARACTERS</div>";
 CHARS.forEach((c,i)=>{const own=oc.includes(i);h+="<div class='pr'>"+im("ch",i,"th")+"<b>"+c.n+"</b><span>"+c.ab+" · ⚡ "+ABD[i].n+"</span>"+(selChar===i?"<span style='color:#39ff14'>✔ EQUIPPED</span>":own?"<button data-sh='ce"+i+"'>EQUIP</button>":"<button data-sh='cb"+i+"'>"+(c.cur==="d"?ICO.dia:ICO.coin)+c.pr+"</button>")+"</div>"});
 h+="<div class='sub' style='margin:10px 0 3px;color:#ffd400'>WEAPON STORE</div>";
 Object.keys(GP).map(Number).forEach(g=>{h+="<div class='pr'>"+im("gun",g,"th")+"<b>"+G[g].n+"</b><span>"+(G[g].z?"Scope "+G[g].z+"x · ":"")+"Dmg "+G[g].d+(G[g].pel?" ×"+G[g].pel:"")+"</span>"+(og.includes(g)?"<span>✔ OWNED</span>":"<button data-sh='gb"+g+"'>"+ICO.coin+GP[g]+"</button>")+"</div>"});
 h+="<div class='sub' style='margin:10px 0 3px;color:#ffd400'>WEAPON SKINS</div>";{const ow=jl("bb3_wsks",[0]);SKINS.forEach((k,i)=>{if(!i)return;h+="<div class='pr'>"+im("skin",i,"th")+"<b>"+k[0]+"</b><span>Matches the artwork on all your guns</span>"+(WSK===i?"<span style='color:#39ff14'>✔ EQUIPPED</span>":"<button data-sh='wb"+i+"'>"+(ow.includes(i)?"EQUIP":ICO.coin+k[2])+"</button>")+"</div>"})}
 $("mbody").innerHTML=h}
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-sh]");if(!t)return;const k=t.dataset.sh,a=k.slice(0,2),i=+k.slice(2);
 if(a==="ce"){equip(i)}
 else if(a==="cb"){const c=CHARS[i],oc=jl("bb3_chars",[0]);if(c.cur==="d"){if(dia<c.pr){t.textContent="Need 💎"+c.pr;return}dia-=c.pr}else{if(wallet<c.pr){t.textContent="Need 🪙"+c.pr;return}wallet-=c.pr}oc.push(i);ls.set("bb3_chars",JSON.stringify(oc));equip(i);sv();lobby()}
 else if(a==="wb"){const ow=jl("bb3_wsks",[0]);if(!ow.includes(i)){if(wallet<SKINS[i][2]){t.textContent="Need 🪙"+SKINS[i][2];return}wallet-=SKINS[i][2];ow.push(i);ls.set("bb3_wsks",JSON.stringify(ow));sv()}WSK=i;WSKH=SKINS[i][1];ls.set("bb3_wsk",i);lobby()}
 else if(a==="bn"){buyBundle(i,t)}
 else if(a==="dl"){const d=dealsToday()[i];if(!d)return;if(wallet<d.p){t.textContent="Need 🪙"+d.p;return}wallet-=d.p;if(d.t==="g"){const og=ownedG();if(!og.includes(d.id)){og.push(d.id);ls.set("bb3_guns",JSON.stringify(og))}}else{const ow=jl("bb3_wsks",[0]);if(!ow.includes(d.id)){ow.push(d.id);ls.set("bb3_wsks",JSON.stringify(ow))}}sv();lobby();gunSel();achCheck()}
 else if(a==="gb"){const og=ownedG();if(wallet<GP[i]){t.textContent="Need 🪙"+GP[i];return}wallet-=GP[i];og.push(i);ls.set("bb3_guns",JSON.stringify(og));sv();lobby();gunSel()}
 refreshModal()});
$("bShop").onclick=()=>{modalType="shop";$("mt").textContent="🛒 SHOP";$("modal").classList.add("wd");$("start").style.visibility="hidden";shop();pv=true;$("modal").style.display="flex"};
const BUYS=[["gun",0,"G18",0],["gun",1,"MP5",300],["gun",2,"AK47",600],["gun",3,"AWM",1500],["gun",4,"Woodpecker",1200],["gun",5,"UMP",700],["gun",6,"M1887",900],["gun",7,"SCAR",1100],["gun",8,"Kar98k",1400],["gun",9,"Desert Eagle",600],["gun",10,"M249",1800],["gun",11,"P90",800],["gun",12,"Vector",850],["gun",13,"M4A1",900],["gun",14,"Groza",1250],["gun",15,"SKS",950],["gun",16,"M82B",2200],["gun",17,"SPAS-12",1000],["gun",18,"Revolver",500],["armor",0,"Armor +50",250],["med",0,"Medkit",150],["gloo",0,"🧊 Gloo Wall",100],["gren",0,"💣 Grenade",150]];
function buyUI(force){const w=$("buy");if(!net.custom||phase!=="play"||over){w.style.display="none";return}if(net.eco&&rm.ph!==0){w.style.display="none";note("🛒 Buying is only open during the buy phase");return}if(w.style.display==="block"&&!force){w.style.display="none";return}document.exitPointerLock&&document.exitPointerLock();buyRender();w.style.display="block"}
function buyRender(){$("buyh").innerHTML=im("hud","buy","ci")+" BUY MENU · "+ICO.coin+(net.eco?ECO.cash:"∞");$("buyl").innerHTML=BUYS.map((b,i)=>(!net.eco&&(b[0]==="gloo"||b[0]==="gren"))?"":"<div class='pr"+(net.eco&&ECO.cash<b[3]?" lk":"")+"'>"+bimg(b)+"<b>"+b[2]+"</b><span>"+ICO.coin+b[3]+"</span><button data-b='"+i+"'>BUY</button></div>").join("")}
function buyItem(b){if(b[0]==="gun"){const gi=b[1],e=inv.find(q=>q.g===gi);if(e){e.a=1e9}else{inv.push({g:gi,a:1e9});if(inv.length>4)inv.splice(1,1)}ci=Math.max(0,inv.findIndex(q=>q.g===gi));hudSlots();note("Bought "+G[gi].n)}else if(b[0]==="armor"){P.ar=Math.min(100,P.ar+50);note("+🛡 Armor")}else if(b[0]==="gloo"){gloo++;note("+🧊 Gloo Wall")}else if(b[0]==="gren"){gren++;note("+💣 Grenade")}else{mk++;note("+🩹 Medkit")}}
$("buy").addEventListener("click",e=>{const t=e.target.closest("[data-b]");if(!t)return;const b=BUYS[+t.dataset.b];
 if(net.eco){if(rm.ph!==0)return note("🛒 Buy phase is over");if(ECO.cash<b[3])return note("Not enough coins!","#ff6b6b");if(b[0]==="med"&&mk>=3)return note("Max 3 medkits");if(b[0]==="gloo"&&gloo>=6)return note("Max 6 gloo walls");if(b[0]==="gren"&&gren>=3)return note("Max 3 grenades");if(b[0]==="armor"&&P.ar>=100)return note("Armor is full");ECO.cash-=b[3]}
 buyItem(b);sfxPick(b[0]==="gun"?"gun":b[0]);if(net.eco)buyRender()});
$("buyx").onclick=()=>$("buy").style.display="none";
let invTab="char";
const RAR=[1,2,2,3,3,4,3,3,3,3,3,4],EMN=["Smile","Cool","LOL","Fire","Thumbs up","Dance"];
function icard(cls,ico,name,sub,attr,badge){return "<div class='ic "+cls+"' "+attr+"><i>"+ico+"</i><b>"+name+"</b><small>"+sub+"</small>"+(badge?"<em>"+badge+"</em>":"")+"</div>"}
function invUI(){const oc=jl("bb3_chars",[0]),og=ownedG(),own=jl("bb3_own",[]);
 const tabs=[["char","🧑 Characters"],["gun","🔫 Weapons"],["cloth","👕 Clothes"],["emo","😀 Emotes"],["stat","📊 Stats"]];
 let h="<div class='itabs'>"+tabs.map(t=>"<button data-it='"+t[0]+"' class='"+(invTab===t[0]?"on":"")+"'>"+t[1]+"</button>").join("")+"</div>";
 if(invTab==="char"){h+="<div class='igrid'>"+CHARS.map((c,i)=>{const o=oc.includes(i);return icard("r"+RAR[i]+(o?"":" lk")+(selChar===i?" eq":""),im("ch",i),c.n,o?c.ab+" · ⚡ "+ABD[i].n:"🔒 Buy in shop",o?"data-iq='ce"+i+"'":"data-iq='shop'",selChar===i?"EQUIPPED":"")}).join("")+"</div>"}
 else if(invTab==="gun"){h+="<div class='igrid'>"+G.map((g,i)=>{const o=og.includes(i);return icard("r"+(i<2?1:i<3?2:i<4?3:4)+(o?"":" lk")+(FAV===i?" eq":""),im("gun",i),g.n,o?(g.z?"Scope "+g.z+"x":"Dmg "+g.d):"🔒 Buy in shop",o?"data-iq='gf"+i+"'":"data-iq='shop'",FAV===i?"LOBBY":"")}).join("")+"</div><div class='sub' style='margin:10px 0 4px;color:#ffd400'>WEAPON SKINS</div><div class='igrid'>"+SKINS.map((k,i)=>{const o=jl("bb3_wsks",[0]).includes(i);return icard("r"+(i?3:1)+(o?"":" lk")+(WSK===i?" eq":""),(im("skin",i)||"🎨"),k[0],o?"Tap to equip":"🔒 🪙"+k[2],o?"data-iq='ws"+i+"'":"data-iq='shop'",WSK===i?"EQUIPPED":"")}).join("")+"</div>"}
 else if(invTab==="cloth"){h+=wardrobeHTML()}
 else if(invTab==="emo"){h+="<div class='igrid'>"+EMO.map((e,i)=>icard("r2",(im("emo",i)||e),EMN[i],"Tap to preview","data-iq='em"+i+"'","")).join("")+"</div>"}
 else{const tk=num("bb3_tk",0),tm=num("bb3_tm",0);h+="<table><tr><td>Rank</td><td>"+im("rank",rank(),"rk")+TIERS[rank()][0]+"</td></tr><tr><td>Stars</td><td>⭐ "+rp+"</td></tr><tr><td>Matches played</td><td>"+tm+"</td></tr><tr><td>Booyahs</td><td>"+bw+"</td></tr><tr><td>Total kills</td><td>"+tk+"</td></tr><tr><td>Coins</td><td>"+ICO.coin+wallet+"</td></tr><tr><td>Diamonds</td><td>"+ICO.dia+dia+"</td></tr><tr><td>Elite Pass level</td><td>"+Math.min(10,1+(pxp/100|0))+(pElite?" (Elite)":" (Free)")+"</td></tr><tr><td>Characters owned</td><td>"+oc.length+" / "+CHARS.length+"</td></tr><tr><td>Weapons owned</td><td>"+og.length+" / "+G.length+"</td></tr></table>"}
 $("mbody").innerHTML=h}
function leader(){const reg=$("rg").value,rows=LB.filter(r=>lbTab==="g"||r[3]===reg).slice(0,15);
 $("mbody").innerHTML=tierBar()+"<div class='seg' style='margin-bottom:8px'><button data-lt='r' class='"+(lbTab==="r"?"on":"")+"'>📍 "+reg+" Rank</button><button data-lt='g' class='"+(lbTab==="g"?"on":"")+"'>🌍 Global</button></div><table><tr><th>#</th><th>Player</th><th>Kills</th><th>Mode</th></tr>"+(rows.length?rows.map((r,k)=>"<tr><td>"+(k+1)+"</td><td>"+String(r[0]).replace(/[<>&]/g,"")+"</td><td>"+r[1]+"</td><td>"+(r[4]==="cs"?"CS":"BR")+"</td></tr>").join(""):"<tr><td colspan=4 class='sub'>No scores yet — be the first!</td></tr>")+"</table>"}
function helpUI(){$("mbody").innerHTML=im("app","icon","logo")+"<div class='sub'style='margin-bottom:6px'>📲 Install: Android/Chrome tap “Install” on the lobby screen · iPhone: Share → Add to Home Screen</div><div class='sub' style='text-align:left;line-height:1.7;font-size:12px'><b style='color:#ffd400'>PC</b>: click to lock mouse · WASD move · Space jump · Shift run · H heal · F gloo wall · V grenade · E vehicle / zipline · G aim lock · right-click / Z scope · T emotes · B buy (custom) · M mute · 1-4 / Q weapons · C quick chat · Tab scoreboard (online) · X auto-run · N character ability · hold Y to revive a downed teammate<br><b style='color:#ffd400'>Mobile</b>: left stick move · drag right side to aim · buttons for fire, jump, heal, gloo, grenade, scope, vehicle.<br><b style='color:#ffd400'>Rank</b>: 1 Booyah = 1 ⭐, 5 ⭐ per level up to Grandmaster.</div>"}
function refreshModal(){if(modalType==="pass")pass();else if(modalType==="shop")shop();else if(modalType==="inv")invUI();else if(modalType==="lead")leader();else if(modalType==="room")roomUI();else if(modalType==="help")helpUI();else if(modalType==="friends")friendsUI();else if(modalType==="search")searchUI();else if(modalType==="dev")devUI();else if(modalType==="rank")rankUI();else if(modalType==="mis")missionsUI();else if(modalType==="pro")profUI2();else if(modalType==="set")setUI();else if(modalType==="map")mapUI()}
function openModal(type,title,side){modalType=type;$("mt").textContent=title;$("modal").classList.toggle("wd",!!side);$("start").style.visibility=side?"hidden":"";pv=true;refreshModal();$("modal").style.display="flex"}
$("bInv").onclick=()=>openModal("inv","🎒 INVENTORY",true);$("bLead").onclick=()=>openModal("lead","🏆 RANKING",false);$("bHelp").onclick=()=>openModal("help","❓ HOW TO PLAY",false);
$("modal").addEventListener("click",e=>{let t=e.target.closest("[data-it]");if(t){invTab=t.dataset.it;invUI();return}
 t=e.target.closest("[data-lt]");if(t){lbTab=t.dataset.lt;leader();return}
 t=e.target.closest("[data-iq]");if(!t)return;const k=t.dataset.iq;
 if(k==="shop"){openModal("shop","🛒 SHOP",true);return}
 if(k.startsWith("ce")){equip(+k.slice(2));lobby();invUI()}else if(k.startsWith("gf")){FAV=+k.slice(2);ls.set("bb3_fav",FAV);gunSel();invUI()}else if(k.startsWith("ws")){const i=+k.slice(2);WSK=i;WSKH=SKINS[i][1];ls.set("bb3_wsk",i);invUI()}else if(k.startsWith("em")){sfxEmote(+k.slice(2))}});
function startSel(){ls.set("bb3_name",$("nm").value.trim()||"Player");if(lobMode==="custom"){if(!net.code)net.mode="ffa";openRooms();return}if(lobMode==="csq"){if(!net.code)net.mode="csq";openRooms();return}if(partyOn&&(lobMode==="squad"||lobMode==="cs")){if(!net.code)net.mode=lobMode;openRooms();return}mode=lobMode==="cs"?"cs":"br";squad=lobMode==="squad";start()}
const CTLIDS=["fire","jump","runb","heal","emb","glooB","lockB","grB","carB","scopeB","buyB","qcb","sbB","arB","abB"],CTLN={fire:"Fire",jump:"Jump",runb:"Run",heal:"Medkit",emb:"Emote",glooB:"Gloo wall",lockB:"Aim lock",grB:"Grenade",carB:"Vehicle",scopeB:"Scope",buyB:"Buy",qcb:"Quick chat",sbB:"Scoreboard",arB:"Auto-run",abB:"Ability"};
let CTL={},selB=null,drag=null,SENS=+ls.get("bb3_sens",1)||1,AIMK=[.5,1,1.8][+ls.get("bb3_aim",1)]||1;try{CTL=JSON.parse(ls.get("bb3_ctl","{}"))||{}}catch(e){CTL={}}
function applyCtl(){document.documentElement.style.setProperty("--bo",+ls.get("bb3_bop",1)||1);for(const id of CTLIDS){const c=CTL[id]||{x:0,y:0,s:1},b=$(id);if(b)b.style.transform="translate("+c.x+"px,"+c.y+"px) scale("+c.s+")"}}
function ctlSel(id){selB=id;for(const i of CTLIDS)$(i).classList.toggle("sel",i===id);$("ctlname").textContent=id?CTLN[id]+" — drag to move":"Tap a button · drag to move";if(id)$("ctlsz").value=Math.round(((CTL[id]||{s:1}).s||1)*100)}
function startEdit(){editMode=true;$("start").style.visibility="hidden";$("ctlbar").style.display="flex";for(const i of CTLIDS)$(i).style.display="block";$("ctlop").value=Math.round((+ls.get("bb3_bop",1)||1)*100);$("ctlse").value=Math.round(SENS*100);$("ctlaim").value=ls.get("bb3_aim","1");ctlSel(null)}
function endEdit(){editMode=false;$("ctlbar").style.display="none";$("start").style.visibility="";showBtns(false);for(const i of CTLIDS)$(i).classList.remove("sel")}
for(const id of CTLIDS){const b=$(id);b.addEventListener("pointerdown",e=>{if(!editMode)return;e.preventDefault();e.stopImmediatePropagation();const c=CTL[id]||(CTL[id]={x:0,y:0,s:1});ctlSel(id);drag={id,sx:e.clientX,sy:e.clientY,ox:c.x,oy:c.y};try{b.setPointerCapture(e.pointerId)}catch(_){}},true)}
document.addEventListener("pointermove",e=>{if(!editMode||!drag)return;const c=CTL[drag.id];c.x=Math.round(drag.ox+e.clientX-drag.sx);c.y=Math.round(drag.oy+e.clientY-drag.sy);applyCtl()});
document.addEventListener("pointerup",()=>{drag=null});
$("ctlsz").oninput=()=>{if(!selB)return;(CTL[selB]||(CTL[selB]={x:0,y:0,s:1})).s=$("ctlsz").value/100;applyCtl()};
$("ctlop").oninput=()=>{ls.set("bb3_bop",$("ctlop").value/100);applyCtl()};
$("ctlse").oninput=()=>{SENS=$("ctlse").value/100;ls.set("bb3_sens",SENS)};
$("ctlaim").onchange=()=>{ls.set("bb3_aim",$("ctlaim").value);AIMK=[.5,1,1.8][+$("ctlaim").value]||1};
$("ctlrs").onclick=()=>{CTL={};ls.set("bb3_ctl","{}");ls.set("bb3_bop",1);SENS=1;ls.set("bb3_sens",1);ls.set("bb3_aim",1);AIMK=1;applyCtl();startEdit()};
$("ctlsv").onclick=()=>{ls.set("bb3_ctl",JSON.stringify(CTL));endEdit()};
$("bCtl").onclick=startEdit;applyCtl();
let fr=jl("bb3_fr",[]);
const stTabs=t=>"<div class='itabs'><button data-st='friends' class='"+(t==="friends"?"on":"")+"'>👥 Friends</button><button data-st='search' class='"+(t==="search"?"on":"")+"'>🔍 Search</button><button data-st='room' class='"+(t==="room"?"on":"")+"'>🎮 Custom Room</button></div>";
const cleanN=n=>String(n).replace(/[^A-Za-z0-9_ ]/g,"");
function profCard(p){const tier=RANKS[Math.min(RANKS.length-1,(p.rp||0)/5|0)],wr=p.tm?Math.round(p.bw/p.tm*100):0,nm=cleanN(p.n),isF=fr.some(x=>x.toLowerCase()===nm.toLowerCase());
 return "<div class='pc'><div class='ph'><b>"+nm+"</b> <small>"+cleanN(p.reg||"")+"</small><span>"+(p.on?(p.room?"🟢 In room "+p.room:"🟢 Online"):"⚫ Offline")+"</span></div><div class='pg'><span>🏅 "+tier+" · ⭐"+(p.rp||0)+"</span><span>🏆 Booyahs "+p.bw+"</span><span>🎮 Matches "+p.tm+"</span><span>📈 Win rate "+wr+"%</span><span>💀 Kills "+p.tk+"</span><span>🧑 "+(CHARS[p.ch]||CHARS[0]).n+"</span><span>🔫 "+(G[p.fav]||G[2]).n+"</span><span>🎫 Pass Lv "+Math.min(10,1+((p.pxp||0)/100|0))+"</span><span>🧰 Characters "+(p.oc||1)+"/"+CHARS.length+"</span><span>🔫 Weapons "+(p.og||3)+"/"+G.length+"</span></div><div class='pa'>"+(isF?"<button data-fr='rm|"+nm+"'>✕ Remove friend</button>":"<button data-fr='add|"+nm+"'>➕ Add friend</button>")+(p.room?"<button data-fr='join|"+p.room+"'>JOIN ROOM</button>":"")+(p.on?"<button data-fr='inv|"+nm+"'>📨 Invite</button>":"")+"</div></div>"}
async function friendsUI(){$("mbody").innerHTML=stTabs("friends")+"<div class='seg' style='margin-bottom:8px'><input id='fadd' placeholder='Add a friend by name' maxlength='12' style='flex:1;min-width:0'><button class='btn2' data-fr='addbox|'>ADD</button></div><div id='flist' class='sub'>Loading…</div>";
 if(!fr.length){$("flist").innerHTML="No friends yet — search a player and tap ➕ Add friend.";return}
 const r=await api("friends",{names:fr});if(modalType!=="friends")return;if(r.err){$("flist").textContent=r.err;return}
 const L=(r.fr||[]).slice().sort((a,b)=>(b.on||0)-(a.on||0));$("flist").innerHTML=L.map(p=>p.miss?"<div class='pc'><b>"+cleanN(p.n)+"</b> <small>not found — they need to play online once</small><div class='pa'><button data-fr='rm|"+cleanN(p.n)+"'>✕ Remove</button></div></div>":profCard(p)).join("")}
async function searchUI(q){if(q!==undefined)srchQ=q;$("mbody").innerHTML=stTabs("search")+"<div class='seg' style='margin-bottom:8px'><input id='sq' value='"+cleanN(srchQ)+"' placeholder='Type a player name…' maxlength='12' style='flex:1;min-width:0'><button class='btn2' data-fr='go|'>SEARCH</button></div><div id='sres' class='sub'></div>";
 if(srchQ.length<2){$("sres").textContent="Type at least 2 letters of a player's name.";return}
 $("sres").textContent="Searching…";const r=await api("search",{q:srchQ});if(modalType!=="search")return;if(r.err){$("sres").textContent=r.err;return}
 $("sres").innerHTML=(r.res||[]).length?r.res.map(profCard).join(""):"No players found. They need to play online once (with a name set) to show up."}
let srchQ="";
function openSocial(tab,q){modalType=tab;$("mt").textContent=tab==="friends"?"👥 FRIENDS":tab==="search"?"🔍 PLAYER SEARCH":"🎮 CUSTOM ROOM — PLAY WITH FRIENDS";$("modal").classList.remove("wd");$("start").style.visibility="";$("modal").style.display="flex";if(tab==="friends")friendsUI();else if(tab==="search")searchUI(q);else openRooms()}
async function makeRoom(){const r=await api("create",{mode:net.mode});if(r.err)return false;net.code=r.code;net.host=net.pid;net.pl={};net.since=0;lobbyPoll();return true}
async function joinRoom(code){net.code=code;modalType="room";$("mt").textContent="🎮 CUSTOM ROOM — PLAY WITH FRIENDS";$("modal").classList.remove("wd");$("modal").style.display="flex";const r=await api("join");if(r.err){net.code="";roomUI(r.err);return}net.since=0;roomUI();lobbyPoll()}
async function inviteFriend(nm){if(!net.code){const ok=await makeRoom();if(!ok){modalType="room";roomUI("Could not create a room");return}}const r=await api("invite",{to:nm,code:net.code});modalType="room";roomUI(r.err?r.err:"📨 Invite sent to "+nm+" — they will see it in their lobby")}
function showInvite(v){const c=cleanN(v.code||"").toUpperCase();$("toastb").innerHTML="👥 <b>"+cleanN(v.from)+"</b> invited you to room "+c+" <button data-to='"+c+"'>JOIN</button><button data-to='x' style='background:#555;color:#fff'>✕</button>";$("toastb").style.display="block";sfxPick("coin")}
$("toastb").addEventListener("click",e=>{const t=e.target.closest("[data-to]");if(!t)return;$("toastb").style.display="none";if(t.dataset.to!=="x")joinRoom(t.dataset.to)});
async function profSync(){const nm=(ls.get("bb3_name","")||"").trim();if(nm.length<2||nm.toLowerCase()==="player"){$("nmwarn").textContent="Set your name to appear in player search & friends";return}
 const r=await api("prof",{name:nm,reg:ls.get("bb3_reg","Bihar"),rp,bw,tk:num("bb3_tk",0),tm:num("bb3_tm",0),ch:selChar,fav:FAV,pxp,oc:jl("bb3_chars",[0]).length,og:ownedG().length,room:net.code||""});
 $("nmwarn").textContent=(r&&r.err==="name taken")?"⚠ This name is already used by another player — choose a different name":"";if(r&&r.inv&&r.inv.length)showInvite(r.inv[r.inv.length-1])}
$("nm").addEventListener("change",()=>{ls.set("bb3_name",$("nm").value.trim()||"Player");profSync()});
$("srch").addEventListener("keydown",e=>{if(e.key==="Enter"){const q=$("srch").value.trim();if(q.length>=2)openSocial("search",q)}});
setTimeout(profSync,1800);setInterval(()=>{if(phase==="menu"&&!net.on)profSync()},30000);
$("modal").addEventListener("click",async e=>{let t=e.target.closest("[data-st]");if(t){const k=t.dataset.st;openSocial(k,k==="search"?srchQ:undefined);return}
 t=e.target.closest("[data-fr]");if(!t)return;const [a,v]=t.dataset.fr.split("|");
 if(a==="add"||a==="addbox"){const nm=a==="add"?v:cleanN(($("fadd")||{}).value||"").trim();if(nm.length>=2&&!fr.some(x=>x.toLowerCase()===nm.toLowerCase())){fr.push(nm);ls.set("bb3_fr",JSON.stringify(fr))}refreshModal()}
 else if(a==="rm"){fr=fr.filter(x=>x.toLowerCase()!==v.toLowerCase());ls.set("bb3_fr",JSON.stringify(fr));refreshModal()}
 else if(a==="go"){searchUI(cleanN(($("sq")||{}).value||"").trim())}
 else if(a==="join"){joinRoom(v)}
 else if(a==="inv"){inviteFriend(v)}});
$("modal").addEventListener("keydown",e=>{if(e.key!=="Enter")return;if(e.target.id==="sq")searchUI(cleanN(e.target.value).trim());if(e.target.id==="fadd"){const nm=cleanN(e.target.value).trim();if(nm.length>=2&&!fr.some(x=>x.toLowerCase()===nm.toLowerCase())){fr.push(nm);ls.set("bb3_fr",JSON.stringify(fr))}friendsUI()}});
const dl=()=>{$("bDiff").textContent="☠ "+DIFF[diff].n};$("bDiff").onclick=()=>{diff=(diff+1)%3;ls.set("bb3_diff",diff);dl()};dl();
const cheat=k=>SXU&&!net.on&&!!CHT[k];
// ---------- hidden menu (not listed anywhere in the UI) ----------
const SXS="99c57e339a2bf7555d368a1c",SXH="3bfed25002d7436a08772259d563303d176441859c0bf2c9590f7b2891243cb7";
const SHA=(()=>{const K=[],H=[],pr=[];for(let n=2;pr.length<64;n++){let ok=1;for(const p of pr){if(p*p>n)break;if(n%p===0){ok=0;break}}if(ok)pr.push(n)}for(let i=0;i<64;i++)K[i]=(Math.cbrt(pr[i])%1)*4294967296>>>0;for(let i=0;i<8;i++)H[i]=(Math.sqrt(pr[i])%1)*4294967296>>>0;
 const rr=(x,n)=>(x>>>n)|(x<<(32-n));
 return s=>{const b=[];for(let i=0;i<s.length;i++)b.push(s.charCodeAt(i)&255);const l=b.length*8;b.push(128);while(b.length%64!==56)b.push(0);b.push(0,0,0,0,(l>>>24)&255,(l>>>16)&255,(l>>>8)&255,l&255);
  const hh=H.slice(),w=new Array(64);
  for(let o=0;o<b.length;o+=64){for(let i=0;i<16;i++)w[i]=((b[o+i*4]<<24)|(b[o+i*4+1]<<16)|(b[o+i*4+2]<<8)|b[o+i*4+3])>>>0;
   for(let i=16;i<64;i++){const s0=rr(w[i-15],7)^rr(w[i-15],18)^(w[i-15]>>>3),s1=rr(w[i-2],17)^rr(w[i-2],19)^(w[i-2]>>>10);w[i]=(w[i-16]+s0+w[i-7]+s1)>>>0}
   let a=hh[0],b2=hh[1],c=hh[2],d=hh[3],e=hh[4],f=hh[5],g=hh[6],h=hh[7];
   for(let i=0;i<64;i++){const S1=rr(e,6)^rr(e,11)^rr(e,25),ch=(e&f)^(~e&g),t1=(h+S1+ch+K[i]+w[i])>>>0,S0=rr(a,2)^rr(a,13)^rr(a,22),mj=(a&b2)^(a&c)^(b2&c),t2=(S0+mj)>>>0;h=g;g=f;f=e;e=(d+t1)>>>0;d=c;c=b2;b2=a;a=(t1+t2)>>>0}
   hh[0]=(hh[0]+a)>>>0;hh[1]=(hh[1]+b2)>>>0;hh[2]=(hh[2]+c)>>>0;hh[3]=(hh[3]+d)>>>0;hh[4]=(hh[4]+e)>>>0;hh[5]=(hh[5]+f)>>>0;hh[6]=(hh[6]+g)>>>0;hh[7]=(hh[7]+h)>>>0}
  return hh.map(x=>("00000000"+x.toString(16)).slice(-8)).join("")}})();
const sxH=c=>{let h=SHA(SXS+c);for(let i=0;i<4000;i++)h=SHA(h+SXS);return h};
SXU=ls.get("bb3_sx","")===SXH;try{CHT=JSON.parse(ls.get("bb3_cht","{}"))||{}}catch(e){CHT={}}
let sxLock=+ls.get("bb3_sxl",0)||0,sxFail=+ls.get("bb3_sxf",0)||0;
function sxTry(){const v=$("sxi").value;$("sxi").value="";$("sxe").style.display="none";const now=Date.now();if(now<sxLock)return;const c=v.toUpperCase().replace(/[^A-Z0-9]/g,"");
 if(c.length>=16&&sxH(c)===SXH){ls.set("bb3_sx",SXH);SXU=true;sxFail=0;ls.set("bb3_sxf",0);openDev()}
 else{sxFail++;ls.set("bb3_sxf",sxFail);if(sxFail>=4){sxLock=now+Math.min(864e5,6e4*Math.pow(2,sxFail-4));ls.set("bb3_sxl",sxLock)}}}
$("sxi").addEventListener("keydown",e=>{e.stopPropagation();if(e.key==="Enter"){e.preventDefault();sxTry()}else if(e.key==="Escape"){$("sxi").value="";$("sxe").style.display="none"}});
$("sxi").addEventListener("blur",()=>setTimeout(()=>{$("sxi").value="";$("sxe").style.display="none"},200));
function sxOpen(){if(SXU){openDev();return}$("sxe").style.display="block";$("sxi").focus()}
const SXSEQ=["av","av","av","curr","curr","av","av","av"];let sxi=0,sxt=0;
document.addEventListener("click",e=>{if(over===false||$("start").style.display==="none"||!e.target.closest)return;const el=e.target.closest("#av,#curr");if(!el)return;const id=el.id,n=Date.now();if(sxi>0&&n-sxt>9000)sxi=0;
 if(id===SXSEQ[sxi]){if(sxi===0)sxt=n;sxi++;if(sxi===SXSEQ.length){sxi=0;sxOpen()}}else if(id===SXSEQ[0]){sxt=n;sxi=1}else sxi=0},true);
function openDev(){modalType="dev";$("mt").textContent="⚙ DEV";$("modal").classList.remove("wd");$("start").style.visibility="";pv=true;devUI();$("modal").style.display="flex"}
function devUI(){const on=k=>CHT[k]?"on":"";$("mbody").innerHTML="<div class='sub'>Hidden menu · cheats work offline only (switched off in online rooms)</div><div class='seg' style='margin:8px 0;flex-wrap:wrap'><button data-dv='c'>+100,000 🪙</button><button data-dv='d'>+1,000 💎</button><button data-dv='u'>Unlock all</button><button data-dv='r'>Max rank</button></div><div class='seg' style='flex-wrap:wrap'><button data-dv='t:god' class='"+on("god")+"'>🛡 God mode</button><button data-dv='t:ammo' class='"+on("ammo")+"'>∞ Ammo</button><button data-dv='t:os' class='"+on("os")+"'>☠ One-hit</button><button data-dv='t:spd' class='"+on("spd")+"'>⚡ Speed ×1.5</button></div><div class='seg' style='margin-top:8px'><button data-dv='lock'>🔐 Re-lock</button></div>"}
$("modal").addEventListener("click",e=>{const t=e.target.closest("[data-dv]");if(!t||!SXU)return;const k=t.dataset.dv;
 if(k==="c")wallet+=100000;else if(k==="d")dia+=1000;else if(k==="r")rp=Math.max(rp,95);
 else if(k==="u"){ls.set("bb3_chars",JSON.stringify(CHARS.map((c,i)=>i)));ls.set("bb3_guns",JSON.stringify(G.map((g,i)=>i)));ls.set("bb3_wsks",JSON.stringify(SKINS.map((s,i)=>i)));const own=[];[["top",TOPS],["bot",BOTS],["hat",HATS],["pk",BACK],["gl",GL]].forEach(q=>q[1].forEach((a,i)=>own.push(q[0]+i)));ls.set("bb3_own",JSON.stringify(own));pElite=true;pxp=Math.max(pxp,900)}
 else if(k.startsWith("t:")){const q=k.slice(2);CHT[q]=CHT[q]?0:1;ls.set("bb3_cht",JSON.stringify(CHT))}
 else if(k==="lock"){ls.set("bb3_sx","");SXU=false;$("modal").style.display="none";return}
 sv();lobby();gunSel();devUI()});
// ---------- input ----------
addEventListener("keydown",e=>{if(e.target&&(e.target.tagName==="INPUT"||e.target.tagName==="TEXTAREA"))return;keys[e.code]=true;if(e.code==="Space"||e.code==="Tab")e.preventDefault();if(over)return;if(e.code==="Tab")sbShow(true);if(e.code==="KeyC"&&net.on){document.exitPointerLock&&document.exitPointerLock();togQc()}if(e.code==="KeyX"&&!over)togAuto();if(e.code==="KeyN"&&!over)useAbility();if(e.code==="KeyH")useMed();if(e.code==="KeyF")placeGloo();if(e.code==="KeyE")useCar();if(e.code==="KeyV")throwGren();if(e.code==="KeyB")buyUI();if(e.code==="KeyZ")toggleScope();if(e.code==="KeyG")toggleLock();if(e.code==="KeyR")runOn=!runOn;if(e.code==="KeyT"){document.exitPointerLock&&document.exitPointerLock();togEm()}if(e.code==="KeyQ"&&inv.length){ci=(ci+1)%inv.length;hudSlots()}
 if(e.code.startsWith("Digit")&&inv[+e.code.slice(5)-1]){ci=+e.code.slice(5)-1;hudSlots()}});
addEventListener("keyup",e=>{keys[e.code]=false;if(e.code==="Tab")sbShow(false)});
const rd=ren.domElement;
document.addEventListener("pointerlockchange",()=>{if(!document.pointerLockElement)fireOn=false});
rd.addEventListener("pointerdown",e=>{if(over)return;
 if(e.pointerType==="mouse"){if(!document.pointerLockElement)rd.requestPointerLock&&rd.requestPointerLock();else if(e.button===0)fireOn=true;else if(e.button===2)toggleScope();return}
 if(e.clientX<innerWidth/2&&joy.id===null){joy.id=e.pointerId;joy.ox=e.clientX;joy.oy=e.clientY;const jb=$("jb");jb.style.display="block";jb.style.left=e.clientX+"px";jb.style.top=e.clientY+"px"}
 else if(lookId===null){lookId=e.pointerId;lx=e.clientX;ly=e.clientY}try{rd.setPointerCapture(e.pointerId)}catch(_){}});
rd.addEventListener("pointermove",e=>{if(e.pointerId===joy.id){let dx=e.clientX-joy.ox,dy=e.clientY-joy.oy,m=Math.hypot(dx,dy);if(m>50){dx=dx/m*50;dy=dy/m*50}joy.x=dx/50;joy.y=dy/50;$("jk").style.transform="translate("+dx+"px,"+dy+"px)"}
 else if(e.pointerId===lookId){tyaw-=(e.clientX-lx)*.006*sn()*SENS;tpitch=cl(tpitch-(e.clientY-ly)*.004*sn()*SENS,-1.1,.9);lx=e.clientX;ly=e.clientY}
 else if(e.pointerType==="mouse"&&document.pointerLockElement){tyaw-=e.movementX*.0025*sn()*SENS;tpitch=cl(tpitch-e.movementY*.0025*sn()*SENS,-1.1,.9)}});
const up=e=>{if(e.pointerId===joy.id){joy.id=null;joy.x=joy.y=0;$("jb").style.display="none";$("jk").style.transform=""}else if(e.pointerId===lookId)lookId=null;else if(e.pointerType==="mouse"&&e.button===0)fireOn=false};
rd.addEventListener("pointerup",up);rd.addEventListener("pointercancel",up);rd.addEventListener("contextmenu",e=>e.preventDefault());document.addEventListener("contextmenu",e=>e.preventDefault());
const hold=(id,on,off)=>{const b=$(id);b.addEventListener("pointerdown",e=>{if(editMode)return;e.preventDefault();e.stopPropagation();try{b.setPointerCapture(e.pointerId)}catch(_){}on()});if(off){b.addEventListener("pointerup",off);b.addEventListener("pointercancel",off)}};
hold("fire",()=>fireOn=true,()=>fireOn=false);hold("jump",()=>jumpReq=true);hold("runb",()=>{runOn=!runOn;$("runb").style.background=runOn?"#ffd40088":""});hold("heal",useMed);hold("arB",togAuto);hold("abB",useAbility);hold("reviveB",()=>{reviving=true},()=>{reviving=false});hold("glooB",placeGloo);hold("buyB",buyUI);hold("grB",throwGren);hold("scopeB",toggleScope);hold("carB",useCar);hold("lockB",toggleLock);$("lockB").style.background="#ff3b3b55";
// ---------- loop ----------
function update(dt){
 if(scoped&&(phase!=="play"||drv||!inv[ci]||!G[inv[ci].g].z))scoped=false;aimAssist(dt);tpitch=cl(tpitch,-1.1,.9);gcd-=dt;ggcd-=dt;botsAir(dt);if(net.party&&!net.amHost)puppetStep(dt);if(!cs&&(!net.on||net.hostBots)&&(phase==="plane"||phase==="fall"))botsStep(dt);if(net.rounds)rmTick(dt);specStep();poiTick(dt);reviveStep(dt);downStep(dt);abStep(dt);if(CH.regen&&phase==="play"&&P.hp>0&&!P.dead)P.hp=Math.min(P.mh,P.hp+CH.regen*dt);const k1=1-Math.exp(-dt*32);if(keys.ArrowLeft)tyaw+=2.4*dt;if(keys.ArrowRight)tyaw-=2.4*dt;yaw+=(tyaw-yaw)*k1;pitch+=(tpitch-pitch)*k1;
 let fw=(keys.KeyW||keys.ArrowUp?1:0)-(keys.KeyS||keys.ArrowDown?1:0)-joy.y,rt=(keys.KeyD?1:0)-(keys.KeyA?1:0)+joy.x;if(P.dead){fw=0;rt=0;fireOn=false}
 if(autoRun){if(P.dead||drv||zip||phase!=="play"||fw<-.3)togAuto(false);else fw=Math.max(fw,1)}
 const sy=Math.sin(yaw),cy=Math.cos(yaw),jr=!P.dead&&!dwn&&(jumpReq||keys.Space),len=Math.hypot(fw,rt),mv=len>1?1/len:1,wx=(-sy*fw+cy*rt)*mv,wz=(-cy*fw-sy*rt)*mv;
 if(phase==="plane"){const tt=net.on?Math.max(0,netEl()):(planeT+=dt);if(net.on&&netEl()<0)note('Match starts in '+Math.ceil(-netEl()));const q=planePos(tt);P.x=q.x;P.z=q.z;P.y=130;if((jr&&(!net.on||netEl()>0))||tt*plane.vx>2*M+160){jumpReq=false;phase="fall";P.mx=plane.vx*.5*fl.dx;P.mz=plane.vx*.5*fl.dz;note("Steer your parachute · push forward to dive!")}hudUpdate();return}
 if(phase==="fall"){const k=1-Math.exp(-dt*3);P.dv+=((fw>.6?30:12)-P.dv)*k;P.y-=P.dv*dt;P.mx+=(wx*22-P.mx)*k;P.mz+=(wz*22-P.mz)*k;P.x+=P.mx*dt;P.z+=P.mz*dt;clampMap(P);
  if(P.y<=groundH(P.x,P.z,P.y+1)){P.y=groundH(P.x,P.z,P.y+1);P.vy=0;P.mx=P.mz=0;phase="play";zn.t=0;grace=0;note("Landed! Loot guns, armor & medkits");sfxLand()}hudUpdate();return}
 if(cs&&!(net.party&&!net.amHost)){if(cs.pause>0){cs.pause-=dt;if(cs.pause<=0)nextRound();hudUpdate();return}cs.t-=dt;if(cs.t<=0)roundEnd(false)}
 if(zip){zipStep(dt);jumpReq=false;fcd-=dt;if(fireOn)fire()}else if(drv){carStep(dt,wx,wz,len);jumpReq=false;fcd-=dt;healTick(dt)}else{
 const run=(runOn||autoRun||keys.ShiftLeft)&&!dwn;SPR+=((run&&len>.05?1:0)-SPR)*Math.min(1,dt*6);const spd=(run?9.5:6)*CH.speed*(heal>0?.6:1)*(dwn?.3:1)*(P.y<.2&&inWater(P.x,P.z)?.4:1),kk=1-Math.exp(-dt*(len>.05?13:17));
 P.mx+=(wx*spd-P.mx)*kk;P.mz+=(wz*spd-P.mz)*kk;P.x+=P.mx*dt;P.z+=P.mz*dt;P.moving=Math.hypot(P.mx,P.mz)>1.5;if(P.moving&&P.y<.05){stepT-=dt;if(stepT<=0){sfxStep();stepT=run?.27:.4}}
 {const gh=groundH(P.x,P.z,P.y);if(jr&&P.y<=gh+.05)P.vy=8;jumpReq=false;P.vy-=24*dt;P.y+=P.vy*dt;if(P.y<=gh){P.y=gh;P.vy=Math.max(0,P.vy)}resolve(P,.6)}
 fcd-=dt;if(fireOn)fire();healTick(dt)}
 if(net.rounds&&rm.ph===0&&!P.dead&&!drv){const bx2=P.x-rm.sx,bz2=P.z-rm.sz,bd2=Math.hypot(bx2,bz2);if(bd2>9){P.x=rm.sx+bx2/bd2*9;P.z=rm.sz+bz2/bd2*9}}
 if(!cs){grace+=dt;if(net.rounds)rmZone();else if(net.on)zoneSync(netEl());else zn.t+=dt;
  if(!net.on&&zn.ph==="wait"&&zn.st<ZS.length-1&&zn.t>=zn.wait){zn.st++;const S=ZS[zn.st],a=R(0,6.28),d=R(0,Math.max(0,zn.r-S[1])*.6);Object.assign(zn,{sx:zn.x,sz:zn.z,sr:zn.r,tr:S[1],tx:zPlan[zn.st].x,tz:zPlan[zn.st].z,dur:S[2],ph:"shrink",t:0});note("⚠ The zone is closing!");sfxZone()}
  else if(!net.on&&zn.ph==="shrink"){const k=Math.min(1,zn.t/zn.dur);zn.x=zn.sx+(zn.tx-zn.sx)*k;zn.z=zn.sz+(zn.tz-zn.sz)*k;zn.r=zn.sr+(zn.tr-zn.sr)*k;if(k>=1){zn.ph="wait";zn.t=0;zn.wait=ZS[Math.min(zn.st+1,ZS.length-1)][0]}}
  if(Math.hypot(P.x-zn.x,P.z-zn.z)>zn.r){dmgP(zd()*dt);if(Math.random()<.02){note("☠ Outside the zone!");sfxZone()}}}
 for(let i=loot.length-1;i>=0;i--){const l=loot[i];const dx=l.x-P.x,dz=l.z-P.z,d2=dx*dx+dz*dz;if(d2>5000){l.m.visible=false;continue}l.m.visible=true;l.m.rotation.y+=dt*2;l.m.position.y=.9+(l.y||0)+Math.sin(performance.now()/300+i)*.12;if(d2>5||P.dead||Math.abs(P.y-(l.y||0))>2.4)continue;
  if(l.type==="gun"){const e=inv.find(q=>q.g===l.g);if(e)e.a=net.custom?1e9:e.a+G[l.g].mag;else{inv.push({g:l.g,a:net.custom?1e9:G[l.g].mag*2});if(inv.length>4)inv.splice(1,1);ci=inv.length-1}note("Picked "+G[l.g].n+(G[l.g].z?" — 🔭 scope: right-click / Z":""))}
  else if(l.type==="ammo"){for(const q of inv)if(q.a<1e8)q.a+=G[q.g].mag;note("+Ammo")}else if(l.type==="med"){mk++;note("+🩹 Medkit")}else if(l.type==="gloo"){gloo+=2;note("+🧊 Gloo Wall x2")}else if(l.type==="gren"){if(gren>=6)continue;gren=Math.min(6,gren+2);note("+💣 Grenade x2")}
  else if(l.type==="armor"){if(P.ar>=100)continue;P.ar=Math.min(100,P.ar+50);note("+🛡 Armor")}else cash+=5;
  sfxPick(l.type);sc.remove(l.m);loot.splice(i,1);if(net.on)net.evq.push({t:'pk',i:l.id});hudSlots()}
 for(let i=col.length-1;i>=0;i--){const c=col[i];if(c.gloo){c.life-=dt;if(c.life<=0||c.hp<=0){sc.remove(c.mesh);col.splice(i,1);GLW.splice(GLW.indexOf(c),1)}}}
 updateGren(dt);updateVeh(dt);let alive=(net.party&&!net.amHost)?pupAlive:botsStep(dt);
 if(cs){if(!(net.party&&!net.amHost)&&alive===0&&cs.pause<=0)roundEnd(true);if(net.party&&net.amHost&&cs.pause<=0&&P.hp<=0&&!Object.values(rem).some(r=>r.al>0))roundEnd(false)}else if(net.on&&!net.party&&!net.rounds){let en=0;for(const id in rem){const r=rem[id];if(r.al>0&&!(isAlly(r)))en++}if(Object.keys(rem).length)net.hadEn=true;if(net.hadEn&&en===0&&netEl()>10)end(!(P.dead&&net.mode==="ffa"))}else if(net.party&&net.amHost){if(alive===0&&botClock>5){net.evq.push({t:'win'});end(true)}}else if(alive===0)end(true);
 $("al").textContent=net.rounds?rmAliveText():net.party?"🛡 Team "+(1+Object.values(rem).filter(r=>r.al>0).length)+" · enemies "+alive:net.on?"👥 "+(1+Object.values(rem).filter(r=>r.al>0).length)+" alive":cs?"🛡 Squad "+(1+bots.filter(b=>b.team==="a"&&b.hp>0).length)+" vs "+alive:squad?"🛡 Squad "+(1+alA)+" · enemies "+alive:"👥 "+(alive+1)+" alive";hudUpdate()}
let hudLast=0;function hudUpdate(){const nw=performance.now();if(nw-hudLast<66)return;hudLast=nw;hudExtra();
 $("hp").firstChild.style.width=Math.max(0,P.hp/P.mh*100)+"%";$("hp").firstChild.style.background=P.hp<P.mh*.3?"linear-gradient(90deg,#b71c1c,#ff3b3b)":"";$("hp").lastChild.textContent=Math.ceil(P.hp)+" / "+P.mh;$("ar").firstChild.style.width=P.ar+"%";setH($("arc"),im("hud","armor","ci")+Math.round(P.ar));
 $("hbar").style.display=heal>0?"block":"none";if(heal>0&&healT0>0)$("hbar").firstChild.style.width=((1-heal/healT0)*100)+"%";$("specb").style.display=(P.dead&&spec)?"block":"none";if(P.dead&&spec)$("specb").textContent="👁 "+(net.pl[spec]?net.pl[spec].n:"friend")+"  ▶ next";$("scopeB").style.display=(touch&&phase==="play"&&inv[ci]&&G[inv[ci].g].z&&!drv)?"block":"none";$("grB").style.display=(touch&&!net.inf&&phase==="play")?"block":"none";$("buyB").style.display=(touch&&net.custom&&phase==="play")?"block":"none";$("ki").textContent="💀 "+kills+(drv?"  🚗 "+Math.round(drv.hp/VT[drv.t].hp*100)+"%":"");{const nc=!drv&&!zip&&phase==="play"&&(veh.some(v=>Math.hypot(v.x-P.x,v.z-P.z)<5)||!!nearZip());if(nc&&!nearCar&&!touch)note("🚗 Press E — drive / ride zipline");nearCar=nc;$("carB").style.display=(touch&&(drv||zip||nc)&&phase==="play")?"block":"none"}setH($("mkc"),im("hud","medkit","ci")+mk+" &nbsp;"+im("item","gloo","ci")+(net.inf?"∞":gloo)+(net.inf?"":" &nbsp;"+im("hud","grenade","ci")+gren)+(net.eco?" &nbsp;"+ICO.coin+ECO.cash:""));
 $("zt").textContent=net.rounds?rmText():cs?"Round "+cs.rd+" · "+cs.rw+" - "+cs.re+" · ⏱ "+fmt(cs.t):phase==="plane"?"✈ IN PLANE":phase==="fall"?"🪂 DROPPING":zn.ph==="wait"?(zn.st>=ZS.length-1?"FINAL ZONE":"Zone "+(zn.st+2)+" in "+fmt(zn.wait-zn.t)):"⚠ Zone closing "+fmt(zn.dur-zn.t);
 if(phase==="plane"||phase==="fall")$("al").textContent="👥 "+(bots.filter(b=>b.hp>0&&b.team==="e").length+1)+" alive";
 const c=$("mm").getContext("2d"),S=208,k=S/2/150;c.clearRect(0,0,S,S);c.save();c.translate(S/2,S/2);c.rotate(yaw);c.fillStyle="#2e5a2e66";c.beginPath();c.arc(0,0,S/2,0,6.3);c.fill();
 c.strokeStyle="#4aa3e8";c.lineWidth=34*k;c.beginPath();c.moveTo((RV.x0-P.x)*k,(RV.z0-P.z)*k);c.lineTo((RV.x0+RV.dx-P.x)*k,(RV.z0+RV.dz-P.z)*k);c.stroke();
 if(!cs){c.strokeStyle="#f55";c.lineWidth=3;c.beginPath();c.arc((zn.x-P.x)*k,(zn.z-P.z)*k,zn.r*k,0,6.3);c.stroke();const nz=zPlan[zn.st+1];if(nz&&ZS[zn.st+1]&&zn.ph!=="shrink"){c.strokeStyle="#ffffff";c.lineWidth=2.5;c.beginPath();c.arc((nz.x-P.x)*k,(nz.z-P.z)*k,ZS[zn.st+1][1]*k,0,6.3);c.stroke()}if(phase==="plane"||phase==="fall"){const a0=planePos(0),b0=planePos((2*M+160)/plane.vx);c.strokeStyle="#ffffffaa";c.lineWidth=2;c.setLineDash([6,6]);c.beginPath();c.moveTo((a0.x-P.x)*k,(a0.z-P.z)*k);c.lineTo((b0.x-P.x)*k,(b0.z-P.z)*k);c.stroke();c.setLineDash([])}}
 c.fillStyle="#fff";for(const b of towns)c.fillRect((b.x-P.x)*k-4,(b.z-P.z)*k-4,8,8);
 for(const b of bots)if(b.hp>0&&b.air!=="plane"){const x=(b.x-P.x)*k,y=(b.z-P.z)*k;if(x*x+y*y<(S/2-6)**2){c.fillStyle=b.team==="a"?"#4af":"#f33";c.beginPath();c.arc(x,y,3.5,0,6.3);c.fill()}}if(net.on)for(const id in rem){const r=rem[id];if(!r.init||r.al<=0)continue;const x=(r.x-P.x)*k,y=(r.z-P.z)*k;if(x*x+y*y<(S/2-6)**2){c.fillStyle=(isAlly(r))?"#4f4":"#f33";c.beginPath();c.arc(x,y,4,0,6.3);c.fill()}}c.restore();
 c.fillStyle="#39ff14";c.beginPath();c.moveTo(S/2,S/2-10);c.lineTo(S/2-7,S/2+7);c.lineTo(S/2+7,S/2+7);c.fill()}
const tgt=new THREE.Vector3();
function frame(now){requestAnimationFrame(frame);const raw=(now-last)/1000||0,dt=Math.min(.05,raw);last=now;fpsStep(raw);
 if(phase!=="menu"&&!over){try{update(dt)}catch(er){errOnce(er)}
  for(const o of trPool)if(o.l.visible){o.t-=dt;if(o.t<=0)o.l.visible=false}
  for(const m of mills)m.rotation.z+=dt*.8;for(const pr of planeM.props)pr.rotation.z+=dt*40;if(mfT>0){mfT-=dt;if(mfT<=0)mflash.visible=false}sky.visible=true;sky.position.copy(cam.position);for(const c of clouds){c.position.x+=dt*3;if(c.position.x>500)c.position.x=-500}for(const v of veh){if(v.rider)v.rider.visible=v===drv;v.m.visible=v===drv||(v.x-P.x)*(v.x-P.x)+(v.z-P.z)*(v.z-P.z)<40000}soundLoops();if(net.on)drawRemotes(dt,now);const dance=em.t>0;if(dance)em.t-=dt;spr.visible=dance;spr.position.set(P.x,P.y+3,P.z);lockS.visible=!!lockT&&phase==='play';if(lockT)lockS.position.set(lockT.x,1.5,lockT.z);$('cross').style.borderColor=lockT?'#ff3b3b':'#fffa';
  pm.visible=phase!=="plane"&&!drv&&!scoped&&!(P.dead&&spec);pm.position.set(P.x,P.y+(dance?Math.abs(Math.sin(now/130))*.35:0),P.z);pm.rotation.y=yaw+(dance?Math.sin(now/180)*.8:0);const sw=Math.sin(now/110)*(P.moving&&phase==="play"?.7:0);pm.L.rotation.x=sw;pm.R.rotation.x=-sw;if(pm.gi!==inv[ci].g||pm.sk!==WSKH)holdGun(pm,inv[ci].g);
  chute.visible=phase==="fall";chute.position.set(P.x,P.y+4.5,P.z);planeM.visible=phase==="plane";planeM.position.set(P.x,P.y,P.z);planeM.rotation.y=Math.atan2(-fl.dx,-fl.dz);
  const cp=Math.cos(pitch),dx=-Math.sin(yaw)*cp,dy=Math.sin(pitch),dz=-Math.cos(yaw)*cp,pvx=P.x+Math.cos(yaw)*RO(),pvy=P.y+(dwn?.9:1.8),pvz=P.z-Math.sin(yaw)*RO();
  const back=scoped?.15:phase==="plane"?16:phase==="fall"?9:drv?9:4.6;tgt.set(pvx-dx*back,Math.max(.4,pvy-dy*back+(phase==="plane"?4:0)),pvz-dz*back);
  if(phase==="play"){let f=1;for(let q=.12;q<=1;q+=.12)if(blocked(pvx+(tgt.x-pvx)*q,pvy+(tgt.y-pvy)*q,pvz+(tgt.z-pvz)*q)){f=Math.max(.12,q-.14);break}if(f<1)tgt.set(pvx+(tgt.x-pvx)*f,pvy+(tgt.y-pvy)*f,pvz+(tgt.z-pvz)*f)}
  if(camSnap){cam.position.copy(tgt);camSnap=false}else cam.position.lerp(tgt,1-Math.exp(-dt*22));
  if(shk>0){cam.position.x+=(Math.random()-.5)*shk;cam.position.y+=(Math.random()-.5)*shk;shk=Math.max(0,shk-dt*1.6)}cam.lookAt(pvx+dx*30,pvy+dy*30,pvz+dz*30);{const ft=scoped?2*Math.atan(.637/G[inv[ci].g].z)*57.2958:SET.fov+SPR*8;if(Math.abs(cam.fov-ft)>.05){cam.fov+=(ft-cam.fov)*(1-Math.exp(-dt*16));cam.updateProjectionMatrix()}if(scopedLast!==scoped){scopedLast=scoped;$("scope").style.display=scoped?"block":"none";$("cross").style.display=scoped?"none":""}}sun.position.set(P.x+40,70,P.z+25);sun.target.position.set(P.x,0,P.z);zoneM.visible=!cs;zoneM.position.set(zn.x,25,zn.z);zoneM.scale.set(zn.r,1,zn.r)}
 else{sky.visible=false;for(const c of clouds)c.visible=false;soundLoops();scoped=false;$("scope").style.display="none";$("cross").style.display="";if(cam.fov!==65){cam.fov=65;cam.updateProjectionMatrix()}lockS.visible=false;spr.visible=false;pm.visible=false;chute.visible=planeM.visible=false;if(pv){if(pm.gi!==FAV||pm.sk!==WSKH)holdGun(pm,FAV);sc.background=null;pm.visible=true;pm.position.set(0,200,0);pm.rotation.y=Math.sin(now/1100)*.75;pm.L.rotation.x=pm.R.rotation.x=0;cam.position.set(0,201.3,-4.2);cam.lookAt(0,201.1,0)}else{sc.background=BG0;BG0.setHex(SKY);cam.position.set(Math.cos(now/4000)*90,40,Math.sin(now/4000)*90);cam.lookAt(0,5,0)}zoneM.visible=false}
 ren.render(sc,cam)}
avUpd();msDot();{const bt=$("boot"),t0b=performance.now(),hide=()=>{bt.classList.add("out");setTimeout(()=>bt.remove(),700)},fin=()=>{window.__bp&&window.__bp(100,"Ready!");setTimeout(hide,350)};if(document.readyState==="complete")fin();else window.addEventListener("load",fin)}
requestAnimationFrame(frame);
})();
};
window.__nx();
</script></body></html>