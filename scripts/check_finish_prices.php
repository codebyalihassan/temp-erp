<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Finish prices machine 7 ===\n";
foreach ([21, 22, 26, 41, 43, 100, 101] as $fid) {
    $p = App\FinishingSourcePrice::where('type', 'finishes')->where('finishing_id', $fid)->where('machine_id', 7)->where('country_source_id', 1)->first();
    $f = App\FinishingOption::find($fid);
    echo ($f->name ?? $fid) . " id=$fid sheet={$p->sheet_price} unit={$p->unit_price} startup={$p->startup_price} tag=" . ($f->category_tag ?? '') . "\n";
}

echo "\n=== calculateWeightForLabelOrRigidOrFolding ===\n";
$ref = new ReflectionFunction('calculateWeightForLabelOrRigidOrFolding');
echo $ref->getFileName() . ':' . $ref->getStartLine() . "\n";
