<?php
require __DIR__.'/../../app/Core/Appearance.php';
$c = array_values(array_filter(get_declared_classes(), fn($c)=>str_ends_with($c,'Appearance')))[0];
$bad = ['@\69mport "https://e/x.css";','a{background:u\72l(https://e/x)}','a{background:image-set("https://e/x" 1x)}',
 'a{background:-webkit-image-set("https://e/x" 1x)}','a{background:url(/**/https://e/x)}',"a{background:URL(  'HTTPS://e/x')}",
 'a{background:url(//e/x)}','@font-face{src:url(https://e/f)}','a{background:url(/media/../x)}','a{background:image("https://e/x")}'];
$f=0; foreach ($bad as $b) { if ($c::cssError($b)===null) { echo "FAIL accepted: $b\n"; $f++; } }
foreach (['a{background:url(/media/x.png)}','a{color:red}','a{background:url("/assets/a.svg")}'] as $g) { if ($c::cssError($g)!==null) { echo "FAIL rejected: $g\n"; $f++; } }
echo $f?"FAILED\n":"OK css filter\n"; exit($f?1:0);
