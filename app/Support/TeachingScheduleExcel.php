<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

class TeachingScheduleExcel
{
    public function build(array $data): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Teaching schedule');
        $book->getDefaultStyle()->getFont()->setName('Times New Roman')->setSize(10);
        $sheet->mergeCells('A1:H1')->setCellValue('A1', 'BINH DUONG UNIVERSITY- CA MAU CAMPUS');
        $sheet->mergeCells('A2:H2')->setCellValue('A2', 'FOREIGN LANGUAGES & INFORMATICS CENTER SCHEDULE ('.app(TeachingSchedulePdf::class)->periodLabel($data).')');
        $row = 3;
        if ($data['personalSchedule']) {
            $sheet->mergeCells('A3:H3')->setCellValueExplicit('A3', auth()->user()->name, DataType::TYPE_STRING);
            $row++;
        }
        $sheet->getStyle('A1:H'.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A1:H'.$row)->getFont()->setBold(true);
        $header = $row;
        $sheet->fromArray(['DATE', 'DAY', 'TIME', 'CLASS', 'TEACHING CONTENT', 'ROOM', 'TEACHER', 'NOTES'], null, 'A'.$row++);
        foreach ($data['schedules'] as $items) {
            $first = $row;
            foreach ($items as $item) {
                $values = [
                    $item->teaching_date->format('d/m/Y'),
                    ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'][$item->teaching_date->dayOfWeekIso - 1],
                    $item->start_time ? substr($item->start_time, 0, 5).' – '.substr($item->end_time, 0, 5) : 'Chưa đặt giờ',
                    $item->languageClass?->code ?: $item->class_name,
                    $item->content, $item->room, $item->teacher?->name ?: $item->external_teacher_name, $item->notes,
                ];
                foreach ($values as $index => $value) {
                    // User content must remain text, including values beginning with '='.
                    $sheet->setCellValueExplicit(chr(65 + $index).$row, (string) $value, DataType::TYPE_STRING);
                }
                $row++;
            }
            if ($row - $first > 1) {
                foreach (['A', 'B'] as $column) $sheet->mergeCells($column.$first.':'.$column.($row - 1));
            }
        }
        if ($row === $header + 1) {
            $sheet->mergeCells('A'.$row.':H'.$row)->setCellValue('A'.$row, 'Chưa có lịch dạy trong kỳ đã chọn.');
            $row++;
        }
        $last = $row - 1;
        $sheet->getStyle('A'.$header.':H'.$last)->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $sheet->getStyle('A'.$header.':C'.$last)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle('A'.$header.':H'.$header)->getFont()->setBold(true);
        foreach ([14, 7, 18, 24, 35, 12, 24, 30] as $index => $width) $sheet->getColumnDimension(chr(65 + $index))->setWidth($width);
        $sheet->mergeCells('F'.($row + 2).':H'.($row + 2))->setCellValue('F'.($row + 2), 'Vice Director');
        $sheet->mergeCells('F'.($row + 4).':H'.($row + 4))->setCellValue('F'.($row + 4), '(Signed)');
        $sheet->mergeCells('F'.($row + 6).':H'.($row + 6))->setCellValue('F'.($row + 6), 'Lê Ngọc Trân');
        $sheet->getStyle('F'.($row + 2).':H'.($row + 6))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->freezePane('C'.($header + 1));
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd($header, $header);
        $sheet->getPageSetup()->setPrintArea('A1:H'.($row + 6));
        return $book;
    }
}
