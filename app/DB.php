<?php

/**
 *
 */

namespace app;

use \Exception;
use \PDO;

class DB
{
    private static $_instance = null;
    public $db;

    /**
     * Keep one EasyDB connection per PHP request. PHP-FPM/shared hosting does
     * not pool this object across requests, but several models/controllers can
     * otherwise open duplicate connections during the same request.
     */
    public static function instance()
    {
        if (self::$_instance === null) {
            self::$_instance = new self;
        }

        return self::$_instance;
    }

    public function __construct()
    {
        $dbname = $GLOBALS['db'];
        $user = $GLOBALS['user'];
        $pass = $GLOBALS['pass'];

        $this->db = \ParagonIE\EasyDB\Factory::fromArray([
            "mysql:host=localhost;dbname=$dbname",
            $user,
            $pass,
            [
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ
            ]
        ]);
    }
    static public function con()
    {
        return self::instance()->db;
    }
}
