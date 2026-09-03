<?php
namespace App\Traits;

use Exception;

trait CurlTrait
{
    private $ch;
    private $response = false;

    /**
     * @param string $url
     */
    public function __construct($url = null){
        $this->ch = curl_init($url);
    }

    public function setCurlInit($url){
        $this->ch = curl_init($url);
    }


    /**
     * Передача параметров в curl запросе массивом
     * @param array $options
     */
    public function setCurlOpt(array $options = array()){
        foreach ($options as $key => $val) {
            curl_setopt($this->ch, $key, $val);
            if(CURLOPT_CUSTOMREQUEST === $key){
                curl_setopt($this->ch, CURLOPT_CUSTOMREQUEST, 'POST');
            }
        }
    }

    /**
     * Передача параметров в curl запросе строкой
     * @param string $options
     */
    public function setCurlOptString(string $options){
        curl_setopt($this->ch, CURLOPT_POSTFIELDS, $options);
    }


    /**
     * Вывод ответа curl запроса
     * @return string
     * @throws Exception On cURL error
     */
    public function getResponse(): string
    {
        if ($this->response) {
            return $this->response;
        }
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);
        $response = curl_exec($this->ch);
        $error = curl_error($this->ch);
        $errno = curl_errno($this->ch);

        if (is_resource($this->ch)) {
            curl_close($this->ch);
        }

        if (0 !== $errno) {
            throw new Exception($error, $errno);
        }

        return $this->response = $response;
    }

    public function getCurl($url, $data, $header)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $this->getStingData($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array($header));
        $output = curl_exec($ch);
        curl_close($ch);
        return $output;
    }

    public function getCurlJSON($value)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $value);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        $output = curl_exec($ch);
        curl_close($ch);
        return json_decode($output, true);
    }

    public function getStingData($data =[]){
        $dataString = "";
        foreach ($data as $key => $value) {
            if($value === end($data))
                $dataString .= $key."=".$value;
            else
                $dataString .= $key."=".$value."&";
        }
        return $dataString;
    }
}
