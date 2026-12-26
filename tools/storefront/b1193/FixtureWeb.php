<?php
declare(strict_types=1);
/**
 * CI-only web double for B1193: the same requests as MediaWeb (GET and HEAD), over plain HTTP to the loopback `php -S`
 * server with Host: cms.ald1n.com instead of HTTPS. The REAL public/.htaccess Header lines are applied to every response
 * (production runs them under LiteSpeed; `php -S` ignores .htaccess), unless the noHtaccess switch file exists. The real .htaccess carries
 * no Content-Type line; if one ever appears it is applied to delivered HTML only, never to a served static file (a stylesheet keeps text/css).
 * Negative switches (files): dropCsp (CSP headers dropped), dropJsonLd (JSON-LD block removed), dropVaryEdge (the Vary
 * header removed from edge responses only, the origin route still sends it), dropVaryAll (removed from every response),
 * rogueScript (one extra non-edge script in every HTML page), rate429 (every throttled route answers 429 with Retry-After: 3; the file holds the count left, or ALWAYS),
 * cssWrongType (the admin stylesheet are answered with another content type) and cssTamperBody (their body is changed by a few bytes): the two ways the
 * web-SAPI asset proof of group F must refuse; upFails (every request answered 500, as a dead site would: the injected failure of the immediate liveness smoke after group D);
 * xffChangesUp (B1193: GET /up that carries an X-Forwarded-For header answers 500 while the plain one answers 200: the injected failure of the forged-header smoke row), statusFalse (B1193: the probe answer of a worker whose OPcache status is false; the file holds the count left, or ALWAYS).
 * The ONE special request of the B1193 coordinator (B1193Web): GET /katalog?stock=x with the single header Referer: https://evil.example/x is built here exactly as it is in the coordinator (the shared client refuses that
 * query key) and goes to the real Laravel app, so the validation redirect of the old and of the new code is what is measured; the redirect is never followed.
 * The origin route ($origin=true) is the same loopback server without the edge switches. getHost() sends a forged Host (CI only, for the origin pin proof).
 * jarGet(), csrfToken() and adminLogin() are CI-only browsing with a cookie jar (a real POST /login with a throwaway user of the fixture database; jarGet may carry extra request headers, e.g. a foreign Referer on a failed login POST); the shipped tool never logs in. Not shipped.
 * @author Ald1n <https://ald1n.com>
 */
final class B1193FixtureWeb
{
    private const HTACCESS_KEYS=['x-robots-tag'=>'robots','content-security-policy'=>'csp','x-frame-options'=>'frame','content-type'=>'contentType','vary'=>'vary','x-content-type-options'=>'nosniff'];

    public function __construct(private int $port,private string $secrets,private array $switches,private string $htaccess,private string $probeRoute='FIXTURE_LOOPBACK_HTTP_CLI_SERVER'){}

    /** CI only: the throwaway login (login, password) of the fixture database for loginPostCheck(); null = not configured for this run. */
    public ?array $loginCheck=null;

    /**
     * The coordinator's check after a rollback (CI only, the production client has no credentials): a real POST /login, the logged-in dashboard / and /up after it.
     * A web worker that dies on the login path (seen after the framework swap under one long-lived php -S) fails it. Never prints the password or a cookie.
     */
    public function loginPostCheck():array
    {
        if(!is_array($this->loginCheck))return ['result'=>'NOT_CONFIGURED'];
        $jar=[];$l=self::adminLogin($this->port,(string)$this->loginCheck['login'],(string)$this->loginCheck['password'],$jar);
        $dash=$l['ok']?self::jarGet($this->port,'/',$jar)['status']:null;$up=self::get($this->port,'/up')['status'];
        return ['result'=>$l['ok']&&$dash===200&&$up===200?'PASS':'FAIL','loginStep'=>$l['step'],'loginStatus'=>$l['status'],'dashboard'=>$dash,'up'=>$up];
    }

    private function on(string $name):bool {$f=$this->switches[$name]??null;return is_string($f)&&is_file($f);}

    private function applyHtaccess(array $r):array
    {
        if($this->on('noHtaccess'))return $r;
        foreach(CatalogFixtureWeb::htaccessHeaders($this->htaccess) as $name=>$value)if(isset(self::HTACCESS_KEYS[$name])){
            $k=self::HTACCESS_KEYS[$name];
            // A Content-Type line is never applied to a served static file (a stylesheet must stay text/css): only to a delivered HTML answer.
            if($k==='contentType'&&!str_starts_with(strtolower((string)($r['contentType']??'')),'text/html'))continue;
            $r[$k]=$k==='contentType'?$value:[$value];
        }
        $r['htaccessHeadersApplied']=true;return $r;
    }

    /**
     * Cloudflare Email Address Obfuscation as the edge does it: an address inside an email_off pair is left alone and the pair
     * markers are removed; every other address becomes the protected link plus the __cf_email__ span. $ignorePair=true plays an
     * edge that ignores the pair (negative control). Returns [body, number of addresses rewritten].
     */
    public static function obfuscate(string $html,bool $ignorePair=false):array
    {
        $count=0;$parts=preg_split('~(<!--email_off-->.*?<!--/email_off-->)~s',$html,-1,PREG_SPLIT_DELIM_CAPTURE)?:[$html];
        $rewrite=static function(string $text)use(&$count):string{return (string)preg_replace_callback('~[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}~',static function(array $m)use(&$count):string{$count++;$hex=bin2hex($m[0]);return '<a href="/cdn-cgi/l/email-protection#'.$hex.'"><span class="__cf_email__" data-cfemail="'.$hex.'">[email&#160;protected]</span></a>';},$text);};
        foreach($parts as $i=>$part){
            if(preg_match('~^<!--email_off-->(.*)<!--/email_off-->$~s',$part,$m)===1)$parts[$i]=$ignorePair?$rewrite($m[1]):$m[1];
            else $parts[$i]=$rewrite($part);
        }
        return [implode('',$parts),$count];
    }

    public static function get(int $port,string $target,array $headers=[],?string $post=null,string $method='GET'):array
    {
        $h=MediaWeb::headers();$cookies=[];$location=null;$c=curl_init('http://127.0.0.1:'.$port.$target);
        curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>30,CURLOPT_NOPROXY=>'*',CURLOPT_HTTPHEADER=>array_merge(['Host: cms.ald1n.com','Cache-Control: no-cache'],$headers),
            CURLOPT_HEADERFUNCTION=>static function($x,string $line)use(&$h,&$cookies,&$location):int{MediaWeb::header($h,$line);if(preg_match('/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i',$line,$m))$cookies[$m[1]]=$m[2];if(preg_match('/^Location:\s*(\S+)/i',$line,$m))$location=$m[1];return strlen($line);}]+($post===null?[]:[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$post])+($method==='HEAD'?[CURLOPT_NOBODY=>true]:[]));
        $body=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);$error=curl_errno($c);curl_close($c);
        return MediaWeb::result($error!==0,$status,$h,is_string($body)?$body:'')+['cookies'=>$cookies,'location'=>$location];
    }

    /**
     * CI-only: one request with a cookie jar (name => raw value). The jar is sent as the Cookie header and updated from every Set-Cookie of the answer (an empty or "deleted" value removes the entry).
     * $post is an application/x-www-form-urlencoded body. Nothing is printed; the jar holds the session of the throwaway fixture user and lives in the caller's memory only.
     */
    public static function jarGet(int $port,string $target,array &$jar,?string $post=null,array $extra=[]):array
    {
        $headers=[];if($jar!==[])$headers[]='Cookie: '.implode('; ',array_map(static fn(string $k,string $v):string=>$k.'='.$v,array_keys($jar),$jar));
        if($post!==null)$headers[]='Content-Type: application/x-www-form-urlencoded';
        $r=self::get($port,$target,array_merge($headers,$extra),$post);
        foreach($r['cookies'] as $k=>$v){if($v===''||$v==='deleted')unset($jar[$k]);else $jar[$k]=$v;}
        return $r;
    }

    /** The CSRF token of a delivered page (the value of the first hidden _token input), or null. */
    public static function csrfToken(string $html):?string
    {
        return preg_match('~<input\b[^>]*\bname="_token"[^>]*\bvalue="([A-Za-z0-9]{20,80})"~',$html,$m)===1?$m[1]:null;
    }

    /**
     * CI-only real login: GET /login (session cookie and CSRF token), then POST /login with the throwaway user of the fixture database. The jar is emptied first. Returns the step and the status only,
     * never the password and never a cookie. ok = the POST answered 302 to somewhere that is not the login page.
     */
    public static function adminLogin(int $port,string $login,string $password,array &$jar):array
    {
        $jar=[];$page=self::jarGet($port,'/login',$jar);$token=$page['status']===200?self::csrfToken($page['body']):null;
        if($token===null)return ['ok'=>false,'step'=>'LOGIN_FORM','status'=>$page['status']];
        $r=self::jarGet($port,'/login',$jar,http_build_query(['_token'=>$token,'login'=>$login,'password'=>$password],'','&',PHP_QUERY_RFC3986));
        return ['ok'=>$r['status']===302&&!str_contains((string)$r['location'],'/login'),'step'=>'LOGIN_POST','status'=>$r['status']];
    }

    /**
     * One GET to the loopback server with exactly ONE Host header, the given (forged) one, and no redirect followed: the CI-only proof of the origin pin. Returns
     * status, the Location header and the body. The shipped tool never sends a forged Host (its pinned HTTP client cannot, and Cloudflare rejects it).
     */
    public static function getHost(int $port,string $target,string $host):array
    {
        if(preg_match('/^[a-z0-9.-]{1,80}$/D',$host)!==1)throw new RuntimeException('FIXTURE_FORGED_HOST_SCOPE');
        $location=null;$c=curl_init('http://127.0.0.1:'.$port.$target);
        curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>30,CURLOPT_NOPROXY=>'*',CURLOPT_HTTPHEADER=>['Host: '.$host,'Cache-Control: no-cache'],
            CURLOPT_HEADERFUNCTION=>static function($x,string $line)use(&$location):int{if(preg_match('/^Location:\s*(\S+)/i',$line,$m))$location=$m[1];return strlen($line);}]);
        $body=curl_exec($c);$status=(int)curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
        return ['status'=>$status,'location'=>$location,'body'=>is_string($body)?$body:''];
    }

    /** The fast liveness request of the coordinator after group D (same contract as B1193Web::fastGet): status and transport flag only. */
    public function fastGet(string $path,string $marker,int $timeout):array
    {
        if(preg_match('~^/[A-Za-z0-9/_-]{1,40}$~D',$path)!==1||preg_match('/^[a-f0-9]{1,32}$/D',$marker)!==1)throw new RuntimeException('SMOKE_PATH');
        if($this->on('upFails'))return ['status'=>500,'transport'=>false];
        $r=self::get($this->port,$path.'?ald1n_release_check='.$marker,[],null,'GET');
        return ['status'=>(int)$r['status'],'transport'=>(int)$r['status']===0];
    }

    public function fetch(string $path,array $query,?string $marker,string $method='GET',bool $origin=false,array $headers=[]):array
    {
        $throttled=in_array($path,B1193InstallCoordinator::LEGAL,true)||in_array($path,B1193InstallCoordinator::SHOP,true)||str_starts_with($path,'/katalog/');
        if(!$origin&&$throttled&&$this->on('rate429')){
            $left=trim((string)file_get_contents($this->switches['rate429']));
            if($left==='ALWAYS'||(int)$left>0){if($left!=='ALWAYS')file_put_contents($this->switches['rate429'],(string)((int)$left-1));$h=MediaWeb::headers();$h['retry'][]='3';return $this->applyHtaccess(MediaWeb::result(false,429,$h,'Too Many Attempts.'));}
        }
        // The one request the shared client refuses (no stock key in its allowlist, only If-None-Match as a header): fixed in every byte, as in B1193Web.
        $referer=$headers===['Referer: '.B1193InstallCoordinator::FOREIGN_REFERER]&&$path===B1193InstallCoordinator::CATALOG_PATH&&$query===['stock'=>'x']&&$method==='GET'&&!$origin&&$marker!==null&&preg_match('/^[a-f0-9]{1,32}$/D',$marker)===1;
        $target=$referer?$path.'?'.http_build_query(['stock'=>'x','ald1n_release_check'=>$marker],'','&',PHP_QUERY_RFC3986):LogoCatalogWeb::target($path,$query,$marker);
        if($this->on('upFails')){$h=MediaWeb::headers();return $this->applyHtaccess(MediaWeb::result(false,500,$h,'Server Error'));}
        // B1193 negative case: the forged X-Forwarded-For /up request is answered differently from the plain one (the smoke row of the coordinator must fail).
        if($this->on('xffChangesUp')&&$path==='/up'&&preg_grep('/^X-Forwarded-For:/i',$headers)!==[]){$h=MediaWeb::headers();return $this->applyHtaccess(MediaWeb::result(false,500,$h,'Server Error'));}
        $r=$this->applyHtaccess(self::get($this->port,$target,$headers,null,$method));unset($r['cookies']);
        if($this->on('dropVaryAll')||(!$origin&&$this->on('dropVaryEdge')))$r['vary']=[];
        // The two changed stylesheets as a broken edge would answer them: another content type, or a body that is not the payload (the asset proof of group E refuses both).
        if(array_key_exists($path,B1193InstallCoordinator::ADMIN_CSS_PATHS)&&$r['status']===200){
            if($this->on('cssWrongType'))$r['contentType']='text/plain';
            if($this->on('cssTamperBody'))$r['body'].="\n/* tampered */";
        }
        if($origin)return $r;
        // Production HTML passes the Cloudflare edge, which injects its e-mail decoder and its JavaScript-detections loader and
        // copies a CSP nonce onto them, and which (Email Address Obfuscation ON) rewrites every e-mail address outside an
        // email_off pair into the protected form and removes the pair markers. As in production: the JavaScript-detections loader on
        // every page, the e-mail decoder only on pages where an address was rewritten, so a page carries one or two edge scripts.
        // rogueScript adds a script that is NOT an edge script. edgeKeepsEmailOff plays an edge that ignores the pair.
        if(str_starts_with(strtolower((string)$r['contentType']),'text/html')&&str_contains($r['body'],'</body>')){
            $n=preg_match("/script-src 'nonce-([^']+)'/",implode(' ',$r['csp']),$x)===1?' nonce="'.$x[1].'"':'';
            [$r['body'],$rewritten]=self::obfuscate($r['body'],$this->on('edgeKeepsEmailOff'));
            $inject=($rewritten>0?'<script data-cfasync="false"'.$n.' src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script>':'').'<script'.$n.'>(function(){function c(){var d={};d.innerHTML="window.__CF$cv$params={r:\'a587f2bbac120380\',t:\'MTc5NDM0NDAyMg==\'};";}c();})();</script>';
            if($this->on('rogueScript'))$inject.='<script'.$n.'>window.rogue=1</script>';
            $r['body']=str_replace('</body>',$inject.'</body>',$r['body']);
        }
        if($this->on('dropCsp'))$r['csp']=[];
        if($this->on('dropJsonLd'))$r['body']=(string)preg_replace('~<script type="application/ld\+json">.*?</script>~s','',$r['body']);
        return $r;
    }

    public function probe(string $name,string $token,bool $invalidate,?string $route=null):array
    {
        if(!preg_match('/^ald1n-b1144-[a-f0-9]{48}\.php$/D',$name)||!preg_match('/^[a-f0-9]{64}$/D',$token))throw new RuntimeException('FRESHNESS_PROBE_REQUEST_SCOPE');
        file_put_contents($this->secrets,$name."\n".$token."\n",FILE_APPEND);
        $r=self::get($this->port,'/'.$name,array_merge(['X-Ald1n-Release-Probe: '.$token],$invalidate?['X-Ald1n-Release-Invalidate: YES']:[]));
        if($r['transport']||$r['status']!==200)throw new RuntimeException('FRESHNESS_PROBE_HTTP_UNAVAILABLE');$data=json_decode($r['body'],true,16,JSON_THROW_ON_ERROR);$data['_route']=$this->probeRoute;
        // B1193 statusFalse (count file, or ALWAYS): the answer of a worker whose opcache_get_status() returned false (extension loaded, ini on): no status, no flags.
        if($this->on('statusFalse')){$left=trim((string)file_get_contents($this->switches['statusFalse']));
            if($left==='ALWAYS'||(int)$left>0){if($left!=='ALWAYS')file_put_contents($this->switches['statusFalse'],(string)((int)$left-1));$data=['opcacheEnabled'=>false,'statusAccess'=>false,'scriptsListed'=>false,'restartPending'=>null,'restartInProgress'=>null,'cacheFull'=>null]+$data;}}
        return $data;
    }
}
