<?php

// Packs the plugin into a file a server can load: php -d phar.readonly=0 build.php <Name>.phar
declare(strict_types=1);

$target = $argv[1] ?? exit("Usage: php -d phar.readonly=0 build.php <Name>.phar\n");
if (file_exists($target)) {
    unlink($target);
}
$phar = new Phar($target);
$phar->setStub('<?php __HALT_COMPILER();');
foreach (['plugin.yml', 'LICENSE'] as $file) {
    $phar->addFile(__DIR__ . "/$file", $file);
}
$phar->buildFromDirectory(__DIR__, '#[\\\\/](src|resources)[\\\\/].+$#');
echo "$target: ", count($phar), " files\n";
