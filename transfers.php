<?php
declare(strict_types=1);
require_once __DIR__.'/db.php';
require_once __DIR__.'/platform-links.php';

function recordTransfer(string $platform): void {
    $path = strtolower(trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '', '/'));
    $source = match ($path) {
        'windows','download','audio','7454701' => $path,
        'downloads/dreamaniaplayer-1.3.4-setup-x64.exe' => 'exe',
        default => 'other'
    };
    $placement=$_GET['placement']??null;
    if (is_string($placement) && (PLATFORM_LINKS[$placement][1]??null)===$platform
        && in_array($source,['windows','download'],true)) $source=$placement;
    $day = (new DateTimeImmutable('now',new DateTimeZone('Africa/Casablanca')))->format('Y-m-d');
    DB::getConnection()->prepare('INSERT INTO download_totals (day_key,platform,source_link,transfers)
        VALUES (?,?,?,1) ON CONFLICT(day_key,platform,source_link)
        DO UPDATE SET transfers=download_totals.transfers+1')->execute([$day,$platform,$source]);
}

function serveInstaller(string $file,string $platform): never {
    $method = $_SERVER['REQUEST_METHOD'];
    if (!in_array($method,['GET','HEAD'],true)) {
        header('Allow: GET, HEAD');http_response_code(405);exit;
    }
    $fp = @fopen($file,'rb');
    if (!$fp) {http_response_code(404);exit;}
    $size = fstat($fp)['size'];
    if (!$size) {http_response_code(503);exit;}
    $start=0;
    $end=$size-1;
    while (ob_get_level()) ob_end_clean();
    header('Cache-Control: private, no-store, no-transform');
    header('Accept-Ranges: bytes');
    if ($method==='GET' && isset($_SERVER['HTTP_RANGE']) && !isset($_SERVER['HTTP_IF_RANGE'])) {
        $range=trim($_SERVER['HTTP_RANGE']);
        if (preg_match('/^bytes=([0-9]*)-([0-9]*)$/D',$range,$m) && ($m[1]!=='' || $m[2]!=='')) {
            $start=$m[1]==='' ? max(0,$size-(int)$m[2]) : (int)$m[1];
            if ($m[1]!=='' && $m[2]!=='') $end=min($end,(int)$m[2]);
            if ($start>$end) {
                header("Content-Range: bytes */$size");
                http_response_code(416);exit;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
    }
    $windows=$platform==='windows';
    $name=$windows ? basename($file) : 'DreamaniaPlayer.apk';
    header('Content-Type: '.($windows?'application/octet-stream':'application/vnd.android.package-archive'));
    header('Content-Disposition: attachment; filename="'.$name.'"');
    $remaining=$end-$start+1;
    header('Content-Length: '.$remaining);
    if ($method==='HEAD') exit;
    if (fseek($fp,$start)!==0) {http_response_code(500);exit;}
    while ($remaining>0) {
        $chunk=fread($fp,min(65536,$remaining));
        if ($chunk===false || $chunk==='') break;
        echo $chunk;
        $remaining-=strlen($chunk);
        flush();
        if (connection_aborted()) break;
    }
    fclose($fp);
    if ($remaining===0 && $start===0 && $end===$size-1 && !connection_aborted()
        && !preg_match('/prefetch/i',($_SERVER['HTTP_PURPOSE']??'').($_SERVER['HTTP_SEC_PURPOSE']??''))) {
        ini_set('display_errors','0');
        try { recordTransfer($platform); }
        catch (Throwable $e) {error_log('Download counter unavailable');}
    }
    exit;
}
