@php
    if (checkUserRoles('admin')) {
        redirect('admin/reports')->send();
    }elseif (checkUserRoles('seo')) {
        redirect('admin/order-print247')->send();
    } elseif (checkUserRoles('calculator')) {
        redirect('admin/jobcard-cost-calculators')->send();
    } elseif (checkUserRoles('shipment_tag_china')) {
        redirect('admin/shipment-tags')->send();
    } else {
        redirect('admin/reports')->send();
    }
    exit;
@endphp