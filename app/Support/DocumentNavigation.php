<?php

namespace App\Support;

use App\Models\AbstractOfQuotation;
use App\Models\JobOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\TwgReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DocumentNavigation
{
    public static function listContext(Request $request): array
    {
        $list = array_filter([
            'q' => trim($request->string('q')->substr(0, 100)->toString()),
            'page' => max(1, $request->integer('page', 1)),
        ], fn ($value) => $value !== '' && $value !== 1);

        return $list ?: $request->session()->get('purchase_request_list', []);
    }

    public static function logsUrl(PurchaseRequest $pr, array $list): string
    {
        return route('purchase-requests.logs', ['purchaseRequest' => $pr, ...$list]);
    }

    public static function url(PurchaseRequest|Rfq|TwgReport|AbstractOfQuotation|PurchaseOrder|JobOrder $document, array $list = []): string
    {
        if ($document instanceof PurchaseRequest) {
            return route('purchase-requests.show', ['purchase_request' => $document, ...$list]).'#documents-heading';
        }
        $rfq = match (true) {
            $document instanceof Rfq => $document,
            $document instanceof TwgReport => $document->rfq,
            $document instanceof AbstractOfQuotation => $document->twgReport->rfq,
            default => $document->abstractOfQuotation->twgReport->rfq,
        };
        return route('purchase-requests.show', ['purchase_request' => $rfq->purchase_request_id, ...$list]).'#rfq-'.$rfq->id;
    }

    public static function redirect(PurchaseRequest|Rfq|TwgReport|AbstractOfQuotation|PurchaseOrder|JobOrder $document): RedirectResponse
    {
        $url = self::url($document);
        return redirect()->to($url)->with('document_anchor', parse_url($url, PHP_URL_FRAGMENT));
    }
}
