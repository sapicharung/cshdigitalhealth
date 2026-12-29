<?php

namespace App\Console\Commands;

use App\Services\MophNotifyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendBloodAlcMophNotify extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'blood-alc:notify-moph
                            {--date= : วันที่รายงาน (รูปแบบ YYYY-MM-DD เช่น 2026-12-29 ค่าเริ่มต้นคือวันนี้)}
                            {--start= : วันที่เริ่มต้นยอดสะสม (รูปแบบ YYYY-MM-DD ค่าเริ่มต้น 2026-12-29)}
                            {--end= : วันที่สิ้นสุดยอดสะสม (รูปแบบ YYYY-MM-DD ค่าเริ่มต้น 2027-01-04)}
                            {--dry-run : แสดงตัวอย่างข้อความโดยไม่ยิง MOPH Notify API}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'ส่งรายงานข้อมูลการตรวจ Blood Alcohol และรายการค้างส่งใบ ค.8 / PHER ผ่าน MOPH Notify (ทุกวัน 07:30, 15:30, 23:30)';

    /**
     * Execute the console command.
     */
    public function handle(MophNotifyService $notifyService): int
    {
        $reportDate = $this->option('date') ?: null;
        $startDate = $this->option('start') ?: null;
        $endDate = $this->option('end') ?: null;

        $summary = $notifyService->buildBloodAlcSummaryData($reportDate, $startDate, $endDate);
        $message = $notifyService->formatBloodAlcSummaryMessage($summary);

        if ($this->option('dry-run')) {
            $this->newLine();
            $this->info('=================== [ตัวอย่างข้อความ MOPH NOTIFY: Blood Alc (--dry-run)] ===================');
            $this->line($message);
            $this->info('============================================================================================');
            $this->newLine();
            $this->comment('ระบบอยู่ในโหมด --dry-run จึงไม่มีการยิง API ส่งข้อความจริง');

            return self::SUCCESS;
        }

        $this->info("กำลังส่งรายงาน Blood Alcohol ประจำวันที่ {$summary['report_date_thai']} ไปยัง MOPH Notify...");

        $result = $notifyService->sendTextMessage($message, 'blood_alc');

        if ($result['success']) {
            $this->info('✅ ส่ง MOPH Notify รายงาน Blood Alcohol สำเร็จเรียบร้อยแล้ว');
            Log::info('MOPH Notify sent Blood Alcohol summary successfully', $summary);

            return self::SUCCESS;
        }

        $this->error('❌ ส่ง MOPH Notify ไม่สำเร็จ: ' . $result['error']);
        Log::error('MOPH Notify failed sending Blood Alcohol summary', [
            'error' => $result['error'],
            'summary' => $summary,
        ]);

        return self::FAILURE;
    }
}
