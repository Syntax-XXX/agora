<?php
require $argv[1].'/app/Core/Appearance.php';
$c = array_values(array_filter(get_declared_classes(), fn($c)=>str_ends_with($c,'Appearance')))[0];
$cases = ['a{background:url(/media/x.png)}'=>'ok',
 '@\69mport "https://evil/x.css";'=>'bad','a{background:u\72l(https://evil/x)}'=>'bad',
 'a{background-image:image-set("https://evil/x.png" 1x)}'=>'bad','a{background:-webkit-image-set("https://e/x" 1x)}'=>'bad',
 'a{background:url(/**/https://evil/x)}'=>'bad',"a{background:URL(  'HTTPS://evil/x')}"=>'bad',
 'a{background:url(//evil/x)}'=>'bad','@font-face{src:url(https://evil/f.woff)}'=>'bad'];
foreach ($cases as $css=>$want) { $e = $c::cssError($css); $got = $e===null?'ok':'bad'; printf("%s  want=%s got=%s  %s\n", $got===$want?'PASS':'FAIL', $want, $got, $css); }
