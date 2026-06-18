<?php
namespace App\Controllers;

use App\Models\WhatsAppModel;
use App\Models\WhatsAppLogModel;
use App\Models\studentModel;
use App\Models\classesModel;
use App\Models\schoolRegModel;
use App\Models\studentFeeModel;
use App\Models\feeTypeModel;

class WhatsAppCont extends BaseController
{
    protected WhatsAppModel    $waModel;
    protected WhatsAppLogModel $logModel;
    protected studentModel     $studentModel;
    protected classesModel     $classModel;
    protected schoolRegModel   $schoolModel;
    protected studentFeeModel  $feeModel;

    public function __construct()
    {
        $this->waModel      = new WhatsAppModel();
        $this->logModel     = new WhatsAppLogModel();
        $this->studentModel = new studentModel();
        $this->classModel   = new classesModel();
        $this->schoolModel  = new schoolRegModel();
        $this->feeModel     = new studentFeeModel();
    }

    // ── Settings page ─────────────────────────────────────────────────────────
    public function ManageWhatsApp()
    {
        return view('settings/manage_whatsapp', [
            'title'    => 'WhatsApp Integration',
            'settings' => $this->waModel->getSettings(),
            'logs'     => $this->logModel->getRecentLogs(20),
        ]);
    }

    // ── Save settings (all fields including templates) ────────────────────────
    public function SaveSettings()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $post = $this->request->getPost();

        $data = [
            'wa_mode'        => ($post['wa_mode'] ?? 'manual') === 'api' ? 'api' : 'manual',
            'wa_provider'    => $post['wa_provider']    ?? 'custom',
            'wa_api_url'     => trim($post['wa_api_url']     ?? ''),
            'wa_api_token'   => trim($post['wa_api_token']   ?? ''),
            'wa_instance_id' => trim($post['wa_instance_id'] ?? ''),
            'wa_phone_from'  => trim($post['wa_phone_from']  ?? ''),
            'wa_is_active'   => (int) ($post['wa_is_active'] ?? 0),
            'wa_test_mode'   => (int) ($post['wa_test_mode'] ?? 1),
            'wa_default_msg' => trim($post['wa_default_msg'] ?? ''),
            // Templates
            'tpl_welcome'    => trim($post['tpl_welcome']    ?? ''),
            'tpl_fee'        => trim($post['tpl_fee']        ?? ''),
            'tpl_withdrawal' => trim($post['tpl_withdrawal'] ?? ''),
            'tpl_readmission'=> trim($post['tpl_readmission']?? ''),
            'tpl_attendance' => trim($post['tpl_attendance'] ?? ''),
            'tpl_siblings'   => trim($post['tpl_siblings']   ?? ''),
            'tpl_notice'     => trim($post['tpl_notice']     ?? ''),
        ];

        $this->waModel->saveSettings($data);
        return $this->response->setJSON(['status' => true, 'message' => 'Settings saved successfully.']);
    }

    // ── UNIVERSAL: Get WhatsApp data for any student + event type ─────────────
    // event types: welcome | fee | withdrawal | readmission | siblings | notice | general
    public function GetStudentTemplate(int $studentId)
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $type    = $this->request->getGet('type') ?? 'general';
        $student = $this->studentModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        $settings   = $this->waModel->getSettings();
        $schoolData = $this->schoolModel->getSchoolRegistrations();
        $className  = $this->classModel->getClassAndSectionOnbaseIds(
                          (int)$student['class_id'], (int)$student['section_id']) ?? '—';

        // ── Resolve phone: wa_num → fath_num → moth_num ──────────────────────
        $phone = $this->resolvePhone($student);

        // ── Fallback templates (used when DB has no template configured) ────────
        $fallbacks = [
            'welcome'     => "Assalam-o-Alaikum *{father_name}*\n\nWelcome to *{school_name}*!\n\n🎓 Student: *{student_name}*\n📋 Reg No: *{reg_num}*\n🏫 Class: *{class_name}*\n📅 Admission: *{admisn_date}*\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'fee'         => "Dear *{father_name}*,\n\nFee details for *{student_name}* ({class_name}):\n\n{fee_details}\n\n💰 *Total Payable: Rs. {total_fee}*\n\nFee is due by the 10th of every month.\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'siblings'    => "Dear *{father_name}*,\n\nFamily fee summary at *{school_name}*:\n\n{siblings_list}\n\n💰 *Total Monthly Fee: Rs. {total_family_fee}*\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'withdrawal'  => "Dear *{father_name}*,\n\n*{student_name}* (Reg: {reg_num}) has been withdrawn from *{school_name}*.\n\n📅 Date: {disch_date}\n📝 Reason: {disch_reason}\n💰 Dues: Rs. {remaining_dues}\n\nWe hope to see your child back soon.\n\n_Regards,_\n*{school_name}*",
            'readmission' => "Assalam-o-Alaikum *{father_name}*!\n\n*{student_name}* has been re-admitted to *{school_name}*.\n\n🏫 Class: *{class_name}*\n📋 Reg No: *{reg_num}*\n📅 Date: *{readmission_date}*\n\nWelcome back!\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'attendance'  => "Dear *{father_name}*,\n\n⚠️ *{student_name}* ({class_name}) was *absent* on {absent_date}.\n\nPlease ensure regular attendance.\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'notice'      => "Dear *{father_name}*,\n\n📢 *Notice from {school_name}*\n\n{notice_text}\n\n_Regards,_\n*{school_name}* | {school_phone}",
            'general'     => "Dear *{father_name}*,\n\nThis is a message from *{school_name}* regarding student *{student_name}* (Class: {class_name}, Reg: {reg_num}).\n\n_Regards,_\n*{school_name}* | {school_phone}",
        ];

        // ── Get correct template for this event type ──────────────────────────
        $tplKey   = 'tpl_' . $type;
        $template = ! empty($settings[$tplKey])
            ? $settings[$tplKey]
            : (! empty($settings['wa_default_msg'])
                ? $settings['wa_default_msg']
                : ($fallbacks[$type] ?? $fallbacks['general']));

        // ── Build extra context data per event type ───────────────────────────
        $extraVars = [];

        if ($type === 'fee' || $type === 'siblings') {
            $extraVars = $this->buildFeeContext($studentId, $student, $className, $schoolData);
        }

        if ($type === 'siblings') {
            $extraVars = array_merge($extraVars,
                $this->buildSiblingsContext((int)($student['family_id'] ?? 0), $schoolData)
            );
        }

        if ($type === 'withdrawal') {
            $extraVars['{disch_date}']   = $student['disch_date']   ?? date('Y-m-d');
            $extraVars['{disch_reason}'] = $student['disch_reason'] ?? '—';
            $extraVars = array_merge($extraVars,
                $this->buildWithdrawalContext($studentId, $student, $schoolData)
            );
        }

        if ($type === 'readmission') {
            $extraVars['{readmission_date}'] = date('d M Y');
        }

        $message = $this->buildMessage($template, $student, $className, $schoolData, $extraVars);

        // Format for display (convert \n to real newlines)
        $message = str_replace('\n', "\n", $message);

        $normalised = $this->normalisePhone($phone);
        $waLink     = $normalised
            ? 'https://wa.me/' . $normalised . '?text=' . urlencode($message)
            : '';

        return $this->response->setJSON([
            'status'       => true,
            'student_name' => $student['student_name'],
            'father_name'  => $student['father_name'],
            'phone'        => $phone,
            'phone_e164'   => $normalised,
            'class_name'   => $className,
            'message'      => $message,
            'wa_mode'      => $settings['wa_mode']   ?? 'manual',
            'wa_active'    => (bool)($settings['wa_is_active'] ?? false),
            'wa_link'      => $waLink,
            'type'         => $type,
        ]);
    }

    // ── Send via API ──────────────────────────────────────────────────────────
    public function SendToStudent()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getPost('student_id');
        $phone     = trim($this->request->getPost('phone')   ?? '');
        $message   = trim($this->request->getPost('message') ?? '');
        $type      = $this->request->getPost('type') ?? 'general';

        if (! $studentId) return $this->jsonError('Invalid student.');
        if (empty($phone))   return $this->jsonError('Phone number is required.');
        if (empty($message)) return $this->jsonError('Message cannot be empty.');

        $settings = $this->waModel->getSettings();
        if (empty($settings))            return $this->jsonError('WhatsApp is not configured.');
        if (! $settings['wa_is_active']) return $this->jsonError('WhatsApp is not active.');
        if (($settings['wa_mode'] ?? 'manual') === 'manual') {
            return $this->jsonError('Manual mode active — use the wa.me button instead.');
        }

        $result = $this->sendViaApi($phone, $message, $settings);

        $this->logModel->insert([
            'student_id'   => $studentId,
            'phone_to'     => $phone,
            'message'      => $message,
            'status'       => $result['status'] ? 'sent' : 'failed',
            'provider'     => $settings['wa_provider'] ?? 'custom',
            'api_response' => json_encode($result),
            'sent_at'      => date('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON($result);
    }

    // ── Auto-send on withdrawal (called from StudentCont) ─────────────────────
    public function AutoSendWithdrawal(int $studentId): void
    {
        $settings = $this->waModel->getSettings();
        if (empty($settings) || ! ($settings['wa_is_active'] ?? false)) return;

        $student    = $this->studentModel->getStudentData($studentId);
        if (! $student) return;

        $schoolData = $this->schoolModel->getSchoolRegistrations();
        $className  = $this->classModel->getClassAndSectionOnbaseIds(
                          (int)$student['class_id'], (int)$student['section_id']) ?? '—';
        $phone      = $this->resolvePhone($student);
        if (empty($phone)) return;

        $template   = $settings['tpl_withdrawal'] ?? $settings['wa_default_msg'] ?? '';
        $extraVars  = array_merge(
            ['{disch_date}' => $student['disch_date'] ?? date('Y-m-d'),
             '{disch_reason}' => $student['disch_reason'] ?? '—'],
            $this->buildWithdrawalContext($studentId, $student, $schoolData)
        );

        $message = str_replace('\n', "\n",
            $this->buildMessage($template, $student, $className, $schoolData, $extraVars)
        );

        $result = $this->sendViaApi($phone, $message, $settings);

        $this->logModel->insert([
            'student_id'   => $studentId,
            'phone_to'     => $phone,
            'message'      => $message,
            'status'       => $result['status'] ? 'sent' : 'failed',
            'provider'     => 'auto-withdrawal',
            'api_response' => json_encode($result),
            'sent_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    // ── Log a manual wa.me click ──────────────────────────────────────────────
    public function LogManualSend()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $studentId = (int) $this->request->getPost('student_id');
        $phone     = trim($this->request->getPost('phone')   ?? '');
        $message   = trim($this->request->getPost('message') ?? '');
        $type      = $this->request->getPost('type') ?? 'general';

        if ($studentId && $phone) {
            $this->logModel->insert([
                'student_id'   => $studentId,
                'phone_to'     => $phone,
                'message'      => $message,
                'status'       => 'sent',
                'provider'     => 'manual-wa.me-' . $type,
                'api_response' => json_encode(['mode'=>'manual','type'=>$type]),
                'sent_at'      => date('Y-m-d H:i:s'),
            ]);
        }
        return $this->response->setJSON(['status' => true]);
    }

    // ── Test connection ───────────────────────────────────────────────────────
    public function TestConnection()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $settings  = $this->waModel->getSettings();
        $testPhone = trim($this->request->getPost('test_phone') ?? '');
        if (empty($testPhone)) return $this->jsonError('Phone number is required.');

        $mode = $settings['wa_mode'] ?? 'manual';

        if ($mode === 'manual') {
            $norm = $this->normalisePhone($testPhone);
            return $this->response->setJSON([
                'status'  => true,
                'message' => 'Manual mode — wa.me link generated.',
                'wa_link' => 'https://wa.me/' . $norm . '?text=' . urlencode('Test from school'),
                'mode'    => 'manual',
            ]);
        }

        if (empty($settings) || ! $settings['wa_is_active']) {
            return $this->jsonError('WhatsApp API is not configured or not active.');
        }

        $schoolData = $this->schoolModel->getSchoolRegistrations();
        $result = $this->sendViaApi(
            $testPhone,
            'Test message from ' . ($schoolData['schl_name'] ?? 'School') . '. WhatsApp is working!',
            $settings
        );
        return $this->response->setJSON($result);
    }

    // ═══════════════════════════════════════════════════════════════
    //  PRIVATE HELPERS
    // ═══════════════════════════════════════════════════════════════

    // ── Phone resolution: whatsapp_num → fath_num → moth_num ─────────────────
    private function resolvePhone(array $student): string
    {
        if (! empty($student['whatsapp_num'])) return $student['whatsapp_num'];
        if (! empty($student['fath_num']))     return $student['fath_num'];
        if (! empty($student['moth_num']))     return $student['moth_num'];
        return '';
    }

    // ── Build fee context for fee/siblings templates ──────────────────────────
    private function buildFeeContext(int $studentId, array $student, string $className, array $schoolData): array
    {
        $fees     = $this->feeModel->getFeeByStudentId($studentId);
        $total    = 0;
        $feeLines = [];

        foreach ($fees as $fee) {
            $standard  = (int)($fee['standard_fee'] ?? 0);
            $discount  = (int)($fee['discount_amt']  ?? 0);
            $actual    = (int)($fee['actual_fee']    ?? $standard);
            $total    += $actual;

            // Get fee type name — comes from JOIN with fee_type table
            $typeName  = ! empty($fee['ftype_name'])
                ? $fee['ftype_name']
                : (! empty($fee['fee_type_name']) ? $fee['fee_type_name'] : 'Fee');

            // Show actual fee only — discount already applied in actual_fee
            $feeLines[] = "• *{$typeName}*: Rs. " . number_format($actual);
        }

        return [
            '{fee_details}' => implode("
", $feeLines) ?: '• No fees configured',
            '{total_fee}'   => number_format($total),
        ];
    }

    // ── Build siblings context ────────────────────────────────────────────────
    private function buildSiblingsContext(int $familyId, array $schoolData): array
    {
        if (! $familyId) return ['{siblings_list}' => 'No siblings data.', '{total_family_fee}' => '0'];

        $siblings = $this->studentModel->where('family_id', $familyId)
                         ->where('st_status', 1)->findAll();
        $lines    = [];
        $totalFee = 0;

        foreach ($siblings as $s) {
            $cn       = $this->classModel->getClassAndSectionOnbaseIds(
                            (int)$s['class_id'], (int)$s['section_id']) ?? '—';
            $fees     = $this->feeModel->getFeeByStudentId((int)$s['student_id']);
            $fee      = array_sum(array_column($fees, 'actual_fee'));
            $totalFee += $fee;
            $lines[]  = "• *{$s['student_name']}* | {$cn} | *Rs. " . number_format($fee) . "*";
        }

        return [
            '{siblings_list}'    => implode("
", $lines) ?: '• No sibling data',
            '{total_family_fee}' => number_format($totalFee),
        ];
    }

    // ── Build withdrawal context (remaining dues) ─────────────────────────────
    private function buildWithdrawalContext(int $studentId, array $student, array $schoolData): array
    {
        $fees   = $this->feeModel->getFeeByStudentId($studentId);
        $total  = array_sum(array_column($fees, 'actual_fee'));
        return ['{remaining_dues}' => number_format($total)];
    }

    // ── Replace all placeholders ──────────────────────────────────────────────
    private function buildMessage(
        string $template,
        array  $student,
        string $className,
        array  $schoolData,
        array  $extra = []
    ): string {
        $base = [
            '{student_name}'  => $student['student_name']  ?? '',
            '{father_name}'   => $student['father_name']   ?? '',
            '{mother_name}'   => $student['mother_name']   ?? '',
            '{class_name}'    => $className,
            '{reg_num}'       => $student['reg_num']       ?? '',
            '{roll_num}'      => $student['roll_num']      ?? '',
            '{contact}'       => $student['fath_num']      ?? '',
            '{admisn_date}'   => $student['admisn_date']   ?? '',
            '{school_name}'   => $schoolData['schl_name']  ?? 'School',
            '{school_phone}'  => $schoolData['schl_cont_primary'] ?? '',
            '{school_address}'=> $schoolData['schl_address'] ?? '',
        ];

        return str_replace(
            array_keys(array_merge($base, $extra)),
            array_values(array_merge($base, $extra)),
            $template
        );
    }

    // ── Normalise to E.164 (Pakistan: 03XX → 923XX) ──────────────────────────
    private function normalisePhone(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone);
        if (empty($d)) return '';
        if (strlen($d) === 11 && $d[0] === '0') return '92' . substr($d, 1);
        return $d;
    }

    // ── API send ──────────────────────────────────────────────────────────────
    private function sendViaApi(string $phone, string $message, array $settings): array
    {
        $phone = $this->normalisePhone($phone);

        if ($settings['wa_test_mode'] ?? true) {
            return ['status'=>true, 'message'=>"TEST MODE: Would send to {$phone}", 'phone'=>$phone, 'test'=>true];
        }

        try {
            switch ($settings['wa_provider'] ?? 'custom') {
                case 'ultramsg':
                    $res  = $this->httpPost(
                        "https://api.ultramsg.com/{$settings['wa_instance_id']}/messages/chat",
                        ['token'=>$settings['wa_api_token'],'to'=>$phone,'body'=>$message]
                    );
                    $data = json_decode($res, true);
                    return ['status'=>isset($data['sent'])&&$data['sent']==='true', 'message'=>$data['message']??'Sent','phone'=>$phone];

                case 'wabusiness':
                    $res  = $this->httpPost(
                        "https://graph.facebook.com/v18.0/{$settings['wa_phone_from']}/messages",
                        json_encode(['messaging_product'=>'whatsapp','to'=>$phone,'type'=>'text','text'=>['body'=>$message]]),
                        ['Authorization: Bearer '.$settings['wa_api_token'],'Content-Type: application/json']
                    );
                    $data = json_decode($res, true);
                    return ['status'=>isset($data['messages']),'message'=>isset($data['messages'])?'Sent':($data['error']['message']??'Failed'),'phone'=>$phone];

                default:
                    if (empty($settings['wa_api_url'])) return ['status'=>false,'message'=>'API URL not configured.','phone'=>$phone];
                    $res  = $this->httpPost($settings['wa_api_url'],
                        ['phone'=>$phone,'message'=>$message,'token'=>$settings['wa_api_token']]);
                    $data = json_decode($res, true);
                    return ['status'=>isset($data['status'])&&$data['status']===true,'message'=>$data['message']??'Sent','phone'=>$phone];
            }
        } catch (\Throwable $e) {
            return ['status'=>false,'message'=>'Error: '.$e->getMessage(),'phone'=>$phone];
        }
    }

    private function httpPost(string $url, $data, array $headers=[]): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch,[
            CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>is_string($data)?$data:http_build_query($data),
            CURLOPT_HTTPHEADER=>array_merge(['Content-Type: application/x-www-form-urlencoded'],$headers),
            CURLOPT_TIMEOUT=>15, CURLOPT_SSL_VERIFYPEER=>false,
        ]);
        $r = curl_exec($ch); curl_close($ch);
        return $r ?: '{}';
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status'=>false,'message'=>$msg]);
    }

    // ════════════════════════════════════════════════════════════
    //  LOG MANAGEMENT
    // ════════════════════════════════════════════════════════════

    // ── Clear all logs ────────────────────────────────────────────────────────
    public function ClearAllLogs()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $this->logModel->db->query('TRUNCATE TABLE whatsapp_logs');
        return $this->response->setJSON(['status' => true, 'message' => 'All logs cleared.']);
    }

    // ── Clear logs by date range ──────────────────────────────────────────────
    public function ClearLogsByDate()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $from = $this->request->getPost('date_from') ?? '';
        $to   = $this->request->getPost('date_to')   ?? '';
        if (empty($from) || empty($to)) return $this->jsonError('Date range required.');
        $this->logModel->where('sent_at >=', $from . ' 00:00:00')
                        ->where('sent_at <=', $to   . ' 23:59:59')
                        ->delete();
        return $this->response->setJSON([
            'status'  => true,
            'message' => "Logs from {$from} to {$to} deleted.",
        ]);
    }

    // ── Save auto-clear schedule ──────────────────────────────────────────────
    public function SaveLogSchedule()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $this->waModel->saveSettings([
            'wa_log_auto_clear' => (int) $this->request->getPost('wa_log_auto_clear'),
            'wa_log_clear_day'  => max(1, min(28, (int) $this->request->getPost('wa_log_clear_day'))),
        ]);
        return $this->response->setJSON(['status' => true, 'message' => 'Schedule saved.']);
    }

    // ── Global WA button toggle ───────────────────────────────────────────────
    public function ToggleButtons()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $val = (int) $this->request->getPost('wa_show_buttons');
        $this->waModel->saveSettings(['wa_show_buttons' => $val]);
        return $this->response->setJSON([
            'status'  => true,
            'message' => $val ? 'WhatsApp buttons enabled site-wide.' : 'WhatsApp buttons hidden site-wide.',
            'state'   => $val,
        ]);
    }

    // ── Get all logs (for logs page) ──────────────────────────────────────────
    public function GetLogs()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $logs = $this->logModel->getRecentLogs(200);
        return $this->response->setJSON(['status' => true, 'data' => $logs]);
    }

    // ── Check if WA buttons should show (called by views) ────────────────────
    public static function ButtonsEnabled(): bool
    {
        $model    = new \App\Models\WhatsAppModel();
        $settings = $model->getSettings();
        return (bool)($settings['wa_show_buttons'] ?? true);
    }
}