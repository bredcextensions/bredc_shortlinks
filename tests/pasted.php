<?php
define('_JEXEC', 1);
require __DIR__.'/../src/admin/src/PastedReferences.php';
use Bredc\Component\Bredcshortlinks\Administrator\PastedReferences;
foreach (['https://example.org/link/abc','/link/abc','link/abc?x=1','/link/abc#top','{bredcshortlinks id 10}',
    'https://other.example/link/abc','/link/abcd','/other/link/abc','{bredcshortlinks id 100}'] as $n=>$value) {
    if (PastedReferences::matches('<a href="'.$value.'">sample</a>', 'https://example.org/link/abc',10) !== ($n<5)) throw new Exception($value);
}
echo "PASS pasted reference boundaries\n";
