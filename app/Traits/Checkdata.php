<?php


namespace App\Traits;


use App\Models\Customer;
use App\Models\PaymentTransaction;
use App\Models\UsCustomerInvoice;
use http\Env\Request;

trait Checkdata
{

    // Methods
public function data_finishes($detail){
    $var = NULL;

    $first=json_decode($detail->first, true);
    if(empty($first)){
        $first=array($var);
    }
    $pasting=json_decode($detail->pasting, true);
    if(empty($pasting)){
        $pasting=array($var);
    }
    $bossing=json_decode(@$detail->bossing, true);
    if(empty($bossing)){
        $bossing=array($var);
    }
    $barrier_material=json_decode(@$detail->barrier_material, true);
    if(empty($barrier_material)){
        $barrier_material=array($var);
    }
    if($barrier_material[0]=="White"){
        $barrier_material=array("Barrier Material (white)");
    }
    $cut=json_decode($detail->cut, true);
    if(empty($cut)){
        $cut=array($var);
    }
    if($detail->zipper){
        $zipper=array($detail->zipper.("(Zipper)"));
    }else{
        $zipper=array($detail->zipper);
    }
    if($detail->tear_notch==1){
        $tear_notch=array("Tear Notch");
    }else{
        $tear_notch=array();
    }
    if($detail->hanghole==1){
        $hang_hole=array("Hang Hole ($detail->hole)");
    }else{
        $hang_hole=array();
    }
    $a=array_merge($first,$pasting,$bossing,$cut,$zipper,$barrier_material,$tear_notch,$hang_hole);
    $a=array_filter($a);
    $a=array_values($a);
    $count1=count($a);
dd($a);



}
}
class MyClass {
    use Checkdata;
}
