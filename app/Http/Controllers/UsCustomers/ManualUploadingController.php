<?php

namespace App\Http\Controllers\UsCustomers;

use App\CadParent;
use App\InvoicePlan;
use App\Models\FileType;
use App\MylorPlan;
use App\PendingApproval;
use App\QueryTag;
use App\Traits\XmlOutputs2;
use Illuminate\Support\Facades\Response;

use App\AdminSetting;
use App\Audit;
use App\CommercialOrder;
use App\Events\QueryStatusUpdateEvent;
use App\FinishingAttribute;
use App\FinishingOption;
use App\Http\Controllers\Controller;
use App\Http\Controllers\XMLMachineController;
use App\Models\BasePrice;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderMaterial;
use App\Models\UsQueryToQuotation;
use App\Models\UsQueryToQuotationDetails;
use App\PrintingDie;
use App\Project;
use App\ProjectCalculation;
use App\QueryAttribute;
use App\QueryDetailFinishing;
use App\Traits\XmlOutputs;
use App\UsCustomerOrderImgFinishingOption;
use App\UsCustomerOrderLatestDetailsFinishing;
use App\QuoteReport;
use App\SkuName;
use App\Traits\CalculateTimeDuration;
use App\Traits\ChatMessage;
use App\Traits\order;
use App\Traits\Whatsapp;
use App\Traits\Xml;
use App\UpsFuelSubcharge;
use App\UpsShipmentService;
use App\XmlLayout;
use App\XmlMachine;
use App\XmlPlacedObject;
use App\XmlPlan;
use Barryvdh\DomPDF\Facade as PDF;
use Carbon\Carbon;
use Doctrine\DBAL\Driver\Exception;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Swift_Mailer;
use Swift_Message;
use Swift_SmtpTransport;

class ManualUploadingController extends Controller
{
    use order;
    use Whatsapp;
    use CalculateTimeDuration;
    use Xml;
    use XmlOutputs2;

    function getdataManual($name)
    {

        $project = ProjectCalculation::with("quote")->where('xml_file_name', $name)->first();
        if ($project->quote && $project->quote->status_order < 2 && $project->status != 5) {
            $process = 1;
            $this->outpucheck($project, $process);
            $countLimit = 3;
            $project = ProjectCalculation::where('xml_file_name', $name)->first();
            $project->out_xml_fail_count += 1;
            $project->save();
            if ($project->out_xml_fail_count > $countLimit) {
                return 404;
            } else {
                return 1;
            }
        }

    }

}
