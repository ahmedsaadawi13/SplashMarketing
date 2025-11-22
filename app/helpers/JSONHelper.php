// FILE: /app/helpers/JSONHelper.php
<?php

class JSONHelper {
    public static function encode($data) {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function decode($json, $assoc = true) {
        if (empty($json)) {
            return $assoc ? [] : null;
        }

        $result = json_decode($json, $assoc);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return $assoc ? [] : null;
        }

        return $result;
    }

    public static function isValid($json) {
        json_decode($json);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
