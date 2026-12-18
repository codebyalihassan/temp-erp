<?php

namespace App\Http\Controllers;

use App\Models\BusinessCompany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class BusinessCompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $businessCompanies = BusinessCompany::orderBy('id', 'desc')->get();
        return view('vendor.voyager.business_companies.browse', compact('businessCompanies'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('vendor.voyager.business_companies.create-edit');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return $this->storeAndUpdate($request);
    }

    public function storeAndUpdate($request, $id = null)
    {
        // dd($request->all());
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone_no' => 'nullable|string|max:255',
            'direct_no' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|url|max:255',
            'logo' => 'nullable|string', // base64 image
            'usa_member_logo' => 'nullable|string', // base64 image
            'bbb_member_logo' => 'nullable|string', // base64 image
        ]);

        if($validator->fails()){
            return redirect()->back()->with(['message' => $validator->errors()->first(), 'alert-type' => 'error']);
        }

        $businessCompany = BusinessCompany::find($id) ?? new BusinessCompany();
        $businessCompany->name = $request->name;
        $businessCompany->phone_no = $request->phone_no ?? null;
        $businessCompany->direct_no = $request->direct_no ?? null;
        $businessCompany->email = $request->email ?? null;
        $businessCompany->website = $request->website ?? null;

        if(!empty($request->logo)){
            $businessCompany->logo = getBase64ImagePath($request->logo, "logo_".$businessCompany->name, 'business_companies');
        }

        if(!empty($request->usa_member_logo)){
            $businessCompany->usa_member_logo = getBase64ImagePath($request->usa_member_logo, "usa_member_logo_".$businessCompany->name, 'business_companies');
        }

        if(!empty($request->bbb_member_logo)){
            $businessCompany->bbb_member_logo = getBase64ImagePath($request->bbb_member_logo, "bbb_member_logo_".$businessCompany->name, 'business_companies');
        }
        $businessCompany->save();

        return redirect(url('admin/business-companies'))
            ->with(['message' => 'Business Company '.($id ? 'updated' : 'created').' successfully', 'alert-type' => 'success']);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $businessCompany = BusinessCompany::findOrFail($id);
        return view('vendor.voyager.business_companies.read', compact('businessCompany'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $businessCompany = BusinessCompany::findOrFail($id);
        return view('vendor.voyager.business_companies.create-edit', compact('businessCompany'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        return $this->storeAndUpdate($request, $id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //CAN NOT DELETE BUSINESS COMPANY
        return redirect(url('admin/business-companies'))
            ->with(['message' => 'Business Company can not be deleted', 'alert-type' => 'error']);
    }
}
