<?php


namespace App\Traits;


class ChatMessage
{
       public $pre;


    public $name;
    public $color;

    // Methods
    function set_name($name)
    {
        $this->name = $name;

    }
      function dotline()
    {
        $this->pre=$this->pre."-----------------------------------\n";
    }

    public  function boldHeader($string)
    {
        return $this->pre=$this->pre. "*".$string."*\n";
    }


    public  function bold($string)
    {
        return $this->pre=$this->pre."*".$string."* ";
    }

    public  function detail($string)
    {
        return $this->pre=$this->pre.$string;
    }

    public function nline()
    {
        return $this->pre=$this->pre."\n";
    }

    public function space()
    {
        return $this->pre=$this->pre." ";
    }

    public function tabSpace()
    {
        return $this->pre=$this->pre."    ";
    }

    public function attach($string)
    {
        return $this->pre=$this->pre."\n".$string."\n";
    }

    public function heading($string)
    {
        return $this->pre=$this->pre.$string."\n";
    }

    function get_message() {
        return $this->pre;
    }


}