<style>
    .color {
        color: red;
    }


    output {
        width: 100%;
        height: 34px;
        padding: 6px 12px;
        border: 1px solid;
        border-radius: 4px;
    }

    label2 {
        color: black;
    }

    .chk {
        width: 12%;
    }

    .panel-body .select2-selection {
        border: 1px solid black;
        background: #F7F7F9;
    }

    .form-control {
        color: #76838f;
        background-color: #fff;
        background-image: none;
        border: 1px solid black;
        border-radius: 0px;
    }

    .btn_set {
        margin-top: 25%;
        font-size: 12px;
        padding: 6px 7px 6px 7px;
    }

    #errmsg {
        color: red;
        position: absolute;
    }

    input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .input[type="number"] {
        -moz-appearance: textfield;
    }

    .qtyss {
        color: green;
    }

    .font-weight-bold {
        font-weight: 500 !important;
        display: block;
        /* font-size: 14px; */
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .check_img > ul {
        list-style-type: none;
    }

    .check_img > ul > li {
        display: inline-block;
    }

    .check_img > ul > li > input[type="radio"][id^="cb"] {
    }

    .check_img > ul > li > label2 {
        border: 1px solid #fff;
        padding: 8px;
        display: block;
        position: relative;
        margin: 5px 20px;
        cursor: pointer;
    }

    label2:before {
        background-color: white;
        color: white;
        content: " ";
        display: block;
        border-radius: 50%;
        border: 1px solid grey;
        position: absolute;
        top: -5px;
        left: -5px;
        width: 25px;
        height: 25px;
        text-align: center;
        line-height: 28px;
        transition-duration: 0.4s;
        transform: scale(0);
    }

    label2 img {
        height: 125px;
        width: 175px;
        transition-duration: 0.2s;
        transform-origin: 50% 50%;
    }

    :checked + label2 {
        border-color: #ddd;
    }

    :checked + label2:before {
        content: "✓";
        background-color: green;
        transform: scale(1);
    }

    :checked + label2 img {
        transform: scale(0.9);
        box-shadow: 0 0 5px #333;
        z-index: -1;
    }

    .pms_input {
        width: 75%;
        display: inline;
        height: 28px;
        border-radius: 5px;
    }

    .pms_chk {
        width: 12%;
        display: inline;
    }

    .select2-container--default .select2-results__option[aria-disabled=true] {
        color: white;
        background-color: #ccc;
    }

    .table {
        width: 100%;
        max-width: 100%;
        margin-bottom: 0px;
    }

    .row {
        margin-right: 0px;
        margin-left: 0px;
    }

    .row > [class*=col-] {
        margin-bottom: 0px;
    }

    .color {
        color: red;
    }

    output {
        width: 100%;
        height: 34px;
        padding: 6px 12px;
        border: 1px solid;
        border-radius: 4px;
    }

    label2 {
        color: black;
    }

    .chk {
        width: 12%;
        font-size: 9px;
    }

    .panel-body .select2-selection {
        border: 1px solid black;
    }

    .form-control {
        color: #76838f;
        background-color: #fff;
        background-image: none;
        border: 1px solid black;
        border-radius: 0px;
    }

    .btn_set {
        margin-top: 25%;
        font-size: 12px;
        padding: 6px 7px 6px 7px;
    }

    #errmsg {
        color: red;
        position: absolute;
    }

    input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
    }

    .qtyss {
        color: green;
    }

    .table-striped {
        background: #f7f7f7 !important;
    }

    .color {
        color: red;
    }

    output {
        width: 100%;
        height: 34px;
        padding: 6px 12px;
        border: 1px solid;
        border-radius: 4px;
    }

    label2 {
        color: black;
    }

    .chk {
        width: 12%;
        font-size: 9px;
    }

    .panel-body .select2-selection {
        border: 1px solid black;

    }

    .form-control {
        color: #76838f;
        background-color: #fff;
        background-image: none;
        border: 1px solid black;
        border-radius: 0px;
    }

    .btn_set {
        margin-top: 25%;
        font-size: 12px;
        padding: 6px 7px 6px 7px;
    }

    #errmsg {
        color: red;
        position: absolute;
    }

    input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    input[type="number"] {
        -moz-appearance: textfield;
    }

    .qtyss {
        color: green;
    }

    .table-striped {
        background: #f7f7f7 !important;
    }

    /*.col-md-1 {*/
    /*    width: 12%;*/
    /*}*/
</style>
<style>
    .form-control {
        background-color: #F7F7F9 !important;
    }

    .select2 {
        background-color: #F7F7F9 !important;
    }

    td {
        background: #F7F7F9 !important;
    }
    .selected-checkbox {
        /*background-color: yellow !important;*/
        /*opacity: 0.5;*/
        color: #0400ff !important;
        font-weight: bolder !important;
        font-size: 11px;
    }    .unselected-checkbox {
             /*background-color: yellow !important;*/
             /*opacity: 0.5;*/
             display: none;
         }
</style>
<style>
    @media print
    {
        @page {
            /*size: A4; !* DIN A4 standard, Europe *!*/
            /*margin: 0;*/
        }
        html, body {
            margin-top: -100px;

            width: 210mm;
            height: 297mm;
            /*height: 282mm;*/
            font-size: 11px;
            background: #FFF;
            overflow: visible;
        }
        body {
            padding-top: 15mm;
        }
    }
</style>
