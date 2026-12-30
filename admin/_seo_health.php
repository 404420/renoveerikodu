<?php
declare(strict_types=1);
// Loaded by the authenticated SEO page and the existing CLI worker only.
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
function rkSeoDirectory(): string {
    return dirname(__DIR__,2).'/rk-seo-health-private';
}
function rkSeoProbe(string $path): array {
    $ch=curl_init('https://www.renoveerikodu.ee'.$path);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_CONNECTTIMEOUT=>2,CURLOPT_TIMEOUT=>4,CURLOPT_ENCODING=>'',
        CURLOPT_USERAGENT=>'RKMeistrid-SEO/1.0']);
    $body=curl_exec($ch);
    return [(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE),$body];
}
function rkSeoInspect(string $root, ?callable $probe=null): array {
    $origin='https://www.renoveerikodu.ee';
    $issues=[]; $titles=[]; $descriptions=[]; $urls=[]; $faq=0; $services=0; $web=0;
    $read=static fn(string $p):string=>(string)@file_get_contents($root.'/'.$p);
    $robots=$read('robots.txt');
    if (!str_contains($robots,'Sitemap: '.$origin.'/sitemap.xml') ||
        !str_contains($robots,'Disallow: /admin/') || preg_match('~^Disallow:\h*/\h*$~mi',$robots))
        $issues[]='Vaata üle robots.txt ja saidikaardi viide.';
    $map=simplexml_load_string($read('sitemap.xml'),SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
    foreach ($map ? $map->xpath('//*[local-name()="url"]/*[local-name()="loc"]') : [] as $loc) {
        $url=(string)$loc;
        if(!preg_match('~^https://www\.renoveerikodu\.ee/([a-z0-9-]+/)*[a-z0-9-]*$~D',$url)
            ||isset($urls[$url])||preg_match('~^https://www\.renoveerikodu\.ee/(admin|api)(/|$)~',$url)){
            $issues[]='Saidikaardil on korduv või sobimatu URL.';continue;
        }
        $urls[$url]=true;
        $path=substr($url,strlen($origin));$file=ltrim($path,'/').(str_ends_with($path,'/')?'index.html':'.html');
        $html=$read($file);
        if($html===''){ $issues[]=$path.' puudub.';continue; }
        $dom=new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html,LIBXML_NONET|LIBXML_NOERROR|LIBXML_NOWARNING);
        $x=new DOMXPath($dom);
        $one=static fn($query)=>trim((string)$x->evaluate('string('.$query.')'));
        $title=$one('//title'); $description=$one('//meta[@name="description"]/@content');
        if($title===''||isset($titles[$title])||$description===''||isset($descriptions[$description]))$issues[]=$path.' puuduv või korduv pealkiri või kirjeldus.';
        $titles[$title]=true;$descriptions[$description]=true;
        if($one('//link[@rel="canonical"]/@href')!==$url||$x->query('//link[@rel="canonical"]')->length!==1
            ||$x->query('//h1')->length!==1||$x->query('//link[@hreflang]')->length!==4||stripos($one('//meta[@name="robots"]/@content'),'noindex')!==false)
            $issues[]=$path.' kontrolli indekseerimist, H1 ja keeleversioone.';
        $types=[];$questions=0;
        foreach($x->query('//script[@type="application/ld+json"]') as $tag){
            $doc=json_decode($tag->textContent,true);
            if(!is_array($doc)){$issues[]=$path.' vigane JSON-LD.';continue;}
            foreach($doc['@graph']??[$doc] as $node){
                foreach((array)($node['@type']??[]) as $type)$types[$type]=true;
                if(($node['@type']??'')==='FAQPage')$questions+=count($node['mainEntity']??[]);
                if(($node['@type']??'')==='OfferCatalog'&&count($node['itemListElement']??[])!==$x->query('//table//tbody/tr')->length)
                    $issues[]=$path.' hinnakirja ridade arv erineb märgendusest.';
            }
        }
        if(!isset($types['WebPage'],$types['BreadcrumbList'])||$questions!==$x->query('//details/summary')->length)$issues[]=$path.' kontrolli lehe, leivapuru või KKK märgendust.';
        if(isset($types['FAQPage']))$faq++;
        if(isset($types['Service']))$services++;
        if($path==='/'&&!isset($types['Organization'],$types['GeneralContractor']))$issues[]='Avalehel puuduvad ettevõtte andmed.';
    }
    if(count($urls)<78||$services<51)$issues[]='Saidikaardi või teenuste arv on vähenenud. Kontrolli muudatust.';
    foreach(['llms.txt','llms-full.txt'] as $name){
        $body=$read($name);
        foreach(['RK Meistrid OÜ','16541086','3-aastane garantii','info@renoveerikodu.ee','Tallinnas ja Harjumaal','/hinnakiri'] as $k)
            if(!str_contains($body,$k)){$issues[]=$name.' ettevõtte või teenuse andmed on puudulikud.';break;}
        preg_match_all('~\]\(([^)]+)\)~',$body,$matches);
        foreach($matches[1] as $link)if(!isset($urls[$link])&&$link!==$origin.'/llms-full.txt'){$issues[]=$name.' viide ei ole saidikaardil.';break;}
    }
    $price=$read('hinnakiri.html');
    preg_match_all('~<tr><td>([^<]+)</td><td>([^<]+)</td><td>al ([0-9 ]+) €</td>(?:<td>([^<]+)</td>)?</tr>~u',$price,$matches,PREG_SET_ORDER);
    $full=$read('llms-full.txt');
    $short=$read('llms.txt');
    foreach(['GPTBot','ClaudeBot','OAI-SearchBot','Claude-SearchBot','PerplexityBot','Googlebot','bingbot'] as $bot){
        if(preg_match('~^User-agent:\h*'.preg_quote($bot,'~').'\h*$~mi',$robots))
            $issues[]=$bot.' jaoks on eraldi reegel. Kontrolli ligipääsu.';
    }
    if(!preg_match('~^User-agent:\h*\*\h*$~mi',$robots)||!preg_match('~^Allow:\h*/\h*$~mi',$robots))
        $issues[]='Kontrolli robotite avaliku ligipääsu reeglit.';
    if(count($matches)<25)$issues[]='Hinnakirja kuju või maht muutus.';
    foreach($matches as $r){
        $expected=$r[1].' ('.$r[2].') — alates '.$r[3].' €'.(isset($r[4])?', koos materjaliga '.preg_replace('/^al /','alates ',$r[4]):'');
        if(!str_contains($full,$expected)){$issues[]='Uuenda llms-full.txt hinnakirja.';break;}
    }
    foreach([0,3,7,11] as $i)if(isset($matches[$i])&&!str_contains($short,$matches[$i][3].' €/m²'))
        $issues[]='Kontrolli llms.txt alghindu.';
    if($probe)foreach(['/','/llms.txt','/llms-full.txt','/robots.txt','/sitemap.xml','/hinnakiri','/korteri-remont/','/maalritood','/parketipaigaldus','/kipsitood'] as $path){
        [$code,$body]=$probe($path);
        $file=ltrim($path,'/').(str_ends_with($path,'/')?'index.html':(str_contains($path,'.')?'':'.html'));
        if($code!==200||!is_string($body)||trim($body)!==trim($read($file)))$issues[]=$path.' HTTP '.$code.' või avalik sisu erineb failist.';
        else $web++;
    }
    return ['at'=>time(),'pages'=>count($urls),'faq'=>$faq,'services'=>$services,'web'=>$web,'issues'=>array_values(array_unique($issues))];
}
function rkSeoDaily(): void {
    if(PHP_SAPI!=='cli')return;
    $dir=rkSeoDirectory();$dest=$dir.'/status.json';
    if(!is_dir($dir)||is_link($dir)||(@filemtime($dest)?:0)>time()-86400)return;
    $lock=fopen($dir.'/run.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))return;
    try{
        clearstatcache(true,$dest);
        if((@filemtime($dest)?:0)>time()-86400)return;
        $data=rkSeoInspect(dirname(__DIR__),'rkSeoProbe');
        $tmp=tempnam($dir,'check-');
        if($tmp&&file_put_contents($tmp,json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE))!==false)rename($tmp,$dest);
    }finally{fclose($lock);}
}
function rkSeoPanel():void{
    $res=json_decode((string)@file_get_contents(rkSeoDirectory().'/status.json'),true);
    echo '<section aria-label="Veebiseire"><h2>SEO ja AI-valmiduse seire</h2>';
    if(!isset($res['at'],$res['issues'])){echo '<p>Esimene kontroll on ootel.</p></section>';return;}
    $date=(new DateTimeImmutable('@'.(int)$res['at']))->setTimezone(new DateTimeZone('Europe/Tallinn'));
    echo '<p>Iga 24 tunni järel. Viimati '.$date->format('d.m.Y H:i').' Tallinna aja järgi.</p>';
    echo '<p>Saidikaardil '.(int)$res['pages'].' lehte, neist '.(int)$res['services'].' teenuse ja '.(int)$res['faq'].' KKK märgendusega. Avalik HTTP-kontroll '.(int)$res['web'].'/10.</p>';
    if(time()-$res['at']>90000)echo '<p>Kontroll on aegunud. Vaata üle agendi ajastus.</p>';
    if(!$res['issues']) echo '<p>Viimases kontrollis puudusi ei leitud.</p>';
    else{echo '<ul>';foreach(array_slice($res['issues'],0,12) as $msg)echo '<li>'.htmlspecialchars($msg,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</li>';echo '</ul>';}
    echo '<p><a href="/llms.txt">AI ülevaade</a> · <a href="/llms-full.txt">Hinnad ja teenused</a> · <a href="/sitemap.xml">Saidikaart</a></p></section>';
}
