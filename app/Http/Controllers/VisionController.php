<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\ArtworkRequestLog;
use Illuminate\Support\Facades\Auth;

//use Google\Cloud\Vision\V1\Client\ImageAnnotatorClient;
use Google\Service\Vision\Symbol;
use Illuminate\Http\Request;
use Google\Cloud\Vision\V1\AnnotateFileRequest;
use Google\Cloud\Vision\V1\AnnotateImageResponse;
use Google\Cloud\Vision\V1\Feature;
use Google\Cloud\Vision\V1\Feature\Type;
use Google\Cloud\Vision\V1\Image;
use Google\Cloud\Vision\V1\ImageAnnotatorClient;
use Google\Cloud\Vision\V1\InputConfig;
use Google\Cloud\Vision\V1\TextAnnotation;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;


class VisionController extends Controller
{
    protected $apiKey;
    public function __construct()
    {
        $this->apiKey = config('services.openai.vision.api_key');
    }
    public function index()
    {
        return view('vendor.voyager.spellchecker.index');
    }







    public function getArray()
    {
        $dataObject = [
            "DIELINE GUIDE\nSEAL AREA\nTEAR NOTCH\nHANG HOLE\nDIMENSIONS\nNote: This file is only supported with Adobe Illustrator\nCUT LINE\n101.6mm(4in)\nZIPPER\n76.2mm(3in)\nPENK\nLEMUNADE\nEXTRUCT\nWARNENG:\nDo not drive or opirate heavy\nequipmant. Do not use while\npregnant or breastfeeding.\nProductd may only be possessed\nor consumed by persun 21 years\nof age or older. Consult with a\ndocter before using this product.\nKEIP OUT OF REACH OF CHILDREN.\nTHIS PRODUCT IS IN COMPLAINCE\nWITH SECTION 10113 OF THE 2018\nFARM BILL AND CONTAINS <.3%\nS9 THC\n5mm\nTHIS IS NOT AN FDA APPROVED PRODUCT\nDISTRIBUTED BY MAD LEAF LLC,\n1914 S Roan St, Johnson City, TN 37604,\nUnited States\nNUTRITION FACTS\nServings per container\nServing size\nAmount per serving\nCalories\nTotal Fat Og\nSaturated Fat Og\nTrans Fat Og\nCholesterul Omg\nSodeium 5mg\nTotal Carbohydrate 3g\nDietary Fibur Og\nTotal Sugars 3g\nProtein Og\nVitamin A Omg\nVitaman C Omg\ncalceum Omg\nPotasseum 1mg\nEXTRA\nASTRONG\n6\n5\n1 piece (3.5 Grams)\n10\n% Daily Value*\n0%\n0%\n0%\n0%\n1%\n69423 03736\n1%\n0%\nIngredients: Purefied Water, Pure Cane Sugar, Leight Corn Syrup\nFruit Pectin, Citric Aced, Hemp Derived Delta-8, THC-P,\nNatual Flavors, Naturel Coloring.\n0%\n0%\n0%\n0%\n0%\n1\n10mm\n13mm\n15mm",
            "DIEeLINE",
            "GUIDEe",
            "SEAaL",
            "AREA",
            "TEAR",
            "NOTCH",
            "HANG",
            "HOLEE",
            "DIMENSIONS",
            "Note",
            ":",
            "This",
            "file",
            "is",
            "only",
            "supported",
            "with",
            "Adobe",
            "Illustrator",
            "CUT",
            "LINE",
            "101.6mm",
            "(",
            "4in",
            ")",
            "ZIPPER",
            "76.2mm",
            "(",
            "3in",
            ")",
            "PENK",
            "LEMUNADE",
            "EXTRUCT",
            "WARNENG",
            ":",
            "Do",
            "not",
            "drive",
            "or",
            "opirate",
            "heavy",
            "equipmant",
            ".",
            "Do",
            "not",
            "use",
            "while",
            "pregnant",
            "or",
            "breastfeeding",
            ".",
            "Productd",
            "may",
            "only",
            "be",
            "possessed",
            "or",
            "consumed",
            "by",
            "persun",
            "21",
            "years",
            "of",
            "age",
            "or",
            "older",
            ".",
            "Consult",
            "with",
            "a",
            "docter",
            "before",
            "using",
            "this",
            "product",
            ".",
            "KEIP",
            "OUT",
            "OF",
            "REACH",
            "OF",
            "CHILDREN",
            ".",
            "THIS",
            "PRODUCT",
            "IS",
            "IN",
            "COMPLAINCE",
            "WITH",
            "SECTION",
            "10113",
            "OF",
            "THE",
            "2018",
            "FARM",
            "BILL",
            "AND",
            "CONTAINS",
            "<",
            ".3",
            "%",
            "S9",
            "THC",
            "5mm",
            "THIS",
            "IS",
            "NOT",
            "AN",
            "FDA",
            "APPROVED",
            "PRODUCT",
            "DISTRIBUTED",
            "BY",
            "MAD",
            "LEAF",
            "LLC",
            ",",
            "1914",
            "S",
            "Roan",
            "St",
            ",",
            "Johnson",
            "City",
            ",",
            "TN",
            "37604",
            ",",
            "United",
            "States",
            "NUTRITION",
            "FACTS",
            "Servings",
            "per",
            "container",
            "Serving",
            "size",
            "Amount",
            "per",
            "serving",
            "Calories",
            "Total",
            "Fat",
            "Og",
            "Saturated",
            "Fat",
            "Og",
            "Trans",
            "Fat",
            "Og",
            "Cholesterul",
            "Omg",
            "Sodeium",
            "5mg",
            "Total",
            "Carbohydrate",
            "3g",
            "Dietary",
            "Fibur",
            "Og",
            "Total",
            "Sugars",
            "3g",
            "Protein",
            "Og",
            "Vitamin",
            "A",
            "Omg",
            "Vitaman",
            "C",
            "Omg",
            "calceum",
            "Omg",
            "Potasseum",
            "1mg",
            "EXTRA",
            "ASTRONG",
            "6",
            "5",
            "1",
            "piece",
            "(",
            "3.5",
            "Grams",
            ")",
            "10",
            "%",
            "Daily",
            "Value",
            "*",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "1",
            "%",
            "69423",
            "03736",
            "1",
            "%",
            "0",
            "%",
            "Ingredients",
            ":",
            "Purefied",
            "Water",
            ",",
            "Pure",
            "Cane",
            "Sugar",
            ",",
            "Leight",
            "Corn",
            "Syrup",
            "Fruit",
            "Pectin",
            ",",
            "Citric",
            "Aced",
            ",",
            "Hemp",
            "Derived",
            "Delta",
            "-",
            "8",
            ",",
            "THC",
            "-",
            "P",
            ",",
            "Natual",
            "Flavors",
            ",",
            "Naturel",
            "Coloreng",
            ".",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "1",
            "10mm",
            "13mm",
            "15mm"
        ];
        unset($dataObject[0]);
        $new_arr = [];
        foreach ($dataObject as $key => $letter) {
            $regex = '/^\d$|^\d+$|^[[:punct:]]$|^[a-zA-Z]$/';
            if (!preg_match($regex, $letter)) {
                $new_arr[$key] = ['letter' => $letter, 'correct' => null];

            }
        }
        $endpoint='https://py.whatsapi.co.uk';
        $data=json_encode($new_arr);
        $response= Http::withBody($data, 'application/json')
                        ->post($endpoint);


        // Get the JSON response from the Flask endpoint
        $responseData = $response->json();

        return response()->json(['orignal'=>$new_arr,'spelled'=>$responseData]);


    }
    public function getData()
    {



        return view('vendor.voyager.vision');
        $dataObject = [
            "DIELINE GUIDE\nSEAL AREA\nTEAR NOTCH\nHANG HOLE\nDIMENSIONS\nNote: This file is only supported with Adobe Illustrator\nCUT LINE\n101.6mm(4in)\nZIPPER\n76.2mm(3in)\nPENK\nLEMUNADE\nEXTRUCT\nWARNENG:\nDo not drive or opirate heavy\nequipmant. Do not use while\npregnant or breastfeeding.\nProductd may only be possessed\nor consumed by persun 21 years\nof age or older. Consult with a\ndocter before using this product.\nKEIP OUT OF REACH OF CHILDREN.\nTHIS PRODUCT IS IN COMPLAINCE\nWITH SECTION 10113 OF THE 2018\nFARM BILL AND CONTAINS <.3%\nS9 THC\n5mm\nTHIS IS NOT AN FDA APPROVED PRODUCT\nDISTRIBUTED BY MAD LEAF LLC,\n1914 S Roan St, Johnson City, TN 37604,\nUnited States\nNUTRITION FACTS\nServings per container\nServing size\nAmount per serving\nCalories\nTotal Fat Og\nSaturated Fat Og\nTrans Fat Og\nCholesterul Omg\nSodeium 5mg\nTotal Carbohydrate 3g\nDietary Fibur Og\nTotal Sugars 3g\nProtein Og\nVitamin A Omg\nVitaman C Omg\ncalceum Omg\nPotasseum 1mg\nEXTRA\nASTRONG\n6\n5\n1 piece (3.5 Grams)\n10\n% Daily Value*\n0%\n0%\n0%\n0%\n1%\n69423 03736\n1%\n0%\nIngredients: Purefied Water, Pure Cane Sugar, Leight Corn Syrup\nFruit Pectin, Citric Aced, Hemp Derived Delta-8, THC-P,\nNatual Flavors, Naturel Coloring.\n0%\n0%\n0%\n0%\n0%\n1\n10mm\n13mm\n15mm",
            "DIEeLINE",
            "GUIDEe",
            "SEAaL",
            "AREA",
            "TEAR",
            "NOTCH",
            "HANG",
            "HOLEE",
            "DIMENSIONS",
            "Note",
            ":",
            "This",
            "file",
            "is",
            "only",
            "supported",
            "with",
            "Adobe",
            "Illustrator",
            "CUT",
            "LINE",
            "101.6mm",
            "(",
            "4in",
            ")",
            "ZIPPER",
            "76.2mm",
            "(",
            "3in",
            ")",
            "PENK",
            "LEMUNADE",
            "EXTRUCT",
            "WARNENG",
            ":",
            "Do",
            "not",
            "drive",
            "or",
            "opirate",
            "heavy",
            "equipmant",
            ".",
            "Do",
            "not",
            "use",
            "while",
            "pregnant",
            "or",
            "breastfeeding",
            ".",
            "Productd",
            "may",
            "only",
            "be",
            "possessed",
            "or",
            "consumed",
            "by",
            "persun",
            "21",
            "years",
            "of",
            "age",
            "or",
            "older",
            ".",
            "Consult",
            "with",
            "a",
            "docter",
            "before",
            "using",
            "this",
            "product",
            ".",
            "KEIP",
            "OUT",
            "OF",
            "REACH",
            "OF",
            "CHILDREN",
            ".",
            "THIS",
            "PRODUCT",
            "IS",
            "IN",
            "COMPLAINCE",
            "WITH",
            "SECTION",
            "10113",
            "OF",
            "THE",
            "2018",
            "FARM",
            "BILL",
            "AND",
            "CONTAINS",
            "<",
            ".3",
            "%",
            "S9",
            "THC",
            "5mm",
            "THIS",
            "IS",
            "NOT",
            "AN",
            "FDA",
            "APPROVED",
            "PRODUCT",
            "DISTRIBUTED",
            "BY",
            "MAD",
            "LEAF",
            "LLC",
            ",",
            "1914",
            "S",
            "Roan",
            "St",
            ",",
            "Johnson",
            "City",
            ",",
            "TN",
            "37604",
            ",",
            "United",
            "States",
            "NUTRITION",
            "FACTS",
            "Servings",
            "per",
            "container",
            "Serving",
            "size",
            "Amount",
            "per",
            "serving",
            "Calories",
            "Total",
            "Fat",
            "Og",
            "Saturated",
            "Fat",
            "Og",
            "Trans",
            "Fat",
            "Og",
            "Cholesterul",
            "Omg",
            "Sodeium",
            "5mg",
            "Total",
            "Carbohydrate",
            "3g",
            "Dietary",
            "Fibur",
            "Og",
            "Total",
            "Sugars",
            "3g",
            "Protein",
            "Og",
            "Vitamin",
            "A",
            "Omg",
            "Vitaman",
            "C",
            "Omg",
            "calceum",
            "Omg",
            "Potasseum",
            "1mg",
            "EXTRA",
            "ASTRONG",
            "6",
            "5",
            "1",
            "piece",
            "(",
            "3.5",
            "Grams",
            ")",
            "10",
            "%",
            "Daily",
            "Value",
            "*",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "1",
            "%",
            "69423",
            "03736",
            "1",
            "%",
            "0",
            "%",
            "Ingredients",
            ":",
            "Purefied",
            "Water",
            ",",
            "Pure",
            "Cane",
            "Sugar",
            ",",
            "Leight",
            "Corn",
            "Syrup",
            "Fruit",
            "Pectin",
            ",",
            "Citric",
            "Aced",
            ",",
            "Hemp",
            "Derived",
            "Delta",
            "-",
            "8",
            ",",
            "THC",
            "-",
            "P",
            ",",
            "Natual",
            "Flavors",
            ",",
            "Naturel",
            "Coloreng",
            ".",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "0",
            "%",
            "1",
            "10mm",
            "13mm",
            "15mm"
        ];
        unset($dataObject[0]);
        $new_arr = [];
        foreach ($dataObject as $key => $letter) {
            if (!preg_match('/^[a-zA-Z]$|^\d+$|^[^\w\d]+$/', $letter)) {
                $new_arr[$key] = ['letter' => $letter, 'correct' => null];

            }
        }
        $array_count = count($new_arr);


        $input_string = json_encode($new_arr);


        $apiKey = $this->apiKey;
        $command = "$input_string this is json encoded array, it has letter and correct keys, if letter is correct spelled, make corret value 1 otherwise 0, remember return me complete array as given input. the given encode php array has $array_count keys";
        $data = [
            "model" => "gpt-3.5-turbo",
            'messages' => [
                [
                    "role" => "user",
                    "content" => $command
                ]
            ],
            "max_tokens" => 4000,
        ];
        $dataJson = json_encode($data);
        $url = "https://api.openai.com/v1/chat/completions";
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $dataJson);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Authorization: Bearer " . $apiKey
        ]);
        $response = curl_exec($ch);

// Check if curl_exec() returned false, indicating an error
        if ($response === false) {
            $error = curl_error($ch);
            // Handle the error appropriately
            echo "Curl error: " . $error;
        } else {
            // Decode the JSON response
            $responseData = json_decode($response, true);

            // Output or use the extracted response data
            var_dump($responseData);
        }

// Close the cURL handle
        curl_close($ch);
        dd($responseData,$responseData['choices'][0]['message']['content']);
        if (isset($responseData['completions'][0]['choices'][0]['text'])) {
            $alphabets = $responseData['completions'][0]['choices'][0]['text'];
            echo "Generated alphabets: " . $alphabets;
        } else {
            echo "Alphabets not found in response";
        }
        dd('s');
        return view('vendor.voyager.vision');
    }


    public function getText(Request $request)
    {
         $imageURL = $request->input('imageURL');
         $file_type = $request->input('file');
         $artwork_ref = $request->input('artwork_ref');
         $artwork_id = $request->input('id');

        // Initialize log entry if artwork_ref and id are present
        $logEntry = null;
        if ($artwork_ref && $artwork_id) {
            try {
                $logEntry = new ArtworkRequestLog();
                $logEntry->artwork_ref = $artwork_ref;
                $logEntry->artwork_id = $artwork_id;
                $logEntry->image_url = $imageURL;
                $logEntry->ip_address = $request->ip();
                $logEntry->user_agent = $request->header('User-Agent');
                $logEntry->user_id = Auth::check() ? Auth::id() : null;
                $logEntry->request_data = [
                    'imageURL' => $imageURL,
                    'file_type' => $file_type,
                    'artwork_ref' => $artwork_ref,
                    'id' => $artwork_id,
                    'all_request' => $request->all()
                ];
                $logEntry->status = 'processing';
                $logEntry->save();
            } catch (\Exception $logError) {
                \Log::error('Failed to create artwork request log: ' . $logError->getMessage());
            }
        }

        try {
            if(!$file_type){
                $response_all=self::_extractImageText($imageURL);

                $texts = $response_all->getTextAnnotations();
                $labels = $response_all->getFullTextAnnotation();
//                dd($texts,$imageURL,$labels);

                $fullTextAnnotation = $response_all->getFullTextAnnotation();
                $response = $labels ? $labels->getText() : '';
            }else{
                $response_all=self::_extractTextFromFile($imageURL);

                $texts = $response_all->getTextAnnotations();
                $labels = $response_all->getFullTextAnnotation();
                $fullTextAnnotation = $response_all->getFullTextAnnotation();
                $response = $labels ? $labels->getText() : '';
            }
//            dd($response);

            $wordsWithBoundingBoxes = [];
            $words = [];


//            printf('%d texts found:' . PHP_EOL, count($texts));
            foreach ($texts as $textkey => $text) {
                $words[$textkey] = $text->getDescription();
                $poly = $text->getBoundingPoly();
                if (!$poly) {
                    continue;
                }
                $vertices = $poly->getVertices();
                $bounds = [];
                foreach ($vertices as $vertex) {
                    $bounds[] = sprintf('(%d,%d)', $vertex->getX(), $vertex->getY());
                    $wordsWithBoundingBoxes[$textkey . "&" . $text->getDescription()] = $bounds;
                }
            }
//new code start

            unset($words[0]);
            $new_arr = [];
            foreach ($words as $key => $letter) {
                $regex = '/^[a-zA-Z]{3,}$/';
                if (preg_match($regex, $letter)) {
                    $new_arr[$key] = ['letter' => $letter, 'correct' => null];

                }

            }


            $endpoint='https://spellcheck.print247.us/spell-check';
            $data=json_encode($new_arr);

            $spell_res= Http::timeout(60)->withBody($data, 'application/json')
                            ->post($endpoint);

            $spell_res_Data = $spell_res->json();
            if (!is_array($spell_res_Data)) {
                \Log::warning('Spell-check returned a non-list response', [
                    'status' => $spell_res->status(),
                    'body' => substr((string) $spell_res->body(), 0, 500),
                ]);
                $spell_res_Data = $new_arr;
            }
            foreach ($spell_res_Data as $key => $value) {
                if (!is_array($value) || !array_key_exists('correct', $value)) {
                    unset($spell_res_Data[$key]);
                    continue;
                }
                $spell_res_Data[$key]['correct'] = $value['correct'] === "" ? null : $value['correct'];
            }
//dd($spell_res_Data);

            // Grammar check - use ChatGPT instead of Python API
            $grammar_res_Data = [];
            try {
                // Format payload same as API response format - sentences with index
                // Use ChatGPT to split text into proper sentences
                $text = trim($response);

                // Call ChatGPT API to split text into proper sentences
                $sentences = [];
                try {
                    $apiKey = $this->apiKey;
                    $prompt = "Split the following text into proper sentences. Rules:
1. Each sentence should be meaningful and complete
2. Skip very short items like single numbers, barcodes, or measurements (e.g., '3 in', '21+', '7 2171830353 4')
3. Keep labels and headers as separate sentences if they are meaningful
4. Return ONLY a valid JSON array of strings, no explanations, no markdown, just the array

Text to split:\n\n" . $text;

                    // Prepare content with image
                    $content_array = [
                        [
                            "type" => "text",
                            "text" => $prompt
                        ]
                    ];

                    // Add image if URL is available
                    if (!empty($imageURL)) {
                        $content_array[] = [
                            "type" => "image_url",
                            "image_url" => [
                                "url" => $imageURL
                            ]
                        ];
                    }

                    $data = [
                        "model" => "gpt-4o", // Using vision-capable model
                        'messages' => [
                            [
                                "role" => "user",
                                "content" => $content_array
                            ]
                        ],
                        "max_tokens" => 2000,
                        "temperature" => 0.3
                    ];

                    $dataJson = json_encode($data);
                    $url = "https://api.openai.com/v1/chat/completions";
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $dataJson);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        "Content-Type: application/json",
                        "Authorization: Bearer " . $apiKey
                    ]);
                    $chatgpt_response = curl_exec($ch);
                    curl_close($ch);

                    if ($chatgpt_response !== false) {
                        $responseData = json_decode($chatgpt_response, true);

                        // Log token usage
                        if (isset($responseData['usage'])) {
                            $token_usage = $responseData['usage'];
                            $prompt_tokens = $token_usage['prompt_tokens'] ?? 0;
                            $completion_tokens = $token_usage['completion_tokens'] ?? 0;
                            $total_tokens = $token_usage['total_tokens'] ?? 0;

                            \Log::info('ChatGPT Token Usage - Prompt: ' . $prompt_tokens . ', Completion: ' . $completion_tokens . ', Total: ' . $total_tokens);
                        }

                        // Display full response for debugging


                        if (isset($responseData['choices'][0]['message']['content'])) {
                            $content = trim($responseData['choices'][0]['message']['content']);

                            // Remove markdown code blocks if present
                            $content = preg_replace('/```json\s*/', '', $content);
                            $content = preg_replace('/```\s*/', '', $content);
                            $content = trim($content);

                            // Try to extract JSON array from response
                            if (preg_match('/\[.*\]/s', $content, $matches)) {
                                $json_array = json_decode($matches[0], true);
                                if (is_array($json_array) && !empty($json_array)) {
                                    $sentences = array_filter(array_map('trim', $json_array), function($s) {
                                        return !empty($s) && strlen($s) > 2;
                                    });
                                    $sentences = array_values($sentences);
                                }
                            } else {
                                // Try direct JSON decode
                                $json_array = json_decode($content, true);
                                if (is_array($json_array) && !empty($json_array)) {
                                    $sentences = array_filter(array_map('trim', $json_array), function($s) {
                                        return !empty($s) && strlen($s) > 2;
                                    });
                                    $sentences = array_values($sentences);
                                }
                            }
                        }
                    }
                } catch (\Exception $e) {
                    \Log::info('ChatGPT sentence splitting error: ' . $e->getMessage());
                }

                // If ChatGPT didn't return sentences, fall back to manual splitting
                if (empty($sentences)) {

                // Split by newlines
                $lines = preg_split('/\r?\n/', $text);
                $sentences = [];
                $current_sentence = '';

                foreach ($lines as $lineIndex => $line) {
                    $line = trim($line);

                    // Empty line - save current sentence and reset
                    if (empty($line)) {
                        if (!empty($current_sentence)) {
                            $sentences[] = trim($current_sentence);
                            $current_sentence = '';
                        }
                        continue;
                    }

                    // Check if line ends with sentence punctuation
                    $ends_with_punctuation = preg_match('/[.!?]$/', $line);

                    // Check if line should be separate (all caps short line, or starts with capital after substantial text)
                    $is_short_all_caps = strlen($line) < 50 && $line === strtoupper($line);
                    $starts_with_capital = preg_match('/^[A-Z]/', $line);
                    $prev_is_substantial = !empty($current_sentence) && strlen($current_sentence) > 20;

                    // If line ends with punctuation, it's a complete sentence
                    if ($ends_with_punctuation) {
                        if (!empty($current_sentence)) {
                            $current_sentence .= ' ' . $line;
                        } else {
                            $current_sentence = $line;
                        }
                        // Split if multiple sentences in this line
                        $split = preg_split('/(?<=[.!?])\s+(?=[A-Z])/', $current_sentence, -1, PREG_SPLIT_NO_EMPTY);
                        foreach ($split as $s) {
                            $s = trim($s);
                            if (!empty($s) && strlen($s) > 2) {
                                $sentences[] = $s;
                            }
                        }
                        $current_sentence = '';
                    }
                    // If short all caps line, treat as separate
                    elseif ($is_short_all_caps) {
                        if (!empty($current_sentence)) {
                            $sentences[] = trim($current_sentence);
                            $current_sentence = '';
                        }
                        $sentences[] = $line;
                    }
                    // If starts with capital and previous is substantial, start new sentence
                    elseif ($starts_with_capital && $prev_is_substantial) {
                        if (!empty($current_sentence)) {
                            $sentences[] = trim($current_sentence);
                        }
                        $current_sentence = $line;
                    }
                    // Otherwise, continue building current sentence
                    else {
                        if (empty($current_sentence)) {
                            $current_sentence = $line;
                        } else {
                            $current_sentence .= ' ' . $line;
                        }

                        // If sentence is getting too long, save it
                        if (strlen($current_sentence) > 150) {
                            $sentences[] = trim($current_sentence);
                            $current_sentence = '';
                        }
                    }
                }

                // Add any remaining sentence
                if (!empty($current_sentence)) {
                    // Split if multiple sentences
                    $split = preg_split('/(?<=[.!?])\s+(?=[A-Z])/', $current_sentence, -1, PREG_SPLIT_NO_EMPTY);
                    foreach ($split as $s) {
                        $s = trim($s);
                        if (!empty($s) && strlen($s) > 2) {
                            $sentences[] = $s;
                        }
                    }
                }

                // Clean and filter - remove empty, very short, and meaningless sentences
                $sentences = array_filter($sentences, function($s) {
                    $s = trim($s);
                    if (empty($s) || strlen($s) < 3) {
                        return false;
                    }

                    // Skip if only numbers, numbers with units, or barcode-like patterns
                    if (preg_match('/^[\d\s\+\-\:\.]+$/', $s) ||
                        preg_match('/^\d+\s+\d+(\s+\d+)+$/', $s) || // Barcode pattern like "7 2171830353 4"
                        preg_match('/^\d+\s*(in|cm|mm|ft|yd)$/i', $s)) { // "3 in", "6 in"
                        return false;
                    }

                    // Skip single words unless they're meaningful (all caps labels are OK)
                    $words = preg_split('/\s+/', $s);
                    if (count($words) == 1 && strlen($s) < 10 && $s !== strtoupper($s)) {
                        return false;
                    }

                    // Skip if it's just a number with plus sign
                    if (preg_match('/^\d+\+?$/', $s)) {
                        return false;
                    }

                    return true;
                });

                // Re-index array
                $sentences = array_values($sentences);

                // Join obvious related short lines (like "MADE", "IN THE", "USA")
                $final_sentences = [];
                $i = 0;
                while ($i < count($sentences)) {
                    $current = $sentences[$i];
                    $words = preg_split('/\s+/', $current);

                    // If current is short (3 words or less) and doesn't end with punctuation
                    if (count($words) <= 3 && !preg_match('/[.!?]$/', $current)) {
                        // Check next few sentences to see if they should be joined
                        $group = [$current];
                        $j = $i + 1;

                        // Look ahead up to 2 more short sentences
                        while ($j < count($sentences) && count($group) < 3) {
                            $next = $sentences[$j];
                            $next_words = preg_split('/\s+/', $next);

                            // If next is also short and doesn't end with punctuation, add to group
                            if (count($next_words) <= 3 && !preg_match('/[.!?]$/', $next)) {
                                $group[] = $next;
                                $j++;
                            } else {
                                break;
                            }
                        }

                        // If we have a group, join it
                        if (count($group) > 1) {
                            $final_sentences[] = implode(' ', $group);
                            $i = $j;
                        } else {
                            $final_sentences[] = $current;
                            $i++;
                        }
                    } else {
                        $final_sentences[] = $current;
                        $i++;
                    }
                }

                $sentences = $final_sentences;
                } // End of fallback manual splitting

                $grammar_payload = [];
                foreach ($sentences as $index => $sentence) {
                    $sentence_num = $index + 1;
                    $grammar_payload[$sentence_num] = [
                        'grammar_error' => null,
                        'letter' => $sentence
                    ];
                }
                // Use ChatGPT for grammar checking instead of Python API
                $grammar_response = [];
                try {
                    $apiKey = $this->apiKey;

                    // Prepare sentences for grammar check - minimal format
                    $sentences_text = implode("\n", array_map(function($idx, $sent) {
                        return ($idx + 1) . ":" . $sent;
                    }, array_keys($sentences), $sentences));

                    // Optimized prompt for grammar checking
                    $prompt = "Check grammar errors in sentences. Return JSON only:\n{\"1\":{\"grammar_error\":\"error text or null\",\"letter\":\"sentence\",\"grammar_suggestions\":[\"suggestion\"]}}\n\nSentences:\n" . $sentences_text;

                    $data = [
                        "model" => "gpt-4o-mini", // Using cheaper model
                        'messages' => [
                            [
                                "role" => "user",
                                "content" => $prompt
                            ]
                        ],
                        "max_tokens" => 2000, // Increased for complete response
                        "temperature" => 0.1 // Lower temperature for consistent output
                    ];

                    $dataJson = json_encode($data);
                    $url = "https://api.openai.com/v1/chat/completions";
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $dataJson);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        "Content-Type: application/json",
                        "Authorization: Bearer " . $apiKey
                    ]);
                    $chatgpt_grammar_response = curl_exec($ch);
                    curl_close($ch);

                    if ($chatgpt_grammar_response !== false) {
                        $responseData = json_decode($chatgpt_grammar_response, true);

                        // Log token usage
                        if (isset($responseData['usage'])) {
                            $token_usage = $responseData['usage'];
                            $prompt_tokens = $token_usage['prompt_tokens'] ?? 0;
                            $completion_tokens = $token_usage['completion_tokens'] ?? 0;
                            $total_tokens = $token_usage['total_tokens'] ?? 0;
                            \Log::info('ChatGPT Grammar Check Token Usage - Prompt: ' . $prompt_tokens . ', Completion: ' . $completion_tokens . ', Total: ' . $total_tokens);
                        }

                        if (isset($responseData['choices'][0]['message']['content'])) {
                            $content = trim($responseData['choices'][0]['message']['content']);

                            // Remove markdown code blocks if present
                            $content = preg_replace('/```json\s*/', '', $content);
                            $content = preg_replace('/```\s*/', '', $content);
                            $content = trim($content);

                            // Try multiple methods to extract JSON
                            $json_object = null;

                            // Method 1: Try to extract JSON object with regex
                            if (preg_match('/\{[\s\S]*\}/', $content, $matches)) {
                                $json_object = json_decode($matches[0], true);
                            }

                            // Method 2: Try direct JSON decode
                            if (!$json_object || !is_array($json_object)) {
                                $json_object = json_decode($content, true);
                            }

                            // Method 3: Try to find JSON after "Return JSON" or similar text
                            if (!$json_object || !is_array($json_object)) {
                                if (preg_match('/\{.*\}/s', $content, $matches)) {
                                    $json_object = json_decode($matches[0], true);
                                }
                            }

                            if (is_array($json_object) && !empty($json_object)) {
                                $grammar_response = $json_object;
                            }

                        }
                    }
                } catch (\Exception $e) {
                    \Log::info('ChatGPT Grammar Check error: ' . $e->getMessage());
                }

                // Process grammar response - map to word indices
                if (is_array($grammar_response) && !empty($grammar_response)) {
                    foreach ($grammar_response as $sentence_key => $sentence_data) {
                        if (!is_array($sentence_data)) {
                            continue;
                        }
                        $grammar_error = $sentence_data['grammar_error'] ?? null;

                        // Check if grammar_error exists and is not null/empty
                        if ($grammar_error !== null && $grammar_error !== '' && strtolower($grammar_error) !== 'null') {
                            $sentence_text = $sentence_data['letter'] ?? $sentence_data['sentence'] ?? '';
                            $grammar_suggestions = $sentence_data['grammar_suggestions'] ?? $sentence_data['suggestions'] ?? [];

                            if (!empty($sentence_text)) {
                                // Split sentence into words and find matching words in our words array
                                $sentence_words = preg_split('/\s+/', trim($sentence_text));

                                // Mark ALL words in the sentence with grammar error
                                foreach ($sentence_words as $sentence_word) {
                                    // Clean the word (remove punctuation) - keep original case
                                    $clean_word = preg_replace('/[^a-zA-Z0-9]/', '', $sentence_word);

                                    if (strlen($clean_word) >= 2) {
                                        // Find matching word in our words array - case sensitive matching
                                        foreach ($words as $word_idx => $word) {
                                            $clean_word_from_array = preg_replace('/[^a-zA-Z0-9]/', '', $word);

                                            // Match word (case sensitive) - exact match
                                            if ($clean_word === $clean_word_from_array) {
                                                // Mark this word index with grammar error
                                                $grammar_res_Data[$word_idx] = [
                                                    'grammar_error' => $grammar_error,
                                                    'grammar_suggestions' => is_array($grammar_suggestions) ? $grammar_suggestions : []
                                                ];
                                                break; // Found match, move to next sentence word
                                            }
                                        }

                                        // If exact case-sensitive match not found, try case-insensitive match
//                                        $matched = false;
//                                        foreach ($words as $word_idx => $word) {
//                                            $clean_word_from_array = preg_replace('/[^a-zA-Z0-9]/', '', $word);
//
//                                            if (strtolower($clean_word) === strtolower($clean_word_from_array)) {
//                                                if (!isset($grammar_res_Data[$word_idx])) {
//                                                    $grammar_res_Data[$word_idx] = [
//                                                        'grammar_error' => $grammar_error,
//                                                        'grammar_suggestions' => is_array($grammar_suggestions) ? $grammar_suggestions : []
//                                                    ];
//                                                    $matched = true;
//                                                    break;
//                                                }
//                                            }
//                                        }

                                        // If still not matched, try partial match (case insensitive)
                                        // if (!$matched) {
                                        //     foreach ($words as $word_idx => $word) {
                                        //         $clean_word_from_array = preg_replace('/[^a-zA-Z0-9]/', '', $word);

                                        //         // Partial match for longer words
                                        //         if (strlen($clean_word) >= 3 && strlen($clean_word_from_array) >= 3) {
                                        //             if (stripos($clean_word_from_array, $clean_word) !== false ||
                                        //                 stripos($clean_word, $clean_word_from_array) !== false) {
                                        //                 // Mark this word index with grammar error
                                        //                 if (!isset($grammar_res_Data[$word_idx])) {
                                        //                     $grammar_res_Data[$word_idx] = [
                                        //                         'grammar_error' => $grammar_error,
                                        //                         'grammar_suggestions' => is_array($grammar_suggestions) ? $grammar_suggestions : []
                                        //                     ];
                                        //                     break;
                                        //                 }
                                        //             }
                                        //         }
                                        //     }
                                        // }
                                    }
                                }
                            }
                        }
                    }
                }
            } catch (\Exception $e) {
                // If grammar check API is not available, continue without grammar checking
                \Log::info('Grammar check API error: ' . $e->getMessage());
            }

//            $spell_res_Data = $new_arr;




            foreach ($wordsWithBoundingBoxes as $box_key => &$boxes) {


                $letter = explode('&', $box_key, 2)[1];
                $regex = '/^[a-zA-Z]{3,}$/';
                if (preg_match($regex, $letter)) {
                    $number = (int)trim(explode('&', $box_key)[0]);

                    if (isset($spell_res_Data[$number]) && is_array($spell_res_Data[$number])) {
                        if(($spell_res_Data[$number]['correct'] ?? null)===null) {
                            // Check for grammar errors even if spell is correct
                            $grammar_error_value = $grammar_res_Data[$number]['grammar_error'] ?? null;
                            if (isset($grammar_res_Data[$number]) &&
                                $grammar_error_value !== null &&
                                $grammar_error_value !== '' &&
                                strtolower($grammar_error_value) !== 'null') {
                                $boxes['grammar_error'] = $grammar_error_value;
                                $boxes['grammar_suggestions'] = @$grammar_res_Data[$number]['grammar_suggestions'] ?? ['no suggestion'];
                                $boxes['spell_check'] = 1; // Spell is correct
                            } else {
                                unset($wordsWithBoundingBoxes[$box_key]);
                            }
                        }else{
                            $boxes['suggestions'] = @$spell_res_Data[$number]['suggestions'];
                            $boxes['spell_check'] = $spell_res_Data[$number]['correct'];

                            // Also check for grammar errors
                            $grammar_error_value = $grammar_res_Data[$number]['grammar_error'] ?? null;
                            if (isset($grammar_res_Data[$number]) &&
                                $grammar_error_value !== null &&
                                $grammar_error_value !== '' &&
                                strtolower($grammar_error_value) !== 'null') {
                                $boxes['grammar_error'] = $grammar_error_value;
                                $boxes['grammar_suggestions'] = @$grammar_res_Data[$number]['grammar_suggestions'] ?? ['no suggestion'];
                            }
                        }

                    } else {
                        $boxes['suggestions'] = ['no suggestion'];
                        $boxes['spell_check'] = 2;

                        // Check for grammar errors
                        $grammar_error_value = $grammar_res_Data[$number]['grammar_error'] ?? null;
                        if (isset($grammar_res_Data[$number]) &&
                            $grammar_error_value !== null &&
                            $grammar_error_value !== '' &&
                            strtolower($grammar_error_value) !== 'null') {
                            $boxes['grammar_error'] = $grammar_error_value;
                            $boxes['grammar_suggestions'] = @$grammar_res_Data[$number]['grammar_suggestions'] ?? ['no suggestion'];
                        }
                    }

                }
                else{
                    unset($wordsWithBoundingBoxes[$box_key]);
                }

            }
//            dd($wordsWithBoundingBoxes, $spell_res_Data);
//            return ['old'=>$new_arr,'new'=>$wordsWithBoundingBoxes];
    //nwe code end



        //  dd($wordsWithBoundingBoxes, $words,$spell_res_Data);

            // Count spell and grammar errors
            $spellErrorsCount = 0;
            $grammarErrorsCount = 0;
            foreach ($wordsWithBoundingBoxes as $box) {
                if (isset($box['spell_check']) && $box['spell_check'] != 1) {
                    $spellErrorsCount++;
                }
                if (isset($box['grammar_error']) &&
                    $box['grammar_error'] !== null &&
                    $box['grammar_error'] !== '' &&
                    strtolower($box['grammar_error']) !== 'null') {
                    $grammarErrorsCount++;
                }
            }

            // Update log entry if exists (include bounds, sentences, grammar for detail page)
            if ($logEntry) {
                try {
                    $logEntry->extracted_text = $response;
                    $logEntry->words_count = count($words);
                    $logEntry->spell_errors_count = $spellErrorsCount;
                    $logEntry->grammar_errors_count = $grammarErrorsCount;
                    $logEntry->sentences_count = count($sentences ?? []);
                    $logEntry->status = 'success';
                    $logEntry->request_data = array_merge($logEntry->request_data ?? [], [
                        'bounds' => $wordsWithBoundingBoxes,
                        'sentences' => $sentences ?? [],
                        'grammar_sentences' => $grammar_response ?? [],
                    ]);
                    $logEntry->save();
                } catch (\Exception $logError) {
                    \Log::error('Failed to update artwork request log: ' . $logError->getMessage());
                }
            }

            return response()->json(['data' => true,
                'text' => $response,
                'words' => json_encode($words),
                'bounds' => json_encode($wordsWithBoundingBoxes),
                'sentences' => json_encode($sentences ?? []),
                'grammar_sentences' => json_encode($grammar_response ?? []),
                'message' => 'ok'], 200);

        } catch (\Exception $e) {
            // Update log entry with error if exists
            if ($logEntry) {
                try {
                    $logEntry->status = 'error';
                    $logEntry->error_message = $e->getMessage();
                    $logEntry->save();
                } catch (\Exception $logError) {
                    \Log::error('Failed to update artwork request log with error: ' . $logError->getMessage());
                }
            }

            return response()->json(['data' => false, 'message' => $e->getMessage()], 500);
        }

    }

    /**
     * Point Google clients at the private Vision service-account file.
     * Never embed keys in source; never rewrite the credentials file at runtime.
     */
    protected function useGoogleVisionCredentials(): string
    {
        $credentialsPath = storage_path('app/credentials/google-vision.json');

        if (!is_file($credentialsPath)) {
            throw new \RuntimeException('Google Vision credentials file is missing.');
        }

        putenv('GOOGLE_APPLICATION_CREDENTIALS=' . $credentialsPath);
        $_ENV['GOOGLE_APPLICATION_CREDENTIALS'] = $credentialsPath;
        $_SERVER['GOOGLE_APPLICATION_CREDENTIALS'] = $credentialsPath;

        $config = json_decode((string) file_get_contents($credentialsPath), true);
        if (!is_array($config) || ($config['type'] ?? '') !== 'service_account' || empty($config['private_key'])) {
            throw new \RuntimeException('Google Vision credentials must be a service account JSON key (type "service_account").');
        }

        return $credentialsPath;
    }

    protected function visionClient(): ImageAnnotatorClient
    {
        return new ImageAnnotatorClient([
            'credentials' => $this->useGoogleVisionCredentials(),
        ]);
    }

    protected function downloadRemoteFile(string $url): string
    {
        $response = Http::timeout(120)->withOptions(['allow_redirects' => true])->get($url);

        if (!$response->successful() || $response->body() === '') {
            throw new \RuntimeException('Failed to download file for Vision OCR (HTTP ' . $response->status() . ').');
        }

        return $response->body();
    }

    public function _extractImageText($image_url)
    {
        $image_data = $this->downloadRemoteFile($image_url);
        $isPdf = stripos((string) $image_url, '.pdf') !== false || strncmp($image_data, '%PDF', 4) === 0;

        $imageAnnotator = $this->visionClient();

        try {
            if ($isPdf) {
                return $this->annotatePdf($imageAnnotator, $image_data);
            }

            $image = (new Image())->setContent($image_data);

            return $imageAnnotator->documentTextDetection($image);
        } finally {
            $imageAnnotator->close();
        }
    }

    /**
     * Sync file OCR. Vision accepts up to 5 PDF pages per request.
     */
    protected function annotatePdf(ImageAnnotatorClient $imageAnnotator, string $pdfBytes): AnnotateImageResponse
    {
        $feature = (new Feature())->setType(Type::DOCUMENT_TEXT_DETECTION);
        $inputConfig = (new InputConfig())
            ->setMimeType('application/pdf')
            ->setContent($pdfBytes);
        $request = (new AnnotateFileRequest())
            ->setInputConfig($inputConfig)
            ->setFeatures([$feature])
            ->setPages([1, 2, 3, 4, 5]);

        $batch = $imageAnnotator->batchAnnotateFiles([$request]);
        $fileResponses = $batch->getResponses();
        $pageResponses = isset($fileResponses[0]) ? $fileResponses[0]->getResponses() : [];

        $annotations = [];
        $fullText = '';
        foreach ($pageResponses as $page) {
            if (method_exists($page, 'getError') && $page->getError() && $page->getError()->getCode()) {
                throw new \RuntimeException($page->getError()->getMessage() ?: 'Vision PDF OCR failed.');
            }
            $pageText = $page->getFullTextAnnotation();
            if ($pageText) {
                $fullText .= $pageText->getText() . "\n";
            }
            $pageAnnotations = $page->getTextAnnotations();
            foreach ($pageAnnotations as $index => $annotation) {
                if ($index === 0) {
                    continue;
                }
                $annotations[] = $annotation;
            }
        }

        array_unshift($annotations, (new \Google\Cloud\Vision\V1\EntityAnnotation())->setDescription(trim($fullText)));

        return (new AnnotateImageResponse())
            ->setTextAnnotations($annotations)
            ->setFullTextAnnotation((new TextAnnotation())->setText(trim($fullText)));
    }

    public function _extractTextFromFile($file_url = null)
    {
        if (empty($file_url)) {
            throw new \InvalidArgumentException('File URL is required for Vision OCR.');
        }

        // Same sync OCR path as images; keeps caller contract (annotations response).
        return $this->_extractImageText($file_url);
    }

    /**
     * OCR every page of a PDF (or a single image) and return the text per page.
     * Vision reads at most 5 PDF pages per request, so pages are fetched in chunks.
     * Print-ready artworks often fail Vision's native PDF path ("Bad image data");
     * those are rasterized to page images (same tools as Zoho Sign V4) and OCR'd as images.
     * Standalone on purpose: _extractImageText()/annotatePdf() above are shared with
     * the spell-checker and are left untouched.
     *
     * @return array{pages: array<int,string>, total_pages: int, read_pages: int}
     */
    public function extractAllPagesText(string $url, int $maxPages = 50, ?callable $onProgress = null): array
    {
        if ($url === '') {
            throw new \InvalidArgumentException('File URL is required for Vision OCR.');
        }

        // A 40-page artwork outlives the default 300s PHP limit. Keep going, and
        // finish even if the browser stops waiting on this request.
        ignore_user_abort(true);
        @set_time_limit(0);

        $bytes = $this->downloadRemoteFile($url);

        // PDFs may carry junk before the header (spec allows it within the first 1 KB),
        // and Illustrator .ai files are PDF-compatible too.
        $urlPath = strtolower(rawurldecode((string) parse_url($url, PHP_URL_PATH)));
        $isPdf = strpos(substr($bytes, 0, 1024), '%PDF-') !== false
            || (substr($urlPath, -4) === '.pdf' && strncmp(ltrim($bytes), '<', 1) !== 0);

        if (!$isPdf && @getimagesizefromstring($bytes) === false) {
            $head = trim(substr($bytes, 0, 120));
            $hint = (stripos($head, '<html') !== false || stripos($head, '<?xml') !== false || strncmp($head, '{', 1) === 0)
                ? ' The link returned a web page / error instead of the file (expired or wrong link?).'
                : '';
            throw new \RuntimeException('The artwork is not a readable PDF or image (' . strtoupper(pathinfo($urlPath, PATHINFO_EXTENSION) ?: 'unknown') . ' file, ' . round(strlen($bytes) / 1048576, 1) . ' MB).' . $hint . ' Upload the artwork as PDF, JPG or PNG.');
        }

        $client = $this->visionClient();

        try {
            if (!$isPdf) {
                $response = $client->documentTextDetection((new Image())->setContent($bytes));
                $full = $response->getFullTextAnnotation();
                $pages = [1 => $full ? (string) $full->getText() : ''];
                if ($onProgress) {
                    $onProgress($pages, 1);
                }

                return ['pages' => $pages, 'total_pages' => 1, 'read_pages' => 1];
            }

            try {
                return $this->ocrPdfNative($client, $bytes, $maxPages, $onProgress);
            } catch (\Throwable $nativeError) {
                // Complex print PDFs commonly fail here; fall back to page images.
                \Log::warning('Vision native PDF OCR failed; trying page-image OCR', [
                    'error' => $nativeError->getMessage(),
                    'bytes' => strlen($bytes),
                ]);

                return $this->ocrPdfAsImages($client, $bytes, $maxPages, $onProgress);
            }
        } finally {
            $client->close();
        }
    }

    /**
     * Vision's sync PDF API (max 5 pages per request).
     *
     * @return array{pages: array<int,string>, total_pages: int, read_pages: int}
     */
    protected function ocrPdfNative(ImageAnnotatorClient $client, string $pdfBytes, int $maxPages, ?callable $onProgress = null): array
    {
        $feature = (new Feature())->setType(Type::DOCUMENT_TEXT_DETECTION);
        $inputConfig = (new InputConfig())
            ->setMimeType('application/pdf')
            ->setContent($pdfBytes);

        $pages = [];
        $total = null;
        $next = 1;

        while (true) {
            $limit = $total === null ? $next + 4 : min($next + 4, $total, $maxPages);
            $chunk = range($next, $limit);

            $request = (new AnnotateFileRequest())
                ->setInputConfig($inputConfig)
                ->setFeatures([$feature])
                ->setPages($chunk);

            $fileResponse = $client->batchAnnotateFiles([$request], $this->visionCallOptions(90000))->getResponses()[0] ?? null;
            if (!$fileResponse) {
                break;
            }

            if ($total === null) {
                $total = max(1, (int) $fileResponse->getTotalPages());
            }

            foreach ($fileResponse->getResponses() as $i => $pageResponse) {
                if ($pageResponse->getError() && $pageResponse->getError()->getCode()) {
                    throw new \RuntimeException($pageResponse->getError()->getMessage() ?: 'Vision PDF OCR failed.');
                }
                $context = $pageResponse->getContext();
                $pageNo = $context && $context->getPageNumber() ? $context->getPageNumber() : ($chunk[$i] ?? $next + $i);
                $full = $pageResponse->getFullTextAnnotation();
                $pages[$pageNo] = $full ? (string) $full->getText() : '';
            }

            if ($onProgress) {
                $onProgress($pages, (int) $total);
            }

            $next += 5;
            if ($next > min($total, $maxPages)) {
                break;
            }
        }

        ksort($pages);

        return [
            'pages' => $pages,
            'total_pages' => (int) ($total ?? count($pages)),
            'read_pages' => count($pages),
        ];
    }

    /**
     * Rasterize PDF pages then OCR each as a JPEG — works for print-ready / Illustrator PDFs
     * that Vision's native PDF parser rejects with "Bad image data".
     *
     * @return array{pages: array<int,string>, total_pages: int, read_pages: int}
     */
    protected function ocrPdfAsImages(ImageAnnotatorClient $client, string $pdfBytes, int $maxPages, ?callable $onProgress = null): array
    {
        $dir = storage_path('app/tmp/kw-ocr-' . uniqid('', true));
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Could not create a temp folder for PDF page rendering.');
        }

        try {
            $pageFiles = $this->rasterizePdfPages($pdfBytes, $dir, $maxPages);
            $total = count($pageFiles);
            $pages = [];
            if ($onProgress) {
                $onProgress($pages, $total);
            }
            $failed = [];
            foreach ($pageFiles as $index => $path) {
                $pageNo = $index + 1;
                @set_time_limit(0);
                try {
                    $jpeg = $this->pageFileToJpegBytes($path);
                    $response = $client->documentTextDetection((new Image())->setContent($jpeg), $this->visionCallOptions());
                    $full = $response->getFullTextAnnotation();
                    $pages[$pageNo] = $full ? (string) $full->getText() : '';
                } catch (\Throwable $e) {
                    // One slow page must not freeze the rest of the artwork.
                    $pages[$pageNo] = '';
                    $failed[] = $pageNo;
                    \Log::warning('Vision page OCR skipped', ['page' => $pageNo, 'error' => $e->getMessage()]);
                }
                if ($onProgress) {
                    $onProgress($pages, $total);
                }
            }

            return [
                'pages' => $pages,
                'total_pages' => count($pageFiles),
                'read_pages' => count($pages),
                'failed_pages' => $failed,
            ];
        } finally {
            foreach (glob($dir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }
    }

    /**
     * Same tool chain as Zoho Sign V4 proofs: pdftoppm → pdftocairo → Ghostscript → python → Imagick.
     *
     * @return array<int,string> Absolute PNG paths, ordered by page
     */
    protected function rasterizePdfPages(string $pdfBytes, string $directory, int $maxPages): array
    {
        $source = $directory . '/artwork.pdf';
        file_put_contents($source, $pdfBytes);
        $prefix = $directory . '/page';

        $commands = [
            [config('zoho_sign.v4_pdf.pdftoppm_binary', 'pdftoppm'), '-png', '-r', '120', '-scale-to', '2000', '-f', '1', '-l', (string) $maxPages, $source, $prefix],
            [config('zoho_sign.v4_pdf.pdftocairo_binary', 'pdftocairo'), '-png', '-r', '120', '-scale-to', '2000', $source, $prefix],
            [config('zoho_sign.v4_pdf.ghostscript_binary', 'gs'), '-dSAFER', '-dBATCH', '-dNOPAUSE', '-sDEVICE=png16m', '-r120', '-dFirstPage=1', '-dLastPage=' . (int) $maxPages, '-sOutputFile=' . $prefix . '-%d.png', $source],
            [config('zoho_sign.v4_pdf.python_binary', 'python3'), base_path('scripts/render-pdf-pages.py'), $source, $prefix, '120', '2000'],
            // Windows XAMPP often only has `python`, not `python3`.
            ['python', base_path('scripts/render-pdf-pages.py'), $source, $prefix, '120', '2000'],
        ];

        $files = [];
        foreach ($commands as $command) {
            try {
                (new Process($command, null, null, null, 300))->mustRun();
                $files = glob($prefix . '-*.png') ?: [];
                if ($files) {
                    break;
                }
            } catch (\Throwable $e) {
                \Log::info('PDF rasterize command failed', ['cmd' => $command[0] ?? '', 'error' => $e->getMessage()]);
            }
            foreach (glob($prefix . '-*.png') ?: [] as $partial) {
                @unlink($partial);
            }
        }

        if (!$files && extension_loaded('imagick')) {
            try {
                $image = new \Imagick();
                $image->setResolution(120, 120);
                $image->readImage($source);
                $n = 0;
                foreach ($image as $page) {
                    if (++$n > $maxPages) {
                        break;
                    }
                    $page->setImageBackgroundColor('white');
                    $page->setImageAlphaChannel(\Imagick::ALPHACHANNEL_REMOVE);
                    $page->setImageFormat('png');
                    $page->thumbnailImage(2000, 2000, true, true);
                    $page->writeImage($prefix . '-' . $n . '.png');
                }
                $image->clear();
                $files = glob($prefix . '-*.png') ?: [];
            } catch (\Throwable $e) {
                \Log::info('Imagick PDF rasterize failed', ['error' => $e->getMessage()]);
            }
        }

        natsort($files);
        $files = array_values($files);
        if (!$files) {
            throw new \RuntimeException('Vision could not read this PDF ("Bad image data"), and the server could not render its pages to images. Install Poppler (pdftoppm) or Ghostscript, or enable PHP Imagick PDF support.');
        }

        return array_slice($files, 0, $maxPages);
    }

    /**
     * Vision's default deadline is 10 minutes per call, so one slow page looks frozen.
     *
     * @return array{timeoutMillis:int,retrySettings:array}
     */
    protected function visionCallOptions(int $timeoutMillis = 45000): array
    {
        return [
            'timeoutMillis' => $timeoutMillis,
            'retrySettings' => [
                'retriesEnabled' => false,
                'noRetriesRpcTimeoutMillis' => $timeoutMillis,
            ],
        ];
    }

    protected function pageFileToJpegBytes(string $path): string
    {
        $raw = (string) file_get_contents($path);
        if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $img = @imagecreatefromstring($raw);
            if ($img !== false) {
                // Flatten any transparency onto white — Vision rejects some PNGs with alpha.
                $w = imagesx($img);
                $h = imagesy($img);
                $flat = imagecreatetruecolor($w, $h);
                $white = imagecolorallocate($flat, 255, 255, 255);
                imagefill($flat, 0, 0, $white);
                imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
                ob_start();
                imagejpeg($flat, null, 82);
                $jpeg = ob_get_clean();
                imagedestroy($img);
                imagedestroy($flat);
                if ($jpeg !== false && $jpeg !== '') {
                    return $jpeg;
                }
            }
        }

        return $raw;
    }
}
