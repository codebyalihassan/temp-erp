{{--<!DOCTYPE html>--}}
{{--<html>--}}
{{--  <head>--}}
{{--    <meta charset="UTF-8" />--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0" />--}}
{{--    <script src="https://cdn.tailwindcss.com"></script>--}}
{{--  </head>--}}
{{--  <body>--}}
{{--    <div class="bg-[#C38B8B] min-h-[100vh] h-auto">--}}
{{--      <div class="container">--}}
{{--        <div>--}}
{{--          <form action="/store_exhibition" method="post">--}}
{{--              @csrf--}}

{{--            <div class="flex justify-center py-8">--}}
{{--              <div class="rounded-lg shadow-xl bg-white">--}}
{{--                <div class="m-4">--}}
{{--                  <div class="flex items-center justify-center w-full">--}}
{{--                    <label class="flex flex-col w-full">--}}
{{--                      <div--}}
{{--                        class="flex flex-col items-center justify-center pt-7"--}}
{{--                      >--}}
{{--                        <svg--}}
{{--                          xmlns="http://www.w3.org/2000/svg"--}}
{{--                          class="w-12 h-12 text-gray-600 group-hover:text-gray-600"--}}
{{--                          viewBox="0 0 20 20"--}}
{{--                          fill="currentColor"--}}
{{--                        >--}}
{{--                          <path--}}
{{--                            fill-rule="evenodd"--}}
{{--                            d="M4 3a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V5a2 2 0 00-2-2H4zm12 12H4l4-8 3 6 2-4 3 6z"--}}
{{--                            clip-rule="evenodd"--}}
{{--                          />--}}
{{--                        </svg>--}}
{{--                        <p class="pt-1 text-sm tracking-wider text-black">--}}
{{--                          Select a photo--}}
{{--                        </p>--}}
{{--                      </div>--}}
{{--                        <div class="form-group  col-md-6 "  id="fire" style="display: none">--}}

{{--                            <div class="progress  col-md-6 prog_set" id="">--}}
{{--                                <div class="progress-bar" role="progressbar"--}}
{{--                                     aria-valuemin="0" aria-valuemax="100"  id="progress0">--}}
{{--                                </div>--}}
{{--                            </div>--}}
{{--                            <input id="po_attachment" type="file" onclick="fget(this, ok)" onchange="readURL(this);" class="form-control opacity-0 w-[200px]" accept="image/jpeg,image/jpg"  name="" required>--}}
{{--                            <input type="hidden"      name="img" id="upic0" class="upic">--}}
{{--                        </div>--}}
{{--                      <div class="flex justify-center">--}}
{{--                        <img--}}
{{--                          class="max-w-[100px]"--}}
{{--                          id="blah"--}}
{{--                          src="http://placehold.it/180"--}}
{{--                          alt=""--}}
{{--                        />--}}
{{--                      </div>--}}
{{--                    </label>--}}
{{--                  </div>--}}
{{--                </div>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--            <div class="px-[25px]">--}}
{{--              <div>--}}
{{--                <label class="text-white" for=""--}}
{{--                  >Person Name--}}
{{--                  <input--}}
{{--                    class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                    type="text"--}}
{{--                    placeholder="Person Name"--}}
{{--                    name="name"--}}
{{--                    required--}}
{{--                  />--}}
{{--                    @dd($id);--}}
{{--                    <input type="hidden" name="p_id" value="{{$data->id}}">--}}
{{--                </label>--}}
{{--              </div>--}}

{{--              <div class="mt-[15px]">--}}
{{--                <label class="text-white" for=""--}}
{{--                  >Company Name--}}
{{--                  <input--}}
{{--                    class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                    type="text"--}}
{{--                    placeholder="Company Name"--}}
{{--                    required--}}
{{--                    name="company_name"--}}
{{--                  />--}}
{{--                </label>--}}
{{--              </div>--}}

{{--              <div class="mt-[15px]">--}}
{{--                <label class="text-white" for=""--}}
{{--                  >Email--}}
{{--                  <input--}}
{{--                    class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                    type="email"--}}
{{--                    placeholder="Email"--}}
{{--                    required--}}
{{--                    name="email"--}}
{{--                  />--}}
{{--                </label>--}}
{{--              </div>--}}

{{--              <div class="mt-[15px]">--}}
{{--                <label class="text-white" for=""--}}
{{--                  >Phone--}}
{{--                  <input--}}
{{--                    class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                    type="number"--}}
{{--                    placeholder="Phone"--}}
{{--                    required--}}
{{--                    name="phone"--}}
{{--                  />--}}
{{--                </label>--}}
{{--              </div>--}}
{{--              <div class="mt-[15px]">--}}
{{--                <label class="text-white" for=""--}}
{{--                  >Address--}}
{{--                  <input--}}
{{--                    class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                    type="text"--}}
{{--                    placeholder="Address"--}}
{{--                    required--}}
{{--                    name="address"--}}
{{--                  />--}}
{{--                </label>--}}
{{--              </div>--}}

{{--              <div class="mt-[15px] pb-[50px]">--}}
{{--                <button--}}
{{--                  type="submit" id="save"--}}
{{--                  class="w-full h-12 bg-[#8f6565] mt-[15px] shadow-lg text-[14px] text-white rounded-md"--}}
{{--                  >--}}
{{--                  Done--}}
{{--                </button>--}}
{{--              </div>--}}
{{--            </div>--}}
{{--          </form>--}}
{{--        </div>--}}
{{--      </div>--}}
{{--    </div>--}}
{{--  </body>--}}
{{--</html>--}}
{{--    <!DOCTYPE html>--}}
{{--<html>--}}
{{--<head>--}}
{{--    <meta charset="UTF-8" />--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0" />--}}
{{--    <script src="https://cdn.tailwindcss.com"></script>--}}
{{--</head>--}}
{{--<body>--}}
{{--<div class="bg-gray-200 min-h-[100vh] h-auto">--}}
{{--    <h1--}}
{{--        class="text-[22px] text-center font-bold text-gray-600 py-[20px] bg-gray-300 shadow-lg"--}}
{{--    >--}}
{{--       {{$data->name}}--}}
{{--    </h1>--}}
{{--    <form action="/store_exhibition" method="post">--}}

{{--    <div class="container">--}}
{{--        <div>--}}
{{--            <div class="flex justify-center ">--}}
{{--                <div class="rounded-lg  ">--}}
{{--                    <div class="m-4">--}}
{{--                        <div class="flex items-center justify-center w-full ">--}}
{{--                            <label class="flex flex-col w-full">--}}
{{--                                <div--}}
{{--                                    class="flex flex-col items-center justify-center pt-9"--}}
{{--                                >--}}

{{--                                    <p class="font-bold py-[5px]">FRONT IMAGE</p>--}}
{{--                                    <div class="flex justify-center">--}}
{{--                                        <img--}}
{{--                                            class="max-w-[100px] py-[5px]"--}}
{{--                                            id="blah"--}}
{{--                                            src="http://placehold.it/180"--}}
{{--                                            alt=""--}}
{{--                                        />--}}
{{--                                    </div>--}}
{{--                                    <p class=" text-sm  text-white font-semibold border bg-gray-500 rounded-md p-2">--}}
{{--                                        Select a photo--}}
{{--                                    </p>--}}
{{--                                </div>--}}
{{--                                <div class="form-group  col-md-6 "  id="fire" style="display: none">--}}

{{--                                    <div class="progress  col-md-6 prog_set" id="">--}}
{{--                                        <div class="progress-bar" role="progressbar"--}}
{{--                                             aria-valuemin="0" aria-valuemax="100"  id="progress0">--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                    <input id="po_attachment" type="file" onclick="fget(this, ok)" onchange="readURL(this);" class="form-control opacity-0 w-[200px]" accept="image/jpeg,image/jpg"  name="" required>--}}
{{--                                    <input type="hidden"      name="img1" id="upic0" class="upic">--}}
{{--                                </div>--}}

{{--                            </label>--}}

{{--                            <label class="flex flex-col w-full">--}}
{{--                                <div--}}
{{--                                    class="flex flex-col items-center justify-center pt-9"--}}
{{--                                >--}}
{{--                                    <p class="font-bold py-[5px]">BACK IMAGE</p>--}}

{{--                                    <div class="flex justify-center">--}}
{{--                                        <img--}}
{{--                                            class="max-w-[100px] py-[5px]"--}}
{{--                                            id="blahs"--}}
{{--                                            src="http://placehold.it/180"--}}
{{--                                            alt=""--}}
{{--                                        />--}}
{{--                                    </div>--}}
{{--                                    <p class=" text-sm  text-white font-semibold border bg-gray-500 rounded-md p-2">--}}
{{--                                        Select a photo--}}
{{--                                    </p>--}}
{{--                                </div>--}}
{{--                                                        <div class="form-group  col-md-6 "  id="fire" style="display: none">--}}

{{--                                                            <div class="progress  col-md-6 prog_set" id="">--}}
{{--                                                                <div class="progress-bar" role="progressbar"--}}
{{--                                                                     aria-valuemin="0" aria-valuemax="100"  id="progress0">--}}
{{--                                                                </div>--}}
{{--                                                            </div>--}}
{{--                                                            <input id="po_attachment" type="file" onclick="fget(this, ok)" onchange="readURL(this);" class="form-control opacity-0 w-[200px]" accept="image/jpeg,image/jpg"  name="" required>--}}
{{--                                                            <input type="hidden"      name="img2" id="upic0" class="upic">--}}
{{--                                                        </div>--}}

{{--                            </label>--}}
{{--                        </div>--}}
{{--                    </div>--}}
{{--                </div>--}}
{{--            </div>--}}
{{--            <div class="px-[25px]">--}}
{{--                    <div class="">--}}
{{--                        <label class="text-black" for=""--}}
{{--                        >Person Name--}}
{{--                            <input--}}
{{--                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                                type="text"--}}
{{--                                placeholder="Person Name" name="name"--}}
{{--                                required--}}
{{--                            />--}}
{{--                                                <input type="hidden" name="p_id" value="{{$data->id}}">--}}

{{--                        </label>--}}
{{--                    </div>--}}

{{--                    <div class="mt-[15px]">--}}
{{--                        <label class="text-black" for=""--}}
{{--                        >Company Name--}}
{{--                            <input--}}
{{--                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                                type="text"--}}
{{--                                placeholder="Company Name"  name="company_name"--}}
{{--                                required--}}
{{--                            />--}}
{{--                        </label>--}}
{{--                    </div>--}}

{{--                    <div class="mt-[15px]">--}}
{{--                        <label class="text-black" for=""--}}
{{--                        >Email--}}
{{--                            <input--}}
{{--                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                                type="email"--}}
{{--                                placeholder="Email" name="email"--}}
{{--                                required--}}
{{--                            />--}}
{{--                        </label>--}}
{{--                    </div>--}}

{{--                    <div class="mt-[15px]">--}}
{{--                        <label class="text-black" for=""--}}
{{--                        >Phone--}}
{{--                            <input--}}
{{--                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                                type="phone"--}}
{{--                                placeholder="Phone" name="phone"--}}
{{--                                required--}}
{{--                            />--}}
{{--                        </label>--}}
{{--                    </div>--}}
{{--                    <div class="mt-[15px]">--}}
{{--                        <label class="text-black" for=""--}}
{{--                        >Address--}}
{{--                            <input--}}
{{--                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"--}}
{{--                                type="text"--}}
{{--                                placeholder="Address"  name="address"--}}
{{--                                required--}}
{{--                            />--}}
{{--                        </label>--}}
{{--                    </div>--}}

{{--                    <div class="mt-[15px] pb-[50px]">--}}
{{--                                        <button--}}
{{--                                          type="submit" id="save"--}}
{{--                                          class="w-full h-12 bg-[#8f6565] mt-[15px] shadow-lg text-[14px] text-white rounded-md"--}}
{{--                                          >--}}
{{--                                          Done--}}
{{--                                        </button>--}}
{{--                    </div>--}}
{{--            </div>--}}
{{--            </form>--}}
{{--        </div>--}}
{{--    </div>--}}
{{--</div>--}}
{{--</body>--}}
{{--</html>--}}
<script>
    @if(Session::has('alerts'))
    let alerts = {!! json_encode(Session::get('alerts')) !!};
    helpers.displayAlerts(alerts, toastr);
    @endif

    @if(Session::has('message'))

    // TODO: change Controllers to use AlertsMessages trait... then remove this
    var alertType = {!! json_encode(Session::get('alert-type', 'info')) !!};
    var alertMessage = {!! json_encode(Session::get('message')) !!};
    var alerter = toastr[alertType];

    if (alerter) {
        alerter(alertMessage);
    } else {
        toastr.error("toastr alert-type " + alertType + " is unknown");
    }
    @endif
</script>

<style>

    .loader {
        position: fixed;
        left: 0px;
        top: 0px;
        width: 100%;
        height: 100%;
        z-index: 9999;
        background: url({{asset('1496.gif')}}) 50% 50% no-repeat rgb(249,249,249);
    }

</style>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
</head>



<body>
<div class="loader"></div>
<div class="bg-gray-200 min-h-[100vh] h-auto">
    <h1
        class="text-[22px] text-center font-bold text-gray-600 py-[20px] bg-gray-300 shadow-lg capitalize"
    >
{{--        <button><i class="fa fa-angle-double-left"></i>Home</button>--}}
        <a href="/exhibitions"><button class="flex items-center h-[30px] px-[30px] float-left ml-[20px] bg-gray-500 mt-[15px] shadow-lg text-[14px] text-white rounded-md"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 mr-1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" />
            </svg>
            Home</button>
        </a>
        <span class="text-capitalize"> {{$data->name}}</span>
        <br>Visitor Count: {{$count}}

    </h1>

    <div class="container m-auto">
        <form action="/store_exhibition" method="post">
            @csrf
        <div>
            <div class="flex justify-center ">

                <div class="rounded-lg  ">
                    <div class="m-4">
                        <div class="flex items-center justify-center w-full ">
                            <label class="flex flex-col w-full">
                                <div
                                    class="flex flex-col items-center justify-center pt-9"
                                >
                                                                                    <input type="hidden" name="p_id" value="{{$data->id}}">

                                    <p class="font-bold py-[5px]">FRONT IMAGE</p>
                                    <div class="flex justify-center">
                                        <img
                                            class="max-w-[100px] py-[5px]"
                                            id="blah"
                                            src="http://placehold.it/180"
                                            alt=""
                                        />
                                    </div>
                                    <p class=" text-sm  text-white font-semibold border bg-gray-500 rounded-md p-2">
                                        Select a photo
                                    </p>
                                </div>
                                <div class="col-md-4 fire" style="display: none">

                                    <div class="form-group">
                                        <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                            <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                        </div>
                                        {{--                                                                            <input style="width: 104%;" type="file" class="file" accept="image/jpeg,image/jpg" id="select_image1" name="image" onchange="putImage()" />--}}
                                        <input style="width: 104%;" type="file"  id="select_image1"  class="file"  accept="image/jpeg,image/jpg"  onchange="readURL(this);" onclick="modalfget(this, ok)" >
                                        <div class="progress  col-md-12 prog_set" id="" style="float: right">
                                            <div class="progress-bar progress0" role="progressbar"
                                                 aria-valuemin="0" aria-valuemax="100" >
                                            </div>
                                        </div>
                                        <input type="hidden" name="front"   class="upic0">
                                    </div>
                                </div>

{{--                                <div class="form-group  col-md-6 "  id="fire" style="display: none">--}}

{{--                                                                                            <div class="progress  col-md-6 prog_set" id="">--}}
{{--                                                                                                <div class="progress-bar" role="progressbar"--}}
{{--                                                                                                     aria-valuemin="0" aria-valuemax="100"  id="progress0">--}}
{{--                                                                                                </div>--}}
{{--                                                                                            </div>--}}
{{--                                                                                            <input id="po_attachment" type="file" onclick="fget(this, ok)" onchange="readURL(this);" class="form-control opacity-0 w-[200px]" accept="image/jpeg,image/jpg"  name="" required>--}}
{{--                                                                                            <input type="hidden"      name="front[]" id="upic0" class="upic">--}}
{{--                                                                                        </div>--}}
                            </label>

                            <label class="flex flex-col w-full">
                                <div
                                    class="flex flex-col items-center justify-center pt-9"
                                >
                                    <p class="font-bold py-[5px]">BACK IMAGE</p>

                                    <div class="flex justify-center">
                                        <img
                                            class="max-w-[100px] py-[5px]"
                                            id="blahs"
                                            src="http://placehold.it/180"
                                            alt=""
                                        />
                                    </div>
                                    <p class=" text-sm  text-white font-semibold border bg-gray-500 rounded-md p-2">
                                        Select a photo
                                    </p>
                                </div>
                                <div class="col-md-4 fire" style="display: none">

                                    <div class="form-group">
                                        <div style="width: 100%;height: 179px;    padding-top: 12px;">
                                            <img style="width:100%;height: 150px;border-radius: 5px;" class="img-fluid" id="target1" />
                                        </div>
                                        {{--                                                                            <input style="width: 104%;" type="file" class="file" accept="image/jpeg,image/jpg" id="select_image1" name="image" onchange="putImage()" />--}}
                                        <input style="width: 104%;" type="file"  id="select_image1"  class="file"  accept="image/jpeg,image/jpg"  onclick="modalfget(this, ok)" onchange="readURLs(this);" >
                                        <div class="progress  col-md-12 prog_set" id="" style="float: right">
                                            <div class="progress-bar progress0" role="progressbar"
                                                 aria-valuemin="0" aria-valuemax="100" >
                                            </div>
                                        </div>
                                        <input type="hidden" name="back"   class="upic0">
                                    </div>
                                </div>


                            </label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="px-[25px]">
                    <div class="">
                        <label class="text-black" for=""
                        >Person Name
                            <input
                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"
                                type="text"
                                placeholder="Person Name" name="name"
                                required
                            />
                        </label>
                    </div>

                    <div class="mt-[15px]">
                        <label class="text-black" for=""
                        >Company Name
                            <input
                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"
                                type="text"
                                placeholder="Company Name" name="company_name"
                                required
                            />
                        </label>
                    </div>

                    <div class="mt-[15px]">
                        <label class="text-black" for=""
                        >Email
                            <input
                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"
                                type="email"
                                placeholder="Email" name="email"
                                required
                            />
                        </label>
                    </div>

                    <div class="mt-[15px]">
                        <label class="text-black" for=""
                        >Phone
                            <input
                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"
                                type="tel"
                                placeholder="Phone" name="phone"
                                required
                            />
                        </label>
                    </div>
                    <div class="mt-[15px]">
                        <label class="text-black" for=""
                        >Address
                            <input
                                class="w-full outline-none text-black shadow-lg text-[14px] rounded-md h-12 mt-[5px] pl-[8px]"
                                type="text"
                                placeholder="Address" name="address"
                                required
                            />
                        </label>
                    </div>

                    <div class="mt-[15px] pb-[50px]">
                        <button
                            type="submit" id="save"
                            class="save w-full h-12 bg-gray-500 mt-[15px] shadow-lg text-[14px] text-white rounded-md"
                        >
                            Done
                        </button>
                    </div>
            </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script>
    function readURL(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();

            reader.onload = function (e) {
                $("#blah").attr("src", e.target.result);
            };

            reader.readAsDataURL(input.files[0]);
        }
    }

    function readURLs(input) {
        if (input.files && input.files[0]) {
            var readers = new FileReader();

            readers.onload = function (e) {
                $("#blahs").attr("src", e.target.result);
            };

            readers.readAsDataURL(input.files[0]);
        }
    }

</script>

<script src="https://code.jquery.com/jquery-1.9.1.min.js"></script>
<script>

    $(window).load(function() {
        $(".loader").fadeOut("slow");
    });




</script>
<script src="{{asset('firebasejs/general_exp/modalfget.js')}}" ></script>

<script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>
<!-- firebase start -->
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>

<!-- TODO: Add SDKs for Firebase products that you want to use -->
<script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-storage.js"></script>

<script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>
