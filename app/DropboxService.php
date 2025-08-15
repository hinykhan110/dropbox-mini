<?php

class DropboxService{
    private $id,$secret,$redirect;
    function __construct($id,$s,$r){ $this->id=$id; $this->secret=$s; $this->redirect=$r; }

    function authUrl($state){
        $p=http_build_query([
            'client_id'=>$this->id,'response_type'=>'code',
            'redirect_uri'=>$this->redirect,
            'token_access_type'=>'offline',
            'state'=>$state
        ]);
        return "https://www.dropbox.com/oauth2/authorize?$p";
    }

    function token($code){
        $ch=curl_init("https://api.dropboxapi.com/oauth2/token");
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>http_build_query([
                'code'=>$code,'grant_type'=>'authorization_code',
                'client_id'=>$this->id,'client_secret'=>$this->secret,
                'redirect_uri'=>$this->redirect
            ]),
            CURLOPT_RETURNTRANSFER=>true
        ]);
        $res=curl_exec($ch); if($res===false) throw new Exception(curl_error($ch));
        $http=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if($http>=400) throw new Exception("Token exchange failed: $res");
        return json_decode($res,true);
    }

    function refresh($refresh_token){
        $ch=curl_init("https://api.dropboxapi.com/oauth2/token");
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>http_build_query([
                'refresh_token'=>$refresh_token,
                'grant_type'=>'refresh_token',
                'client_id'=>$this->id,
                'client_secret'=>$this->secret,
            ]),
            CURLOPT_RETURNTRANSFER=>true
        ]);
        $res=curl_exec($ch); if($res===false) throw new Exception(curl_error($ch));
        $http=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        if($http>=400) throw new Exception("Refresh failed: $res");
        return json_decode($res,true);
    }

    function revoke($token){
        $ch = curl_init("https://api.dropboxapi.com/2/auth/token/revoke");
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>["Authorization: Bearer $token"],
            CURLOPT_RETURNTRANSFER=>true
        ]);
        curl_exec($ch); curl_close($ch);
    }

    private function apiJsonRaw($token,$url,$payload,&$http=null){
        $ch=curl_init($url);
        curl_setopt_array($ch,[
            CURLOPT_POST=>true,
            CURLOPT_HTTPHEADER=>["Authorization: Bearer $token","Content-Type: application/json"],
            CURLOPT_POSTFIELDS=>json_encode($payload),
            CURLOPT_RETURNTRANSFER=>true
        ]);
        $res=curl_exec($ch); if($res===false){ $e=curl_error($ch); curl_close($ch); throw new Exception($e); }
        $http=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
        return json_decode($res,true);
    }

    private function looksExpired($resp){
        if (!is_array($resp)) return false;
        return (!empty($resp['error']['.tag']) && $resp['error']['.tag']==='expired_access_token');
    }

    private function apiJsonWithRetry($u, $url, $payload){
        $token  = $u['dropbox_access_token'];
        $result = $this->apiJsonRaw($token,$url,$payload,$http);

        if ($http==401 || $this->looksExpired($result)) {
            if (!empty($u['dropbox_refresh_token'])) {
                $ref = $this->refresh($u['dropbox_refresh_token']);
                $newAccess  = $ref['access_token'] ?? null;
                $expires_in = $ref['expires_in'] ?? null;
                if ($newAccess) {
                    Users::saveAccessOnly($u['id'], $newAccess, $expires_in ? (time()+$expires_in-60) : null);
                    Auth::refresh($u['id']);
                    $u = Auth::user();
                    $result = $this->apiJsonRaw($u['dropbox_access_token'],$url,$payload,$http);
                }
            }
        }
        if ($http>=400) throw new Exception("Dropbox API error: ".json_encode($result));
        return $result;
    }

    function listFolder($user,$path=""){
        return $this->apiJsonWithRetry($user,"https://api.dropboxapi.com/2/files/list_folder",[
            "path"=>$path,"recursive"=>false,"include_deleted"=>false,"limit"=>2000
        ]);
    }
    function createFolder($user,$path){
        return $this->apiJsonWithRetry($user,"https://api.dropboxapi.com/2/files/create_folder_v2",[
            "path"=>$path,"autorename"=>true
        ]);
    }
    function upload($user,$path,$bytes){
        $do = function($tok) use ($path,$bytes){
            $ch=curl_init("https://content.dropboxapi.com/2/files/upload");
            $args=json_encode(["path"=>$path,"mode"=>"add","autorename"=>true,"mute"=>false]);
            curl_setopt_array($ch,[
                CURLOPT_POST=>true,
                CURLOPT_HTTPHEADER=>[
                    "Authorization: Bearer $tok",
                    "Content-Type: application/octet-stream",
                    "Dropbox-API-Arg: $args"
                ],
                CURLOPT_POSTFIELDS=>$bytes,
                CURLOPT_RETURNTRANSFER=>true
            ]);
            $res=curl_exec($ch); if($res===false){ $e=curl_error($ch); curl_close($ch); throw new Exception($e); }
            $http=curl_getinfo($ch,CURLINFO_HTTP_CODE); curl_close($ch);
            return [$http, json_decode($res,true)];
        };

        [$http,$resp] = $do($user['dropbox_access_token']);
        if ($http==401 || $this->looksExpired($resp)) {
            if (!empty($user['dropbox_refresh_token'])){
                $ref = $this->refresh($user['dropbox_refresh_token']);
                $newAccess  = $ref['access_token'] ?? null;
                $expires_in = $ref['expires_in'] ?? null;
                if ($newAccess){
                    Users::saveAccessOnly($user['id'],$newAccess, $expires_in ? (time()+$expires_in-60) : null);
                    Auth::refresh($user['id']);
                    $user = Auth::user();
                    [$http,$resp] = $do($user['dropbox_access_token']);
                }
            }
        }
        if ($http>=400) throw new Exception("Upload error: ".json_encode($resp));
        return $resp;
    }
    function tempLink($token,$path){
        return $this->apiJsonRaw($token,"https://api.dropboxapi.com/2/files/get_temporary_link",["path"=>$path],$http);
    }
}