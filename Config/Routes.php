<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  DASHBOARD                                                                  │
// └─────────────────────────────────────────────────────────────────────────────┘
$routes->get('/',             'Dashboard::index');
$routes->get('mws-dashboard', 'Dashboard::index');
$routes->get('mws-dashboard-stats', 'Dashboard::getStats');


// ── My Profile Portal (all roles) ────────────────────────────────────────────
$routes->group('mws-my-profile', function ($routes) {
    $routes->get('/',                'ProfileCont::ShowProfile');
    $routes->post('update',          'ProfileCont::UpdateProfile');
    $routes->post('upload-pic',      'ProfileCont::UploadPicture');
    $routes->get('login-history',    'ProfileCont::LoginHistory');
    $routes->post('save-notif',      'ProfileCont::SaveNotifPrefs');
    $routes->post('revoke-session',  'ProfileCont::RevokeSession');
});



// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  STUDENT MANAGEMENT                                                         │
// └─────────────────────────────────────────────────────────────────────────────┘

// Student Inquiry
$routes->group('mws-student-inquiry', function ($routes) {
    $routes->get('/',                           'StudentCont::Manage_StudentInquiry');
    $routes->get('get-student-inquiry',         'StudentCont::Get_StudentInquiry');
    $routes->get('get-fee-structure/(:num)',     'StudentCont::GetFeeStructureForClass/$1');
    $routes->get('check-fee-structure/(:num)',   'StudentCont::CheckFeeStructureExists/$1');
    $routes->get('get-next-family-id',           'StudentCont::getNextFamilyId');
    $routes->get('get-student-edit/(:num)',       'StudentCont::GetStudentForEdit/$1');
    $routes->get('view/(:num)',                   'StudentCont::ViewStudent/$1');
    $routes->get('welcome-letter/(:num)',         'StudentCont::WelcomeLetter/$1');
    $routes->get('print/(:num)',                  'StudentCont::PrintStudentProfile/$1');
    $routes->get('card/(:num)',                   'StudentCont::PrintStudentCard/$1');
    $routes->post('process-withdrawal',           'StudentCont::ProcessWithdrawal');
    $routes->get('cnic-verification/(:any)',     'StudentCont::CNICBase_StudentData/$1');
    $routes->post('add-update-student-inquiry', 'StudentCont::Add_StudentInquiry');
    $routes->post('delete-student-inquiry',     'StudentCont::Delete_StudentInquiry');
	$routes->post('create-parent-account', 'StudentCont::CreateParentAccount');
});

// Current Students
$routes->group('mws-current-student', function ($routes) {
    $routes->get('/',                    'StudentCont::Manage_CurrentStudent');
    $routes->get('get-current-student',  'StudentCont::Get_CurrentStudent');
	$routes->get('search-students', 'StudentCont::SearchStudents');
});

// Student advanced search (header search bar)
$routes->get('mws-student-search', 'StudentCont::AdvancedSearch');
$routes->get('mws-student-popup/(:num)', 'StudentCont::GetStudentPopupData/$1');
$routes->get('mws-classes-list', 'StudentCont::GetClassesList');

// ── Student Attendance ────────────────────────────────────────────────────────
$routes->group('mws-student-attendance', function ($routes) {
    $routes->get('/',           'StudentAttendanceCont::Manage');
    $routes->get('sheet',       'StudentAttendanceCont::GetAttendanceSheet');
    $routes->post('save',       'StudentAttendanceCont::SaveAttendance');
    $routes->get('monthly',     'StudentAttendanceCont::GetMonthlySummary');
    $routes->get('student-log', 'StudentAttendanceCont::GetStudentLog');
    $routes->get('history',     'StudentAttendanceCont::GetAttendanceHistory');
});
 
// ── Student Documents ─────────────────────────────────────────────────────────
$routes->group('mws-student-documents', function ($routes) {
    $routes->get('/',               'StudentDocumentCont::Manage');
    $routes->get('(:num)',          'StudentDocumentCont::GetByStudent/$1');
    $routes->post('upload',         'StudentDocumentCont::Upload');
    $routes->post('verify',         'StudentDocumentCont::Verify');
    $routes->get('download/(:num)', 'StudentDocumentCont::Download/$1');
    $routes->post('delete',         'StudentDocumentCont::Delete');
});
 
// ── Student Certificates ──────────────────────────────────────────────────────
$routes->group('mws-student-certificates', function ($routes) {
    $routes->get('/',               'StudentCertificateCont::Manage');
    $routes->get('get',             'StudentCertificateCont::GetAll');
    $routes->post('issue',          'StudentCertificateCont::Issue');
    $routes->get('print/(:num)',    'StudentCertificateCont::PrintCert/$1');
    $routes->post('delete',         'StudentCertificateCont::Delete');
});

// ── Student Settings — Categories & Medium of Education ───────────────────────
$routes->group('mws-student-categories', function ($routes) {
    $routes->get('/',                            'StudentCategoryController::Manage_StudentCategory');
    $routes->get('get-student-category',         'StudentCategoryController::Get_StudentCategory');
    $routes->post('add-update-student-category', 'StudentCategoryController::Add_StudentCategory');
    $routes->post('delete-student-category',     'StudentCategoryController::Delete_StudentCategory');
    $routes->post('change-status',               'StudentCategoryController::changeStatus');
});

$routes->group('mws-medium-of-education', function ($routes) {
    $routes->get('/',                            'MediumEducationController::Manage_MediumEducation');
    $routes->get('get-medium-education',         'MediumEducationController::Get_MediumEducation');
    $routes->post('add-update-medium-education', 'MediumEducationController::Add_MediumEducation');
    $routes->post('delete-medium-education',     'MediumEducationController::Delete_MediumEducation');
    $routes->post('change-status',               'MediumEducationController::changeStatus');
});




// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  HR MANAGEMENT                                                              │
// └─────────────────────────────────────────────────────────────────────────────┘

// Staff
$routes->get('mws-manage-staff',               'HrCont::ManageStaff');
$routes->get('mws-hr-get-staff',               'HrCont::GetStaffData');
$routes->get('mws-hr-get-staff/(:num)',        'HrCont::GetStaffById/$1');
$routes->get('mws-hr-get-stats',               'HrCont::GetStaffStats');
$routes->post('mws-hr-save-staff',             'HrCont::SaveStaff');
$routes->post('mws-hr-toggle-status',          'HrCont::ToggleStaffStatus');
$routes->get('mws-hr-next-emp-num',            'HrCont::GetNextEmpNum');
$routes->get('mws-view-staff/(:num)',          'HrCont::ViewStaff/$1');
$routes->get('mws-print-staff/(:num)',         'HrCont::PrintStaffProfile/$1');
$routes->get('mws-hr-get-designations',        'HrCont::GetDesignationsByDept');

// Attendance
$routes->get('mws-staff-attendance',           'HrCont::ManageAttendance');
$routes->get('mws-staff-attendance/history',   'HrCont::GetAttendanceHistory');
$routes->get('mws-hr-attendance-sheet',        'HrCont::GetAttendanceSheet');
$routes->post('mws-hr-save-attendance',        'HrCont::SaveAttendance');
$routes->get('mws-hr-monthly-summary',         'HrCont::GetMonthlySummary');

// Leave
$routes->get('mws-leave-management',           'HrCont::ManageLeave');
$routes->get('mws-hr-get-leaves',              'HrCont::GetLeavesData');
$routes->post('mws-hr-save-leave',             'HrCont::SaveLeave');
$routes->post('mws-hr-approve-leave',          'HrCont::ApproveLeave');

// HR Settings
$routes->get('mws-hr-settings',               'HrCont::ManageHrSettings');
$routes->get('mws-hr-settings-data',          'HrCont::GetHrSettingsData');
$routes->post('mws-hr-save-department',        'HrCont::SaveDepartment');
$routes->post('mws-hr-save-designation',       'HrCont::SaveDesignation');
$routes->post('mws-hr-save-leave-type',        'HrCont::SaveLeaveType');

// ── Authentication Routes (obfuscated login URL) ─────────────────────────────
$routes->get('mws-secure-access-portal',         'AuthCont::Login');
$routes->post('mws-secure-access-portal/login',  'AuthCont::DoLogin');
$routes->get('mws-secure-access-portal/logout',  'AuthCont::Logout');
$routes->post('mws-forgot-password',             'AuthCont::ForgotPassword');
$routes->post('mws-send-reset-otp',              'AuthCont::SendResetOtp');
$routes->post('mws-verify-reset',                'AuthCont::VerifyReset');
$routes->get('mws-change-password',              'AuthCont::ChangePassword');
$routes->post('mws-change-password/save',        'AuthCont::DoChangePassword');
$routes->get('mws-maintenance',                  'AuthCont::Maintenance');

// ── Super Admin Settings ─────────────────────────────────────────────────────
$routes->group('mws-super-admin-settings', function ($routes) {
    $routes->get('/',                    'SuperAdminCont::ManageSuperAdmin');
    $routes->get('get-users',            'SuperAdminCont::GetUsers');
    $routes->post('save-user',           'SuperAdminCont::SaveUser');
    $routes->post('toggle-user-status',  'SuperAdminCont::ToggleUserStatus');
    $routes->post('save-system-settings','SuperAdminCont::SaveSystemSettings');
    $routes->post('save-notif-settings', 'SuperAdminCont::SaveNotifSettings');
    $routes->post('save-campus',         'SuperAdminCont::SaveCampus');
    $routes->post('trigger-backup',      'SuperAdminCont::TriggerBackup');
    $routes->get('download-backup/(:segment)','SuperAdminCont::DownloadBackup/$1');
    $routes->post('delete-backup',            'SuperAdminCont::DeleteBackup');
    $routes->post('save-footer',          'SuperAdminCont::SaveFooter');
    $routes->post('update-profile',         'SuperAdminCont::UpdateProfile');
});



// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  AUDIT LOG                                                                  │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-audit-log', function ($routes) {
    $routes->get('/',                'AuditLogCont::Manage');
    $routes->get('get',              'AuditLogCont::GetLogs');
    $routes->get('detail/(:num)',    'AuditLogCont::GetDetail/$1');
    $routes->post('purge',           'AuditLogCont::Purge');
});


// Developer Mode
$routes->group('mws-developer-mode', function ($routes) {
    $routes->get('/',                         'DeveloperCont::ManageDeveloper');
    $routes->get('get-sub-pages',             'DeveloperCont::GetSubPages');
    $routes->get('get-inner-pages',           'DeveloperCont::GetInnerPages');
    $routes->get('get-birthdays',             'DeveloperCont::GetBirthdays');
    $routes->get('get-footer-settings',       'DeveloperCont::GetFooterSettings');
    $routes->post('save-footer-settings',     'DeveloperCont::SaveFooterSettings');
    $routes->get('generate-birthday-card',    'DeveloperCont::GenerateBirthdayCard');
    $routes->get('generate-message-image',    'DeveloperCont::GenerateMessageImage');
    $routes->post('toggle-page',              'DeveloperCont::TogglePage');
    $routes->post('toggle-sub-page',          'DeveloperCont::ToggleSubPage');
    $routes->post('toggle-inner-page',        'DeveloperCont::ToggleInnerPage');
    $routes->post('save-settings',            'DeveloperCont::SaveSettings');
    $routes->get('pages',                     'DeveloperCont::GetPages');
    $routes->get('get-page',                  'DeveloperCont::GetPage');
    $routes->post('save-page',                'DeveloperCont::SaveMainPage');
    $routes->post('delete-page',              'DeveloperCont::DeleteMainPage');
    $routes->get('get-sub-page',              'DeveloperCont::GetSubPage');
    $routes->post('save-sub-page',            'DeveloperCont::SaveSubPage');
    $routes->post('delete-sub-page',          'DeveloperCont::DeleteSubPage');
    $routes->get('get-inner-page',            'DeveloperCont::GetInnerPage');
    $routes->post('save-inner-page',          'DeveloperCont::SaveInnerPage');
    $routes->post('delete-inner-page',        'DeveloperCont::DeleteInnerPage');
    $routes->post('reorder-pages',            'DeveloperCont::ReorderPages');
});

// WhatsApp Integration
$routes->group('mws-whatsapp-integration', function ($routes) {
    $routes->get('/',                          'WhatsAppCont::ManageWhatsApp');
    $routes->post('save-settings',             'WhatsAppCont::SaveSettings');
    $routes->post('test-connection',           'WhatsAppCont::TestConnection');
    $routes->get('get-student-template/(:num)','WhatsAppCont::GetStudentTemplate/$1');
    $routes->post('send-to-student',           'WhatsAppCont::SendToStudent');
    $routes->post('log-manual-send',            'WhatsAppCont::LogManualSend');
    $routes->post('clear-all-logs',             'WhatsAppCont::ClearAllLogs');
    $routes->post('clear-logs-by-date',         'WhatsAppCont::ClearLogsByDate');
    $routes->post('save-log-schedule',          'WhatsAppCont::SaveLogSchedule');
    $routes->post('toggle-buttons',             'WhatsAppCont::ToggleButtons');
    $routes->get('get-logs',                    'WhatsAppCont::GetLogs');
    $routes->post('send-bulk',                 'WhatsAppCont::SendBulk');
});

// Student ID Cards — manage & print
$routes->get('mws-student-cards',                            'StudentCardCont::ManageCards');
$routes->get('mws-student-cards/get-students',               'StudentCardCont::GetStudents');
$routes->get('mws-student-cards/single/(:num)',              'StudentCardCont::SingleCard/$1');
$routes->get('mws-student-cards/batch',                      'StudentCardCont::BatchCards');

// Student Withdrawal
$routes->get('mws-student-withdrawal',                         'StudentCont::Manage_StudentWithdrawal');
$routes->get('mws-student-withdrawal/get-withdrawn-students',  'StudentCont::Get_WithdrawnStudents');
$routes->post('mws-student-withdrawal/process-withdrawal',     'StudentCont::ProcessWithdrawal');

// Student Promotion / Demotion
$routes->group('mws-student-promotion', function ($routes) {
    $routes->get('/',                               'StudentPromotionCont::ManagePromotion');
    $routes->get('get-students-by-class',           'StudentPromotionCont::GetStudentsByClass');
    $routes->get('get-promotion-fee-preview',       'StudentPromotionCont::GetPromotionFeePreview');
    $routes->get('get-promotion-history/(:num)',    'StudentPromotionCont::GetPromotionHistory/$1');
    $routes->get('undo-promotion/(:num)',            'StudentPromotionCont::UndoPromotion/$1');
    $routes->post('process-promotion',              'StudentPromotionCont::ProcessPromotion');
    // Legacy alias kept for backward compatibility
    $routes->post('promote-students',               'StudentPromotionCont::ProcessPromotion');
});


// Data Reset Center
$routes->group('mws-data-reset', function ($routes) {
    $routes->get('/',                 'DataResetCont::Manage');
    $routes->get('get-tables',        'DataResetCont::GetTables');
    $routes->get('get-stats',         'DataResetCont::GetStats');
    $routes->get('get-logs',          'DataResetCont::GetLogs');
    $routes->post('toggle-allowed',   'DataResetCont::ToggleAllowed');
    $routes->post('execute',          'DataResetCont::Execute');
    $routes->post('execute-preset',   'DataResetCont::ExecutePreset');
});


// DB Maintenance
$routes->group('mws-db-maintenance', function ($routes) {
    $routes->get('/',          'DbMaintenanceCont::Manage');
    $routes->get('stats',      'DbMaintenanceCont::GetStats');
    $routes->get('preview',    'DbMaintenanceCont::Preview');
    $routes->post('execute',   'DbMaintenanceCont::Execute');
    $routes->get('health',     'DbMaintenanceCont::GetHealth');
    $routes->post('save-auto', 'DbMaintenanceCont::SaveAutoCleanup');
    $routes->get('history',    'DbMaintenanceCont::GetHistory');
});
 
// Client Provisioning
$routes->group('mws-provisioning', function ($routes) {
    $routes->get('/',           'ProvisioningCont::Manage');
    $routes->get('check-code',  'ProvisioningCont::CheckCode');
    $routes->post('create',     'ProvisioningCont::Create');
    $routes->get('history',     'ProvisioningCont::GetHistory');
    $routes->get('plans',       'ProvisioningCont::GetPlans');
});




// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  PAYROLL MANAGEMENT                                                         │
// └─────────────────────────────────────────────────────────────────────────────┘
 
$routes->group('mws-hr-payroll', function ($routes) {
    $routes->get('/',                    'PayrollCont::Manage');
    $routes->get('preview',              'PayrollCont::PreviewPayroll');
    $routes->post('generate',            'PayrollCont::GeneratePayroll');
    $routes->get('get',                  'PayrollCont::GetPayroll');
    $routes->post('mark-paid',           'PayrollCont::MarkPaid');
    $routes->post('update-row',          'PayrollCont::UpdateRow');
    $routes->get('slip/(:any)',          'PayrollCont::PrintSalarySlip/$1');
    $routes->get('slips',                'PayrollCont::PrintBulkSlips');
    $routes->get('bank-list/(:any)',     'PayrollCont::PrintBankList/$1');
    $routes->get('settings',             'PayrollCont::ManageSettings');
    $routes->post('save-allowance',      'PayrollCont::SaveAllowanceRule');
    $routes->post('save-deduction',      'PayrollCont::SaveDeductionRule');
    $routes->post('delete-allowance',    'PayrollCont::DeleteAllowanceRule');
    $routes->post('delete-deduction',    'PayrollCont::DeleteDeductionRule');
    $routes->get('export',               'PayrollCont::ExportPayroll');
    $routes->get('get-rules',            'PayrollCont::GetRules');
});




// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  ACADEMICS MANAGEMENT                                                       │
// └─────────────────────────────────────────────────────────────────────────────┘

// Classes
$routes->group('mws-add-class', function ($routes) {
    $routes->get('/',                      'ClassController::Manage_NewClass');
    $routes->get('get-class',             'ClassController::Get_Class');
    $routes->post('add-update-class',     'ClassController::Add_Class');
    $routes->post('delete-class',         'ClassController::Delete_Class');
    $routes->post('change-status',        'ClassController::changeStatus');
});

// Sections
$routes->group('mws-add-section', function ($routes) {
    $routes->get('/',                      'SectionController::Manage_NewSection');
    $routes->get('get-section',           'SectionController::Get_Section');
    $routes->post('add-update-section',   'SectionController::Add_Section');
    $routes->post('delete-section',       'SectionController::Delete_Section');
    $routes->post('change-status',        'SectionController::changeStatus');
});

// Subjects
$routes->group('mws-add-subject', function ($routes) {
    $routes->get('/',                      'SubjectsController::Manage_NewSubject');
    $routes->get('get-subject',            'SubjectsController::Get_Subject');
    $routes->post('add-update-subject',    'SubjectsController::Add_Subject');
    $routes->post('delete-subject',        'SubjectsController::Delete_Subject');
    $routes->post('change-status',         'SubjectsController::changeStatus');
});


$routes->group('mws-master-data', function ($routes) {
 
    // ── Shifts ────────────────────────────────────────────────────────────────
    $routes->get('shifts',                        'MasterDataCont::ManageShifts');
    $routes->get('shifts/get',                    'MasterDataCont::GetShifts');
    $routes->post('shifts/save',                  'MasterDataCont::SaveShift');
    $routes->post('shifts/toggle-status',         'MasterDataCont::ToggleShiftStatus');
    $routes->post('shifts/delete',                'MasterDataCont::DeleteShift');
 
    // ── Subject-Class Assignment ──────────────────────────────────────────────
    $routes->get('subject-class',                 'MasterDataCont::ManageSubjectClass');
    $routes->get('subject-class/get',             'MasterDataCont::GetSubjectsByClass');
    $routes->post('subject-class/save',           'MasterDataCont::SaveSubjectClassAssign');
 
    // ── Subject-Teacher Assignment ────────────────────────────────────────────
    $routes->get('subject-teacher',               'MasterDataCont::ManageSubjectTeacher');
    $routes->get('subject-teacher/get',           'MasterDataCont::GetSubjectTeacherAssign');
    $routes->post('subject-teacher/save',         'MasterDataCont::SaveSubjectTeacherAssign');
 
    // ── Class Incharge ────────────────────────────────────────────────────────
    $routes->get('class-incharge',                'MasterDataCont::ManageClassIncharge');
    $routes->get('class-incharge/get',            'MasterDataCont::GetClassIncharge');
    $routes->post('class-incharge/save',          'MasterDataCont::SaveClassIncharge');
    $routes->post('class-incharge/delete',        'MasterDataCont::DeleteClassIncharge');
 
    // ── Grade Scale ───────────────────────────────────────────────────────────
    $routes->get('grade-scale',                   'MasterDataCont::ManageGradeScale');
    $routes->get('grade-scale/get',               'MasterDataCont::GetGradeScale');
    $routes->post('grade-scale/save',             'MasterDataCont::SaveGradeScale');
    $routes->post('grade-scale/delete',           'MasterDataCont::DeleteGrade');
 
    // ── Holidays ──────────────────────────────────────────────────────────────
    $routes->get('holidays',                      'MasterDataCont::ManageHolidays');
    $routes->get('holidays/get',                  'MasterDataCont::GetHolidays');
    $routes->post('holidays/save',                'MasterDataCont::SaveHoliday');
    $routes->post('holidays/delete',              'MasterDataCont::DeleteHoliday');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  TIMETABLE MANAGEMENT                                                       │
// └─────────────────────────────────────────────────────────────────────────────┘
 
$routes->group('mws-timetable', function ($routes) {
    $routes->get('/',                       'TimetableCont::Manage');
    $routes->get('get',                     'TimetableCont::GetTimetable');
    $routes->post('save',                   'TimetableCont::SaveSlot');
    $routes->post('delete',                 'TimetableCont::DeleteSlot');
    $routes->get('periods',                 'TimetableCont::GetPeriods');
    $routes->post('save-period',            'TimetableCont::SavePeriod');
    $routes->post('delete-period',          'TimetableCont::DeletePeriod');
});
 
$routes->group('mws-view-timetable', function ($routes) {
    $routes->get('/',                       'TimetableCont::ViewTimetable');
    $routes->get('print/(:num)/(:num)',     'TimetableCont::PrintTimetable/$1/$2');
});
 
$routes->group('mws-teacher-timetable', function ($routes) {
    $routes->get('/',                       'TimetableCont::TeacherTimetable');
    $routes->get('get',                     'TimetableCont::GetTeacherTimetable');
});
 
 
// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  EXAMS MANAGEMENT                                                           │
// └─────────────────────────────────────────────────────────────────────────────┘
 
$routes->group('mws-exam-schedule', function ($routes) {
    $routes->get('/',                       'ExamCont::ManageExam');
    $routes->get('get',                     'ExamCont::GetExams');
    $routes->post('save',                   'ExamCont::SaveExam');
    $routes->post('delete',                 'ExamCont::DeleteExam');
    $routes->get('subjects/(:num)',         'ExamCont::ManageExamSubjects/$1');
    $routes->post('save-subject',           'ExamCont::SaveExamSubject');
    $routes->post('delete-subject',         'ExamCont::DeleteExamSubject');
});

$routes->group('mws-enter-marks', function ($routes) {
    $routes->get('/',                       'ExamCont::ManageMarks');
    $routes->get('get-students',            'ExamCont::GetStudentsForMarks');
    $routes->post('save',                   'ExamCont::SaveMarks');
});

$routes->group('mws-view-results', function ($routes) {
    $routes->get('/',                       'ExamCont::ManageResults');
    $routes->get('get',                     'ExamCont::GetResults');
    $routes->post('calculate',              'ExamCont::CalculateResults');
    $routes->post('publish',                'ExamCont::PublishResults');
});

$routes->group('mws-report-cards', function ($routes) {
    $routes->get('/',                                   'ExamCont::ManageReportCards');
    $routes->get('print/(:num)/(:num)',                 'ExamCont::PrintReportCard/$1/$2');
    $routes->get('class/(:num)/(:num)/(:num)',          'ExamCont::PrintClassReportCards/$1/$2/$3');
});

// ── Exam Datesheet ────────────────────────────────────────────────────────────
$routes->group('mws-datesheet', function ($routes) {
    $routes->get('/',              'ExamCont::ManageDatesheet');
    $routes->get('get',            'ExamCont::GetDatesheet');
    $routes->get('print/(:num)',   'ExamCont::PrintDatesheet/$1');
});

// ── Exam Settings (Exam Types CRUD) ──────────────────────────────────────────
$routes->group('mws-exam-settings', function ($routes) {
    $routes->get('exam-types',         'ExamTypeCont::Manage');
    $routes->get('exam-types/get',     'ExamTypeCont::Get');
    $routes->post('exam-types/save',   'ExamTypeCont::Save');
    $routes->post('exam-types/delete', 'ExamTypeCont::Delete');
    $routes->post('exam-types/status', 'ExamTypeCont::ToggleStatus');
    $routes->get('exam-types/list',    'ExamTypeCont::GetList');
});




// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  FEE MANAGEMENT                                                             │
// └─────────────────────────────────────────────────────────────────────────────┘

// Fee Type
$routes->group('mws-add-fee-type', function ($routes) {
    $routes->get('/',                      'FeeTypeController::Manage_FeeType');
    $routes->get('get-feetype',            'FeeTypeController::Get_FeeType');
    $routes->post('add-update-feetype',    'FeeTypeController::Add_FeeType');
    $routes->post('delete-feetype',        'FeeTypeController::Delete_FeeType');
    $routes->post('change-status',         'FeeTypeController::changeStatus');
});

// Fee Discount Type
$routes->group('mws-add-fee-discount-type', function ($routes) {
    $routes->get('/',                      'FeeDiscTypeCont::manageFeeDiscount');
    $routes->get('get-fee-discount-type',  'FeeDiscTypeCont::getFeeDiscType');
    $routes->post('add-fee-discount-type', 'FeeDiscTypeCont::addFeeDiscType');
    $routes->post('change-status',         'FeeDiscTypeCont::changeStatus');
});

// Fee Structure
$routes->group('mws-add-fee-structure', function ($routes) {
    $routes->get('/',                                   'FeeStructureController::Manage_FeeStructure');
    $routes->get('get-feestructure/(:num)',              'FeeStructureController::getFeeStructureClassWise/$1');
    $routes->post('add-update-feestructure',             'FeeStructureController::Add_FeeStructure');
    $routes->post('delete-feestructure',                 'FeeStructureController::Delete_FeeStructure');
});

// Fee Fine Type
$routes->group('mws-add-fee-fine-type', function ($routes) {
    $routes->get('/',                      'FeeCont::Manage_FeeFineType');
    $routes->get('get-finetype',           'FeeFineTypeController::Get_FeeFineType');
    $routes->post('add-update-finetype',   'FeeFineTypeController::Add_FeeFineType');
    $routes->post('delete-finetype',       'FeeFineTypeController::Delete_FeeFineType');
    $routes->post('change-status',         'FeeFineTypeController::changeStatus');
});

// Fee Discount (Remove)
$routes->get('mws-remove-fee-discount',              'FeeCont::Manage_RemFeeDiscount');
$routes->get('mws-remove-fee-discount/summary',      'FeeCont::GetDiscountSummary');
$routes->post('mws-remove-fee-discount/remove',      'FeeCont::RemoveDiscount');
$routes->post('mws-remove-fee-discount/remove-bulk', 'FeeCont::RemoveDiscountBulk');

// ── Fee Challan Generation ────────────────────────────────────────────────────
$routes->group('mws-generate-fee-challan', function ($routes) {
    $routes->get('/',           'FeeChallanCont::ManageGenerate');
    $routes->get('preview',     'FeeChallanCont::PreviewChallan');
    $routes->post('generate',   'FeeChallanCont::GenerateChallans');
});
 
// ── Manage Fee Challans ───────────────────────────────────────────────────────
$routes->group('mws-manage-fee-challans', function ($routes) {
    $routes->get('/',                    'FeeChallanCont::ManageChallans');
    $routes->get('get',                  'FeeChallanCont::GetChallans');
    $routes->get('print/(:num)',         'FeeChallanCont::PrintChallan/$1');
    $routes->post('cancel',              'FeeChallanCont::CancelChallan');
    $routes->get('outstanding',          'FeeChallanCont::GetOutstanding');
    $routes->get('(:num)/details',       'FeeChallanCont::GetChallanDetails/$1');
});
 
// ── Fee Collection ────────────────────────────────────────────────────────────
$routes->group('mws-fee-collection', function ($routes) {
    $routes->get('/',               'FeeCollectionCont::Manage');
    $routes->get('get-pending',     'FeeCollectionCont::GetPendingChallans');
    $routes->post('collect',        'FeeCollectionCont::CollectPayment');
    $routes->get('receipt/(:num)',  'FeeCollectionCont::PrintReceipt/$1');
    $routes->get('history',         'FeeCollectionCont::GetPaymentHistory');
});
 
// ── Fee Settlement ────────────────────────────────────────────────────────────
$routes->get('mws-fee-settlement',          'FeeSettlementCont::Manage');
$routes->post('mws-fee-settlement/apply',   'FeeSettlementCont::ApplySettlement');

// ── Cancel Fee Challan ────────────────────────────────────────────────────────
$routes->get('mws-cancel-fee-challans', 'FeeChallanCont::ManageCancelChallans');

// ── Student Fee History ───────────────────────────────────────────────────────
$routes->group('mws-student-fee-history', function ($routes) {
    $routes->get('/',                  'StudentFeeHistoryCont::Manage');
    $routes->get('get',                'StudentFeeHistoryCont::GetHistory');
    $routes->get('challan/(:num)',     'StudentFeeHistoryCont::GetChallanDetail/$1');
    $routes->get('print/(:num)',       'StudentFeeHistoryCont::PrintHistory/$1');
});



// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  ACCOUNT MANAGEMENT                                                         │
// └─────────────────────────────────────────────────────────────────────────────┘

// Chart of Accounts
$routes->group('mws-add-chart-of-accounts', function ($routes) {
    $routes->get('/',                                   'AccountCont::Manage_ChartofAccounts');
    $routes->get('get-level2-by-level1/(:num)',          'AccountCont::getLevel2ByLevel1/$1');
    $routes->get('get-level3-by-level2/(:num)',          'AccountCont::getLevel3ByLevel2/$1');
    $routes->get('get-first-level-dropdown',             'AccountCont::getFirstLevelDropdown');
    $routes->get('get-second-level-dropdown',            'AccountCont::getSecondLevelDropdown');
    $routes->get('get-third-level-dropdown',             'AccountCont::getThirdLevelDropdown');
    $routes->post('add-update-formlevel1',               'AccountCont::AddUpdate_FormLevel1');
    $routes->post('add-update-formlevel2',               'AccountCont::AddUpdate_FormLevel2');
    $routes->post('add-update-formlevel3',               'AccountCont::AddUpdate_FormLevel3');
    $routes->post('add-update-formlevel4',               'AccountCont::AddUpdate_FormLevel4');
});
$routes->get('get-chart-of-accounts',        'AccountCont::getChartOfAccounts');
$routes->post('change-level4-chart-status',  'AccountCont::changeLevel4Status');

// Opening Balance
$routes->group('mws-add-opening-balance', function ($routes) {
    $routes->get('/', 'OpenBalCont::Manage_OpeningBal');
});
$routes->get('get-opening-balance-accounts/(:num)', 'OpenBalCont::getOpeningBalanceAccounts/$1');
$routes->post('save-opening-balance',               'OpenBalCont::saveOpeningBalance');

// Bank Account Details
$routes->group('mws-add-bank-account-detail', function ($routes) {
    $routes->get('/',                    'AccountCont::Manage_BankAccDetail');
    $routes->get('get-bank',             'BankController::Get_BankDetails');
    $routes->post('add-update-bank',     'BankController::Add_BankDetail');
    $routes->post('delete-bank',         'BankController::Delete_BankDetail');
    $routes->post('change-status',       'BankController::changeStatus');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  SETTINGS                                                                   │
// └─────────────────────────────────────────────────────────────────────────────┘

// School Registration
$routes->group('mws-school-registration', function ($routes) {
    $routes->get('/',                        'SettingCont::SchoolRegistration');
    $routes->get('get-school-reg',           'SchlRegistController::Get_City');
    $routes->post('add-update-school-reg',   'SchlRegistController::Add_SchoolRegist');
});

// Cities
$routes->group('mws-manage-cities', function ($routes) {
    $routes->get('/',                    'SettingCont::Manage_city');
    $routes->get('get-cities',           'CityController::Get_City');
    $routes->post('add-update-city',     'CityController::Add_city');
    $routes->post('delete-city',         'CityController::Delete_city');
});

// Financial Year
$routes->group('mws-manage-fyear', function ($routes) {
    $routes->get('get-financial-years',                      'FinanyearController::Get_FinancialYears');
    $routes->get('get-used-dates',                           'FinanyearController::getUsedDates');
    $routes->get('db-have-finyear-dates/(:any)/(:any)',       'FinanyearController::DBDates_FinancialYear/$1/$2');
    $routes->post('add-update-financial-year',               'FinanyearController::Add_FinancialYear');
    $routes->post('delete-financial-year',                   'FinanyearController::Delete_FinancialYear');
    $routes->post('change-status',                           'FinanyearController::changeStatus');
});
$routes->get('mws-manage-financial-year', 'SettingCont::Manage_FinancialYear');

// Academic Session
$routes->group('mws-manage-academic-session', function ($routes) {
    $routes->get('/',                                        'SettingCont::Manage_AcademicSession');
    $routes->get('get-academic-session',                     'AcademicsessController::Get_AcademicSessions');
    $routes->get('get-used-dates',                           'AcademicsessController::getUsedDates');
    $routes->get('db-have-acdsess-dates/(:any)/(:any)',       'AcademicsessController::DBDates_AcademicSession/$1/$2');
    $routes->post('add-update-academic-session',             'AcademicsessController::Add_AcademicSession');
    $routes->post('delete-academic-session',                 'AcademicsessController::Delete_AcademicSession');
});

// ── Campuses (Phase 5) ────────────────────────────────────────────────────────
$routes->group('mws-manage-campuses', function ($routes) {
    $routes->get('/',              'SettingCont::Manage_Campuses');
    $routes->get('get',            'CampusCont::GetCampuses');
    $routes->post('save',          'CampusCont::SaveCampus');
    $routes->post('delete',        'CampusCont::DeleteCampus');
    $routes->post('toggle-status', 'CampusCont::ToggleStatus');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  COMMUNICATION HUB                                                          │
// └─────────────────────────────────────────────────────────────────────────────┘
 
// Notice Board
$routes->group('mws-notice-board', function ($routes) {
    $routes->get('/',                   'CommunicationCont::ManageNotices');
    $routes->get('get',                 'CommunicationCont::GetNotices');
    $routes->post('save',               'CommunicationCont::SaveNotice');
    $routes->post('delete',             'CommunicationCont::DeleteNotice');
    $routes->post('toggle-pin',         'CommunicationCont::TogglePin');
    $routes->get('print/(:num)',        'CommunicationCont::PrintNotice/$1');
});
 
// Bulk WhatsApp
$routes->group('mws-bulk-whatsapp', function ($routes) {
    $routes->get('/',                   'CommunicationCont::ManageBulkWA');
    $routes->get('get-preview',         'CommunicationCont::PreviewRecipients');
    $routes->post('send',               'CommunicationCont::SendBulkWA');
    $routes->get('campaigns',           'CommunicationCont::GetCampaigns');
});
 
// Fee Reminders
$routes->group('mws-fee-reminders', function ($routes) {
    $routes->get('/',                   'CommunicationCont::ManageFeeReminders');
    $routes->get('get-defaulters',      'CommunicationCont::GetDefaulters');
    $routes->post('send',               'CommunicationCont::SendReminders');
});



// ┌─────────────────────────────────────────────────────────────────────────────┐

// │  Transport Management                                                       │
// └─────────────────────────────────────────────────────────────────────────────┘
 
// Vehicles
$routes->group('mws-transport-vehicles', function ($routes) {
    $routes->get('/',           'TransportCont::ManageVehicles');
    $routes->get('get',         'TransportCont::GetVehicles');
    $routes->post('save',       'TransportCont::SaveVehicle');
    $routes->post('delete',     'TransportCont::DeleteVehicle');
});
 
// Routes & Stops
$routes->group('mws-transport-routes', function ($routes) {
    $routes->get('/',              'TransportCont::ManageRoutes');
    $routes->get('get',            'TransportCont::GetRoutes');
    $routes->post('save',          'TransportCont::SaveRoute');
    $routes->post('delete',        'TransportCont::DeleteRoute');
    $routes->get('stops/(:num)',   'TransportCont::GetStops/$1');
    $routes->post('save-stop',     'TransportCont::SaveStop');
    $routes->post('delete-stop',   'TransportCont::DeleteStop');
});
 
// Student Transport
$routes->group('mws-student-transport', function ($routes) {
    $routes->get('/',                      'TransportCont::ManageStudentTransport');
    $routes->get('get',                    'TransportCont::GetStudentTransport');
    $routes->post('save',                  'TransportCont::SaveStudentTransport');
    $routes->post('delete',                'TransportCont::DeleteStudentTransport');
    $routes->get('by-route/(:num)',        'TransportCont::GetStudentsByRoute/$1');
});
 
// Attendance
$routes->group('mws-transport-attendance', function ($routes) {
    $routes->get('/',       'TransportCont::ManageAttendance');
    $routes->get('get',     'TransportCont::GetAttendanceSheet');
    $routes->post('save',   'TransportCont::SaveAttendance');
});
 
// Report
$routes->group('mws-transport-report', function ($routes) {
    $routes->get('/',              'TransportCont::ManageReport');
    $routes->get('summary',        'TransportCont::GetSummary');
    $routes->get('print/(:num)',   'TransportCont::PrintRouteList/$1');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  Reports Management                                                         │
// └─────────────────────────────────────────────────────────────────────────────┘
 

$routes->group('mws-reports-dashboard', function ($routes) {
    $routes->get('/',     'ReportsCont::Dashboard');
    $routes->get('data',  'ReportsCont::DashboardData');
});
 
$routes->group('mws-reports-students', function ($routes) {
    $routes->get('/',     'ReportsCont::StudentReports');
    $routes->get('data',  'ReportsCont::StudentData');
});
 
$routes->group('mws-reports-fees', function ($routes) {
    $routes->get('/',     'ReportsCont::FeeReports');
    $routes->get('data',  'ReportsCont::FeeData');
});
 
$routes->group('mws-reports-hr', function ($routes) {
    $routes->get('/',     'ReportsCont::HrReports');
    $routes->get('data',  'ReportsCont::HrData');
});
 
$routes->group('mws-reports-exams', function ($routes) {
    $routes->get('/',     'ReportsCont::ExamReports');
    $routes->get('data',  'ReportsCont::ExamData');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  Saas Management                                                            │
// └─────────────────────────────────────────────────────────────────────────────┘

// SaaS Dashboard
$routes->group('mws-saas-dashboard', function ($routes) {
    $routes->get('/',      'SaaSCont::Dashboard');
    $routes->get('stats',  'SaaSCont::Stats');
});
 
// Tenants
$routes->group('mws-saas-tenants', function ($routes) {
    $routes->get('/',                    'SaaSCont::ManageTenants');
    $routes->get('get',                  'SaaSCont::GetTenants');
    $routes->post('save',                'SaaSCont::SaveTenant');
    $routes->post('toggle-status',       'SaaSCont::ToggleTenantStatus');
    $routes->get('view/(:num)',          'SaaSCont::ViewTenant/$1');
    $routes->post('login-as/(:num)',     'SaaSCont::LoginAsTenant/$1');
});
 
// Subscriptions
$routes->group('mws-saas-subscriptions', function ($routes) {
    $routes->get('/',        'SaaSCont::ManageSubscriptions');
    $routes->get('get',      'SaaSCont::GetSubscriptions');
    $routes->post('save',    'SaaSCont::SaveSubscription');
    $routes->post('cancel',  'SaaSCont::CancelSubscription');
    $routes->get('expiring', 'SaaSCont::GetExpiring');
});
 
// Plans
$routes->group('mws-saas-plans', function ($routes) {
    $routes->get('/',        'SaaSCont::ManagePlans');
    $routes->get('get',      'SaaSCont::GetPlans');
    $routes->post('save',    'SaaSCont::SavePlan');
    $routes->post('delete',  'SaaSCont::DeletePlan');
});
 
// Licenses
$routes->group('mws-saas-licenses', function ($routes) {
    $routes->get('/',          'SaaSCont::ManageLicenses');
    $routes->get('get',        'SaaSCont::GetLicenses');
    $routes->post('generate',  'SaaSCont::GenerateLicense');
    $routes->post('revoke',    'SaaSCont::RevokeLicense');
});
 


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  CLIENT MODULE CONTROL (per-tenant feature flags)                           │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-saas-modules', function ($routes) {
    $routes->get('(:num)',           'ClientModuleCont::Manage/$1');
    $routes->get('(:num)/get',       'ClientModuleCont::GetModules/$1');
    $routes->get('(:num)/history',   'ClientModuleCont::GetHistory/$1');
    $routes->post('toggle',          'ClientModuleCont::Toggle');
    $routes->post('bulk-save',       'ClientModuleCont::BulkSave');
    $routes->post('seed/(:num)',     'ClientModuleCont::Seed/$1');
});



// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  FRONT DESK MODULE                                                          │
// └─────────────────────────────────────────────────────────────────────────────┘
 
// Visitor Register
$routes->group('mws-visitor-register', function ($routes) {
    $routes->get('/',         'FrontDeskCont::ManageVisitors');
    $routes->get('get',       'FrontDeskCont::GetVisitors');
    $routes->post('save',     'FrontDeskCont::SaveVisitor');
    $routes->post('checkout', 'FrontDeskCont::CheckOutVisitor');
    $routes->post('delete',   'FrontDeskCont::DeleteVisitor');
    $routes->get('stats',     'FrontDeskCont::VisitorStats');
    $routes->get('get-one',   'FrontDeskCont::GetVisitor');
});
 
// Complaint Register
$routes->group('mws-complaint-register', function ($routes) {
    $routes->get('/',              'FrontDeskCont::ManageComplaints');
    $routes->get('get',            'FrontDeskCont::GetComplaints');
    $routes->post('save',          'FrontDeskCont::SaveComplaint');
    $routes->post('resolve',       'FrontDeskCont::ResolveComplaint');
    $routes->post('update-status', 'FrontDeskCont::UpdateComplaintStatus');
    $routes->post('delete',        'FrontDeskCont::DeleteComplaint');
    $routes->get('get-one',        'FrontDeskCont::GetComplaint');
});
 
// Applications & Forms
$routes->group('mws-applications-forms', function ($routes) {
    $routes->get('/',              'FrontDeskCont::ManageApplications');
    $routes->get('get',            'FrontDeskCont::GetApplications');
    $routes->post('save',          'FrontDeskCont::SaveApplication');
    $routes->post('update-status', 'FrontDeskCont::UpdateApplicationStatus');
    $routes->post('delete',        'FrontDeskCont::DeleteApplication');
    $routes->get('get-one',        'FrontDeskCont::GetApplication');
});
 
// Gate Log
$routes->group('mws-gate-log', function ($routes) {
    $routes->get('/',      'FrontDeskCont::ManageGateLog');
    $routes->get('get',    'FrontDeskCont::GetGateLog');
    $routes->post('save',  'FrontDeskCont::SaveGateEntry');
    $routes->post('exit',  'FrontDeskCont::MarkGateExit');
    $routes->post('delete','FrontDeskCont::DeleteGateEntry');
    $routes->get('stats',   'FrontDeskCont::GateStats');
    $routes->get('get-one', 'FrontDeskCont::GetGateEntry');
});
 

// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  HOMEWORK MANAGEMENT                                                        │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-homework', function ($routes) {
    $routes->get('/',                        'HomeworkCont::Manage');
    $routes->get('get',                      'HomeworkCont::GetHomework');
    $routes->post('save',                    'HomeworkCont::SaveHomework');
    $routes->post('delete',                  'HomeworkCont::DeleteHomework');
    $routes->get('submissions/(:num)',       'HomeworkCont::GetSubmissions/$1');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  API TOKEN MANAGEMENT                                                       │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-api-tokens', function ($routes) {
    $routes->get('/',           'Api\ApiTokenController::Manage');
    $routes->get('get',         'Api\ApiTokenController::GetTokens');
    $routes->post('generate',   'Api\ApiTokenController::Generate');
    $routes->post('revoke',     'Api\ApiTokenController::Revoke');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  REST API  v1                                                               │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('api/v1', function ($routes) {

    // ── Students ──────────────────────────────────────────────────────────────
    $routes->group('students', ['filter' => 'apiauth:students:read'], function ($routes) {
        $routes->get('/',      'Api\StudentsApiController::index');
        $routes->get('(:num)', 'Api\StudentsApiController::show/$1');
    });

    // ── Attendance ────────────────────────────────────────────────────────────
    $routes->group('attendance', ['filter' => 'apiauth:attendance:read'], function ($routes) {
        $routes->get('students',         'Api\AttendanceApiController::students');
        $routes->get('students/log',     'Api\AttendanceApiController::studentLog');
        $routes->get('staff',            'Api\AttendanceApiController::staff');
        $routes->get('staff/summary',    'Api\AttendanceApiController::staffSummary');
        $routes->post('students/save',   'Api\AttendanceApiController::saveStudents');
    });

    // ── Fees ──────────────────────────────────────────────────────────────────
    $routes->group('fees', ['filter' => 'apiauth:fees:read'], function ($routes) {
        $routes->get('challans',                   'Api\FeesApiController::challans');
        $routes->get('student/(:num)',             'Api\FeesApiController::studentFees/$1');
        $routes->get('student/(:num)/summary',     'Api\FeesApiController::studentSummary/$1');
        $routes->get('history',                    'Api\FeesApiController::history');
    });

    // ── Homework ──────────────────────────────────────────────────────────────
    $routes->group('homework', ['filter' => 'apiauth:homework:read'], function ($routes) {
        $routes->get('/',                    'Api\HomeworkApiController::index');
        $routes->get('(:num)',               'Api\HomeworkApiController::show/$1');
        $routes->get('(:num)/submissions',   'Api\HomeworkApiController::submissions/$1');
        $routes->post('/',                   'Api\HomeworkApiController::create');
        $routes->post('submissions/mark',    'Api\HomeworkApiController::markSubmission');
    });

    // ── Portal read-only (mobile apps / integrations) ─────────────────────────
    $routes->group('portal', ['filter' => 'apiauth:portal:read'], function ($routes) {
        $routes->get('student/(:num)/homework',   'Api\PortalApiController::studentHomework/$1');
        $routes->get('student/(:num)/attendance', 'Api\PortalApiController::studentAttendance/$1');
        $routes->get('student/(:num)/fees',       'Api\PortalApiController::studentFees/$1');
        $routes->get('student/(:num)/timetable',  'Api\PortalApiController::studentTimetable/$1');
        $routes->get('family/(:num)/children',    'Api\PortalApiController::familyChildren/$1');
        $routes->get('family/(:num)/homework',    'Api\PortalApiController::familyHomework/$1');
        $routes->get('staff/(:num)/timetable',    'Api\PortalApiController::staffTimetable/$1');
        $routes->get('staff/(:num)/attendance',   'Api\PortalApiController::staffAttendance/$1');
        $routes->get('staff/(:num)/payslips',     'Api\PortalApiController::staffPayslips/$1');
    });

});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  PARENTS PORTAL                                                             │
// └─────────────────────────────────────────────────────────────────────────────┘
 
$routes->get('parent/login',  'ParentAuthCont::Login');
$routes->post('parent/login', 'ParentAuthCont::DoLogin');
 
$routes->group('parent', ['filter' => 'parentauth'], function ($routes) {
    $routes->get('/',                              'ParentPortalCont::Dashboard');
    $routes->get('child/(:num)',                   'ParentPortalCont::ChildDetail/$1');
    $routes->get('child/(:num)/fees',              'ParentPortalCont::ChildFees/$1');
    $routes->get('child/(:num)/attendance',        'ParentPortalCont::ChildAttendance/$1');
    $routes->get('child/(:num)/exams',             'ParentPortalCont::ChildExams/$1');
    $routes->get('child/(:num)/homework',          'ParentPortalCont::ChildHomework/$1');  // ← NEW
    $routes->get('logout',                         'ParentPortalCont::Logout');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  STUDENT PORTAL                                                             │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->get('student/login',  'StudentAuthCont::Login');
$routes->post('student/login', 'StudentAuthCont::DoLogin');
 
$routes->group('student', ['filter' => 'studentauth'], function ($routes) {
    $routes->get('/',                    'StudentPortalCont::Dashboard');
    $routes->get('timetable',            'StudentPortalCont::Timetable');
    $routes->get('attendance',           'StudentPortalCont::Attendance');
    $routes->get('attendance/data',      'StudentPortalCont::AttendanceData');
    $routes->get('fees',                 'StudentPortalCont::Fees');
    $routes->get('fees/data',            'StudentPortalCont::FeesData');
    $routes->get('results',              'StudentPortalCont::Results');
    $routes->get('results/data',         'StudentPortalCont::ResultsData');
    $routes->get('homework',             'StudentPortalCont::Homework');          // ← NEW
    $routes->get('homework/data',        'StudentPortalCont::HomeworkData');      // ← NEW
    $routes->post('homework/mark',       'StudentPortalCont::HomeworkMark');      // ← NEW
    $routes->get('profile',              'StudentPortalCont::Profile');
    $routes->post('profile/update',      'StudentPortalCont::UpdateProfile');
    $routes->post('profile/password',    'StudentPortalCont::ChangePassword');
    $routes->get('logout',               'StudentPortalCont::Logout');
});

$routes->group('mws-student-login-mgmt', function ($routes) {
    $routes->get('/',                     'StudentLoginCont::Dashboard');
    $routes->get('get-accounts',          'StudentLoginCont::GetAccounts');
    $routes->post('create-account',       'StudentLoginCont::CreateAccount');
    $routes->post('bulk-generate',        'StudentLoginCont::BulkGenerate');
    $routes->post('reset-password',       'StudentLoginCont::ResetPassword');
    $routes->post('toggle-status',        'StudentLoginCont::ToggleStatus');
    $routes->post('bulk-action',          'StudentLoginCont::BulkAction');
    $routes->get('export',                'StudentLoginCont::Export');
    $routes->get('settings',              'StudentLoginCont::Settings');
    $routes->post('save-settings',        'StudentLoginCont::SaveSettings');
    $routes->post('preview-credentials',  'StudentLoginCont::PreviewCredentials');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  STAFF SELF-SERVICE PORTAL                                                  │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->get('staff/login',  'StaffAuthCont::Login');
$routes->post('staff/login', 'StaffAuthCont::DoLogin');

$routes->group('staff', ['filter' => 'staffauth'], function ($routes) {
    $routes->get('/',                        'StaffPortalCont::Dashboard');
    $routes->get('attendance',               'StaffPortalCont::Attendance');
    $routes->get('attendance/data',          'StaffPortalCont::AttendanceData');
    $routes->get('leave',                    'StaffPortalCont::Leave');
    $routes->get('leave/data',               'StaffPortalCont::LeaveData');
    $routes->post('leave/apply',             'StaffPortalCont::ApplyLeave');
    $routes->post('leave/cancel/(:num)',     'StaffPortalCont::CancelLeave/$1');
    $routes->get('payslips',                 'StaffPortalCont::Payslips');
    $routes->get('payslip/(:num)',           'StaffPortalCont::PrintPayslip/$1');
    $routes->get('timetable',                'StaffPortalCont::Timetable');
    $routes->get('profile',                  'StaffPortalCont::Profile');
    $routes->post('profile/update',          'StaffPortalCont::UpdateProfile');
    $routes->post('profile/password',        'StaffPortalCont::ChangePassword');
    $routes->get('logout',                   'StaffPortalCont::Logout');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  P3: LIBRARY MODULE                                                         │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-library', function ($routes) {
    $routes->get('/',                        'LibraryCont::Manage');
    $routes->get('books',                    'LibraryCont::GetBooks');
    $routes->post('save-book',               'LibraryCont::SaveBook');
    $routes->post('delete-book',             'LibraryCont::DeleteBook');
    $routes->get('categories',               'LibraryCont::GetCategories');
    $routes->post('save-category',           'LibraryCont::SaveCategory');
    $routes->get('issue',                    'LibraryCont::ManageIssue');
    $routes->post('issue-book',              'LibraryCont::IssueBook');
    $routes->post('return-book',             'LibraryCont::ReturnBook');
    $routes->get('active-issues',            'LibraryCont::GetActiveIssues');
    $routes->get('history',                  'LibraryCont::GetHistory');
    $routes->get('member/search',            'LibraryCont::SearchMember');
    $routes->get('settings',                 'LibraryCont::ManageSettings');
    $routes->post('save-settings',           'LibraryCont::SaveSettings');
    $routes->get('stats',                    'LibraryCont::GetStats');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  P3: INVENTORY MODULE                                                       │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-inventory', function ($routes) {
    $routes->get('/',                        'InventoryCont::Manage');
    $routes->get('items',                    'InventoryCont::GetItems');
    $routes->post('save-item',               'InventoryCont::SaveItem');
    $routes->post('delete-item',             'InventoryCont::DeleteItem');
    $routes->get('categories',               'InventoryCont::GetCategories');
    $routes->post('save-category',           'InventoryCont::SaveCategory');
    $routes->get('suppliers',                'InventoryCont::GetSuppliers');
    $routes->post('save-supplier',           'InventoryCont::SaveSupplier');
    $routes->post('stock-in',                'InventoryCont::StockIn');
    $routes->post('stock-out',               'InventoryCont::StockOut');
    $routes->post('adjust-stock',            'InventoryCont::AdjustStock');
    $routes->get('transactions',             'InventoryCont::GetTransactions');
    $routes->get('low-stock',                'InventoryCont::GetLowStock');
    $routes->get('stats',                    'InventoryCont::GetStats');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  P3: ONLINE ADMISSIONS                                                      │
// └─────────────────────────────────────────────────────────────────────────────┘

// ── Admin management (authenticated) ─────────────────────────────────────────
$routes->group('mws-admissions', function ($routes) {
    $routes->get('/',                        'AdmissionsCont::Manage');
    $routes->get('get',                      'AdmissionsCont::GetApplications');
    $routes->get('view/(:num)',              'AdmissionsCont::ViewApplication/$1');
    $routes->post('update-status',           'AdmissionsCont::UpdateStatus');
    $routes->post('convert/(:num)',          'AdmissionsCont::ConvertToStudent/$1');
    $routes->get('settings',                 'AdmissionsCont::ManageSettings');
    $routes->post('save-settings',           'AdmissionsCont::SaveSettings');
    $routes->get('stats',                    'AdmissionsCont::GetStats');
});

// ── Public online form (no authentication required) ───────────────────────────
$routes->get('apply/(:any)/success/(:any)', 'AdmissionsCont::SubmitSuccess/$1/$2');
$routes->get('apply/(:any)',                'AdmissionsCont::PublicForm/$1');
$routes->post('apply/(:any)',               'AdmissionsCont::SubmitForm/$1');


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  P3: SMS GATEWAY                                                            │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-sms-gateway', function ($routes) {
    $routes->get('/',                        'SmsCont::Manage');
    $routes->post('save-provider',           'SmsCont::SaveProvider');
    $routes->post('test-send',               'SmsCont::TestSend');
    $routes->get('logs',                     'SmsCont::GetLogs');
    $routes->post('clear-logs',              'SmsCont::ClearLogs');
    $routes->get('templates',                'SmsCont::GetTemplates');

    $routes->post('save-template',           'SmsCont::SaveTemplate');
    $routes->post('delete-template',         'SmsCont::DeleteTemplate');
    $routes->post('send-bulk',               'SmsCont::SendBulk');
    $routes->get('stats',                    'SmsCont::GetStats');
});


// ┌─────────────────────────────────────────────────────────────────────────────┐
// │  Subject Group                                                              │
// └─────────────────────────────────────────────────────────────────────────────┘

$routes->group('mws-subject-group', function ($routes) {
    $routes->get('/',                   'SubjectGroupController::Manage_SubjectGroup');
    $routes->get('get-subject-group',   'SubjectGroupController::Get_SubjectGroup');
    $routes->post('add-update-group',   'SubjectGroupController::Add_SubjectGroup');
    $routes->post('delete-group',       'SubjectGroupController::Delete_SubjectGroup');
    $routes->post('change-status',      'SubjectGroupController::changeStatus');
});