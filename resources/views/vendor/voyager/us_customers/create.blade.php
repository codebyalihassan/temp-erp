@extends('voyager::master')
{{--@dd('as')--}}
@php  $customerset=App\Models\UsCustomer::first();
@endphp
@can('add',$customerset)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            * {
                box-sizing: border-box;
            }

            body {
                font: 16px Arial;
            }

            /*the container must be positioned relative:*/
            .autocomplete {
                position: relative;
                display: inline-block;
            }

            input {
                border: 1px solid transparent;
                background-color: #f1f1f1;
                padding: 10px;
                font-size: 16px;
            }

            input[type=text] {
                background-color: #f1f1f1;
                width: 100%;
            }

            input[type=submit] {
                background-color: DodgerBlue;
                color: #fff;
                cursor: pointer;
            }

            .autocomplete-items {
                position: absolute;
                border: 1px solid #d4d4d4;
                border-bottom: none;
                border-top: none;
                z-index: 99;
                /*position the autocomplete items to be the same width as the container:*/
                top: 100%;
                left: 0;
                right: 0;
            }

            .autocomplete-items div {
                padding: 10px;
                cursor: pointer;
                background-color: #fff;
                border-bottom: 1px solid #d4d4d4;
            }

            /*when hovering an item:*/
            .autocomplete-items div:hover {
                background-color: #e9e9e9;
            }

            /*when navigating through the items using the arrow keys:*/
            .autocomplete-active {
                background-color: DodgerBlue !important;
                color: #ffffff;
            }
        </style>
    @stop

    {{--@dd('as')--}}

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add New Customer
        </p>

    @stop

    @section('content')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url('admin/us-customers')}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            <div class="panel-body">
                                {{--<div class="alert alert-danger">--}}
                                {{--<ul>--}}
                                {{--<li></li>--}}
                                {{--</ul>--}}
                                {{--</div>--}}
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Customer Info</legend>
                                {{--<div class="row">--}}
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sale Representatvive:<span
                                                    class="color">*</span></label>
                                        </div>
                                    </div>
                                    {{--                                @dd(Auth::user());--}}
                                    <div class="col-md-9">
                                        <div class="form-group">
                                            @if(Auth::user()->hasRole('sales'))
                                                <select name="sale_representative" class="form-control select2"
                                                        disabled>
                                                    <option value="">Please Select</option>
                                                    @foreach($sale_represents as $dt)
                                                        <option value="{{$dt->id}}"
                                                                @if(Auth::user()->id==$dt->id) selected @endif>{{$dt->name}} </option>
                                                    @endforeach
                                                </select>
                                                <input type="hidden" value="{{Auth::user()->id}}"
                                                       name="sale_representative">
                                            @else
                                                <select name="sale_representative" class="form-control select2"
                                                        required>
                                                    <option value="">Please Select</option>
                                                    @foreach($sale_represents as $dt)
                                                        <option value="{{$dt->id}}">{{$dt->name}} </option>
                                                    @endforeach
                                                    <option value="58">Sean Archer</option>
                                                </select>
                                            @endif

                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer First Name:<span
                                                class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="form-group">
                                        <input type="text" required class="form-control" name="name"
                                               value="{{request()->name}}" placeholder="Enter Customer Name">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Last Name:<span
                                                class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="form-group">
                                        <input type="text" required class="form-control" name="last_name"
                                               value="{{request()->last_name}}" placeholder="Enter Customer Name">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Company Name:<span
                                                class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-9">
                                    <div class="form-group">
                                        <input type="text" required class="form-control" name="company_name"
                                               placeholder="Enter Company Name">
                                    </div>
                                </div>


                                <div class="col-md-4">
                                    <div class="form-group" style="display: flex">
                                        <label
                                            style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);"
                                            class="font-weight-bold" for="name"><i class="fa fa-phone"></i></label>

                                        <input type="text" id="phone" maxlength="10" required class="form-control phone"
                                               pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)"
                                               name="phone_no"
                                               style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;"
                                               placeholder="Phone" value="{{substr(request()->number,1)}}">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" style="display: flex">
                                        <label
                                            style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);"
                                            class="font-weight-bold" for="name"><i class="fa fa-mobile"></i></label>

                                        <input type="text" id="phone" maxlength="10" class="form-control phone"
                                               pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)"
                                               name="mobile"
                                               style="width:100%;padding-left: 30px;border-radius: 4px;  border: 1px solid #ccc;"
                                               placeholder="Mobile No">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group" style="display: flex">
                                        <label
                                            style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);"
                                            class="font-weight-bold" for="name"><i class="fa fa-whatsapp"
                                                                                   aria-hidden="true"></i></label>

                                        <input type="text" id="phone" maxlength="10" class="form-control phone"
                                               pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)"
                                               name="whatsapp"
                                               style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;"
                                               placeholder="Whatsapp">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Email:<span
                                                class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="form-group">
                                        <input type="email" class="form-control" name="email" placeholder="Enter Email">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Look Up:<span class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="form-group">
                                        <input type="text" id="searchTextField" name="lookup" required
                                               class="form-control">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="form-group">
                                        <input type="text" required class="form-control address-input" name="address"
                                               placeholder="Enter Address">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Ste/Unit/Bldg:<span
                                                class="color">*</span></label>
                                    </div>
                                </div>
                                <div class="col-md-10">
                                    <div class="form-group">
                                        <input type="text" required class="form-control building-input" name="street"
                                               placeholder="Enter Street or Apartment or Building">
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Country:<span class="color">*</span></label>
                                        <select name="country" class="form-control country-select" required>
                                            <option value="">Please Select</option>
                                            <option value="usa">USA</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold state-label" for="name">State:</label>
                                        <select name="state" class="form-control state-select">
                                            <option value="">Please Select</option>
                                            @foreach($state as $dt)
                                                <option value="{{$dt->code}}">{{$dt->name}} ( {{$dt->code}} )</option>
                                            @endforeach
                                            <option value=".">Outside Usa</option>


                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">City:<span
                                                class="color">*</span></label>
                                        <input type="text" class="form-control city-input" name="city"
                                               placeholder="Enter City">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Zip Code:<span
                                                class="color">*</span></label>
                                        <input type="text" maxlength="5" class="form-control postal-code-input"
                                               name="zipcode"
                                               placeholder="Enter Postal Code">
                                    </div>
                                </div>

                                <div class="col-md-12">
                                    <div class="form-group">
                                        {{--                                                <p>Add</p>--}}
                                        <button id="addline" type="button" style="margin-top: 0px;"
                                                class="btn btn-info pull-right"><span class="voyager-plus"></span>
                                        </button>
                                    </div>
                                </div>
                            </div>


                            <table id="acc_table"></table>
                            {{--</div>--}}


                            <!-- panel-body -->

                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>




        <div id="shipment" class="hidden">
            @include('vendor.voyager.us_customers.formshipment')
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script
        src="https://maps.googleapis.com/maps/api/js?key={{ config('sensitive.google.maps_key') }}&libraries=places"></script>
    <script>
        var autocomplete;

        function initAutocomplete() {
            var input = document.getElementById('searchTextField');

            autocomplete = new google.maps.places.Autocomplete(input, {
                componentRestrictions: {country: 'US'} // Restrict results to the USA
            });
            google.maps.event.addListener(autocomplete, 'place_changed', function () {

                var place = autocomplete.getPlace();
                var adrAddress = place.adr_address;
                var formatted_address = place.formatted_address;


                let streetAddress = $(adrAddress).filter('.street-address').text();
                let locality = $(adrAddress).filter('.locality').text();
                let region = $(adrAddress).filter('.region').text();
                let postalCode = $(adrAddress).filter('.postal-code').text();
                let countryName = $(adrAddress).filter('.country-name').text();
                let city = $(adrAddress).filter('.locality').text();
                console.log(postalCode);
                if (countryName == 'USA') {
                    countryName = 'usa';
                }

                $('.address-input').val(formatted_address);
                $('.building-input').val(streetAddress);
                $('.country-select').val(countryName).change();
                $('.state-select').val(region).change();
                $('.city-input').val(city);
                $('.postal-code-input').val(postalCode);


            });
        }

        // Call initAutocomplete when the window is loaded
        google.maps.event.addDomListener(window, 'load', initAutocomplete);
    </script>
    <script>
        $("#acc_table").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();

        });
        $(document).on('change', 'select[name="scountry[]"]', function () {
            let stateLabelText = 'State:'
            let panelBody = $(this).closest('.panel-body');
            let sStateLabel = panelBody.find('.sstate-label');
            let sState = panelBody.find('select[name="sstate[]"]');
            sState.removeAttr('required');
            let value = $(this).val();
            if (value === 'usa') {
                stateLabelText += '<span class="color">*</span>';
                sState.attr('required', true);
            }
            sStateLabel.empty();
            sStateLabel.append(stateLabelText);
        })


        $("#addline").click(function () {
            var x = $('#shipment').html();


            $("#acc_table").append('<tr><td>' + x + '</td><tr>');

            $('#acc_table tr:last').find('select').select2({width: '200px'})
        });

        function formatPhoneNumber(input, country = null) {
            const panelBody = input.closest(".panel-body")
            if (!country) {
                country = panelBody.querySelector(".country-select").value
            }
            if (country !== "other") {
                input.setAttribute("maxlength",10)
                const phoneNumber = input.value.replace(/\D/g, '');
                input.value = phoneNumber.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            } else {
                // alert("ererer")
                input.setAttribute("maxlength",14)
            }
        }

        $(document).on("change", ".country-select", function (e) {
            const country = e.target
            const panelBody = country.closest(".panel-body")
            const phones = panelBody.querySelectorAll(".phone")
            phones.forEach((phone) => {
                formatPhoneNumber(phone, country.value)
            })
        })

        function autocomplete(inp, arr) {

            var search = $('#test').val();
            $.ajax({
                type: "GET",

                url: "" + search,
                success: function (data) {
                    var data = data.replace('jQuery341033517142621756046_1687292956279(', '');
                    var data = data.replace(');', '');
                    data = JSON.parse(data);

                    console.log(data, 'test');

                    var addressLine1Array = [];
                    var city = [];
                    var address = [];
                    var state = [];
                    var zip = [];
                    data.Results.map(function (result) {
                        if (result.Address.SuiteCount > 0) {
                            result.Address.SuiteList.map(function (result2, index) {
                                console.log(result2, "3333333333333333");
                                var text = result.Address.AddressLine1;
                                var text = text + " " + result2;
                                var text = text + " " + result.Address.City;
                                var text = text + " " + result.Address.State;
                                var text = text + " " + result.Address.PostalCode + "-" + result.Address.PlusFour[index];

                                addressLine1Array.push(text);
                                city.push(result.Address.City);
                                address.push(result.Address.AddressLine1);
                                state.push(result.Address.State);
                                zip.push(result.Address.PostalCode + "-" + result.Address.PlusFour[index]);

                            });
                        } else {
                            var text = result.Address.AddressLine1;
                            var text = text + " " + result.Address.City;
                            var text = text + " " + result.Address.State;
                            var text = text + " " + result.Address.PostalCode;
                            addressLine1Array.push(text);
                            city.push(result.Address.City);
                            address.push(result.Address.AddressLine1);
                            state.push(result.Address.State);
                            zip.push(result.Address.PostalCode);


                        }
                    });
                    arr = addressLine1Array;
                    console.log(arr)

                    /*the autocomplete function takes two arguments,
                    the text field element and an array of possible autocompleted values:*/
                    var currentFocus;
                    /*execute a function when someone writes in the text field:*/
                    inp.addEventListener("input", function (e) {
                        var a, b, i, val = this.value;
                        /*close any already open lists of autocompleted values*/
                        closeAllLists();
                        if (!val) {
                            return false;
                        }
                        currentFocus = -1;
                        /*create a DIV element that will contain the items (values):*/
                        a = document.createElement("DIV");
                        a.setAttribute("id", this.id + "autocomplete-list");
                        a.setAttribute("class", "autocomplete-items");
                        /*append the DIV element as a child of the autocomplete container:*/
                        this.parentNode.appendChild(a);
                        /*for each item in the array...*/
                        for (i = 0; i < arr.length; i++) {
                            /*check if the item starts with the same letters as the text field value:*/
                            if (arr[i].substr(0, val.length).toUpperCase() == val.toUpperCase()) {
                                /*create a DIV element for each matching element:*/
                                b = document.createElement("DIV");

                                /*make the matching letters bold:*/
                                b.innerHTML = "<div class='as'>";
                                b.innerHTML = "<strong >" + arr[i].substr(0, val.length) + "</strong>";
                                b.innerHTML += arr[i].substr(val.length);
                                /*insert a input field that will hold the current array item's value:*/
                                b.innerHTML += "<input class='checkdatalookup' data-city='" + city[i] + "' data-address='" + address[i] + "' data-state='" + state[i] + "' data-zip='" + zip[i] + "' type='hidden' value='" + arr[i] + "'>";
                                /*execute a function when someone clicks on the item value (DIV element):*/
                                b.addEventListener("click", function (e) {
                                    /*insert the value for the autocomplete text field:*/
                                    inp.value = this.getElementsByTagName("input")[0].value;
                                    /*close the list of autocompleted values,
                                    (or any other open lists of autocompleted values:*/
                                    closeAllLists();
                                });
                                a.appendChild(b);
                            }
                        }
                    });
                    /*execute a function presses a key on the keyboard:*/
                    inp.addEventListener("keydown", function (e) {
                        var x = document.getElementById(this.id + "autocomplete-list");
                        if (x) x = x.getElementsByTagName("div");
                        if (e.keyCode == 40) {
                            /*If the arrow DOWN key is pressed,
                            increase the currentFocus variable:*/
                            currentFocus++;
                            /*and and make the current item more visible:*/
                            addActive(x);
                        } else if (e.keyCode == 38) { //up
                            /*If the arrow UP key is pressed,
                            decrease the currentFocus variable:*/
                            currentFocus--;
                            /*and and make the current item more visible:*/
                            addActive(x);
                        } else if (e.keyCode == 13) {
                            /*If the ENTER key is pressed, prevent the form from being submitted,*/
                            e.preventDefault();
                            if (currentFocus > -1) {
                                /*and simulate a click on the "active" item:*/
                                if (x) x[currentFocus].click();
                            }
                        }

                    });

                    function addActive(x) {
                        /*a function to classify an item as "active":*/
                        if (!x) return false;
                        /*start by removing the "active" class on all items:*/
                        removeActive(x);
                        if (currentFocus >= x.length) currentFocus = 0;
                        if (currentFocus < 0) currentFocus = (x.length - 1);
                        /*add class "autocomplete-active":*/
                        x[currentFocus].classList.add("autocomplete-active");
                    }

                    function removeActive(x) {
                        /*a function to remove the "active" class from all autocomplete items:*/
                        for (var i = 0; i < x.length; i++) {
                            x[i].classList.remove("autocomplete-active");
                        }
                    }

                    function closeAllLists(elmnt) {
                        /*close all autocomplete lists in the document,
                        except the one passed as an argument:*/
                        var x = document.getElementsByClassName("autocomplete-items");
                        for (var i = 0; i < x.length; i++) {
                            if (elmnt != x[i] && elmnt != inp) {
                                x[i].parentNode.removeChild(x[i]);
                            }
                        }
                    }

                    /*execute a function when someone clicks in the document:*/
                    document.addEventListener("click", function (e) {
                        closeAllLists(e.target);
                    });
                }
            });

        }

        var countries = ["Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Anguilla", "Antigua & Barbuda", "Argentina", "Armenia", "Aruba", "Australia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bermuda", "Bhutan", "Bolivia", "Bosnia & Herzegovina", "Botswana", "Brazil", "British Virgin Islands", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cambodia", "Cameroon", "Canada", "Cape Verde", "Cayman Islands", "Central Arfrican Republic", "Chad", "Chile", "China", "Colombia", "Congo", "Cook Islands", "Costa Rica", "Cote D Ivoire", "Croatia", "Cuba", "Curacao", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Ethiopia", "Falkland Islands", "Faroe Islands", "Fiji", "Finland", "France", "French Polynesia", "French West Indies", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Gibraltar", "Greece", "Greenland", "Grenada", "Guam", "Guatemala", "Guernsey", "Guinea", "Guinea Bissau", "Guyana", "Haiti", "Honduras", "Hong Kong", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Isle of Man", "Israel", "Italy", "Jamaica", "Japan", "Jersey", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kosovo", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Macau", "Macedonia", "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Montserrat", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauro", "Nepal", "Netherlands", "Netherlands Antilles", "New Caledonia", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "Norway", "Oman", "Pakistan", "Palau", "Palestine", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal", "Puerto Rico", "Qatar", "Reunion", "Romania", "Russia", "Rwanda", "Saint Pierre & Miquelon", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "St Kitts & Nevis", "St Lucia", "St Vincent", "Sudan", "Suriname", "Swaziland", "Sweden", "Switzerland", "Syria", "Taiwan", "Tajikistan", "Tanzania", "Thailand", "Timor L'Este", "Togo", "Tonga", "Trinidad & Tobago", "Tunisia", "Turkey", "Turkmenistan", "Turks & Caicos", "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States of America", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City", "Venezuela", "Vietnam", "Virgin Islands (US)", "Yemen", "Zambia", "Zimbabwe"];

    </script>
    <script>
        $(document).ready(function () {
            $('#test').on('keyup', function () {

                autocomplete(document.getElementById("test"), countries);
            });
            $('.checkdatalookup').on('click', function () {
                alert('as');
                alert($(this).val());
                alert($('.checkdatalookup').val());
            });

        });
    </script>
    <script>
        $(document).ready(function () {
            $('#country').on('change', function () {
                alert('as');
                autocomplete(document.getElementById("test"), countries);
            });
            $('.checkdatalookup').on('click', function () {
                alert('as');
                alert($(this).val());
                alert($('.checkdatalookup').val());
            });

        });
    </script>

@stop
