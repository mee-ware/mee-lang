<?php
define("ABSPATH","/tmp/");
function add_filter($a,$b){return true;}
function add_action($a,$b){$GLOBALS['__ganci'][$a][]=$b;return true;}
/* Come sul sito vero: senza mee_lang_senza_filtro il filtro lingua lascia solo la lingua corrente (111). */
function get_option($n,$d=false){return $GLOBALS['__opzioni'][$n] ?? $d;}
function mee_lang_lingua_del_post($id){return $GLOBALS['__meta'][$id]['mee_lang'] ?? '';}
function is_singular(){return true;}
function get_queried_object_id(){return $GLOBALS['__corrente'] ?? 0;}
function current_user_can($c,$id=0){return ! empty( $GLOBALS['__editor'] );}
function get_posts($a){
    if(isset($a['meta_key']) && $a['meta_key']==='tdc_mobile_template_id') {
        $res = array();
        foreach($GLOBALS['__meta'] as $id => $meta) {
            if(isset($meta['tdc_mobile_template_id']) && $meta['tdc_mobile_template_id'] == $a['meta_value']) {
                $res[] = $id;
            }
        }
        return $res;
    }
    return empty($a['mee_lang_senza_filtro'])?array(111):array(110,111);
}
function get_post_meta($id,$k,$s){return isset($GLOBALS['__meta'][$id][$k])?$GLOBALS['__meta'][$id][$k]:'';}
function update_post_meta($id,$k,$v){$GLOBALS['__meta'][$id][$k]=$v;return true;}
function mee_lang_gruppo($id){return isset($GLOBALS['__gruppi'][$id])?$GLOBALS['__gruppi'][$id]:array();}
function mee_lang_scrivi_gruppo($g){foreach($g as $l=>$id){$GLOBALS['__meta'][$id]['mee_lang_gruppo']=$g;}}
function mee_lang_assicura_lingua_base($id,$l){if(!isset($GLOBALS['__meta'][$id]['mee_lang']))$GLOBALS['__meta'][$id]['mee_lang']=$l;}
require __DIR__.'/../includes/tema-newspaper.php';
$GLOBALS['__meta'][10]['tdc_mobile_template_id']='110';
$GLOBALS['__meta'][10]['mee_lang']='it';
$GLOBALS['__meta'][11]['tdc_mobile_template_id']='111';
$GLOBALS['__meta'][11]['mee_lang']='en';
$GLOBALS['__meta'][110]['tdc_is_mobile_template']='1';
$GLOBALS['__meta'][111]['tdc_is_mobile_template']='1';
$GLOBALS['__gruppi'][10]=array('it'=>10,'en'=>11);
$_desktop_before = $GLOBALS['__gruppi'][10];
mee_lang_newspaper_sincronizza_mobile(10);
$desktop_unchanged = ($GLOBALS['__gruppi'][10] === $_desktop_before);
$ok = isset($GLOBALS['__meta'][110]['mee_lang_gruppo']) && isset($GLOBALS['__meta'][111]['mee_lang_gruppo']);
// sitemap mee-lang: esclude mobile sempre
$GLOBALS['__meta'][110]['mee_lang_noindex']='';
$GLOBALS['__meta'][111]['mee_lang_noindex']='';
$ids=array(10,110,111);
$f1=mee_lang_newspaper_mobile_da_sitemap($ids);
$sitemap_ok = !in_array(110,$f1,true) && !in_array(111,$f1,true) && in_array(10,$f1,true);
// yoast: aggiunge tutte le mobile preservando esistenti
$yoast_in=array(999);
$y=mee_lang_newspaper_mobile_yoast_sitemap($yoast_in);
$yoast_ok = in_array(999,$y,true) && in_array(110,$y,true) && in_array(111,$y,true);
$esistenti_ok = in_array('mee_lang_newspaper_sincronizza_mobile', $GLOBALS['__ganci']['save_post_page'] ?? array(), true);
$GLOBALS['__meta'][20]['tdc_mobile_template_id']='120';
$GLOBALS['__meta'][21]['tdc_mobile_template_id']='120';
$GLOBALS['__meta'][120]['tdc_is_mobile_template']='1';
$GLOBALS['__gruppi'][20]=array('it'=>20,'en'=>21);
mee_lang_newspaper_sincronizza_mobile(20);
$condivisa_ok = !isset($GLOBALS['__meta'][120]['mee_lang_gruppo']);

// Check 1
$GLOBALS['__contenuto'] = array(110=>'ciao',111=>'hello');
mee_lang_newspaper_sincronizza_mobile(10);
$content_unchanged = ($GLOBALS['__contenuto'] === array(110=>'ciao',111=>'hello'));
$tema_code = file_get_contents(__DIR__.'/../includes/tema-newspaper.php');
$pos_func = strpos($tema_code, 'function mee_lang_newspaper_e_pagina_mobile');
$sub_code = $pos_func !== false ? substr($tema_code, $pos_func) : '';
$no_update_content = (strpos($sub_code, 'wp_update_post') === false && strpos($sub_code, 'post_content') === false);
$check1_ok = $content_unchanged && $no_update_content;

// Check 2
$check2_ok = (mee_lang_newspaper_destinazione_mobile(110) === 10 && mee_lang_newspaper_destinazione_mobile(10) === 0);

// Check 3
$GLOBALS['__meta'][20]['mee_lang'] = 'it';
$GLOBALS['__meta'][21]['mee_lang'] = 'it';
$GLOBALS['__meta'][120]['mee_lang'] = 'it';
$GLOBALS['__opzioni']['page_on_front'] = 0;
$dest_120 = mee_lang_newspaper_destinazione_mobile(120);
$check3_ok = ($dest_120 === 0);

// Check 4
$GLOBALS['__editor'] = false;
$visita_false = (mee_lang_newspaper_visita_libera(110) === false);
$GLOBALS['__editor'] = true;
$visita_true = (mee_lang_newspaper_visita_libera(110) === true);
$GLOBALS['__editor'] = false;
$_GET['td_action'] = 'tdc';
$visita_get = (mee_lang_newspaper_visita_libera(110) === true);
unset($_GET['td_action']);
$check4_ok = $visita_false && $visita_true && $visita_get;

// Check 5
$GLOBALS['__corrente'] = 110;
$robots_110 = mee_lang_newspaper_mobile_robots(array());
$check5_110 = !empty($robots_110['noindex']) && !empty($robots_110['follow']);
$GLOBALS['__corrente'] = 10;
$robots_10 = mee_lang_newspaper_mobile_robots(array());
$check5_10 = empty($robots_10);
$check5_ok = $check5_110 && $check5_10;
unset($GLOBALS['__corrente']);

$all = $ok && $desktop_unchanged && $sitemap_ok && $yoast_ok && $esistenti_ok && $condivisa_ok && $check1_ok && $check2_ok && $check3_ok && $check4_ok && $check5_ok;
echo $all?"OK all\n":"FAIL desktop=$desktop_unchanged sitemap=$sitemap_ok yoast=$yoast_ok mobile=$ok esistenti=$esistenti_ok condivisa=$condivisa_ok\n";
exit($all ? 0 : 1);

