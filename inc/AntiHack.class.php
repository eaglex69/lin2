<?php

/**
* Класс фильтрации глобальных переменных
* Соавтор: Кредитор
* Icq: 441460
* Email: kpegumop@yandex.ru
* Сайт: http://gix.su - Безопасные сделки, модули и дизайны для ваших сайтов, seo скрипты, оптимизация, безопасность
* Любые скрипты на заказ
*/

class AntiHack {

     private $getarr = ''; // Ключ для распознавания массива
   
     private $input = array(); // Массив для фильтрации

     private $arraykey = 256; // максимальное количество символов в ключе массива

     private $arrayvalue = 100000; // максимальное количество символов в значении массива

     // Ключи для удаления из массива _SERVER
     private $arrayserverkey = 'COMSPEC;SYSTEMROOT;PATHEXT;UNIQUE_ID;PATH;GATEWAY_INTERFACE;SERVER_SIGNATURE;SERVER_ADMIN;PERL5LIB';


   function __construct()
   {
      $this->filter($this ->input, $this->getarr);
   }


   private function __cleaning($input, $keyss, $getarr)
   {
                 $input = (string)$input;
                 if (!empty($input) && $keyss == 'value' && $getarr != 'post') $input = urldecode($input);

                 $charset = mb_detect_encoding($input, array('UTF-8', 'Windows-1251', 'ASCII'), true);
                 if ($charset === false) {
                     $charset = 'UTF-8';
                 }
                 $input = (($charset != 'UTF-8') ? iconv((($charset === 'ASCII') ? 'WINDOWS-1251' : $charset), 'UTF-8//IGNORE', $input) : $input);

                 if (!empty($input) && $keyss === 'key')
                 {
                  $input = preg_replace('#[^a-z0-9-_]+#i', '', $input);
                  $input = (string)strip_tags($input);
                 }
                 elseif (($getarr === 'get' || !empty($input)) && $keyss === 'value')
                 {

                 if ($getarr === 'get')
                 {
                 $input = preg_replace('#[^(a-z0-9-_\(\)\&\=\?\;\:\.\/\]\[)|(\x7F-\xFF)|(\s)]+#is', '', $input);
                 $input = str_replace('../', '', $input);
                 }
                 elseif ($getarr === 'post')
                 {
                       $input = str_replace('javascript', 'jаvаsсriрt', $input);
                       $input = htmlentities($input, ENT_QUOTES, 'UTF-8');
                       $input = addslashes($input);
                 }
                 elseif ($getarr === 'files')
                 {
                      if (!is_string($input))
                      {
                      $input = intval($input);
                      }
                      else
                      {
                      $input = preg_replace('#[^(a-zа-я0-9-_\(\)\&\=\?\;\:\.\/)|(\x7F-\xFF)|(\s)]+#is', '', $input);
                      }
                 }
                 elseif ($getarr === 'cookie')
                 {
                 $input = preg_replace('#[^a-z0-9-_]+#i', '', $input);
                 }
                 elseif ($getarr === 'server')
                 {
                 $input = str_replace('\\', '/', $input);
                 $input = preg_replace('#[^a-z0-9-_\/\.\s\:\;\,\?\=\@]+#i', '', $input);
                 }
                 elseif ($getarr === 'request')
                 {
                      if (!is_string($input))
                      {
                      $input = intval($input);
                      }
                      else
                      {
                      $input = htmlentities($input, ENT_QUOTES, 'UTF-8');
                      }
                 }
                 else
                 {
                 $input = (string)htmlentities($input, ENT_QUOTES, 'UTF-8');
                 $input = strip_tags($input);
                 }
            }

       return $input;
   }



   private function __sorting($input, $getarr)
   {
      if (!is_array($input)) return array();

      $arr_delete = explode(';', $this->arrayserverkey);
      $result = array();

      foreach($input as $key => $value)
     {
             if ($getarr === 'server')
             {
             $key = strtoupper((string)$key);
                  for ($i = 0; $i < count($arr_delete); $i++)
                  {
                        if (strnatcasecmp($key, $arr_delete[$i]) === 0) $value = null;
                  }
            }

             if ((!$key || $key == '' || $value === null || strlen((string)$key) > $this->arraykey) || ($getarr === 'files' && (empty($input[$key]['tmp_name']) || !is_uploaded_file($input[$key]['tmp_name'])))) continue;

             if (!is_array($value)) {
                   if (strlen((string)$value) > $this->arrayvalue) continue;

                   $result[$this->__cleaning($key, 'key', $getarr)] = $this->__cleaning($value, 'value', $getarr);
             }
             else {
                   foreach($value as $item => $field) {
                          if ($field === '' || $field === null || strlen((string)$item) > $this->arraykey || (!is_array($field) && strlen((string)$field) > $this->arrayvalue)) continue;

                          if (!is_array($field)) {
                              $value[$this->__cleaning($item, 'key', $getarr)] = $this->__cleaning($field, 'value', $getarr);
                          }
                   }
                   $result[$this->__cleaning($key, 'key', $getarr)] = $value;
             }
       }
       return $result;
   }



   function filter($input, $getarr)
   {
      if (!is_array($input) || count($input) === 0) {
             return array();
      }
             $getarr = strtolower((string)$getarr);
             $getarr = str_replace(' ', '', trim($getarr));
             return $this->__sorting($input, $getarr);
   }



}//end AntiHack
?>