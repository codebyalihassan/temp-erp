<?php
$images = ['https://erp.print247.us/storage/users/May2023/ZTWQ8L3Oyq0HV0SKPIyt.jpg', 'https://erp.print247.us/storage/users/July2023/blkVI4BBijL8I44VOhrT.jpg', 'https://erp.print247.us/storage/users/July2023/h3PJPCjWWYWCSPMEghKo.png', 'https://erp.print247.us/storage/users/May2023/1bB5uTw86gJKFZvfzwVm.jpg'];
//
$users = [
    (object)['id'=>1,'name'=>'Sophia Robert','image'=>'https://erp.print247.us/storage/users/May2023/jCq4AGT4nOudlAEBMHR1.png'],
    (object)['id'=>2,'name'=>'Sarah Paul','image'=>'https://erp.print247.us/storage/users/May2023/BOYu2WuAiqaLf6tfmQ0I.png'],
    (object)['id'=>3,'name'=>'Logan Blake','image'=>'https://erp.print247.us/storage/users/May2023/fNKvetWHMCZM7peZamoB.jpg'],
    (object)['id'=>4,'name'=>'Mike Williams','image'=>'https://erp.print247.us/storage/users/May2023/W3DifHr1LNIo50UUeACS.jpg'],
    (object)['id'=>5,'name'=>'Paul Smith','image'=>'https://erp.print247.us/storage/users/July2023/h3PJPCjWWYWCSPMEghKo.png']
];
$lists = [
    (object)['status'=>'in_process','user_id'=>1],
    (object)['status'=>'on_hold','user_id'=>2],
    (object)['status'=>'close','user_id'=>3],
    (object)['status'=>'in_process','user_id'=>4],
    (object)['status'=>'on_hold','user_id'=>5],
];
$status = [
    'in_process'=>'In-Process',
    'on_hold'=>'On Hold',
    'close'=>'Close',
];
$colors = ['in_process'=>['color'=>'#00A45F','background'=>'#E2F4DB'],'on_hold'=>['color'=>'#E69B08','background'=>'#FBF1DC'],'close'=>['color'=>'#FC2222','background'=>'#ffd4d4']];
?>
<div class="row exhibition-list">
    @php
    $data = $hold;
    @endphp
    @include('voyager::exhibition-reports.table')
</div>
