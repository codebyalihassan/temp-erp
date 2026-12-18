<?php

namespace App\Http\Controllers;

use App\BasePriceParent;
use App\BoxDetail;
use App\Models\BasePrice;
use App\Models\FileType;
use App\Models\UsQueryToQuotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class BasepriceController extends Controller
{
    public function index()
    {


        $data = BasePriceParent::with('fileType')->get();

        return view('vendor.voyager.base_price.browse', compact('data'));
    }

    public function create()
    {
        $type = FileType::all();
        return view('vendor.voyager.base_price.create', compact('type'));

    }

    public function store(Request $request)
    {
        $base = new BasePriceParent();
        $base->start = $request->start;
        $base->end = $request->end;
        $base->type = $request->type;
        $base->save();

        $all = BoxDetail::where('file_type', $base->fileType->name)->get();

        foreach ($all as $dt) {
//    dd($dt);
            $child = new BasePrice();
            $child->p_id = $base->id;
            $child->base_price_name = $dt->name;
            $child->unit = "KG";
            $child->price = 0;
            $child->from = $request->start;
            $child->to = $request->end;
            $child->type = $request->type;
            $child->save();
        }

        return redirect(url('admin/base-price-parents'));

    }


    public function show($id)
    {

        $baseprice = BasePriceParent::find($id);

        return view('vendor.voyager.base_price.read', compact('baseprice'));
    }

    public function edit($id)
    {

        $baseprice = BasePriceParent::find($id);

        return view('vendor.voyager.base_price.edit', compact('baseprice'));
    }

    function makeBoldText($orimessage)
    {
        $styles = array('*' => 'b', '_' => 'i', '~' => 'strike');

        return preg_replace_callback('/(?<!\w)([*~_])(.+?)\1(?!\w)/',
            function ($m) use ($styles) {
                return '<' . $styles[$m[1]] . '>' . $m[2] . '</' . $styles[$m[1]] . '>';
            },
            $orimessage);

    }

    public function download_pdf($id)
    {

//dd('as');
        $data['quotation'] = UsQueryToQuotation::find($id);
        $quotation = UsQueryToQuotation::find($id);
        foreach ($quotation->quotation_detail as $detail) {
            $s_heading = ($this->makeBoldText($detail->heading));
            $s_detail = ($this->makeBoldText($detail->detail));
            $detail->s_heading = $s_heading;
            $detail->s_detail = $s_detail;

        }
//        $options = new Options();
//        $options->set('tempDir', '/tmp');
//        $options->set('chroot', __DIR__);
//        $dompdf = new Dompdf($options);
//         return view('vendor.voyager.query-to-quotation.pdf',compact('quotation'));
        $pdf = PDF::loadView('vendor.voyager.query-to-quotation.pdf', $data);
//return $pdf->stream();
//        $pdf = PDF::loadView('vendor.voyager.query-to-quotation.pdf', compact('quotation'));
//        $pdf = PDF::loadView('report.show', compact('user');
        return $pdf->download('report.pdf');//return $pdf;
//        return $pdf->download($quotation->customer->company_name.' QUOTATION.pdf');

    }

    public function update(Request $request, $id)
    {
        foreach ($request->base_price_id as $key => $id) {
            $base = BasePrice::find($id);
            $base->price=$request->base_price[$key];
            $base->save();
        }
        return redirect(url('admin/base-price-parents'));

    }
}
