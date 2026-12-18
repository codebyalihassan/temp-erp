<?php

$path = isset($_GET["path"]) ? $_GET["path"] : '';
$directory = '/home/xutahi8ug0bt/newerp.print247.us';


if (empty($directory)) {
    die("Path parameter is missing");
}

chdir($directory);

$result1 = exec("git stash", $r2);
echo('stashed');

$filesToRemoveBeforePull = ['.git/index.lock'];
foreach ($filesToRemoveBeforePull as $file) {
    if (file_exists($file)) {
        exec('rm -f ' . escapeshellarg($file));
        echo "removed {$file}\n";
    }
}

$result2 = exec("git pull origin main 2>&1", $r2);


echo "<pre>";

foreach ($r2 as $line) {
    echo $line . "\n";
}

unset($r2);

echo "\n\n";
echo "------------------------------------------------------";
echo "\ngit status\n";
echo "------------------------------------------------------";
echo "\n\n";


$result3 = exec("git stash apply", $r2);
echo('stash apply');
foreach ($r2 as $line) {
    echo $line . "\n";
}
// Retrieve commit messages
$commitMessages = shell_exec("git log --pretty=format:'%s' -n 5");

echo "\n\n";
echo "------------------------------------------------------";
echo "\nRecent Commit Messages\n";
echo "------------------------------------------------------";
echo "\n\n";

echo $commitMessages;
echo "\n\n";
$output = [];
$returnVar = 0;
exec('php artisan optimize:clear', $output, $returnVar);

// Check the return status of the command
if ($returnVar === 0) {
    echo "Cache cleared successfully.\n";
    foreach ($output as $line) {
        echo $line . "\n";
    }
} else {
    echo "Error clearing cache.\n";
}


//below code will push eveything from git to c panel incluing vendor etc
//$path = isset($_GET["path"]) ? $_GET["path"] : '';
//$directory = '/home/xutahi8ug0bt/newerp.print247.us';
//
//if (empty($directory)) {
//    die("Path parameter is missing");
//}
//
//chdir($directory);
//
//$result1 = exec("git fetch --all", $r2);
//echo('fetched all branches');
//
//$result2 = exec("git reset --hard origin/main 2>&1", $r2);
//echo('reset to the latest commit on origin/main');
//
//echo "<pre>";
//foreach ($r2 as $line) {
//    echo $line . "\n";
//}
//unset($r2);
//
//echo "\n\n";
//echo "------------------------------------------------------";
//echo "\ngit status\n";
//echo "------------------------------------------------------";
//echo "\n\n";

?>
