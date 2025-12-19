<?php

namespace App\Http\Controllers;

use App\Imports\ParticipantsImport;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ImportController extends Controller
{
    public function importParticipants(Request $request, Event $event): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:10240',
        ]);

        try {
            $import = new ParticipantsImport($event->id);
            Excel::import($import, $request->file('file'));

            return response()->json([
                'message' => 'Import successful',
                'imported_count' => $import->getRowCount(),
                'skipped_count' => $import->getSkippedCount(),
                'errors' => $import->getErrors(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Import failed: ' . $e->getMessage(),
            ], 400);
        }
    }

    public function downloadTemplate(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $templatePath = storage_path('app/templates/participants_template.xlsx');
        
        // Create template if not exists
        if (! file_exists($templatePath)) {
            $this->createTemplate($templatePath);
        }
        
        return response()->download($templatePath, 'participants_template.xlsx');
    }

    private function createTemplate(string $path): void
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Headers
        $sheet->setCellValue('A1', 'name');
        $sheet->setCellValue('B1', 'coupon_code');
        $sheet->setCellValue('C1', 'phone');
        $sheet->setCellValue('D1', 'email');
        $sheet->setCellValue('E1', 'company');

        // Example data
        $sheet->setCellValue('A2', 'Budi Santoso');
        $sheet->setCellValue('B2', 'COUP-0001');
        $sheet->setCellValue('C2', '081234567890');
        $sheet->setCellValue('D2', 'budi@example.com');
        $sheet->setCellValue('E2', 'PT Example');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($path);
    }
}