<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Exports\TabularReportExport;
use App\Models\SchoolSetting;
use App\Services\AuditLogService;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportExportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function print(Request $request, string $type): View
    {
        $this->authorizeReport($type);

        $report = $this->reportService->buildByType($type, $request->query());

        return view('reports.print', [
            'report' => $report,
            'school' => SchoolSetting::current(),
            'queryParams' => $request->query(),
        ]);
    }

    public function pdf(Request $request, string $type): Response
    {
        $this->authorizeReport($type);

        $report = $this->reportService->buildByType($type, $request->query());
        $school = SchoolSetting::current();

        $this->auditLogService->log(
            action: 'report_pdf_exported',
            description: "Mengekspor PDF {$report['title']} ({$report['period_label']})",
            actor: Auth::user(),
        );

        $orientation = count($report['columns']) > 7 ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView('pdf.report', [
            'report' => $report,
            'school' => $school,
            'logoBase64' => $this->resolveLogoBase64($school),
        ])->setPaper('a4', $orientation);

        $slug = str($report['type'])->slug();

        return $pdf->download("laporan-{$slug}-".now()->format('Ymd-His').'.pdf');
    }

    public function excel(Request $request, string $type): BinaryFileResponse
    {
        $this->authorizeReport($type);

        $report = $this->reportService->buildByType($type, $request->query());

        $this->auditLogService->log(
            action: 'report_excel_exported',
            description: "Mengekspor Excel {$report['title']} ({$report['period_label']})",
            actor: Auth::user(),
        );

        $slug = str($report['type'])->slug();

        return Excel::download(
            new TabularReportExport($report),
            "laporan-{$slug}-".now()->format('Ymd-His').'.xlsx',
        );
    }

    private function authorizeReport(string $type): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if ($user->can('ViewAny:Report') || $user->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::Bendahara->value,
            UserRole::KepalaMadrasah->value,
        ])) {
            return;
        }

        if ($user->hasRole(UserRole::PetugasPembayaran->value) && in_array($type, ['transactions', 'student-payments', 'arrears'], true)) {
            return;
        }

        abort(403, 'Anda tidak memiliki hak akses untuk mengunduh laporan ini.');
    }

    private function resolveLogoBase64(?SchoolSetting $school): ?string
    {
        if (! $school?->logo_path) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$school->logo_path);
        if (! is_file($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $data = file_get_contents($fullPath);

        return $data ? 'data:'.$mime.';base64,'.base64_encode($data) : null;
    }
}
