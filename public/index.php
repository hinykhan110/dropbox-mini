<?php

require __DIR__ . '/../app/bootstrap.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$logged = Auth::user();


// if ($action==='diag' && is_debug()){
//     header('Content-Type: text/plain');
//     echo "PHP_SELF = ".$_SERVER['PHP_SELF']."\n";
//     echo "Base URL = ".base_url()."\n";
//     echo "Redirect = ".$GLOBALS['CONFIG']['dropbox']['redirect_uri']."\n\n";
//     $q = DB::pdo()->query("SELECT id,name,email,LENGTH(password_hash) hash_len, (dropbox_access_token IS NOT NULL) has_token FROM users ORDER BY id");
//     foreach($q as $r){
//         echo "id={$r['id']} email={$r['email']} hash_len={$r['hash_len']} token={$r['has_token']}\n";
//     }
//     exit;
// }

// auth
if ($action==='login' && $_SERVER['REQUEST_METHOD']==='POST'){
    $email = $_POST['email']??''; $pass  = $_POST['password']??'';
    if(!$email || !$pass){ header('Location: '.base_url(['e'=>1])); exit; }
    if(Auth::attempt($email,$pass)){ header('Location: '.base_url()); exit; }
    header('Location: '.base_url(['e'=>1])); exit;
}
if ($action==='logout'){ Auth::logout(); header('Location: '.base_url()); exit; }


if ($action==='oauth_connect'){
    Auth::require(); global $CONFIG;
    $svc = new DropboxService($CONFIG['dropbox']['client_id'],$CONFIG['dropbox']['client_secret'],$CONFIG['dropbox']['redirect_uri']);
    $state = bin2hex(random_bytes(8)); $_SESSION['oauth_state']=$state;
    header('Location: '.$svc->authUrl($state)); exit;
}
if ($action==='oauth_callback'){
    Auth::require(); global $CONFIG;
    $qs_state = $_GET['state'] ?? ''; $saved = $_SESSION['oauth_state'] ?? '';
    if(!$qs_state || $qs_state !== $saved){ echo "Invalid OAuth state"; exit; }
    unset($_SESSION['oauth_state']);
    if(isset($_GET['error'])){ echo "OAuth Error: ".htmlspecialchars($_GET['error_description']??$_GET['error']); exit; }
    $code = $_GET['code'] ?? ''; if(!$code){ echo "Missing code"; exit; }
    $svc = new DropboxService($CONFIG['dropbox']['client_id'],$CONFIG['dropbox']['client_secret'],$CONFIG['dropbox']['redirect_uri']);
    try{
        $tok = $svc->token($code);
        $access  = $tok['access_token']  ?? null;
        $refresh = $tok['refresh_token'] ?? null;
        $expires = isset($tok['expires_in']) ? (time() + (int)$tok['expires_in'] - 60) : null;
        if(!$access) throw new Exception("No token in response");

        $u = Auth::user();
        Users::saveTokens($u['id'],$access,$refresh,$expires);
        Auth::refresh($u['id']);
        header('Location: '.base_url()); exit;
    }catch(Throwable $e){
        echo "OAuth failed: ".htmlspecialchars($e->getMessage());
    }
    exit;
}


if (in_array($action,['users_list','user_save','user_delete','dbx_list','dbx_upload','dbx_create_folder','dbx_disconnect'])){
    Auth::require(); 
    global $CONFIG;

    $u     = Auth::user();
    $svc   = new DropboxService($CONFIG['dropbox']['client_id'],$CONFIG['dropbox']['client_secret'],$CONFIG['dropbox']['redirect_uri']);
    $token = $u['dropbox_access_token'] ?? null;

    if ($action==='users_list'){ json_out(['ok'=>true,'data'=>Users::list()]); }

    if ($action==='user_save' && $_SERVER['REQUEST_METHOD']==='POST'){
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $pwd = $_POST['password']??'';
        if(!$name || !$email) json_out(['ok'=>false,'msg'=>'Name and Email required']);
        try{
            if($id){ Users::update($id,$name,$email,$pwd?:null); }
            else{
                if(!$pwd) json_out(['ok'=>false,'msg'=>'Password required for new user']);
                Users::create($name,$email,$pwd);
            }
            json_out(['ok'=>true]);
        }catch(Throwable $e){ json_out(['ok'=>false,'msg'=>$e->getMessage()]); }
    }

    if ($action==='dbx_disconnect' && $_SERVER['REQUEST_METHOD']==='POST'){
        try{
            if (!empty($token)) { $svc->revoke($token); }
            Users::disconnect($u['id']);
            Auth::refresh($u['id']);
            json_out(['ok'=>true]);
        }catch(Throwable $e){
            json_out(['ok'=>false,'msg'=>$e->getMessage()]);
        }
    }

    if ($action==='user_delete' && $_SERVER['REQUEST_METHOD']==='POST'){
        $id=(int)($_POST['id']??0); if(!$id) json_out(['ok'=>false,'msg'=>'ID required']);
        try{ Users::delete($id); json_out(['ok'=>true]); }catch(Throwable $e){ json_out(['ok'=>false,'msg'=>$e->getMessage()]); }
    }

    if ($action==='dbx_list'){
        if(empty($u['dropbox_access_token'])) json_out(['ok'=>false,'msg'=>'Not connected']);
        try{
            $resp = $svc->listFolder($u, "");
            $out  = [];
            foreach(($resp['entries'] ?? []) as $e){
                $e['temp_link'] = null;
                if ($e['.tag'] === 'file') {
                    try{
                        $tl = $svc->tempLink(Auth::user()['dropbox_access_token'], $e['path_lower']);
                        $e['temp_link'] = $tl['link'] ?? null;
                    }catch(Throwable $ignore){}
                }
                $out[] = $e;
            }
            json_out(['ok'=>true,'data'=>$out]);
        } catch(Throwable $e){
            json_out(['ok'=>false,'msg'=>$e->getMessage()]);
        }
    }

    if ($action==='dbx_create_folder' && $_SERVER['REQUEST_METHOD']==='POST'){
        if(empty($u['dropbox_access_token'])) json_out(['ok'=>false,'msg'=>'Not connected']);
        $folder = trim($_POST['folder']??''); if(!$folder) json_out(['ok'=>false,'msg'=>'Folder path required']);
        try{ $resp=$svc->createFolder($u,$folder); json_out(['ok'=>true,'data'=>$resp]); }
        catch(Throwable $e){ json_out(['ok'=>false,'msg'=>$e->getMessage()]); }
    }

    if ($action==='dbx_upload' && $_SERVER['REQUEST_METHOD']==='POST'){
        if(empty($u['dropbox_access_token'])) json_out(['ok'=>false,'msg'=>'Not connected']);
        if(!isset($_FILES['file']) || $_FILES['file']['error']!==UPLOAD_ERR_OK) json_out(['ok'=>false,'msg'=>'File upload error']);

        $path = trim($_POST['path']??'');
        $name = $_FILES['file']['name'];
        $tmp  = $_FILES['file']['tmp_name'];
        $dbxPath = $path ?: ("/".$name);

        try{
            $resp = $svc->upload($u, $dbxPath, file_get_contents($tmp));

            $tmpLink = null;
            if (preg_match('/\.(png|jpe?g|gif|webp|bmp|svg)$/i', $name)) {
                try{
                    $tl = $svc->tempLink(Auth::user()['dropbox_access_token'], $dbxPath);
                    $tmpLink = $tl['link'] ?? null;
                }catch(Throwable $ignore){}
            }

            json_out([
                'ok'=>true,
                'data'=>$resp,
                'link'=>$tmpLink,
                'is_image'=>(bool)preg_match('/\.(png|jpe?g|gif|webp|bmp|svg)$/i', $name),
                'path'=>$dbxPath,
                'name'=>$name
            ]);
        }catch(Throwable $e){
            json_out(['ok'=>false,'msg'=>$e->getMessage()]);
        }
    }
}


if (!$logged){
    $err = isset($_GET['e']);
    require __DIR__.'/../views/login.php';
    exit;
}

$urlUsersList = base_url(['action'=>'users_list']);
$urlBasePost  = base_url();
$urlDbxList   = base_url(['action'=>'dbx_list']);
require __DIR__.'/../views/dashboard.php';