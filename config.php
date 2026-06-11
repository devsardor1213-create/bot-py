<?php
define('BOT_TOKEN', '8891206536:AAHEvcWNg_fCESb_m2XGkDLJT_zWbHTWqDI');
define('BOT_USERNAME', 'EngilshTiliOlishBot');
define('DB_HOST', 'sql213.infinityfree.com');
define('DB_USER', 'if0_42129168');
define('DB_PASS', '2NEBtsBiGlAwB');
define('DB_NAME', 'if0_42129168_bot'); // YANGI BAZA NOMI YARATING!

function getPDO() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (\PDOException $e) {
            throw new \PDOException($e->getMessage(), (int)$e->getCode());
        }
    }
    return $pdo;
}

function apiRequest($method, $parameters) {
    if (!is_string($method)) {
        error_log("Method name must be a string\n");
        return false;
    }

    if (!$parameters) {
        $parameters = array();
    } else if (!is_array($parameters)) {
        error_log("Parameters must be an array\n");
        return false;
    }

    $handle = curl_init('https://api.telegram.org/bot' . BOT_TOKEN . '/' . $method);
    curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($handle, CURLOPT_TIMEOUT, 60);
    curl_setopt($handle, CURLOPT_POST, true);
    curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($parameters));
    curl_setopt($handle, CURLOPT_HTTPHEADER, array("Content-Type: application/json"));

    $response = curl_exec($handle);
    if ($response === false) {
        curl_close($handle);
        return false;
    }

    curl_close($handle);
    $response = json_decode($response, true);
    if ($response['ok'] == false) {
        error_log("Telegram API error: " . print_r($response, true));
        return false;
    }

    return $response['result'];
}
