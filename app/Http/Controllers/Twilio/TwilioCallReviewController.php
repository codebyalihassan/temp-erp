<?php

namespace App\Http\Controllers\Twilio;

use App\Events\ReceiveSMSEvent;
use App\ExhibitionDetail;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Traits\TwilioHelper;
use App\TwilioCallReview;
use App\TwilioContact;
use App\TwilioWhatappConversation;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class TwilioCallReviewController extends Controller
{
    use TwilioHelper;

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        $users = User::whereHas('roles', function ($q) {
            $q->where('name', 'twilio-calls');
        })->get();
        return view('vendor.voyager.twilio-call-reviews.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return void
     */

    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return void
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return Application|Factory|View
     */
    public function show(int $id)
    {
        $twimil_app = DB::table('twilio_twimil_apps')->select('number')->where('user_id', $id)->first();
        $conversationIds = DB::table('twilio_conversations')->where('portal_number', $twimil_app->number)->pluck('id')->toArray();
        $calls = DB::table('twilio_call_logs')
            ->select('twilio_call_logs.id', 'twilio_call_logs.recording', 'twilio_contacts.name', 'twilio_call_reviews.status', 'twilio_call_reviews.comments')
            ->leftJoin('twilio_call_reviews', 'twilio_call_reviews.call_id', '=', 'twilio_call_logs.id')
            ->leftJoin('twilio_contacts', function ($join) {
                $join->on('twilio_contacts.number', '=', 'twilio_call_logs.customer_number')
                    ->on('twilio_contacts.user_id', '=', 'twilio_call_logs.user_id');
            })
            ->whereIn('conversation_id', $conversationIds)->whereNotNull('recording')->orderBy('time', 'DESC')
//            ->pluck('id')->toArray();
            ->get();
        return view('vendor.voyager.twilio-call-reviews.tableajax', compact('calls'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return void
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param int $id
     * @return Application|Redirector|RedirectResponse
     */
    public function update(Request $request, $id)
    {
        $review = TwilioCallReview::where('call_id', $id)->first();
        if (!$review) {
            $review = new TwilioCallReview();
        }
        $review->call_id = $id;
        $review->status = $request->status;
        $review->comments = $request->comments;
        $review->save();
        return $review;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return void
     */
    public function destroy($id)
    {
        //
    }
}
