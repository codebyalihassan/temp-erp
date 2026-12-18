<?php

namespace App\Http\Controllers\API;

use App\AdminSetting;
use App\ChatAppDeviceToken;
use App\Pdf;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Validator;

class UserController extends Controller
{
    public $successStatus = 200;

    public function __construct() {}

    /**
     * login api
     *
     * @return \Illuminate\Http\Response
     */
    public function login(Request $request)
    {

        if (empty($request->header('device_token'))) {
            return response()->json(['error' => 'Device Token Not Found'], 401);
        }
        if (Auth::attempt(['email' => request('email'), 'password' => request('password')])) {
            //            if(Auth::user()->hasRole('twilio-calls') || ){
            $user = Auth::user();
            ChatAppDeviceToken::create(['user_id' => $user->id, 'token' => $request->header('device_token')]);
            $success['token'] = $user->createToken('MyApp')->accessToken;
            return response()->json(['success' => $success], $this->successStatus);
            //            }
            //            else{
            //                return response()->json(['error' => "You Don't have access of any number"], 401);
            //            }
        } else {
            return response()->json(['error' => 'Invalid email or password'], 401);
        }
    }

    /**
     * details api
     *
     * @return \Illuminate\Http\Response
     */
    public function details()
    {
        $user = Auth::user();
        $app = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $user->id)->first();
        $number = $this->formatNumber($app->number);
        $a = ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'avatar' => asset('storage/' . $user->avatar), 'number' => $number];
        return response()->json(['success' => $a], $this->successStatus);
    }

    protected function formatNumber($number)
    {
        $areaCode = substr($number, 1, 3);
        $prefix = substr($number, 4, 3);
        $suffix = substr($number, 7, 4);
        return "($areaCode) $prefix-$suffix";
    }


    /**
     * logout api
     *
     * @return \Illuminate\Http\Response
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        $token = $request->header('device_token');
        ChatAppDeviceToken::where('user_id', $user->id)->where('token', $token)->delete();
        return response()->json(['success' => 'Logout Successfully'], $this->successStatus);
    }
    public function uploadArtworkToFirebasePermission(Request $request)
    {
        $adminSettings = AdminSetting::where("name", "upload_artwork_to_firebase")->first();
        $status = $adminSettings && $adminSettings->status == 0;
        $token = $request->token;
        $parts = explode('-', $token);
        if (count($parts) < 2) {
            return ["is_allow" => 0];
        }
        $encryptedID = $parts[0];

        $encryptedID = str_replace('7689', '', $encryptedID);
        $encryptedID = $encryptedID / 66;
        $originalID = substr($encryptedID, 4, -4);
        $pdf = Pdf::find($originalID);
        $serial = @$pdf->serial;

        $data = ["serial" => $serial];
        $data["is_allow"] = (int)$status;
        return $data;
    }
    public function updateUserColor(Request $request, $user_id)
    {
        try {
            $user = \App\Models\User::find($user_id);
            $color = $request->input('color');
            $user->color = ($color !== null && $color !== '') ? $color : null;
            $user->save();
            $message = $user->color ? 'Color Updated Successfully' : 'Color removed successfully';
            return response()->json(['status' => 'success', 'message' => $message]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    /**
     * Assign color view: static color per card + user select. Assigning a user assigns that card's color to the user.
     */
    public function usersAssignColorView(Request $request)
    {
        if (!checkUserRoles('admin')) {
            return redirect()->back();
        }
        $colors = $this->getUserColors();
        $users = \App\Models\User::whereHas("role", function ($q) {
            $q->whereIn("name", ["sales"]);
        })->orderBy('name')->whereNotIn("id",[10,16])->get();

        $usersWithNoColor = $users->filter(function ($u) {
            return $u->color === null || $u->color === '';
        });

        return view("vendor.voyager.users.assign-color", compact("users", "colors", "usersWithNoColor"));
    }

    /**
     * Return HTML fragments for assign-color page (no-color card + colors grid). Used to refresh after assign/remove.
     */
    public function usersAssignColorFragments(Request $request)
    {
        if (!checkUserRoles('admin')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        $colors = $this->getUserColors();
        $users = \App\Models\User::whereHas("role", function ($q) {
            $q->whereIn("name", ["sales"]);
        })->orderBy('name')->whereNotIn("id", [10, 16])->get();

        $usersWithNoColor = $users->filter(function ($u) {
            return $u->color === null || $u->color === '';
        });

        $noColorHtml = view("vendor.voyager.users.partials.assign-color-no-color", compact("usersWithNoColor"))->render();
        $colorsHtml = view("vendor.voyager.users.partials.assign-color-colors", compact("users", "colors"))->render();

        return response()->json([
            'no_color_html' => $noColorHtml,
            'colors_html'   => $colorsHtml,
        ]);
    }

    public function getUserColors()
    {
        return [
            "#674846",
            "#65000B",
            "#3D0C02",
            "#f82112",
            "#D05340",
            "#a44141",
            "#FF91A4",
            "#eaa4a4",
            "#C08081",
            "#C54B8C",
            "#D8BFD8",
            "#FF9966",
            "#ED9121",
            "#B8860B",
            "#eab21a",
            "#FFD433",
            "#BA160C",
            "#FFFF00",
            "#DFFF00",
            "#e5df38",
            "#4CBB17",
            "#8DB600",
            "#7BA05B",
            "#50ce74",
            "#33FF57",
            "#3d8a5a",
            "#627a64",
            "#4A5D23",
            "#29AB87",
            "#33FFB3",
            "#7ac7b7",
            "#05d6d2",
            "#33FFF6",
            "#a4cbf4",
            "#7ec4e2",
            "#6495ED",
            "#33A1FF",
            "#3370ff",
            "#526de5",
            "#0032c7",
            "#0095B6",
            "#4B0082",
            "#6F00FF",
            "#8C33FF",
            "#9966CC",
            "#B284BE",
            "#CCCCFF",
            "#856088",
            "#D433FF",
            "#c124d6",
            "#FF00FF",
            "#3B3C36",
            "#4A412A",
            "#393347",
            "#375081",
            "#4e7288",
            "#004953",
            "#006D6F"
        ];
    }
    public function logInspect(Request $request) {
        if (auth()->check()) {
            $user = auth()->user();

            // Data tayar karein
            $logData = [
                'time'      => $request->input('timestamp', now()->toIso8601String()),
                'user_id'   => $user->id,
                'name'      => $user->name,
                'email'     => $user->email,
                'ip'        => $request->ip(),
                'url'       => $request->input('url'),
            ];

            // File ka path (Yeh storage/logs/inspect_activity.log mein save hogi)
            $filePath = storage_path('logs/inspect_activity.log');

            // Data ko ek line mein convert karke file mein append (add) karna
            $logLine = json_encode($logData) . PHP_EOL;
            file_put_contents($filePath, $logLine, FILE_APPEND);

            return response()->json(['status' => 'success']);
        }
        return response()->json(['status' => 'guest']);
    }
}
