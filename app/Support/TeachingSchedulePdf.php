<?php

namespace App\Support;

use Dompdf\Dompdf;
use Dompdf\Options;

class TeachingSchedulePdf
{
    public function render(array $data): string
    {
        $options = new Options();
        $fontDirectory = $this->fontDirectory();
        $cacheDirectory = storage_path('framework/teaching-schedule-fonts');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($cacheDirectory);
        $options->set('fontDir', $cacheDirectory);
        $options->set('fontCache', $cacheDirectory);
        $options->set('defaultFont', 'Times New Roman');
        $options->set('isRemoteEnabled', false);
        $options->set('isFontSubsettingEnabled', true);
        $options->setChroot([public_path(), $fontDirectory, $cacheDirectory]);
        $pdf = new Dompdf($options);
        foreach (['times.ttf' => ['normal', 'normal'], 'timesbd.ttf' => ['bold', 'normal']] as $file => [$weight, $style]) {
            $path = str_replace('\\', '/', $fontDirectory.'/'.$file);
            $source = 'file://'.$path;
            if (! $pdf->getFontMetrics()->registerFont(['family' => 'Times New Roman', 'weight' => $weight, 'style' => $style], $source)) {
                throw new \RuntimeException('Không nạp được font Times New Roman cho PDF.');
            }
        }
        $pdf->loadHtml(view('teaching-schedules.document', $data + ['pdf' => true])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();
        return $pdf->output();
    }

    private function fontDirectory(): string
    {
        $directories = array_filter([
            config('teaching_schedules.font_directory'),
            public_path('fonts/times-new-roman'),
            PHP_OS_FAMILY === 'Windows' ? (getenv('WINDIR') ?: 'C:/Windows').'/Fonts' : null,
            '/usr/share/fonts/truetype/msttcorefonts',
        ]);
        foreach ($directories as $directory) {
            if (is_file($directory.'/times.ttf') && is_file($directory.'/timesbd.ttf')) return $directory;
        }
        throw new \RuntimeException('Máy chủ cần font times.ttf và timesbd.ttf. Cấu hình TEACHING_SCHEDULE_FONT_DIR trỏ tới thư mục Times New Roman.');
    }

    public function filename(array $data): string
    {
        return 'teaching-schedule-'.($data['viewMode'] === 'calendar' ? $data['current']->format('Y-m') : $data['start']->format('Y-m-d')).'.pdf';
    }

    public function periodLabel(array $data): string
    {
        return $data['viewMode'] === 'calendar' ? $data['current']->format('m/Y') : $data['start']->format('d/m/Y').' - '.$data['start']->copy()->addDays(6)->format('d/m/Y');
    }
}
