<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\PendingApproval;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CliqController extends Controller
{
    public function managerApproval(Request $request)
    {
        Log::info('Cliq Manager Approval Request', [
            'method' => $request->method(),
            'payload' => $request->all(),
        ]);

        $secret = (string) $request->input('secret');

        if (!hash_equals(
            (string) config('services.cliq.approval_secret'),
            $secret
        )) {
            return $this->cliqFailure(
                'Unauthorized request.',
                'Invalid Cliq authentication.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 1. Validate incoming Cliq data
        |--------------------------------------------------------------------------
        */

        $key = trim((string) $request->input('key'));
        $email = strtolower(trim((string) $request->input('email')));
        $cliqUserId = $request->input('user_id');

        if ($key === '') {
            return $this->cliqFailure(
                'Invalid approval request.',
                'Approval key is missing.'
            );
        }

        if ($email === '') {
            return $this->cliqFailure(
                'Unable to identify user.',
                'Your Cliq email address was not received.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Expected key:
        |
        | approve_1254
        |--------------------------------------------------------------------------
        */

        $parts = explode('_', $key, 2);

        if (count($parts) !== 2) {
            return $this->cliqFailure(
                'Invalid approval request.',
                'The approval key format is invalid.'
            );
        }

        [$action, $approvalId] = $parts;

        if ($action !== 'approve') {
            return $this->cliqFailure(
                'Invalid action.',
                'This action is not supported.'
            );
        }

        if (!ctype_digit((string) $approvalId)) {
            return $this->cliqFailure(
                'Invalid approval request.',
                'Invalid approval ID.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Find ERP user
        |--------------------------------------------------------------------------
        */

        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user) {
            Log::warning('Cliq approval user not found', [
                'email' => $email,
                'cliq_user_id' => $cliqUserId,
            ]);

            return $this->cliqFailure(
                'User not found.',
                'Your Cliq account is not linked with an ERP user.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | 3. Transaction + lock approval
        |--------------------------------------------------------------------------
        |
        | lockForUpdate prevents:
        |
        | Linda clicks approve
        | Eli clicks approve milliseconds later
        |
        | from processing simultaneously.
        |--------------------------------------------------------------------------
        */

        DB::beginTransaction();

        try {

            $approval = PendingApproval::where('id', $approvalId)
                ->lockForUpdate()
                ->first();

            if (!$approval) {
                DB::rollBack();

                return $this->cliqFailure(
                    'Approval request not found.',
                    'This approval request may have been removed.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Already approved / no longer pending
            |--------------------------------------------------------------------------
            */

            if ((int) $approval->status === 2) {

                DB::rollBack();

                $approvedByText = $this->getApprovedByText($approval);

                return $this->cliqInfo(
                    'Already approved.',
                    $approvedByText
                        ? "This request has already been approved by {$approvedByText}."
                        : 'This request has already been approved.'
                );
            }

            if ((int) $approval->status !== 0) {

                DB::rollBack();

                return $this->cliqInfo(
                    'Request is no longer pending.',
                    'No further approval action is required.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 5. Check current approval step
            |--------------------------------------------------------------------------
            */

            $currentStep = (int) $approval->current_step;

            $approvalSequence = json_decode(
                $approval->approval_sequence,
                true
            );

            if (!is_array($approvalSequence)) {
                $approvalSequence = [];
            }

            $approvalRole = $approvalSequence[$currentStep] ?? null;

            if (!$approvalRole) {
                DB::rollBack();

                Log::error('Approval role missing', [
                    'approval_id' => $approval->id,
                    'current_step' => $currentStep,
                    'approval_sequence' => $approvalSequence,
                ]);

                return $this->cliqFailure(
                    'Approval configuration error.',
                    'No approval role is configured for the current step.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 6. Authorization
            |--------------------------------------------------------------------------
            */

            $authorized = $user->hasRole('admin')
                || $user->hasRole($approvalRole);

            if (!$authorized) {

                DB::rollBack();

                Log::warning('Unauthorized Cliq approval attempt', [
                    'approval_id' => $approval->id,
                    'email' => $email,
                    'user_id' => $user->id,
                    'required_role' => $approvalRole,
                ]);

                return $this->cliqFailure(
                    'Not authorized.',
                    "You are not authorized to approve this request."
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Prepare original ERP request
            |--------------------------------------------------------------------------
            */

            $requestUrl = trim((string) $approval->request_url);

            $requestMethod = strtoupper(
                trim((string) ($approval->request_method ?: 'POST'))
            );

            $requestPayload = json_decode(
                $approval->request_payload,
                true
            );

            if (!is_array($requestPayload)) {
                $requestPayload = [];
            }

            if ($requestUrl === '') {

                DB::rollBack();

                return $this->cliqFailure(
                    'Approval configuration error.',
                    'The action URL is missing for this approval.'
                );
            }

            $allowedMethods = [
                'GET',
                'POST',
                'PUT',
                'PATCH',
                'DELETE',
            ];

            if (!in_array($requestMethod, $allowedMethods, true)) {

                DB::rollBack();

                return $this->cliqFailure(
                    'Invalid request method.',
                    "Method {$requestMethod} is not supported."
                );
            }

            $requestUrl = url($requestUrl);

            /*
            |--------------------------------------------------------------------------
            | 8. Authenticate ERP user
            |--------------------------------------------------------------------------
            */

            Auth::guard('web')->login($user);

            $session = app('session.store');

            if (!$session->isStarted()) {
                $session->start();
            }

            /*
            |--------------------------------------------------------------------------
            | 9. Create internal Laravel request
            |--------------------------------------------------------------------------
            */

            $subRequest = Request::create(
                $requestUrl,
                $requestMethod,
                $requestPayload
            );

            $subRequest->headers->set(
                'Accept',
                'application/json'
            );

            $subRequest->headers->set(
                'X-Requested-With',
                'XMLHttpRequest'
            );

            $subRequest->setLaravelSession($session);

            $subRequest->setUserResolver(function () use ($user) {
                return $user;
            });

            /*
            |--------------------------------------------------------------------------
            | CSRF
            |--------------------------------------------------------------------------
            */

            $csrfToken = csrf_token();

            $subRequest->headers->set(
                'X-CSRF-TOKEN',
                $csrfToken
            );

            if (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
                $subRequest->request->set(
                    '_token',
                    $csrfToken
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 10. Run original ERP action
            |--------------------------------------------------------------------------
            */

            /** @var Kernel $kernel */
            $kernel = app(Kernel::class);

            $erpResponse = $kernel->handle($subRequest);

            $statusCode = $erpResponse->getStatusCode();

            $rawContent = $erpResponse->getContent();

            $content = json_decode(
                $rawContent,
                true
            );

            /*
            |--------------------------------------------------------------------------
            | Determine response type
            |--------------------------------------------------------------------------
            */

            $isJson = is_array($content);

            $isForwardedToNextLayer =
                $isJson
                && ($content['key'] ?? null) === 'new_layer';

            $isExplicitSuccess =
                $isJson
                && ($content['status'] ?? null) === 'success';

            $isHttpSuccess =
                $statusCode >= 200
                && $statusCode < 300;

            $isSuccess =
                $isForwardedToNextLayer
                || $isExplicitSuccess
                || (!$isJson && $isHttpSuccess);

            /*
            |--------------------------------------------------------------------------
            | 11. Original ERP action failed
            |--------------------------------------------------------------------------
            */

            if (!$isSuccess) {

                DB::rollBack();

                $errorMessage = $this->extractResponseMessage(
                    $content,
                    'Approval action failed.'
                );

                Log::error('Cliq approval ERP action failed', [
                    'approval_id' => $approval->id,
                    'user_id' => $user->id,
                    'email' => $email,
                    'url' => $requestUrl,
                    'method' => $requestMethod,
                    'status_code' => $statusCode,
                    'response' => $content ?? $rawContent,
                ]);

                return $this->cliqFailure(
                    'Approval failed.',
                    $errorMessage
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 12. Handle final approval
            |--------------------------------------------------------------------------
            |
            | If new_layer is returned, your ERP route already moved
            | this approval to the next layer.
            |--------------------------------------------------------------------------
            */

            if (!$isForwardedToNextLayer) {

                $approval->status = 2;

                $approvedBy = json_decode(
                    $approval->approved_by,
                    true
                );

                if (!is_array($approvedBy)) {
                    $approvedBy = [];
                }

                $approvedBy[] = $user->id;

                $approval->approved_by = json_encode(
                    array_values(
                        array_unique($approvedBy)
                    )
                );

                $approval->action_by = $user->id;

                $approval->save();
            }

            DB::commit();

            /*
            |--------------------------------------------------------------------------
            | 13. Build successful Cliq response
            |--------------------------------------------------------------------------
            */

            $refNo = explode(
                ' - ',
                (string) $approval->module_ref_no
            )[0];

            $requestFor =
                $approval->status_name
                ?: 'Request';

            $approvedByName =
                $user->name
                ?: $user->email;

            /*
            |--------------------------------------------------------------------------
            | Multi-layer approval
            |--------------------------------------------------------------------------
            */

            if ($isForwardedToNextLayer) {

                $nextMessage =
                    $content['new_message']
                    ?? $content['message']
                    ?? 'Request forwarded to the next approver.';

                return $this->cliqMessageEdit(
                    "âœ… Approval completed\n\n"
                        . "Ref No: {$refNo}\n"
                        . "Request For: {$requestFor}\n"
                        . "Approved By: {$approvedByName}\n\n"
                        . "âž¡ï¸ {$nextMessage}"
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Final approval
            |--------------------------------------------------------------------------
            */

            return $this->cliqMessageEdit(
                "âœ… Approved\n\n"
                    . "Ref No: {$refNo}\n"
                    . "Request For: {$requestFor}\n"
                    . "Approved By: {$approvedByName}"
            );
        } catch (\Throwable $e) {

            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Cliq Manager Approval Exception', [
                'approval_id' => $approvalId ?? null,
                'email' => $email ?? null,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return $this->cliqFailure(
                'Something went wrong.',
                'An unexpected error occurred while processing the approval.'
            );
        } finally {

            /*
            |--------------------------------------------------------------------------
            | Important
            |--------------------------------------------------------------------------
            |
            | Since we manually logged the Cliq user into the web guard,
            | clean it up afterwards.
            |--------------------------------------------------------------------------
            */

            Auth::guard('web')->logout();
        }
    }


    /*
    |--------------------------------------------------------------------------
    | Cliq response helpers
    |--------------------------------------------------------------------------
    */

    private function cliqFailure(
        string $title,
        string $message
    ) {
        return response()->json([
            'type' => 'banner',
            'status' => 'failure',
            'text' => "{$title}\n{$message}",
        ]);
    }


    private function cliqInfo(
        string $title,
        string $message
    ) {
        return response()->json([
            'type' => 'banner',
            'status' => 'success',
            'text' => "{$title}\n{$message}",
        ]);
    }


    private function cliqSuccess(
        string $title,
        string $message
    ) {
        return response()->json([
            'type' => 'banner',
            'status' => 'success',
            'text' => "{$title}\n{$message}",
        ]);
    }


    private function cliqMessageEdit(
        string $message
    ) {
        return response()->json([
            'type' => 'message_edit',
            'text' => $message,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Extract error/success message from ERP response
    |--------------------------------------------------------------------------
    */

    private function extractResponseMessage(
        $content,
        string $default
    ): string {

        if (!is_array($content)) {
            return $default;
        }

        return $content['message']
            ?? $content['text']
            ?? $content['error']
            ?? $content['errors'][0]
            ?? $default;
    }


    /*
    |--------------------------------------------------------------------------
    | Get existing approver names
    |--------------------------------------------------------------------------
    */

    private function getApprovedByText(
        PendingApproval $approval
    ): ?string {

        $approvedBy = json_decode(
            $approval->approved_by,
            true
        );

        if (!is_array($approvedBy) || empty($approvedBy)) {
            return null;
        }

        $names = User::whereIn(
            'id',
            $approvedBy
        )
            ->pluck('name')
            ->filter()
            ->values()
            ->toArray();

        if (empty($names)) {
            return null;
        }

        return implode(', ', $names);
    }
}
