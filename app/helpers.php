<?php

function is_debug(){ global $CONFIG; return !empty($CONFIG['debug']); }
function base_url($params = []){
    global $CONFIG;
    if (empty($CONFIG['app_url'])) {
        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on') ? 'https' : 'http';
        $CONFIG['app_url'] = $scheme.'://'.$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'];
    }
    $u = $CONFIG['app_url'];
    if ($params) $u .= (strpos($u,'?')===false?'?':'&') . http_build_query($params);
    return $u;
}
function json_out($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }