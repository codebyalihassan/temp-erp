<?php

namespace App\Constants;

class CombineFinishingIds
{
    public const NFC = [FoldingFinishingIds::NFC, MylorFinishingIds::NFC, OtherFinishingIds::NFC];

    // Includes MylorFinishingIds::SPOT_UV_IN_ACTIVE (9)
    public const SPOT_UV = [
        9,
        MylorFinishingIds::SPOT_UV,
        FoldingFinishingIds::SPOT_UV,
        LabelFinishingIds::SPOT_UV,
    ];

    // Includes MylorFinishingIds::SPOT_UV_3D_RAISED_IN_ACTIVE (10)
    public const SPOT_UV_3D_RAISED = [
        10,
        MylorFinishingIds::SPOT_UV_3D_RAISED,
        FoldingFinishingIds::SPOT_UV_3D_RAISED,
        LabelFinishingIds::SPOT_UV_3D_RAISED,
        OtherFinishingIds::SPOT_UV_3D_RAISED,
        RigidFinishingIds::SPOT_UV_3D_RAISED,
    ];
}
