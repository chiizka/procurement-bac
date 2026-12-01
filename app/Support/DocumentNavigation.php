<?php

namespace App\Support;

use App\Models\AbstractOfQuotation;
use App\Models\JobOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Rfq;
use App\Models\TwgReport;
use Illuminate\Http\RedirectResponse;

class DocumentNavigation
{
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
