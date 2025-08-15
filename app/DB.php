<?php

class DB {
    public static function pdo(){
        static $pdo=null; global $CONFIG;
        if(!$pdo){
            $c = $CONFIG['db'];
            $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        }
        return $pdo;
    }
}

function ensure_schema_seed(){
    try {
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            dropbox_access_token TEXT NULL,
            dropbox_refresh_token TEXT NULL,
            dropbox_expires_at INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        DB::pdo()->exec($sql);

      
        try { DB::pdo()->exec("ALTER TABLE users ADD COLUMN dropbox_refresh_token TEXT NULL"); } catch(Throwable $e){}
        try { DB::pdo()->exec("ALTER TABLE users ADD COLUMN dropbox_expires_at INT NULL"); } catch(Throwable $e){}

        $cnt = (int)DB::pdo()->query("SELECT COUNT(*) c FROM users")->fetchColumn();
        if ($cnt === 0) {
        
            $hash = password_hash('admin123', PASSWORD_BCRYPT);
            $st = DB::pdo()->prepare("INSERT INTO users(name,email,password_hash) VALUES(?,?,?)");
            $st->execute(['Admin','admin@example.com',$hash]);
        }
    } catch (Throwable $e) {
        if (is_debug()) die("DB bootstrap failed: ".htmlspecialchars($e->getMessage()));
        else die("DB Error");
    }
}