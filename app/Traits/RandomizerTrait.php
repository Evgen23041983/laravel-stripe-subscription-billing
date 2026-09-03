<?php
namespace App\Traits;

trait RandomizerTrait
{
    public static function getRandomString($length)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $randstring = '';
        for ($i = 0; $i < $length; $i++) {
            $randstring .= $characters[rand(0, strlen($characters) - 1)];
        }
        return $randstring;
    }

    public static function getRandomStringWithTime($length)
    {
        $arrData = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $arrDate = ['m', 'd', 'y', 'H', 'i', 's'];
        $res = '';
        for ($i = 0; $i < $length; $i++) {
            $res .= $arrData[rand(0, strlen($arrData) - 1)];
            if ($i < count($arrDate))
                $res .= date($arrDate[$i]);
        }
        return $res;
    }

    public static function getRandomInteger($length, $small = true)
    {
        $arrData = '0123456789';
        $res = '';
        if (!$small) {
            $arrDate = ['s', 'i', 'H', 'd', 'm', 'y'];
            for ($i = 0; $i < $length; $i++) {
                $res .= $arrData[rand(0, strlen($arrData) - 1)];
                if ($i < count($arrDate))
                    $res .= date($arrDate[$i]);
            }
        } else {
            for ($i = 0; $i < $length; $i++) {
                $res .= $arrData[rand(0, strlen($arrData) - 1)];
            }
        }
        return $res;
    }
}
