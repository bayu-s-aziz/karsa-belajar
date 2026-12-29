<?php

namespace App\Http\Controllers\Tutor;

use App\Http\Controllers\Controller;
use App\Models\OfficialLetter;
use App\Services\OfficialLetterPdfService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AssignmentLetterController extends Controller
{
    public function pdf(OfficialLetter $letter, OfficialLetterPdfService $pdfService): Response
    {
        Gate::authorize('downloadPdf', $letter);

        return $pdfService->render($letter);
    }
}
