<?php
require __DIR__.'/config/config.php'; require __DIR__.'/config/db.php'; require_login();
$id=(int)($_GET['id']??0);$stmt=db()->prepare('SELECT uf.*,je.job_id FROM uploaded_files uf LEFT JOIN job_evidence je ON je.uploaded_file_id=uf.id WHERE uf.id=?');$stmt->execute([$id]);$file=$stmt->fetch();if(!$file){http_response_code(404);exit('File not found.');}
$user=current_user();$allowed=in_array($user['role'],['super_admin','operations'],true);
if(!$allowed&&$user['role']==='customer'){$check=db()->prepare('SELECT COUNT(*) FROM collection_jobs j JOIN collection_requests r ON r.id=j.request_id JOIN account_users au ON au.account_id=r.account_id WHERE j.id=? AND au.user_id=?');$check->execute([$file['job_id'],$user['id']]);$allowed=(int)$check->fetchColumn()>0;}
if(!$allowed&&$user['role']==='field_staff'){$check=db()->prepare('SELECT COUNT(*) FROM job_assignments ja JOIN team_members tm ON tm.team_id=ja.team_id WHERE ja.job_id=? AND ja.ended_at IS NULL AND tm.user_id=? AND tm.starts_on<=CURDATE() AND (tm.ends_on IS NULL OR tm.ends_on>=CURDATE())');$check->execute([$file['job_id'],$user['id']]);$allowed=(int)$check->fetchColumn()>0;}
if(!$allowed){http_response_code(403);exit('You do not have permission to access this file.');}
$relative=(string)$file['stored_path'];if($relative===''||strpos($relative,'..')!==false){http_response_code(404);exit('File not found.');}
$root=realpath(UPLOAD_PATH);$path=realpath(UPLOAD_PATH.DIRECTORY_SEPARATOR.str_replace(['/', '\\'],DIRECTORY_SEPARATOR,$relative));
if($root===false||$path===false||strpos($path,$root.DIRECTORY_SEPARATOR)!==0||!is_file($path)){http_response_code(404);exit('File not found.');}
header('Content-Type: '.$file['mime_type']);header('Content-Length: '.filesize($path));header('X-Content-Type-Options: nosniff');header('Content-Disposition: inline; filename="evidence.'.pathinfo($path,PATHINFO_EXTENSION).'"');readfile($path);
