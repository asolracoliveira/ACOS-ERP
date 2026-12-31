<?php

namespace App\Modules\Financeiro\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Company;
use App\Modules\Financeiro\Services\CardReconciliationReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CardReconciliationReportController extends Controller
{
    public function download(Request $request, CardReconciliationReportService $service)
    {
        $validator = Validator::make($request->query(), [
            'company' => ['required', 'uuid'],
            'format' => ['required', Rule::in(['csv', 'xlsx', 'ofx', 'pdf'])],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'acquirer_id' => ['nullable', 'uuid'],
            'card_brand_id' => ['nullable', 'uuid'],
            'payment_method' => ['nullable', Rule::in(['credit', 'debit', 'pix'])],
        ]);

        $validator->validate();
        $data = $validator->validated();

        $company = Company::query()->findOrFail($data['company']);
        $user = $request->user();

        abort_unless(
            $user !== null && $user->companies()->whereKey($company->getKey())->exists(),
            403,
        );

        $file = $service->generate($company, $data['format'], [
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'acquirer_id' => $data['acquirer_id'] ?? null,
            'card_brand_id' => $data['card_brand_id'] ?? null,
            'payment_method' => $data['payment_method'] ?? null,
        ]);

        return response($file['content'])
            ->header('Content-Type', $file['mime'])
            ->header('Content-Disposition', 'attachment; filename="'.$file['filename'].'"')
            ->header('Cache-Control', 'no-store');
    }
}
