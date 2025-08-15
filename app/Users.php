<?php

class Users{
    public static function list(){
        return DB::pdo()->query("SELECT id,name,email,(dropbox_access_token IS NOT NULL) AS connected FROM users ORDER BY id DESC")->fetchAll();
    }
    public static function create($name,$email,$password){
        $st = DB::pdo()->prepare("INSERT INTO users(name,email,password_hash) VALUES(?,?,?)");
        $st->execute([trim($name), strtolower(trim($email)), password_hash(trim($password), PASSWORD_BCRYPT)]);
        return DB::pdo()->lastInsertId();
    }
    public static function update($id,$name,$email,$password=null){
        if($password && trim($password)!==''){
            $st = DB::pdo()->prepare("UPDATE users SET name=?,email=?,password_hash=? WHERE id=?");
            $st->execute([trim($name), strtolower(trim($email)), password_hash(trim($password), PASSWORD_BCRYPT), (int)$id]);
        } else {
            $st = DB::pdo()->prepare("UPDATE users SET name=?,email=? WHERE id=?");
            $st->execute([trim($name), strtolower(trim($email)), (int)$id]);
        }
        return true;
    }
    public static function delete($id){
        $st = DB::pdo()->prepare("DELETE FROM users WHERE id=?");
        $st->execute([(int)$id]); return true;
    }
    public static function saveTokens($id,$access,$refresh,$expiresAt){
        $st = DB::pdo()->prepare("UPDATE users
            SET dropbox_access_token=?, dropbox_refresh_token=?, dropbox_expires_at=?
            WHERE id=?");
        $st->execute([$access,$refresh,$expiresAt,(int)$id]);
        return true;
    }
    public static function saveAccessOnly($id,$access,$expiresAt=null){
        $st = DB::pdo()->prepare("UPDATE users
            SET dropbox_access_token=?, dropbox_expires_at=?
            WHERE id=?");
        $st->execute([$access,$expiresAt,(int)$id]);
        return true;
    }
    public static function disconnect($id){
        $st = DB::pdo()->prepare("UPDATE users
            SET dropbox_access_token=NULL, dropbox_refresh_token=NULL, dropbox_expires_at=NULL
            WHERE id=?");
        $st->execute([(int)$id]);
        return true;
    }
}