<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/lib.php';
ob_start(static function (string $html): string {
    $html = str_replace('<i></i>POVents', '<img src="assets/povents-logo.png?v=5" alt="POVents">', $html);
    $html = str_replace('<span class="brand"><img src="assets/povents-logo.png?v=5" alt="POVents"></span>', '<span class="brand"><img src="assets/povents-logo-dark.png?v=5" alt="POVents"></span>', $html);
    $html = str_replace('<footer class="shell section muted">POVents', '<footer class="shell section muted"><img class="footer-logo" src="assets/povents-logo.png?v=5" alt="POVents">', $html);
    $html = str_replace('<section class="card" style="text-align:center;color:#17231f"><div class="eyebrow">', '<section class="card" style="text-align:center;color:#17231f"><img class="message-logo" src="assets/povents-logo.png?v=5" alt="POVents"><div class="eyebrow">', $html);
    if (str_contains($html, 'action="?action=login"')) {
        $html = str_replace('<label for="email">Email address</label><input id="email" name="email" type="email"', '<label for="email">Email or admin username</label><input id="email" name="email" type="text"', $html);
    }
    if (str_contains($html, 'action="?action=register"')) {
        $html = str_replace('>Continue to plan</button>', '>Send verification code</button>', $html);
        $html = str_replace('<input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div><input type="hidden"', '<input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"></div><div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div><input type="hidden"', $html);
    }
    if (($currentUser = user()) && is_admin($currentUser)) {
        $html = preg_replace('~<span>Event passes</span><strong>.*?</strong>~', '<span>Admin access</span><strong>Unlimited</strong>', $html, 1) ?? $html;
    }
    $html = str_replace(['Your Creator plan activates automatically','Check my plan'], ['Your event pass is added automatically','Check my event passes'], $html);
    if (isset($_GET['token'])) {
        $albumNotice = '<strong>Save your photo album:</strong> The earliest photos expire $1 and will be permanently erased. Create the photo album at least once before this deadline so a saved album remains available after the original images are deleted. <a class="album-notice-create" href="#gallery-download"><strong>Create Photo Album now</strong></a>';
        $html = preg_replace('~<strong>7-day storage:</strong> The earliest photos expire (.*?)\. Download originals before they are permanently erased\.~', $albumNotice, $html, 1) ?? $html;
    }
    $html = str_replace(['assets/app.js?v=4','assets/app.js?v=5','assets/app.js?v=6','assets/app.js?v=7','assets/app.js?v=8','assets/app.js?v=9','assets/app.js?v=10','assets/app.js?v=11','assets/app.js?v=12','assets/app.js?v=13','assets/app.js?v=14','assets/app.js?v=15','assets/app.js?v=16','assets/app.js?v=17','assets/app.js?v=18'], 'assets/app.js?v=24', $html);
    $html = str_replace(['assets/responsive.css?v=15','assets/responsive.css?v=16','assets/responsive.css?v=17','assets/responsive.css?v=18'], 'assets/responsive.css?v=19', $html);
    $html = str_replace(['assets/style.css"','assets/style.css?v=4"'], 'assets/style.css?v=5"', $html);
    if (str_contains($html, '<body class="camera-page">')) $html = str_replace('</head>', '<link rel="stylesheet" href="assets/camera-orientation.css?v=3"></head>', $html);
    $html = str_replace(
        ['<article class="feature"><div class="number">1</div>','<article class="feature"><div class="number">2</div>','<article class="feature"><div class="number">3</div>'],
        ['<article class="feature feature-create"><div class="feature-top"><div class="number"><span>Step</span>1</div><div class="feature-icon" aria-hidden="true"><i></i></div></div>','<article class="feature feature-scan"><div class="feature-top"><div class="number"><span>Step</span>2</div><div class="feature-icon" aria-hidden="true"><i></i></div></div>','<article class="feature feature-gallery"><div class="feature-top"><div class="number"><span>Step</span>3</div><div class="feature-icon" aria-hidden="true"><i></i></div></div>'],
        $html
    );
    if (str_contains($html, 'id="guest-link"') && isset($_GET['token']) && ($currentUser = user())) {
        $currentEvent = event_for_owner_token((string)$_GET['token'], (int)$currentUser['id']);
        $eventId = (int)($currentEvent['id'] ?? 0);
        $eventTitle = htmlspecialchars((string)($currentEvent['title'] ?? ''), ENT_QUOTES, 'UTF-8');
        $eventDate = !empty($currentEvent['event_date']) ? date('F j, Y', strtotime((string)$currentEvent['event_date'])) : '';
        $eventTime = !empty($currentEvent['start_time']) ? date('g:i A', strtotime((string)$currentEvent['start_time'])).' – '.date('g:i A', strtotime((string)$currentEvent['end_time'])) : '';
        $reelsAllowed = max(0, (int)($currentEvent['reels_allowed'] ?? 3));
        $reelsCreated = min($reelsAllowed, max(0, (int)($currentEvent['reels_created'] ?? 0)));
        $downloadButton = '<p class="event-downloads"><button class="button light presentation-qr-create" type="button" data-event-id="'.$eventId.'" data-event-title="'.$eventTitle.'" data-event-date="'.htmlspecialchars($eventDate,ENT_QUOTES,'UTF-8').'" data-event-time="'.htmlspecialchars($eventTime,ENT_QUOTES,'UTF-8').'" data-event-finished="'.(event_day_status($currentEvent) === 'finished' ? '1' : '0').'" data-reels-created="'.$reelsCreated.'" data-reels-allowed="'.$reelsAllowed.'" data-reels-unlimited="'.(int)($currentEvent['reels_unlimited'] ?? 0).'" data-reel-duration="'.(int)($currentEvent['reel_duration_seconds'] ?? 30).'" data-reel-images="'.(int)($currentEvent['reel_image_count'] ?? 20).'">Create Presentation QR</button></p>';
        $html = preg_replace('~(<div class="copyline">.*?</div>)~s', '$1'.$downloadButton, $html, 1) ?? $html;
        if (is_admin($currentUser) && preg_match('~<div class="event-admin-danger">\s*(<button[^>]*data-delete-event-open[^>]*>.*?</button>)\s*</div>~s', $html, $deleteMatch)) {
            $deleteButton = $deleteMatch[1];
            $html = str_replace($deleteMatch[0], '', $html);
            $html = preg_replace_callback(
                '~(<div class="dash-head">.*?</div>)(<strong>\d+ photos</strong>)(</div><section class="card qr-panel">)~s',
                static fn(array $match): string => $match[1].'<div class="event-heading-actions">'.$match[2].$deleteButton.'</div>'.$match[3],
                $html,
                1
            ) ?? $html;
        }
        if (is_file(album_storage_path($eventId)) && !str_contains($html, 'class="gallery"')) {
            $archivedAlbum = '<section class="card archived-album"><div><div class="eyebrow">Saved event album</div><h2>Photo album archive</h2><p class="muted">The original event photos have expired. Your last generated offline album remains available.</p></div><div class="actions"><a class="button" href="?action=download_photo_album&amp;event_id='.$eventId.'">Download photo album</a><button class="button light album-share" type="button" data-event-id="'.$eventId.'">Copy shareable album link</button></div></section>';
            $html = preg_replace('~<div class="empty">No photos yet\..*?</div>~s', $archivedAlbum, $html, 1) ?? $html;
        }
        $albumLibrary=album_job_section_html($currentEvent);
        $html=preg_replace('~</section></main>~', '</section>'.$albumLibrary.'</main>', $html, 1)??$html;
    }
    return str_replace(
        ['</head>','</body>'],
        ['<link rel="icon" type="image/png" sizes="32x32" href="assets/favicon-32.png?v=1"><link rel="icon" type="image/png" sizes="16x16" href="assets/favicon-16.png?v=1"><link rel="icon" type="image/png" sizes="192x192" href="assets/favicon-192.png?v=1"><link rel="shortcut icon" href="assets/favicon.ico?v=1"><link rel="apple-touch-icon" sizes="180x180" href="assets/apple-touch-icon.png?v=1"><link rel="stylesheet" href="assets/responsive.css?v=23"><link rel="stylesheet" href="assets/hero.css?v=1"><link rel="stylesheet" href="assets/dashboard.css?v=2"><link rel="stylesheet" href="assets/reel.css?v=2"><link rel="stylesheet" href="assets/how.css?v=1"><link rel="stylesheet" href="assets/admin.css?v=1"><link rel="stylesheet" href="assets/voucher.css?v=1"><link rel="stylesheet" href="assets/toast.css?v=1"><link rel="stylesheet" href="assets/event-admin.css?v=2"></head>','<script src="assets/toast.js?v=1"></script><script src="assets/reel.js?v=4"></script><script src="assets/gallery.js?v=24"></script><script src="assets/presentation-qr.js?v=2"></script><script src="assets/event-admin.js?v=2"></script></body>'],
        $html
    );
});

$page = $_GET['page'] ?? 'home';
$action = $_GET['action'] ?? '';

if ($action === 'download_event_qr') {
    $u = require_user();
    $event = event_for_owner((int)($_GET['event_id'] ?? 0), (int)$u['id']);
    if (!$event) { http_response_code(404); exit('Event not found.'); }
    $backgroundDataUri = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        try { $backgroundDataUri = presentation_background_upload_data_uri($_FILES['qr_background'] ?? []); }
        catch (Throwable $e) { http_response_code(400); exit($e->getMessage()); }
    }
    download_event_qr($event, url('?page=capture&token='.$event['token']), $backgroundDataUri);
}
if ($action === 'download_photo_album') {
    $u = require_user();
    $event = event_for_owner((int)($_GET['event_id'] ?? 0), (int)$u['id']);
    if (!$event) { http_response_code(404); exit('Event not found.'); }
    if ((int)($event['photo_albums_allowed']??1) < 1) { http_response_code(403); exit('Photo albums are not included with this event plan.'); }
    $coverDataUri=null;
    if($_SERVER['REQUEST_METHOD']==='POST'){
        check_csrf();
        if(event_day_status($event)!=='finished'){http_response_code(409);exit('Photo albums can only be created after the event has finished.');}
        try{$coverDataUri=album_cover_upload_data_uri($_FILES['album_cover']??[]);}
        catch(Throwable $e){http_response_code(400);exit($e->getMessage());}
    }
    download_photo_album($event,false,$coverDataUri);
}
if ($action === 'album_job_status') {
    header('Content-Type: application/json');$u=require_user();$event=event_for_owner((int)($_GET['event_id']??0),(int)$u['id']);
    if(!$event){http_response_code(404);echo json_encode(['error'=>'Event not found.']);exit;}
    $job=album_job_for_event((int)$event['id']);echo json_encode(['job'=>$job],JSON_UNESCAPED_SLASHES);exit;
}
if ($action === 'slideshow_photos') {
    header('Content-Type: application/json');
    header('Cache-Control: private, no-store');
    $u=require_user();$event=event_for_owner((int)($_GET['event_id']??0),(int)$u['id']);
    if(!$event){http_response_code(404);echo json_encode(['error'=>'Event not found.']);exit;}
    $s=db()->prepare('SELECT file_name FROM photos WHERE event_id=? AND expires_at>NOW() ORDER BY created_at DESC,id DESC');$s->execute([$event['id']]);
    $photos=[];foreach($s->fetchAll(PDO::FETCH_COLUMN) as $fileName){$fileName=basename((string)$fileName);if(is_file(__DIR__.'/uploads/'.$event['id'].'/'.$fileName))$photos[]='uploads/'.(int)$event['id'].'/'.rawurlencode($fileName);}
    echo json_encode(['photos'=>$photos],JSON_UNESCAPED_SLASHES);exit;
}
if ($action === 'download_album_volume') {
    $u=require_user();$event=event_for_owner((int)($_GET['event_id']??0),(int)$u['id']);$volumeNumber=max(1,(int)($_GET['volume']??0));$job=$event?album_job_for_event((int)$event['id']):null;
    $volume=$job?array_values(array_filter($job['volumes'],static fn(array $item):bool=>(int)$item['volume_number']===$volumeNumber&&$item['status']==='ready')):[];$path=$event&&$volume?album_volume_path((int)$event['id'],$volumeNumber):'';
    if(!$event||!$volume||!is_file($path)){http_response_code(404);exit('Album volume not found.');}
    if(ob_get_level())ob_end_clean();$base=preg_replace('/[^A-Za-z0-9_-]+/','-',trim((string)$event['title']));header('Content-Type: text/html; charset=UTF-8');header('Content-Disposition: attachment; filename="'.$base.'-album-'.str_pad((string)$volumeNumber,2,'0',STR_PAD_LEFT).'.html"');header('Content-Length: '.filesize($path));header('Cache-Control: private, no-store');readfile($path);exit;
}
if ($action === 'download_all_albums') {
    $u=require_user();$event=event_for_owner((int)($_GET['event_id']??0),(int)$u['id']);$job=$event?album_job_for_event((int)$event['id']):null;
    if(!$event||!$job||$job['status']!=='completed'){http_response_code(409);exit('The complete album set is not ready yet.');}if(!class_exists('ZipArchive')){http_response_code(500);exit('ZIP downloads are not enabled on this server.');}
    $temporary=tempnam(sys_get_temp_dir(),'pov-albums-');if($temporary===false){http_response_code(500);exit('The album ZIP could not be prepared.');}unlink($temporary);$zipPath=$temporary.'.zip';$zip=new ZipArchive();if($zip->open($zipPath,ZipArchive::CREATE)!==true){http_response_code(500);exit('The album ZIP could not be created.');}
    $base=preg_replace('/[^A-Za-z0-9_-]+/','-',trim((string)$event['title']));foreach($job['volumes'] as $volume){$path=album_volume_path((int)$event['id'],(int)$volume['volume_number']);if($volume['status']==='ready'&&is_file($path))$zip->addFile($path,$base.'-album-'.str_pad((string)$volume['volume_number'],2,'0',STR_PAD_LEFT).'.html');}$zip->close();
    if(ob_get_level())ob_end_clean();header('Content-Type: application/zip');header('Content-Disposition: attachment; filename="'.$base.'-photo-albums.zip"');header('Content-Length: '.filesize($zipPath));header('Cache-Control: private, no-store');readfile($zipPath);unlink($zipPath);exit;
}
if ($action === 'shared_album_link') {
    header('Content-Type: application/json');
    $u = require_user();
    $event = event_for_owner((int)($_GET['event_id'] ?? 0), (int)$u['id']);
    if (!$event) { http_response_code(404); echo json_encode(['error'=>'Event not found.']); exit; }
    echo json_encode(['url'=>shared_album_url($event)], JSON_UNESCAPED_SLASHES); exit;
}
if ($action === 'download_shared_album') {
    $eventId = (int)($_GET['event_id'] ?? 0); $expires = (int)($_GET['expires'] ?? 0); $signature = (string)($_GET['signature'] ?? '');
    $s = db()->prepare('SELECT * FROM events WHERE id=? AND is_active=1'); $s->execute([$eventId]); $event = $s->fetch();
    $savedAlbum = $event ? album_storage_path((int)$event['id']) : '';
    if (!$event || !hash_equals(shared_album_signature($event, $expires), $signature) || ($expires < time() && !is_file($savedAlbum))) { http_response_code(410); exit('This shared photo album link is invalid or has expired.'); }
    download_photo_album($event, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'upload') {
        header('Content-Type: application/json');
        try {
            check_csrf();
            $token = preg_replace('/[^a-f0-9]/', '', $_POST['token'] ?? '');
            $s = db()->prepare('SELECT * FROM events WHERE token=? AND is_active=1'); $s->execute([$token]);
            $event = $s->fetch();
            if (!$event) throw new RuntimeException('This event is no longer accepting photos.');
            if (event_day_status($event) !== 'open') throw new RuntimeException('This event camera is only available on the event date.');
            $sessionId = $_SESSION['capture'][$token] ?? null;
            if (!$sessionId) throw new RuntimeException('Capture session expired. Reload the page.');
            db()->beginTransaction();
            $s = db()->prepare('SELECT * FROM capture_sessions WHERE id=? AND event_id=? AND expires_at>NOW() FOR UPDATE');
            $s->execute([$sessionId, $event['id']]); $captureSession = $s->fetch();
            $photoLimit=max(1,(int)($event['max_photos_per_session'] ?? cfg('max_photos_per_session')));
            if (!$captureSession || (int)$captureSession['photo_count'] >= $photoLimit) throw new RuntimeException('You have reached the photo limit for this scan.');
            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('The photo could not be uploaded.');
            if ($_FILES['photo']['size'] > cfg('max_upload_bytes')) throw new RuntimeException('That photo exceeds the 1.5 MB limit.');
            $info = new finfo(FILEINFO_MIME_TYPE); $mime = $info->file($_FILES['photo']['tmp_name']);
            if (!in_array($mime, ['image/jpeg','image/png','image/webp'], true)) throw new RuntimeException('Only camera images are accepted.');
            $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime];
            $dir = __DIR__ . '/uploads/' . $event['id'];
            if (!is_dir($dir) && !mkdir($dir, 0755, true)) throw new RuntimeException('Storage is not writable.');
            $name = date('Ymd-His') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Could not save the photo.');
            $expiresAt = $event['event_date']
                ? (new DateTimeImmutable($event['event_date'] . ' 23:59:59'))->modify('+' . (int)($event['photo_retention_days'] ?? cfg('photo_retention_days')) . ' days')->format('Y-m-d H:i:s')
                : (new DateTimeImmutable())->modify('+' . (int)($event['photo_retention_days'] ?? cfg('photo_retention_days')) . ' days')->format('Y-m-d H:i:s');
            $s = db()->prepare('INSERT INTO photos(event_id,capture_session_id,file_name,mime_type,file_size,expires_at) VALUES(?,?,?,?,?,?)');
            $s->execute([$event['id'],$sessionId,$name,$mime,$_FILES['photo']['size'],$expiresAt]);
            db()->prepare('UPDATE capture_sessions SET photo_count=photo_count+1 WHERE id=?')->execute([$sessionId]);
            $remaining = $photoLimit - ((int)$captureSession['photo_count'] + 1);
            db()->commit();
            echo json_encode(['ok'=>true,'remaining'=>$remaining,'url'=>'uploads/'.$event['id'].'/'.$name]); exit;
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            http_response_code(400); echo json_encode(['error'=>$e->getMessage()]); exit;
        }
    }
    check_csrf();
    if ($action === 'create_album_job') {
        header('Content-Type: application/json');$u=require_user();$event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);
        if(!$event){http_response_code(404);echo json_encode(['error'=>'Event not found.']);exit;}if((int)($event['photo_albums_allowed']??1)<1){http_response_code(403);echo json_encode(['error'=>'Photo albums are not included with this event plan.']);exit;}
        if(event_day_status($event)!=='finished'){http_response_code(409);echo json_encode(['error'=>'Photo albums can only be created after the event has finished.']);exit;}
        try{$cover=album_cover_upload_data_uri($_FILES['album_cover']??[]);$job=queue_album_job($event,$cover);echo json_encode(['ok'=>true,'job'=>$job]);}
        catch(Throwable $e){http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);}exit;
    }
    if ($action === 'process_album_job') {
        header('Content-Type: application/json');$u=require_user();$event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);if(!$event){http_response_code(404);echo json_encode(['error'=>'Event not found.']);exit;}
        process_album_jobs(1,(int)$event['id']);echo json_encode(['job'=>album_job_for_event((int)$event['id'])]);exit;
    }
    if ($action === 'delete_photo') {
        $wantsJson=str_contains($_SERVER['HTTP_ACCEPT']??'','application/json') || ($_SERVER['HTTP_X_REQUESTED_WITH']??'')==='XMLHttpRequest';
        $u=require_user(); $event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);
        if (!$event) { http_response_code(404); if($wantsJson){header('Content-Type: application/json');echo json_encode(['error'=>'Event not found.']);exit;} exit('Event not found.'); }
        $fileName=basename((string)($_POST['file_name']??''));
        db()->beginTransaction();
        try {
            $s=db()->prepare('SELECT id,file_name FROM photos WHERE event_id=? AND file_name=? FOR UPDATE');
            $s->execute([$event['id'],$fileName]); $photo=$s->fetch();
            if (!$photo) throw new RuntimeException('That photo is no longer available.');
            $savedAlbum=album_storage_path((int)$event['id']);
            if (is_file($savedAlbum) && !unlink($savedAlbum)) throw new RuntimeException('The saved album could not be invalidated. Please try again.');
            clear_album_volume_files((int)$event['id']);delete_album_job_records((int)$event['id']);
            $path=__DIR__.'/uploads/'.$event['id'].'/'.basename($photo['file_name']);
            if (is_file($path) && !unlink($path)) throw new RuntimeException('The photo file could not be erased from the server.');
            db()->prepare('DELETE FROM photos WHERE id=?')->execute([$photo['id']]);
            db()->commit();
            $remaining=db()->prepare('SELECT COUNT(*) FROM photos WHERE event_id=? AND expires_at>NOW()');
            $remaining->execute([$event['id']]); $remainingCount=(int)$remaining->fetchColumn();
            if($wantsJson){header('Content-Type: application/json');echo json_encode(['ok'=>true,'remaining_count'=>$remainingCount]);exit;}
            flash('success','The photo was permanently deleted. Download the photo album again to create an updated saved copy.');
        } catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            if($wantsJson){header('Content-Type: application/json');http_response_code(400);echo json_encode(['error'=>$e->getMessage()]);exit;}
            flash('error',$e->getMessage());
        }
        go(organizer_event_url($event));
    }
    if ($action === 'claim_reel') {
        header('Content-Type: application/json');
        $u=require_user(); $event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);
        if(!$event){http_response_code(404);echo json_encode(['error'=>'Event not found.']);exit;}
        $claim=db()->prepare('UPDATE events SET reels_created=reels_created+1 WHERE id=? AND user_id=? AND (reels_unlimited=1 OR reels_created<reels_allowed)');
        $claim->execute([$event['id'],$u['id']]);
        if($claim->rowCount()!==1){http_response_code(409);echo json_encode(['error'=>'All included reels for this event have already been created.']);exit;}
        $remaining=db()->prepare('SELECT IF(reels_unlimited=1,-1,GREATEST(0,reels_allowed-reels_created)) FROM events WHERE id=?');$remaining->execute([$event['id']]);
        echo json_encode(['ok'=>true,'remaining'=>(int)$remaining->fetchColumn()]);exit;
    }
    if ($action === 'download_zip') {
        $u=require_user(); $event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);
        if (!$event) { http_response_code(404); exit('Event not found.'); }
        $allPhotos = ($_POST['all_photos'] ?? '') === '1';
        $requested=array_values(array_unique(array_filter(array_map('basename',$_POST['files']??[]))));
        if (!$allPhotos && !$requested) { flash('error','Select at least one photo to download.'); go(organizer_event_url($event)); }
        if (!class_exists('ZipArchive')) { flash('error','ZIP downloads are not enabled on this server.'); go(organizer_event_url($event)); }
        if ($allPhotos) {
            $s=db()->prepare('SELECT file_name FROM photos WHERE event_id=? AND expires_at>NOW() ORDER BY created_at ASC');
            $s->execute([$event['id']]);
        } else {
            $placeholders=implode(',',array_fill(0,count($requested),'?'));
            $s=db()->prepare("SELECT file_name FROM photos WHERE event_id=? AND expires_at>NOW() AND file_name IN ($placeholders)");
            $s->execute(array_merge([$event['id']],$requested));
        }
        $files=$s->fetchAll(PDO::FETCH_COLUMN);
        if (!$files) { flash('error','The selected photos are no longer available.'); go(organizer_event_url($event)); }
        $zipPath=tempnam(sys_get_temp_dir(),'povents-'); $zip=new ZipArchive();
        if ($zip->open($zipPath,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true) { @unlink($zipPath); http_response_code(500); exit('Could not create ZIP file.'); }
        foreach($files as $file){$path=__DIR__.'/uploads/'.$event['id'].'/'.basename($file);if(is_file($path))$zip->addFile($path,basename($file));}
        $zip->close(); $downloadName=preg_replace('/[^A-Za-z0-9_-]+/','-',trim($event['title'])).'-photos.zip';
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="'.$downloadName.'"'); header('Content-Length: '.filesize($zipPath)); header('Cache-Control: no-store');
        readfile($zipPath); @unlink($zipPath); exit;
    }
    if ($action === 'register') {
        $name = trim($_POST['name'] ?? ''); $email = strtolower(trim($_POST['email'] ?? '')); $password = $_POST['password'] ?? ''; $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        if (strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) { flash('error','Use a valid name, email, and a password of at least 8 characters.'); go('?page=register'); }
        if (!hash_equals($password, $passwordConfirmation)) { flash('error','The passwords do not match. Please try again.'); go('?page=register'); }
        $s=db()->prepare('SELECT id FROM users WHERE email=?'); $s->execute([$email]);
        if ($s->fetchColumn()) { flash('error','That email is already registered.'); go('?page=register'); }
        $otp=(string)random_int(100000,999999);
        try { send_registration_otp($name,$email,$otp); }
        catch(Throwable $e) { unset($_SESSION['pending_registration']); flash('error',$e->getMessage()); go('?page=register'); }
        $_SESSION['pending_registration']=['name'=>$name,'email'=>$email,'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'otp_hash'=>password_hash($otp,PASSWORD_DEFAULT),'expires_at'=>time()+600,'attempts'=>0,'last_sent_at'=>time()];
        go('?page=verify-registration');
    }
    if ($action === 'verify_registration') {
        $pending=$_SESSION['pending_registration']??null; $otp=preg_replace('/\D/','',$_POST['otp']??'');
        if (!$pending || (int)$pending['expires_at']<time()) { unset($_SESSION['pending_registration']); flash('error','Your verification code expired. Please register again.'); go('?page=register'); }
        $pending['attempts']=(int)$pending['attempts']+1; $_SESSION['pending_registration']=$pending;
        if ($pending['attempts']>5) { unset($_SESSION['pending_registration']); flash('error','Too many incorrect attempts. Please register again.'); go('?page=register'); }
        if (strlen($otp)!==6 || !password_verify($otp,$pending['otp_hash'])) { flash('error','That verification code is incorrect.'); go('?page=verify-registration'); }
        try {
            $s=db()->prepare('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)'); $s->execute([$pending['name'],$pending['email'],$pending['password_hash']]);
            $userId=(int)db()->lastInsertId(); unset($_SESSION['pending_registration']); session_regenerate_id(true); refresh_user($userId); go('?page=dashboard');
        } catch(PDOException $e) { unset($_SESSION['pending_registration']); flash('error','That email is already registered.'); go('?page=login'); }
    }
    if ($action === 'resend_registration_otp') {
        $pending=$_SESSION['pending_registration']??null;
        if (!$pending || (int)$pending['expires_at']<time()) { unset($_SESSION['pending_registration']); flash('error','Your registration session expired. Please start again.'); go('?page=register'); }
        if (time()-(int)$pending['last_sent_at']<60) { flash('error','Please wait one minute before requesting another code.'); go('?page=verify-registration'); }
        $otp=(string)random_int(100000,999999);
        try { send_registration_otp($pending['name'],$pending['email'],$otp); }
        catch(Throwable $e) { flash('error',$e->getMessage()); go('?page=verify-registration'); }
        $pending['otp_hash']=password_hash($otp,PASSWORD_DEFAULT); $pending['expires_at']=time()+600; $pending['attempts']=0; $pending['last_sent_at']=time(); $_SESSION['pending_registration']=$pending;
        flash('success','A new verification code was sent.'); go('?page=verify-registration');
    }
    if ($action === 'forgot_password') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { flash('error','Enter a valid email address.'); go('?page=forgot-password'); }
        $s = db()->prepare('SELECT id,name,email FROM users WHERE email=? LIMIT 1'); $s->execute([$email]); $account = $s->fetch();
        $otp = (string)random_int(100000,999999);
        if ($account) {
            try { send_password_reset_otp((string)$account['name'], (string)$account['email'], $otp); }
            catch (Throwable $e) { unset($_SESSION['pending_password_reset']); flash('error',$e->getMessage()); go('?page=forgot-password'); }
        }
        $_SESSION['pending_password_reset'] = ['user_id'=>(int)($account['id']??0),'name'=>(string)($account['name']??'POVents user'),'email'=>$email,'otp_hash'=>password_hash($otp,PASSWORD_DEFAULT),'expires_at'=>time()+600,'attempts'=>0,'last_sent_at'=>time(),'verified_at'=>null];
        go('?page=verify-password-reset');
    }
    if ($action === 'verify_password_reset') {
        $pending = $_SESSION['pending_password_reset'] ?? null; $otp = preg_replace('/\D/','',$_POST['otp'] ?? '');
        if (!$pending || (int)$pending['expires_at'] < time()) { unset($_SESSION['pending_password_reset']); flash('error','Your password reset code expired. Please start again.'); go('?page=forgot-password'); }
        $pending['attempts'] = (int)$pending['attempts'] + 1; $_SESSION['pending_password_reset'] = $pending;
        if ($pending['attempts'] > 5) { unset($_SESSION['pending_password_reset']); flash('error','Too many incorrect attempts. Please start again.'); go('?page=forgot-password'); }
        if ((int)$pending['user_id'] < 1 || strlen($otp) !== 6 || !password_verify($otp,$pending['otp_hash'])) { flash('error','That verification code is incorrect.'); go('?page=verify-password-reset'); }
        $pending['verified_at'] = time(); unset($pending['otp_hash']); $_SESSION['pending_password_reset'] = $pending; go('?page=reset-password');
    }
    if ($action === 'resend_password_reset_otp') {
        $pending = $_SESSION['pending_password_reset'] ?? null;
        if (!$pending || (int)$pending['expires_at'] < time()) { unset($_SESSION['pending_password_reset']); flash('error','Your password reset session expired. Please start again.'); go('?page=forgot-password'); }
        if (time() - (int)$pending['last_sent_at'] < 60) { flash('error','Please wait one minute before requesting another code.'); go('?page=verify-password-reset'); }
        $otp = (string)random_int(100000,999999);
        if ((int)$pending['user_id'] > 0) {
            try { send_password_reset_otp((string)$pending['name'], (string)$pending['email'], $otp); }
            catch (Throwable $e) { flash('error',$e->getMessage()); go('?page=verify-password-reset'); }
        }
        $pending['otp_hash'] = password_hash($otp,PASSWORD_DEFAULT); $pending['expires_at'] = time()+600; $pending['attempts'] = 0; $pending['last_sent_at'] = time(); $pending['verified_at'] = null; $_SESSION['pending_password_reset'] = $pending;
        flash('success','If that email is registered, a new verification code was sent.'); go('?page=verify-password-reset');
    }
    if ($action === 'reset_password') {
        $pending = $_SESSION['pending_password_reset'] ?? null; $password = $_POST['password'] ?? ''; $confirmation = $_POST['password_confirmation'] ?? '';
        if (!$pending || (int)($pending['user_id']??0) < 1 || empty($pending['verified_at']) || time()-(int)$pending['verified_at'] > 900) { unset($_SESSION['pending_password_reset']); flash('error','Your verified reset session expired. Please start again.'); go('?page=forgot-password'); }
        if (strlen($password) < 8) { flash('error','Use a password of at least 8 characters.'); go('?page=reset-password'); }
        if (!hash_equals($password,$confirmation)) { flash('error','The passwords do not match.'); go('?page=reset-password'); }
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),(int)$pending['user_id']]);
        unset($_SESSION['pending_password_reset']); session_regenerate_id(true); flash('success','Your password has been changed. You can now log in.'); go('?page=login');
    }
    if ($action === 'login') {
        $identifier=strtolower(trim($_POST['email'] ?? ''));
        if ($identifier === 'admin') { $s=db()->query('SELECT * FROM users WHERE is_admin=1 ORDER BY id ASC LIMIT 1'); $u=$s->fetch(); }
        else { $s=db()->prepare('SELECT * FROM users WHERE email=?'); $s->execute([$identifier]); $u=$s->fetch(); }
        if (!$u || !password_verify($_POST['password'] ?? '', $u['password_hash'])) { flash('error','Email or password is incorrect.'); go('?page=login'); }
        refresh_user((int)$u['id']); go('?page=dashboard');
    }
    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'=>time()-42000,'path'=>$cookie['path'],'domain'=>$cookie['domain'],
                'secure'=>$cookie['secure'],'httponly'=>$cookie['httponly'],'samesite'=>'Lax',
            ]);
        }
        session_destroy();
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        go('?');
    }
    if ($action === 'subscribe') {
        $u=require_user();
        if (is_admin($u)) go('?page=dashboard');
        $plan=pricing_plan((int)($_POST['plan_id']??0),true);
        if(!$plan){flash('error','Choose an available pricing plan.');go('?page=subscribe');}
        if (local_payment_bypass()) {
            db()->beginTransaction();
            db()->prepare('INSERT INTO user_plan_credits(user_id,pricing_plan_id,credits) VALUES(?,?,?) ON DUPLICATE KEY UPDATE credits=credits+VALUES(credits)')->execute([$u['id'],$plan['id'],$plan['passes_per_purchase']]);
            db()->prepare("UPDATE users SET subscription_status='active',event_credits=event_credits+?,subscription_ends_at=NULL WHERE id=?")->execute([$plan['passes_per_purchase'],$u['id']]);
            db()->commit();
            refresh_user((int)$u['id']);
            flash('success','Local test passes added. No payment was charged.');
            go('?page=dashboard');
        }
        try {
            $reference='povents-user-'.$u['id'].'-'.bin2hex(random_bytes(5));
            $result=paymongo('POST','checkout_sessions',['data'=>['attributes'=>[
                'billing'=>['name'=>$u['name'],'email'=>$u['email']],
                'line_items'=>[['currency'=>'PHP','amount'=>(int)$plan['price_centavos'],'name'=>$plan['name'],'quantity'=>1]],
                'payment_method_types'=>['qrph'],
                'description'=>(string)($plan['description']?:'Create events and collect every guest perspective.'),
                'reference_number'=>$reference,
                'success_url'=>url('?page=payment-return'),
                'cancel_url'=>url('?page=subscribe'),
                'send_email_receipt'=>true,
                'show_description'=>true,
                'show_line_items'=>true,
            ]]]);
            $checkout=$result['data']; db()->prepare('INSERT INTO payments(user_id,pricing_plan_id,checkout_id,amount) VALUES(?,?,?,?)')->execute([$u['id'],$plan['id'],$checkout['id'],$plan['price_centavos']]);
            go($checkout['attributes']['checkout_url']);
        } catch(Throwable $e) { flash('error','Payment checkout is temporarily unavailable. Check your PayMongo configuration.'); go('?page=subscribe'); }
    }
    if ($action === 'create_event') {
        $u=require_user(); if (!active_subscription($u)) go('?page=subscribe');
        $title=trim($_POST['title'] ?? ''); if (strlen($title)<3) { flash('error','Give your event a name.'); go('?page=new-event'); }
        $eventDate=$_POST['event_date'] ?? '';
        $parsedDate=DateTimeImmutable::createFromFormat('!Y-m-d',$eventDate);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $eventDate) { flash('error','Choose a valid event date.'); go('?page=new-event'); }
        $startTime=$_POST['start_time'] ?? ''; $endTime=$_POST['end_time'] ?? '';
        $startParsed=DateTimeImmutable::createFromFormat('!H:i',$startTime); $endParsed=DateTimeImmutable::createFromFormat('!H:i',$endTime);
        if (!$startParsed || !$endParsed || $startParsed->format('H:i')!==$startTime || $endParsed->format('H:i')!==$endTime || $endTime<=$startTime) { flash('error','Choose valid event times. The end time must be later than the start time.'); go('?page=new-event'); }
        $plan=pricing_plan((int)($_POST['plan_id']??0),is_admin($u));
        if(!$plan){flash('error','Choose an available plan for this event.');go('?page=new-event');}
        db()->beginTransaction();
        if (!is_admin($u)) {
            $credit=db()->prepare('SELECT credits FROM user_plan_credits WHERE user_id=? AND pricing_plan_id=? AND credits>0 FOR UPDATE');
            $credit->execute([$u['id'],$plan['id']]);
            if ($credit->fetchColumn() === false) { db()->rollBack(); go('?page=subscribe'); }
        }
        $eventToken=bin2hex(random_bytes(16));
        $s=db()->prepare('INSERT INTO events(user_id,title,event_date,start_time,end_time,location,token,pricing_plan_id,plan_name,max_guest_scans,max_photos_per_session,photo_retention_days,reels_allowed,reels_unlimited,photo_albums_allowed,reel_duration_seconds,reel_image_count) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $s->execute([$u['id'],$title,$eventDate,$startTime.':00',$endTime.':00',trim($_POST['location'] ?? ''),$eventToken,$plan['id'],$plan['name'],$plan['max_guest_scans'],$plan['max_photos_per_session'],$plan['photo_retention_days'],$plan['reels_per_event'],$plan['reels_unlimited'],$plan['photo_albums_per_event'],$plan['reel_duration_seconds'],$plan['reel_image_count']]);
        $eventId=(int)db()->lastInsertId();
        if (!is_admin($u)) {
            db()->prepare('UPDATE user_plan_credits SET credits=credits-1 WHERE user_id=? AND pricing_plan_id=?')->execute([$u['id'],$plan['id']]);
            db()->prepare("UPDATE users SET subscription_status=IF(event_credits=1,'inactive','active'),event_credits=event_credits-1 WHERE id=?")->execute([$u['id']]);
        }
        db()->commit(); refresh_user((int)$u['id']);
        go('?page=event&token='.rawurlencode($eventToken));
    }
    if ($action === 'save_plan') {
        require_admin();
        $id=(int)($_POST['plan_id']??0); $name=trim((string)($_POST['name']??''));
        $price=(int)round(((float)($_POST['price_pesos']??0))*100);
        $values=[trim((string)($_POST['description']??'')),$price,max(1,(int)($_POST['passes_per_purchase']??1)),max(0,(int)($_POST['max_guest_scans']??50)),max(1,(int)($_POST['max_photos_per_session']??5)),max(1,(int)($_POST['photo_retention_days']??7)),max(0,(int)($_POST['reels_per_event']??0)),isset($_POST['reels_unlimited'])?1:0,max(0,(int)($_POST['photo_albums_per_event']??1)),max(10,(int)($_POST['reel_duration_seconds']??30)),max(2,(int)($_POST['reel_image_count']??20)),isset($_POST['is_active'])?1:0,isset($_POST['is_featured'])?1:0,max(0,(int)($_POST['display_order']??0))];
        if(strlen($name)<2||$price<100){flash('error','Enter a plan name and a valid price.');go('?page=admin-settings'.($id?'&edit='.$id:''));}
        if($id){db()->prepare('UPDATE pricing_plans SET name=?,description=?,price_centavos=?,passes_per_purchase=?,max_guest_scans=?,max_photos_per_session=?,photo_retention_days=?,reels_per_event=?,reels_unlimited=?,photo_albums_per_event=?,reel_duration_seconds=?,reel_image_count=?,is_active=?,is_featured=?,display_order=? WHERE id=?')->execute(array_merge([$name],$values,[$id]));}
        else{$slug=preg_replace('/[^a-z0-9]+/','-',strtolower($name)).'-'.bin2hex(random_bytes(3));db()->prepare('INSERT INTO pricing_plans(name,slug,description,price_centavos,passes_per_purchase,max_guest_scans,max_photos_per_session,photo_retention_days,reels_per_event,reels_unlimited,photo_albums_per_event,reel_duration_seconds,reel_image_count,is_active,is_featured,display_order) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute(array_merge([$name,$slug],$values));}
        flash('success',$id?'Pricing plan updated.':'Pricing plan added.');go('?page=admin-settings');
    }
    if ($action === 'issue_voucher') {
        $admin=require_admin();
        $email=strtolower(trim((string)($_POST['email']??'')));
        $plan=pricing_plan((int)($_POST['plan_id']??0));
        $days=max(0,min(365,(int)($_POST['expires_days']??30)));
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)||!$plan){flash('error','Choose a plan and enter a valid registered email.');go('?page=admin-settings#voucher-form');}
        $find=db()->prepare('SELECT id,name,email FROM users WHERE LOWER(email)=? LIMIT 1');$find->execute([$email]);$recipient=$find->fetch();
        if(!$recipient){flash('error','No registered user was found with that email address.');go('?page=admin-settings#voucher-form');}
        $expiresAt=$days>0?(new DateTimeImmutable())->modify('+'.$days.' days')->format('Y-m-d H:i:s'):null;
        for($attempt=0;$attempt<5;$attempt++){
            $raw=strtoupper(bin2hex(random_bytes(6)));$code='POV-'.substr($raw,0,4).'-'.substr($raw,4,4).'-'.substr($raw,8,4);
            try{db()->prepare('INSERT INTO plan_vouchers(code,pricing_plan_id,assigned_user_id,created_by,credits,expires_at) VALUES(?,?,?,?,1,?)')->execute([$code,$plan['id'],$recipient['id'],$admin['id'],$expiresAt]);break;}
            catch(PDOException $e){if($attempt===4)throw $e;}
        }
        flash('success','Voucher '.$code.' issued to '.$recipient['email'].' for '.$plan['name'].'.');go('?page=admin-settings#vouchers');
    }
    if ($action === 'redeem_voucher') {
        $u=require_user();$code=strtoupper(trim((string)($_POST['voucher_code']??'')));
        if(!preg_match('/^POV-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4}$/',$code)){flash('error','Enter a valid POVents voucher code.');go('?page=subscribe#voucher');}
        db()->beginTransaction();
        try{
            $find=db()->prepare('SELECT * FROM plan_vouchers WHERE code=? FOR UPDATE');$find->execute([$code]);$voucher=$find->fetch();
            if(!$voucher)throw new RuntimeException('That voucher code was not found.');
            if((int)$voucher['assigned_user_id']!==(int)$u['id'])throw new RuntimeException('This voucher was issued to a different account.');
            if(!empty($voucher['redeemed_at']))throw new RuntimeException('This voucher has already been redeemed.');
            if(!empty($voucher['expires_at'])&&strtotime((string)$voucher['expires_at'])<time())throw new RuntimeException('This voucher has expired.');
            $plan=pricing_plan((int)$voucher['pricing_plan_id']);if(!$plan)throw new RuntimeException('The plan connected to this voucher is no longer available.');
            $credits=max(1,(int)$voucher['credits']);
            db()->prepare('INSERT INTO user_plan_credits(user_id,pricing_plan_id,credits) VALUES(?,?,?) ON DUPLICATE KEY UPDATE credits=credits+VALUES(credits)')->execute([$u['id'],$plan['id'],$credits]);
            db()->prepare("UPDATE users SET subscription_status='active',event_credits=event_credits+?,subscription_ends_at=NULL WHERE id=?")->execute([$credits,$u['id']]);
            db()->prepare('UPDATE plan_vouchers SET redeemed_at=NOW(),redeemed_by=? WHERE id=?')->execute([$u['id'],$voucher['id']]);
            db()->commit();refresh_user((int)$u['id']);flash('success',$plan['name'].' event pass activated. You can now create your event.');go('?page=dashboard');
        }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();flash('error',$e->getMessage());go('?page=subscribe#voucher');}
    }
    if ($action === 'delete_event') {
        $admin=require_admin();
        $event=event_for_owner((int)($_POST['event_id']??0),(int)$admin['id']);
        if(!$event){http_response_code(404);exit('Event not found or you do not own this event.');}
        db()->beginTransaction();
        try {
            $locked=db()->prepare('SELECT id FROM events WHERE id=? AND user_id=? FOR UPDATE');
            $locked->execute([$event['id'],$admin['id']]);
            if(!$locked->fetchColumn()) throw new RuntimeException('This event is no longer available.');
            remove_event_storage((int)$event['id']);
            delete_album_job_records((int)$event['id']);
            db()->prepare('DELETE FROM events WHERE id=? AND user_id=?')->execute([$event['id'],$admin['id']]);
            db()->commit();
            flash('success','The event, all captured images, and its saved photo album were permanently deleted.');
        } catch(Throwable $e) {
            if(db()->inTransaction()) db()->rollBack();
            flash('error',$e->getMessage());
            go(organizer_event_url($event));
        }
        go('?page=dashboard');
    }
    if ($action === 'update_event') {
        $u=require_user(); $event=event_for_owner((int)($_POST['event_id']??0),(int)$u['id']);
        if (!$event) { http_response_code(404); exit('Event not found.'); }
        if (event_day_status($event) !== 'upcoming') { flash('error','Event details can no longer be edited because the event has started.'); go(organizer_event_url($event)); }
        $title=trim($_POST['title']??''); $eventDate=$_POST['event_date']??''; $startTime=$_POST['start_time']??''; $endTime=$_POST['end_time']??'';
        $parsedDate=DateTimeImmutable::createFromFormat('!Y-m-d',$eventDate); $startParsed=DateTimeImmutable::createFromFormat('!H:i',$startTime); $endParsed=DateTimeImmutable::createFromFormat('!H:i',$endTime);
        if (strlen($title)<3 || !$parsedDate || $parsedDate->format('Y-m-d')!==$eventDate || !$startParsed || !$endParsed || $startParsed->format('H:i')!==$startTime || $endParsed->format('H:i')!==$endTime || $endTime<=$startTime) { flash('error','Enter valid event details and make sure the end time is later than the start time.'); go(organizer_event_url($event,true)); }
        $newStart=new DateTimeImmutable($eventDate.' '.$startTime.':00');
        if ($newStart<=new DateTimeImmutable('now')) { flash('error','The updated event start must still be in the future.'); go(organizer_event_url($event,true)); }
        db()->prepare('UPDATE events SET title=?,event_date=?,start_time=?,end_time=?,location=? WHERE id=? AND user_id=?')->execute([$title,$eventDate,$startTime.':00',$endTime.':00',trim($_POST['location']??''),$event['id'],$u['id']]);
        flash('success','Event details updated.'); go(organizer_event_url($event));
    }
}

if ($page === 'capture') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    $token=preg_replace('/[^a-f0-9]/','',$_GET['token'] ?? ''); $s=db()->prepare('SELECT * FROM events WHERE token=? AND is_active=1'); $s->execute([$token]); $event=$s->fetch();
    if (!$event) { http_response_code(404); exit('This photo event is unavailable.'); }
    $dayStatus=event_day_status($event);
    if ($dayStatus !== 'open') {
        $message=$dayStatus==='upcoming'
            ? 'The camera opens on '.date('F j, Y',strtotime($event['event_date'])).' at '.date('g:i A',strtotime($event['start_time'])).'. Come back then.'
            : 'This event is already done. Photo uploads are now closed.';
        ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($event['title'])?> · POVents</title><link rel="stylesheet" href="assets/style.css"></head><body class="camera-page"><main class="camera-shell" style="min-height:100vh;display:grid;place-items:center"><section class="card" style="text-align:center;color:#17231f"><div class="eyebrow"><?=e($event['title'])?></div><h1 style="font-size:48px;letter-spacing:-2px"><?=$dayStatus==='upcoming'?'Not yet!':'That’s a wrap.'?></h1><p class="lead"><?=e($message)?></p></section></main></body></html><?php exit;
    }
    $deviceCookie='povents_guest_'.substr($token,0,12);
    $cookieSid=preg_replace('/[^a-f0-9]/','',strtolower((string)($_COOKIE[$deviceCookie]??'')));
    if(strlen($cookieSid)!==32)$cookieSid=null;
    $sid=$cookieSid ?: ($_SESSION['capture'][$token] ?? null); $count=0; $validSession=false;
    if ($sid) {
        $s=db()->prepare('SELECT photo_count FROM capture_sessions WHERE id=? AND event_id=? AND expires_at>NOW()');
        $s->execute([$sid,$event['id']]);
        $storedCount=$s->fetchColumn();
        if ($storedCount !== false) { $count=(int)$storedCount; $validSession=true; }
    }
    if (!$validSession) {
        if(empty($_GET['device_ready'])){
            $readyUrl='?page=capture&token='.rawurlencode($token).'&device_ready=1';
            ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($event['title'])?> · POVents</title><link rel="stylesheet" href="assets/style.css"></head><body class="camera-page"><main class="camera-shell" style="min-height:100vh;display:grid;place-items:center"><section class="card" style="text-align:center;color:#17231f"><img class="message-logo" src="assets/povents-logo.png?v=5" alt="POVents"><div class="eyebrow"><?=e($event['title'])?></div><h1>Preparing your camera</h1><p class="lead">Restoring your guest photo session…</p></section></main><script>(()=>{const key=<?=json_encode('povents_guest_'.$token)?>,cookie=<?=json_encode($deviceCookie)?>,next=<?=json_encode($readyUrl)?>;try{const saved=localStorage.getItem(key);if(saved&&/^[a-f0-9]{32}$/.test(saved)){document.cookie=`${cookie}=${saved}; path=/; SameSite=Lax`;}}catch(e){}location.replace(next);})();</script></body></html><?php exit;
        }
        $guestScanLimit=max(0,(int)($event['max_guest_scans']??50));
        if($guestScanLimit>0){$scanCount=db()->prepare('SELECT COUNT(*) FROM capture_sessions WHERE event_id=?');$scanCount->execute([$event['id']]);if((int)$scanCount->fetchColumn()>=$guestScanLimit){http_response_code(410);exit('This event has reached its guest scan limit.');}}
        $sid=bin2hex(random_bytes(16));
        $sessionExpires=(new DateTimeImmutable($event['event_date'].' '.$event['end_time']))->format('Y-m-d H:i:s');
        db()->prepare('INSERT INTO capture_sessions(id,event_id,expires_at) VALUES(?,?,?)')->execute([$sid,$event['id'],$sessionExpires]);
        $_SESSION['capture'][$token]=$sid; $count=0;
    }
    $_SESSION['capture'][$token]=(string)$sid;
    $eventEndTimestamp=(new DateTimeImmutable($event['event_date'].' '.$event['end_time']))->getTimestamp();
    setcookie($deviceCookie,(string)$sid,['expires'=>$eventEndTimestamp,'path'=>'/','secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'httponly'=>false,'samesite'=>'Lax']);
    $photoLimit=max(1,(int)($event['max_photos_per_session']??cfg('max_photos_per_session')));
    ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="csrf-token" content="<?=csrf()?>"><title><?=e($event['title'])?> · POVents</title><link rel="stylesheet" href="assets/style.css?v=4"></head><body class="camera-page"><main class="camera-shell"><div class="camera-top"><span class="brand"><i></i>POVents</span><span><?=e($event['title'])?></span></div><section class="camera" data-camera data-token="<?=e($token)?>" data-session-id="<?=e((string)$sid)?>" data-session-cookie="<?=e($deviceCookie)?>" data-limit="<?=$photoLimit?>" data-remaining="<?=$photoLimit-$count?>"><video autoplay playsinline muted></video><canvas></canvas><input type="file" data-file-camera accept="image/*" capture="environment" hidden><div class="camera-controls"><button type="button" class="switch phone-camera" data-phone-camera aria-label="Use phone camera" title="Use phone camera"><span aria-hidden="true"></span></button><button class="switch" data-switch aria-label="Switch camera">↻</button><button class="shutter" data-capture aria-label="Take a photo"></button></div></section><p class="capture-status" data-status>Preparing camera…</p><div class="strip" data-strip></div><p class="muted" style="text-align:center">Capture up to <?=$photoLimit?> candid moments from your point of view.</p></main><script src="assets/app.js?v=4"></script></body></html><?php exit;
}

function header_html(string $title='POVents'): void { $u=user(); $f=pull_flash(); ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="<?=csrf()?>"><title><?=e($title)?> · POVents</title><meta name="description" content="Collect every guest's point of view through one event QR code."><link rel="stylesheet" href="assets/style.css"></head><body><?php if($f): ?><div hidden data-toast-type="<?=e($f['type'])?>" data-toast-message="<?=e($f['message'])?>"></div><?php endif; ?><header class="shell nav"><a class="brand" href="?"><i></i>POVents</a><nav class="navlinks"><?php if($u): ?><a href="?page=dashboard">My events</a><?php if(is_admin($u)): ?><a class="admin-nav" href="?page=admin-settings">Admin settings</a><?php endif; ?><form method="post" action="?action=logout"><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="button light">Log out</button></form><?php else: ?><a href="?page=login">Log in</a><a class="button" href="?page=register">Start creating</a><?php endif; ?></nav></header><?php }
function footer_html(): void { ?><footer class="shell section muted">POVents — every angle tells the story. <span class="footer-legal">WebApp owned by <a href="https://eaboybi.tech" target="_blank" rel="noopener">eaboybi.tech</a>. All Rights Reserved 2026.</span></footer></body></html><?php }

if ($page === 'verify-registration') {
    $pending=$_SESSION['pending_registration']??null;
    if (!$pending || (int)($pending['expires_at']??0)<time()) { unset($_SESSION['pending_registration']); flash('error','Your registration session expired. Please start again.'); go('?page=register'); }
    header_html('Verify your email'); ?>
    <main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Check your inbox</div><h1>Verify your email</h1><p class="lead">We sent a six-digit code to <strong><?=e($pending['email'])?></strong>. It expires in 10 minutes.</p><form method="post" action="?action=verify_registration"><div class="field"><label for="otp">Verification code</label><input id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required style="font-size:28px;letter-spacing:8px;text-align:center"></div><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full" type="submit">Verify and create account</button></form><form method="post" action="?action=resend_registration_otp" style="margin-top:10px"><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="button light full" type="submit">Resend code</button></form><p class="muted" style="font-size:13px">Didn't request this account? You can safely close this page.</p></section></main>
    <?php footer_html(); exit;
}

if ($page === 'forgot-password') {
    header_html('Forgot password'); ?>
    <main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Account recovery</div><h1>Forgot password?</h1><p class="lead">Enter your registered email address and we’ll send a six-digit verification code.</p><form method="post" action="?action=forgot_password"><div class="field"><label for="reset-email">Email address</label><input id="reset-email" name="email" type="email" required autocomplete="email"></div><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full" type="submit">Send verification code</button></form><p class="muted"><a href="?page=login">Back to login</a></p></section></main>
    <?php footer_html(); exit;
}

if ($page === 'verify-password-reset') {
    $pending = $_SESSION['pending_password_reset'] ?? null;
    if (!$pending || (int)($pending['expires_at']??0) < time()) { unset($_SESSION['pending_password_reset']); flash('error','Your password reset session expired. Please start again.'); go('?page=forgot-password'); }
    header_html('Verify password reset'); ?>
    <main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Check your inbox</div><h1>Verify your email</h1><p class="lead">If <strong><?=e($pending['email'])?></strong> is registered, we sent a six-digit code. It expires in 10 minutes.</p><form method="post" action="?action=verify_password_reset"><div class="field"><label for="reset-otp">Verification code</label><input id="reset-otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="000000" required style="font-size:28px;letter-spacing:8px;text-align:center"></div><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full" type="submit">Verify code</button></form><form method="post" action="?action=resend_password_reset_otp" style="margin-top:10px"><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="button light full" type="submit">Resend code</button></form><p class="muted"><a href="?page=forgot-password">Use a different email</a></p></section></main>
    <?php footer_html(); exit;
}

if ($page === 'reset-password') {
    $pending = $_SESSION['pending_password_reset'] ?? null;
    if (!$pending || (int)($pending['user_id']??0) < 1 || empty($pending['verified_at']) || time()-(int)$pending['verified_at'] > 900) { unset($_SESSION['pending_password_reset']); flash('error','Your verified reset session expired. Please start again.'); go('?page=forgot-password'); }
    header_html('Choose a new password'); ?>
    <main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Password verified</div><h1>Choose a new password</h1><p class="lead">Use at least eight characters and enter the same password twice.</p><form method="post" action="?action=reset_password"><div class="field"><label for="new-password">New password</label><input id="new-password" name="password" type="password" minlength="8" required autocomplete="new-password"></div><div class="field"><label for="new-password-confirmation">Confirm new password</label><input id="new-password-confirmation" name="password_confirmation" type="password" minlength="8" required autocomplete="new-password"></div><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full" type="submit">Change password</button></form></section></main>
    <?php footer_html(); exit;
}

purge_expired_photos();
header_html(ucfirst(str_replace('-',' ',$page)));
if ($page === 'home'): ?>
<main><section class="shell hero"><div><div class="eyebrow">The crowd is your camera crew</div><h1>Every angle.<br>One story.</h1><p class="lead">Create an event, share one QR code, and let every guest capture the moments only they can see. All photos land in your private gallery automatically.</p><div style="display:flex;gap:10px;margin-top:30px"><a class="button" href="?page=register">Create your event</a><a class="button light" href="#how">See how it works</a></div></div><div class="hero-card"><div class="photo-stack"></div><div class="mini-stat"><div><strong>5</strong><br><span>shots per scan</span></div><div><strong>∞</strong><br><span>guest perspectives</span></div></div></div></section><section class="section" id="how" style="background:#e7e8dc"><div class="shell"><div class="section-head"><div><div class="eyebrow">Simple by design</div><h2>Scan. Shoot. Remember.</h2></div><p class="lead">No app download and no guest account.</p></div><div class="grid-3"><article class="feature"><div class="number">1</div><h3>Create your event</h3><p>Subscribe, add your event details, and receive a unique QR code.</p></article><article class="feature"><div class="number">2</div><h3>Guests scan & snap</h3><p>The QR opens a secure camera page. Each scan captures up to five photos.</p></article><article class="feature"><div class="number">3</div><h3>Watch it unfold</h3><p>Every photo appears in your organizer gallery, ready to revisit.</p></article></div></div></section><section class="section sample-album-section" aria-labelledby="sample-album-title"><div class="shell"><div class="sample-album-heading"><div><div class="eyebrow">See the finished experience</div><h2 id="sample-album-title">Sample Offline Photo Album</h2></div><p class="lead">Turn the pages, explore the photos, and try the album controls.</p></div><div class="sample-album-frame"><iframe src="assets/sample-offline-photo-album.html" title="Interactive sample offline photo album" loading="lazy" allow="fullscreen" allowfullscreen></iframe></div></div></section></main>
<?php elseif ($page === 'register' || $page === 'login'): $register=$page==='register'; ?>
<main class="shell auth-wrap"><section class="card auth"><div class="eyebrow"><?=$register?'Your story starts here':'Welcome back'?></div><h1><?=$register?'Create account':'Log in'?></h1><form method="post" action="?action=<?=$page?>"><?php if($register): ?><div class="field"><label for="name">Your name</label><input id="name" name="name" required autocomplete="name"></div><?php endif; ?><div class="field"><label for="email">Email address</label><input id="email" name="email" type="email" required autocomplete="email"></div><div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required minlength="8" autocomplete="<?=$register?'new-password':'current-password'?>"></div><?php if(!$register): ?><p style="text-align:right;margin:-5px 0 15px"><a href="?page=forgot-password">Forgot password?</a></p><?php endif; ?><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full" type="submit"><?=$register?'Continue to plan':'Log in'?></button></form><p class="muted"><?=$register?'Already have an account? <a href="?page=login">Log in</a>':'New here? <a href="?page=register">Create an account</a>'?></p></section></main>
<?php elseif ($page === 'subscribe'): $u=require_user(); $plans=active_pricing_plans(); ?>
<main class="shell pricing-page"><section class="voucher-redeem" id="voucher"><div><div class="eyebrow">Event access</div><h2>Use your voucher</h2><p>Enter the single-use code issued by the POVents administrator. The code automatically activates its assigned event plan.</p></div><form method="post" action="?action=redeem_voucher"><input type="hidden" name="csrf" value="<?=csrf()?>"><label for="voucher-code">Voucher code</label><div><input id="voucher-code" name="voucher_code" placeholder="POV-1234-ABCD-5678" maxlength="21" autocomplete="off" required><button type="submit">Activate plan</button></div></form></section><div class="pricing-head"><div class="eyebrow">Available event plans</div><h1>One event. Your preferred features.</h1><p class="lead">Review the available plans, then use the voucher issued to your account.</p></div><?php if(!$plans): ?><div class="empty">No pricing plans are currently available.</div><?php else: ?><div class="pricing-grid"><?php foreach($plans as $plan): ?><article class="pricing-card <?=$plan['is_featured']?'featured':''?>"><?php if($plan['is_featured']): ?><span class="plan-badge">Recommended</span><?php endif; ?><h2><?=e($plan['name'])?></h2><p class="muted"><?=e($plan['description'])?></p><div class="plan-price">₱<?=number_format($plan['price_centavos']/100,2)?><small> / event pass</small></div><ul><li><?=$plan['max_guest_scans']?number_format($plan['max_guest_scans']).' guest scans':'Unlimited guest scans'?></li><li><?=$plan['max_photos_per_session']?> photos per guest scan</li><li><?=$plan['photo_retention_days']?> days original-photo storage</li><li><?=$plan['reels_unlimited']?'Unlimited reels':($plan['reels_per_event']?$plan['reels_per_event'].' reels':'No reels')?><?=$plan['reels_unlimited']||$plan['reels_per_event']?' · '.$plan['reel_duration_seconds'].' seconds':''?></li><li><?=$plan['photo_albums_per_event']?> saved photo album<?=$plan['photo_albums_per_event']==1?'':'s'?></li></ul><a class="button full" href="#voucher" onclick="document.getElementById('voucher-code').focus()">Use voucher</a></article><?php endforeach; ?></div><?php endif; ?></main>
<?php elseif ($page === 'subscribe-legacy'): $u=require_user(); $plans=[]; ?>
<main class="shell pricing-page"><div class="pricing-head"><div class="eyebrow">Choose your event plan</div><h1>One event. Your preferred features.</h1><p class="lead">Select the plan that will be assigned to your next event pass.</p></div><?php if(!$plans): ?><div class="empty">No pricing plans are currently available.</div><?php else: ?><div class="pricing-grid"><?php foreach($plans as $plan): ?><article class="pricing-card <?=$plan['is_featured']?'featured':''?>"><?php if($plan['is_featured']): ?><span class="plan-badge">Recommended</span><?php endif; ?><h2><?=e($plan['name'])?></h2><p class="muted"><?=e($plan['description'])?></p><div class="plan-price">₱<?=number_format($plan['price_centavos']/100,2)?><small> / purchase</small></div><ul><li><?=$plan['passes_per_purchase']?> event pass<?=$plan['passes_per_purchase']==1?'':'es'?></li><li><?=$plan['max_photos_per_session']?> photos per guest scan</li><li><?=$plan['photo_retention_days']?> days original-photo storage</li><li><?=$plan['reels_per_event']?> reel<?=$plan['reels_per_event']==1?'':'s'?> per event · <?=$plan['reel_duration_seconds']?> seconds</li><li><?=$plan['reel_image_count']?> selected images per reel</li></ul><form method="post" action="?action=subscribe"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="plan_id" value="<?=$plan['id']?>"><button class="full"><?=local_payment_bypass()?'Add local passes':'Choose plan & pay with QRPh'?></button></form></article><?php endforeach; ?></div><?php endif; ?></main>
<?php elseif ($page === 'payment-return'): $u=require_user(); refresh_user((int)$u['id']); ?>
<main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Payment received</div><h1>We’re confirming it.</h1><p class="lead">PayMongo will confirm your payment securely. Your Creator plan activates automatically, usually within a few seconds.</p><a class="button full" href="?page=dashboard">Check my plan</a></section></main>
<?php elseif ($page === 'dashboard'): $u=require_user(); $s=db()->prepare('SELECT e.*,COUNT(p.id) photos FROM events e LEFT JOIN photos p ON p.event_id=e.id WHERE e.user_id=? GROUP BY e.id ORDER BY e.created_at DESC');$s->execute([$u['id']]);$events=$s->fetchAll();$photos=array_sum(array_column($events,'photos')); ?>
<main class="shell organizer-dashboard">
  <div class="dash-head"><div><div class="eyebrow">Organizer studio</div><h1>Hello, <?=e(explode(' ',$u['name'])[0])?>.</h1><p class="dashboard-intro">Manage your events, guest QR codes, and collected perspectives.</p></div><a class="button dashboard-primary" href="<?=active_subscription($u)?'?page=new-event':'?page=subscribe'?>"><?=active_subscription($u)?'+ New event':'Buy event pass'?></a></div>
  <section class="stats dashboard-stats" aria-label="Account overview"><article class="stat"><span>Events</span><strong><?=count($events)?></strong><small>Total stories created</small></article><article class="stat"><span>Photos collected</span><strong><?=$photos?></strong><small>Guest perspectives</small></article><article class="stat"><span>Event passes</span><strong><?=(int)($u['event_credits']??0)?></strong><small>Ready to use</small></article></section>
  <?php if(!$events): ?><div class="empty dashboard-empty"><h3>Your first story starts here.</h3><p>Use one event pass to create an event and receive its guest QR code.</p><a class="button" href="<?=active_subscription($u)?'?page=new-event':'?page=subscribe'?>"><?=active_subscription($u)?'Create event':'Buy event pass'?></a></div>
  <?php else: ?><div class="event-section-title"><div><div class="eyebrow">Your events</div><h2>Recent stories</h2></div><span><?=count($events)?> total</span></div><div class="event-list modern-event-list"><?php foreach($events as $event): $eventStatus=event_day_status($event); $statusLabel=$eventStatus==='open'?'Live now':($eventStatus==='upcoming'?'Upcoming':'Completed'); ?><a class="event-row modern-event-card status-<?=e($eventStatus)?>" href="<?=e(organizer_event_url($event))?>"><div class="event-card-top"><time class="event-date-tile" datetime="<?=e($event['event_date'])?>"><strong><?=e($event['event_date']?date('d',strtotime($event['event_date'])):'--')?></strong><span><?=e($event['event_date']?date('M Y',strtotime($event['event_date'])):'No date')?></span></time><span class="event-status"><?=e($statusLabel)?></span></div><div class="event-card-body"><h3><?=e($event['title'])?></h3><p><span><?=e($event['start_time']?date('g:i A',strtotime($event['start_time'])):'Time not set')?><?=!empty($event['end_time'])?' – '.e(date('g:i A',strtotime($event['end_time']))):''?></span></p><p><span><?=e($event['location'] ?: 'Location not set')?></span></p></div><div class="event-card-footer"><span class="photo-count"><strong><?=(int)$event['photos']?></strong> photos</span><span class="event-open">Open event <b>→</b></span></div></a><?php endforeach; ?></div><?php endif; ?>
</main>
<?php elseif ($page === 'new-event'): $u=require_user(); if(!active_subscription($u)) go('?page=subscribe'); $availablePlans=is_admin($u)?active_pricing_plans():plan_credits((int)$u['id']); ?>
<main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">New collection</div><h1>Create event</h1><form method="post" action="?action=create_event"><div class="field"><label for="plan">Plan for this event</label><select id="plan" name="plan_id" required><?php foreach($availablePlans as $plan): ?><option value="<?=$plan['id']?>"><?=e($plan['name'])?><?=is_admin($u)?' · Admin complimentary':' · '.$plan['credits'].' pass'.($plan['credits']==1?'':'es').' available'?></option><?php endforeach; ?></select></div><div class="field"><label for="title">Event name</label><input id="title" name="title" placeholder="Maya & Luis' wedding" required></div><div class="field"><label for="date">Event date</label><input id="date" name="event_date" type="date" required></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:12px"><div class="field"><label for="start">Camera start</label><input id="start" name="start_time" type="time" required></div><div class="field"><label for="end">Camera end</label><input id="end" name="end_time" type="time" required></div></div><div class="field"><label for="location">Location</label><input id="location" name="location" placeholder="The Glass Garden"></div><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full">Create event & QR</button></form><p class="muted" style="font-size:13px">The guest camera, photo storage, and reel limits follow the selected plan.</p></section></main>
<?php elseif ($page === 'admin-settings'): $admin=require_admin(); $plans=db()->query('SELECT * FROM pricing_plans ORDER BY display_order,id')->fetchAll(); $editing=pricing_plan((int)($_GET['edit']??0)); $vouchers=db()->query('SELECT v.*,p.name plan_name,u.name user_name,u.email user_email FROM plan_vouchers v JOIN pricing_plans p ON p.id=v.pricing_plan_id JOIN users u ON u.id=v.assigned_user_id ORDER BY v.created_at DESC,v.id DESC LIMIT 30')->fetchAll(); ?>
<main class="shell admin-settings">
  <div class="admin-heading"><div><div class="eyebrow">Administrator only</div><h1>System settings</h1><p class="lead">Create pricing options and control the features included with every event.</p></div><a class="button light" href="?page=dashboard">Open Organizer Studio</a></div>
  <section class="admin-vouchers" id="vouchers"><div class="admin-voucher-head"><div><div class="eyebrow">Payment fallback</div><h2>Event-plan vouchers</h2><p>Issue a single-use plan pass to a registered POVents user.</p></div><form class="voucher-issue-form" id="voucher-form" method="post" action="?action=issue_voucher"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="field"><label for="voucher-email">Registered user email</label><input id="voucher-email" name="email" type="email" required placeholder="user@example.com"></div><div class="field"><label for="voucher-plan">Event plan</label><select id="voucher-plan" name="plan_id" required><?php foreach($plans as $plan): ?><option value="<?=$plan['id']?>"><?=e($plan['name'])?></option><?php endforeach; ?></select></div><div class="field"><label for="voucher-days">Expires after days (0 = never)</label><input id="voucher-days" name="expires_days" type="number" min="0" max="365" value="30" required></div><button type="submit">Issue voucher</button></form></div><div class="voucher-list"><?php if(!$vouchers): ?><p class="muted">No vouchers have been issued.</p><?php else: ?><?php foreach($vouchers as $voucher): $voucherState=$voucher['redeemed_at']?'Redeemed':(!empty($voucher['expires_at'])&&strtotime($voucher['expires_at'])<time()?'Expired':'Available'); ?><article class="voucher-row state-<?=strtolower($voucherState)?>"><div><code><?=e($voucher['code'])?></code><button class="voucher-copy" type="button" data-copy-voucher="<?=e($voucher['code'])?>" onclick="navigator.clipboard.writeText(this.dataset.copyVoucher);this.textContent='Copied'">Copy</button></div><strong><?=e($voucher['plan_name'])?></strong><span><?=e($voucher['user_name'])?> · <?=e($voucher['user_email'])?></span><small><?=$voucherState?><?=!empty($voucher['expires_at'])?' · expires '.e(date('M j, Y',strtotime($voucher['expires_at']))):' · no expiry'?></small></article><?php endforeach; ?><?php endif; ?></div></section>
  <div class="admin-layout"><section><div class="section-head"><div><div class="eyebrow">Pricing options</div><h2>Available plans</h2></div><a class="button" href="?page=admin-settings#plan-form">+ Add plan</a></div>
  <div class="admin-plan-list"><?php foreach($plans as $plan): ?><article class="admin-plan-card <?=$plan['is_active']?'':'inactive'?>"><div><span class="plan-state"><?=$plan['is_active']?'Active':'Hidden'?></span><?php if($plan['is_featured']): ?><span class="plan-state featured">Featured</span><?php endif; ?><h3><?=e($plan['name'])?></h3><p><?=e($plan['description'])?></p></div><strong>₱<?=number_format($plan['price_centavos']/100,2)?></strong><dl><div><dt>Guest scans</dt><dd><?=$plan['max_guest_scans']?number_format($plan['max_guest_scans']):'Unlimited'?></dd></div><div><dt>Shots/scan</dt><dd><?=$plan['max_photos_per_session']?></dd></div><div><dt>Storage</dt><dd><?=$plan['photo_retention_days']?> days</dd></div><div><dt>Reels</dt><dd><?=$plan['reels_unlimited']?'Unlimited':$plan['reels_per_event']?></dd></div><div><dt>Albums</dt><dd><?=$plan['photo_albums_per_event']?></dd></div></dl><a class="button light" href="?page=admin-settings&edit=<?=$plan['id']?>#plan-form">Edit plan</a></article><?php endforeach; ?></div></section>
  <section class="card admin-plan-form" id="plan-form"><div class="eyebrow"><?=$editing?'Edit pricing':'New pricing'?></div><h2><?=$editing?'Update plan':'Add a plan'?></h2><form method="post" action="?action=save_plan"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="plan_id" value="<?=(int)($editing['id']??0)?>">
  <div class="field"><label>Plan name</label><input name="name" required value="<?=e($editing['name']??'')?>"></div><div class="field"><label>Description</label><textarea name="description" rows="3"><?=e($editing['description']??'')?></textarea></div><div class="admin-field-grid">
  <?php $fields=['price_pesos'=>['Price (PHP)',isset($editing['price_centavos'])?number_format($editing['price_centavos']/100,2,'.',''):'299.00','0.01'],'passes_per_purchase'=>['Event passes',$editing['passes_per_purchase']??1,'1'],'max_guest_scans'=>['Maximum guest scans (0 = unlimited)',$editing['max_guest_scans']??50,'1'],'max_photos_per_session'=>['Photos per scan',$editing['max_photos_per_session']??5,'1'],'photo_retention_days'=>['Storage days',$editing['photo_retention_days']??7,'1'],'reels_per_event'=>['Reels (0 = unlimited)',$editing['reels_per_event']??3,'1'],'photo_albums_per_event'=>['Saved photo albums',$editing['photo_albums_per_event']??1,'1'],'reel_duration_seconds'=>['Reel duration (seconds)',$editing['reel_duration_seconds']??30,'1'],'reel_image_count'=>['Images per reel',$editing['reel_image_count']??20,'1'],'display_order'=>['Display order',$editing['display_order']??10,'1']]; foreach($fields as $key=>$field): ?><div class="field"><label><?=e((string)$field[0])?></label><input name="<?=e($key)?>" type="number" min="<?=$key==='price_pesos'?'1':'0'?>" step="<?=e((string)$field[2])?>" required value="<?=e((string)$field[1])?>"></div><?php endforeach; ?></div>
  <div class="admin-checks"><label><input type="checkbox" name="reels_unlimited" <?=$editing&&$editing['reels_unlimited']?'checked':''?>> Unlimited reels</label><label><input type="checkbox" name="is_active" <?=!$editing||$editing['is_active']?'checked':''?>> Available for purchase</label><label><input type="checkbox" name="is_featured" <?=$editing&&$editing['is_featured']?'checked':''?>> Featured plan</label></div><button class="full"><?=$editing?'Save plan changes':'Add pricing plan'?></button></form></section></div></main>
<?php elseif ($page === 'admin-settings-legacy'): $admin=require_admin(); $plans=[]; $editing=null; ?>
<main class="shell admin-settings"><div class="admin-heading"><div><div class="eyebrow">Administrator only</div><h1>System settings</h1><p class="lead">Create pricing options and control the features included with every event.</p></div><a class="button light" href="?page=dashboard">Open Organizer Studio</a></div><div class="admin-layout"><section><div class="section-head"><div><div class="eyebrow">Pricing options</div><h2>Available plans</h2></div><a class="button" href="?page=admin-settings#plan-form">+ Add plan</a></div><div class="admin-plan-list"><?php foreach($plans as $plan): ?><article class="admin-plan-card <?=$plan['is_active']?'':'inactive'?>"><div><span class="plan-state"><?=$plan['is_active']?'Active':'Hidden'?></span><?php if($plan['is_featured']): ?><span class="plan-state featured">Featured</span><?php endif; ?><h3><?=e($plan['name'])?></h3><p><?=e($plan['description'])?></p></div><strong>₱<?=number_format($plan['price_centavos']/100,2)?></strong><dl><div><dt>Passes</dt><dd><?=$plan['passes_per_purchase']?></dd></div><div><dt>Shots/scan</dt><dd><?=$plan['max_photos_per_session']?></dd></div><div><dt>Storage</dt><dd><?=$plan['photo_retention_days']?> days</dd></div><div><dt>Reels</dt><dd><?=$plan['reels_per_event']?> × <?=$plan['reel_duration_seconds']?>s</dd></div></dl><a class="button light" href="?page=admin-settings&edit=<?=$plan['id']?>#plan-form">Edit plan</a></article><?php endforeach; ?></div></section><section class="card admin-plan-form" id="plan-form"><div class="eyebrow"><?=$editing?'Edit pricing':'New pricing'?></div><h2><?=$editing?'Update plan':'Add a plan'?></h2><form method="post" action="?action=save_plan"><input type="hidden" name="csrf" value="<?=csrf()?>"><input type="hidden" name="plan_id" value="<?=(int)($editing['id']??0)?>"><div class="field"><label>Plan name</label><input name="name" required value="<?=e($editing['name']??'')?>"></div><div class="field"><label>Description</label><textarea name="description" rows="3"><?=e($editing['description']??'')?></textarea></div><div class="admin-field-grid"><div class="field"><label>Price (PHP)</label><input name="price_pesos" type="number" min="1" step="0.01" required value="<?=e(isset($editing['price_centavos'])?number_format($editing['price_centavos']/100,2,'.',''):'299.00')?>"></div><div class="field"><label>Event passes</label><input name="passes_per_purchase" type="number" min="1" required value="<?=(int)($editing['passes_per_purchase']??1)?>"></div><div class="field"><label>Photos per scan</label><input name="max_photos_per_session" type="number" min="1" required value="<?=(int)($editing['max_photos_per_session']??5)?>"></div><div class="field"><label>Storage days</label><input name="photo_retention_days" type="number" min="1" required value="<?=(int)($editing['photo_retention_days']??7)?>"></div><div class="field"><label>Reels per event</label><input name="reels_per_event" type="number" min="0" required value="<?=(int)($editing['reels_per_event']??3)?>"></div><div class="field"><label>Reel duration (seconds)</label><input name="reel_duration_seconds" type="number" min="10" required value="<?=(int)($editing['reel_duration_seconds']??30)?>"></div><div class="field"><label>Images per reel</label><input name="reel_image_count" type="number" min="2" required value="<?=(int)($editing['reel_image_count']??20)?>"></div><div class="field"><label>Display order</label><input name="display_order" type="number" min="0" value="<?=(int)($editing['display_order']??10)?>"></div></div><div class="admin-checks"><label><input type="checkbox" name="reels_unlimited" <?=$editing&&$editing['reels_unlimited']?'checked':' '?>> Unlimited reels</label><label><input type="checkbox" name="is_active" <?=!$editing||$editing['is_active']?'checked':''?>> Available for purchase</label><label><input type="checkbox" name="is_featured" <?=$editing&&$editing['is_featured']?'checked':''?>> Featured plan</label></div><button class="full"><?=$editing?'Save plan changes':'Add pricing plan'?></button></form></section></div></main>
<?php elseif ($page === 'edit-event'): $u=require_user(); $event=event_for_owner_token((string)($_GET['token']??''),(int)$u['id']); if(!$event){http_response_code(404);echo '<main class="shell empty">Event not found.</main>';}elseif(event_day_status($event)!=='upcoming'){flash('error','This event can no longer be edited because it has started.');go(organizer_event_url($event));}else{ ?>
<main class="shell auth-wrap"><section class="card auth"><div class="eyebrow">Before the event</div><h1>Edit event</h1><form method="post" action="?action=update_event"><div class="field"><label for="title">Event name</label><input id="title" name="title" value="<?=e($event['title'])?>" required></div><div class="field"><label for="date">Event date</label><input id="date" name="event_date" type="date" value="<?=e($event['event_date'])?>" required></div><div style="display:grid;grid-template-columns:1fr 1fr;gap:12px"><div class="field"><label for="start">Camera start</label><input id="start" name="start_time" type="time" value="<?=e(substr($event['start_time'],0,5))?>" required></div><div class="field"><label for="end">Camera end</label><input id="end" name="end_time" type="time" value="<?=e(substr($event['end_time'],0,5))?>" required></div></div><div class="field"><label for="location">Location</label><input id="location" name="location" value="<?=e($event['location'])?>"></div><input type="hidden" name="event_id" value="<?=$event['id']?>"><input type="hidden" name="csrf" value="<?=csrf()?>"><button class="full">Save changes</button></form><p class="muted" style="font-size:13px">Editing locks automatically when the event starts.</p></section></main>
<?php } ?>
<?php elseif ($page === 'event'): $u=require_user();$event=event_for_owner_token((string)($_GET['token']??''),(int)$u['id']);if(!$event){http_response_code(404);echo '<main class="shell empty">Event not found.</main>';}else{$s=db()->prepare('SELECT * FROM photos WHERE event_id=? AND expires_at>NOW() ORDER BY created_at DESC');$s->execute([$event['id']]);$photos=$s->fetchAll();$guest=url('?page=capture&token='.$event['token']);$qr='https://api.qrserver.com/v1/create-qr-code/?size=520x520&data='.rawurlencode($guest);$soonest=$photos?min(array_map(fn($p)=>strtotime($p['expires_at']),$photos)):null; ?>
<main class="shell"><div class="dash-head"><div><a class="muted" href="?page=dashboard">← All events</a><h1><?=e($event['title'])?></h1><p class="muted"><?=e($event['event_date']?:'Date not set')?> · <?=e($event['location']?:'Location not set')?></p></div><strong><?=count($photos)?> photos</strong></div><section class="card qr-panel"><img src="<?=e($qr)?>" alt="Guest camera QR code"><div><div class="eyebrow">Guest camera link</div><h2>Print it. Place it. Let guests shoot.</h2><p class="muted">Each new scan opens the camera and allows up to five photo uploads.</p><div class="copyline"><input id="guest-link" readonly value="<?=e($guest)?>"><button type="button" onclick="navigator.clipboard.writeText(document.getElementById('guest-link').value);this.textContent='Copied!'">Copy</button></div><p><a href="<?=e($guest)?>" target="_blank">Preview guest camera →</a></p></div></section><?php if($soonest): ?><div class="alert" style="margin-top:18px"><strong>7-day storage:</strong> The earliest photos expire <?=date('M j, Y \a\t g:i A',$soonest)?>. Download originals before they are permanently erased.</div><?php endif; ?><section class="section"><div class="section-head"><div><div class="eyebrow">Live gallery</div><h2>Every point of view</h2></div><button class="button light" onclick="location.reload()">Refresh photos</button></div><?php if(!$photos): ?><div class="empty">No photos yet. Share the QR code and watch this gallery come alive.</div><?php else: ?><div class="gallery"><?php foreach($photos as $photo): ?><figure class="shot"><a href="uploads/<?=$event['id']?>/<?=e($photo['file_name'])?>" download><img loading="lazy" src="uploads/<?=$event['id']?>/<?=e($photo['file_name'])?>" alt="Guest photo"></a><time><?=max(1,(int)ceil((strtotime($photo['expires_at'])-time())/86400))?>d left</time></figure><?php endforeach; ?></div><?php endif; ?></section></main>
<?php if(event_day_status($event)==='upcoming'): ?><a class="button" style="position:fixed;right:24px;bottom:24px;z-index:5" href="<?=e(organizer_event_url($event,true))?>">Edit event</a><?php endif; ?>
<?php if(is_admin($u)): ?><div class="event-admin-danger"><button class="button event-delete-trigger" type="button" data-delete-event-open>Delete event</button></div><dialog class="event-delete-dialog" data-delete-event-dialog aria-labelledby="delete-event-title"><form method="post" action="?action=delete_event"><div class="eyebrow">Permanent deletion</div><h2 id="delete-event-title">Delete <?=e($event['title'])?>?</h2><p>This permanently removes the event, every captured image, all guest sessions, and the saved photo album from the server. This cannot be undone.</p><input type="hidden" name="event_id" value="<?=$event['id']?>"><input type="hidden" name="csrf" value="<?=csrf()?>"><div class="event-delete-dialog__actions"><button class="button light" type="button" data-delete-event-cancel>Cancel</button><button class="button event-delete-confirm" type="submit">Delete permanently</button></div></form></dialog><?php endif; ?>
<?php } else: http_response_code(404); ?><main class="shell empty">Page not found.</main><?php endif; footer_html();
