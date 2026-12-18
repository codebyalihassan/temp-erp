<?php

namespace App\Constants;

class FoldingFinishingIds
{
    public const WHITE = 21;
    public const CMYK4_0 = 22;
    public const CMYK4_4 = 23;
    public const PANTONE = 24;
    public const DROPOFF_UV = 26;
    public const SPOT_UV = 28;
    public const SPOT_UV_3D_RAISED = 29;
    public const DIE_CUTTING = 41;
    public const STRAIGHT_LINE_GLUING = 43;
    public const CIP_PRINTING = 97;
    public const STRIPING = 100;
    public const DIE_MAKING = 101;
    public const GLOSS_FINISH = 25;
    public const MATTE_FINISH = 27;
    public const SOFT_TOUCH_FINISH = 99;
    public const NFC = 182;
    public const Lamination_Running_Pricing = 328;

    public const LAMINATION_FINISHES = [
        self::GLOSS_FINISH,
        self::MATTE_FINISH,
        self::SOFT_TOUCH_FINISH,
    ];
}