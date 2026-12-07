<?php

    

    function CreateConnexion() {

        require_once dirname(__DIR__, 2).'/config.php';

        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

        return $conn;


    }




?>