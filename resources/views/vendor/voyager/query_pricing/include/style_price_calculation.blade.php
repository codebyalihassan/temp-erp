@if(@$_REQUEST['iframe']==1)
    <style>
        .side-menu{
            display: none !important;
        }
        .side-body{
            margin-left:-5% !important;

        }
        .asad {
            width: 100% !important;
        }
        .navbar{
            display: none !important;
        }
        img{
            width: 70px !important;
            height: 50px !important;
        }
    </style>

@endif
<style>
    .title_price_heading{
        display: flex;justify-content: end;font-size: 20px
    }
    .price_calculate_tr_border{
        border-top: 2px solid white !important;
        border-color: transparent !important;"
    }
    .price_calculate_td{
        padding-bottom:0px!important;;
    }
</style>

<style>
    .new_rate1 {
        cursor: pointer;
    }

    .new_rate2 {
        cursor: pointer;
    }

    .new_rate3 {
        cursor: pointer;
    }
/* General styles */
body {
    overflow-x: hidden;
}

.form {
    margin-top: -51px !important;
}

.para {
    font-size: 10px !important;
}

.paras {
    margin-top: -25px !important;
}

.paras p {
    width: 116px !important;
}

.headlink h2 {
    margin-left: 34px !important;
}

.header {
    margin-top: 330px !important;
    margin-left: -30px !important;
}

.headlink img {
    width: 80px !important;
    margin-left: -27px !important;
}

.line p {
    margin-bottom: -3px !important;
    width: 100% !important;
}

.line {
    margin-bottom: 10px !important;
}

.tables {
    width: 75% !important;
    line-height: 2px !important;
    margin-top: -3px !important;
}

.headlink {
    margin-top: -30px !important;
    width: 65% !important;
}

.line-a {
    display: none !important;
}

.container-100vh {
    display: flex;
}

.listing-container, .detail-container {
    transition: width 0.5s ease;
}

.listing-container {
    height: auto;
    width: 100%;
    overflow-y: auto;
}

.detail-container {
    width: 0;
    overflow-y: auto;
    background-color: white;
    padding: 10px 20px;
    margin: 5px 10px;
    display: none;
    position: relative;
}

.container-expanded .listing-container {
    width: 58%;
}

.container-expanded .detail-container {
    width: 42%;
    display: block;
}

.close-icon {
    position: absolute;
    top: 3px;
    width: 30px;
    height: 30px;
    right: 19px;
    font-size: 30px;
    font-weight: 400;
    border: 1px solid red;
    border-radius: 5px;
    cursor: pointer;
    color: red;
    text-align: center;
    display: flex;
    justify-content: center;
    align-items: center;
}

object {
    width: 100%;
    height: 100vh;
}

.dataTables_scrollBody {
    max-height: 60vh;
}

span.status {
    font-weight: bold;
}

.listing-container::-webkit-scrollbar {
    display: none;
}

/* Form and input styles */
output {
    width: 100%;
    height: 34px;
    padding: 6px 12px;
    border: 1px solid;
    border-radius: 4px;
}

.form-control {
    color: #76838f;
    background-color: #F7F7F9 !important;
    border: 1px solid black;
    border-radius: 0px;
}

input[type="number"]::-webkit-outer-spin-button,
input[type="number"]::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type="number"] {
-moz-appearance: textfield;
}

.font-weight-bold {
    font-weight: 500 !important;
    display: block;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

#errmsg {
    color: red;
    position: absolute;
}

/* Table styles */
table {
    width: 100%;
    max-width: 100%;
    margin-bottom: 0px;
}

td {
    background: #F7F7F9 !important;
}

.table-striped {
    background: #f7f7f7 !important;
}

tbody {
    line-height: 0px !important;
}

/* Checkbox and radio styles */
.check_img > ul {
    list-style-type: none;
}

.check_img > ul > li {
    display: inline-block;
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
    content: " ";
    display: block;
    border-radius: 50%;
    border: 1px solid grey;
    position: absolute;
    top: -5px;
    left: -5px;
    width: 25px;
    height: 25px;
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
}

/* Miscellaneous */
.color {
    color: red;
}

.chk {
    width: 12%;
    font-size: 9px;
}

.btn_set {
    margin-top: 25%;
    font-size: 12px;
    padding: 6px 7px;
}
</style>


