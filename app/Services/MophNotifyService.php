<?php

namespace App\Services;

use App\Models\BloodAlcRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MophNotifyService
{
    /**
     * ส่งข้อความตัวอักษรเข้า MOPH Notify API
     */
    public function sendTextMessage(
        string $message,
        string $channel = 'blood_alc',
        ?string $clientId = null,
        ?string $secret = null,
        ?string $url = null
    ): array {
        $channelConfig = config("services.moph_notify.{$channel}", []);

        $url = $url
            ?: (string) data_get($channelConfig, 'url')
            ?: (string) config('services.moph_notify.url');

        $clientId = $clientId
            ?: (string) data_get($channelConfig, 'client_id')
            ?: (string) config('services.moph_notify.client_id');

        $secret = $secret
            ?: (string) data_get($channelConfig, 'secret')
            ?: (string) config('services.moph_notify.secret');

        if ($url === '' || $clientId === '' || $secret === '') {
            $prefix = 'MOPH_NOTIFY_' . strtoupper($channel) . '_';
            return [
                'success' => false,
                'error' => "MOPH Notify ยังตั้งค่าไม่ครบ (กรุณาระบุ {$prefix}CLIENT_ID และ {$prefix}SECRET ใน .env)",
            ];
        }

        try {
            $httpClient = Http::asJson()->acceptJson();

            if (!config('services.moph_notify.verify_ssl', false)) {
                $httpClient = $httpClient->withoutVerifying();
            }

            $response = $httpClient
                ->withHeaders([
                    config('services.moph_notify.client_header', 'client-key') => $clientId,
                    config('services.moph_notify.secret_header', 'secret-key') => $secret,
                ])
                ->connectTimeout(5)
                ->timeout(15)
                ->retry(2, 300)
                ->post($url, [
                    'messages' => [
                        [
                            'type' => 'text',
                            'text' => $message,
                        ],
                    ],
                ]);

            $responseData = $response->json();
            $messageCode = data_get($responseData, 'message_code');
            if ($response->successful() && ($messageCode === null || (int) $messageCode === 200)) {
                return ['success' => true, 'error' => null];
            }

            $apiMessage = data_get($responseData, 'message', $response->body());
            $apiCode = data_get($responseData, 'message_code', $response->status());
            $error = 'MOPH Notify ' . $apiCode . ': ' . mb_substr((string) $apiMessage, 0, 1000);
            Log::warning('MOPH Notify rejected notification', ['channel' => $channel, 'error' => $error]);

            return ['success' => false, 'error' => $error];
        } catch (\Throwable $e) {
            Log::warning('MOPH Notify failed', ['channel' => $channel, 'error' => $e->getMessage()]);

            return ['success' => false, 'error' => mb_substr($e->getMessage(), 0, 1000)];
        }
    }

    /**
     * แปลงวันที่เป็นรูปแบบภาษาไทยแบบย่อ เช่น "29 ธ.ค. 69"
     */
    public function formatThaiShortDate(Carbon $date): string
    {
        $thaiMonths = [
            1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
            5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
            9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
        ];

        $day = $date->format('j');
        $month = $thaiMonths[(int) $date->format('n')] ?? '';
        $shortBeYear = substr((string) ($date->year + 543), -2);

        return "{$day} {$month} {$shortBeYear}";
    }

    /**
     * สรุปข้อมูลการตรวจ Blood Alcohol สำหรับส่งแจ้งเตือน MOPH Notify
     */
    public function buildBloodAlcSummaryData(?string $reportDate = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $tz = 'Asia/Bangkok';
        $targetDate = $reportDate ? Carbon::parse($reportDate, $tz) : Carbon::now($tz);

        $cfgStart = config('services.moph_notify.blood_alc.summary_start_date', '2026-12-29');
        $cfgEnd = config('services.moph_notify.blood_alc.summary_end_date', '2027-01-04');

        $start = Carbon::parse($startDate ?: $cfgStart, $tz)->startOfDay();
        $end = Carbon::parse($endDate ?: $cfgEnd, $tz)->endOfDay();

        // กรองเฉพาะรายการที่ไม่ได้ยกเลิก
        $activeScope = function ($query) {
            $query->whereNull('claim_status')
                ->orWhere('claim_status', '!=', 'ยกเลิก');
        };

        // 1. ยอดประจำวัน
        $todayCount = BloodAlcRecord::where($activeScope)
            ->whereDate('test_date', $targetDate->toDateString())
            ->count();

        // 2. ยอดสะสมตามช่วงวันที่กำหนด (ค่าเริ่มต้น 29 ธ.ค. 69 - 4 ม.ค. 70)
        $cumulativeCount = BloodAlcRecord::where($activeScope)
            ->whereDate('test_date', '>=', $start->toDateString())
            ->whereDate('test_date', '<=', $end->toDateString())
            ->count();

        // 3. ค้างส่งใบ ค.8 ในช่วงวันที่กำหนด (doc_k8 ไม่ใช่ 'มี')
        $pendingK8Records = BloodAlcRecord::where($activeScope)
            ->whereDate('test_date', '>=', $start->toDateString())
            ->whereDate('test_date', '<=', $end->toDateString())
            ->where(function ($q) {
                $q->whereNull('doc_k8')
                    ->orWhere('doc_k8', '')
                    ->orWhere('doc_k8', '!=', 'มี');
            })
            ->orderByRaw('test_date IS NULL, test_date DESC, id DESC')
            ->get(['id', 'hn', 'patient_name', 'test_date']);

        // 4. ค้างส่งใบ pher ในช่วงวันที่กำหนด (doc_pher ไม่ใช่ 'มี')
        $pendingPherRecords = BloodAlcRecord::where($activeScope)
            ->whereDate('test_date', '>=', $start->toDateString())
            ->whereDate('test_date', '<=', $end->toDateString())
            ->where(function ($q) {
                $q->whereNull('doc_pher')
                    ->orWhere('doc_pher', '')
                    ->orWhere('doc_pher', '!=', 'มี');
            })
            ->orderByRaw('test_date IS NULL, test_date DESC, id DESC')
            ->get(['id', 'hn', 'patient_name', 'test_date']);

        $pendingK8Hns = $pendingK8Records
            ->pluck('hn')
            ->map(fn ($hn) => trim((string) $hn))
            ->filter(fn ($hn) => $hn !== '')
            ->values()
            ->all();

        $pendingPherHns = $pendingPherRecords
            ->pluck('hn')
            ->map(fn ($hn) => trim((string) $hn))
            ->filter(fn ($hn) => $hn !== '')
            ->values()
            ->all();

        return [
            'report_date' => $targetDate->toDateString(),
            'report_date_thai' => $this->formatThaiShortDate($targetDate),
            'start_date' => $start->toDateString(),
            'start_date_thai' => $this->formatThaiShortDate($start),
            'end_date' => $end->toDateString(),
            'end_date_thai' => $this->formatThaiShortDate($end),
            'today_count' => $todayCount,
            'cumulative_count' => $cumulativeCount,
            'pending_k8_count' => $pendingK8Records->count(),
            'pending_k8_hns' => $pendingK8Hns,
            'pending_pher_count' => $pendingPherRecords->count(),
            'pending_pher_hns' => $pendingPherHns,
        ];
    }

    /**
     * จัดรูปแบบข้อความรายงานข้อมูลการตรวจ Blood Alcohol
     */
    public function formatBloodAlcSummaryMessage(array $summary): string
    {
        $k8HnText = !empty($summary['pending_k8_hns'])
            ? implode(', ', $summary['pending_k8_hns'])
            : '-';

        $pherHnText = !empty($summary['pending_pher_hns'])
            ? implode(', ', $summary['pending_pher_hns'])
            : '-';

        return implode("\n", [
            "รายงานข้อมูลการตรวจ blood alc. ประจำวันที่ {$summary['report_date_thai']} จำนวน {$summary['today_count']} ราย",
            "ยอดสะสมตั้งแต่วันที่ {$summary['start_date_thai']} - {$summary['end_date_thai']} จำนวน {$summary['cumulative_count']} ราย",
            "ค้างส่งใบ ค.8 จำนวน {$summary['pending_k8_count']} ราย",
            "HN {$k8HnText}",
            "ค้างส่งใบ pher จำนวน {$summary['pending_pher_count']} ราย",
            "HN {$pherHnText}",
        ]);
    }

    /**
     * ส่งข้อความแจ้งเตือนรายงาน Blood Alcohol เข้า MOPH Notify
     */
    public function sendBloodAlcSummary(?string $reportDate = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $summary = $this->buildBloodAlcSummaryData($reportDate, $startDate, $endDate);
        $message = $this->formatBloodAlcSummaryMessage($summary);
        $result = $this->sendTextMessage($message, 'blood_alc');
        $result['message'] = $message;
        $result['summary'] = $summary;

        return $result;
    }
}
