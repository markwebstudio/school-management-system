<?php
// File encoding: UTF-8
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DeveloperModel;
use App\Models\MainPagesModel;
use App\Models\SubPagesModel;
use App\Models\InnerSubPagesModel;
use App\Models\studentModel;
use App\Models\schoolRegModel;
use App\Models\WhatsAppModel;
use App\Models\FooterSettingModel;
use App\Services\AuditLogger;

class DeveloperCont extends BaseController
{
    protected DeveloperModel      $developerModel;
    protected MainPagesModel      $mainModel;
    protected SubPagesModel       $subModel;
    protected InnerSubPagesModel  $innerModel;
    protected studentModel        $studentModel;
    protected schoolRegModel      $schoolModel;
    protected FooterSettingModel  $footerModel;

    // Cache to avoid double DB query in ManageDeveloper()
    private ?array $_settings = null;

    public function __construct()
    {
        $this->developerModel = new DeveloperModel();
        $this->mainModel      = new MainPagesModel();
        $this->subModel       = new SubPagesModel();
        $this->innerModel     = new InnerSubPagesModel();
        $this->studentModel   = new studentModel();
        $this->schoolModel    = new schoolRegModel();
        $this->footerModel    = new FooterSettingModel();
        helper('license');
    }

    // ── Main developer dashboard ──────────────────────────────────────────────

    public function ManageDeveloper()
    {
        $pages = $this->developerModel->getPagesWithSubCount();

        $activeTab = $this->request->getGet('tab') ?? 'modules';
        $tabTitles = [
            'modules'  => 'Module Control',
            'app'      => 'App Settings',
            'birthday' => 'Birthday Alerts',
            'waimage'  => 'WA Image Settings',
            'footer'   => 'Footer & Copyright',
            'builder'  => 'Page Builder',
        ];

        $settings = $this->getSettings();

        return view('developer/developer_mode', [
            'title'        => 'Developer Mode — ' . ($tabTitles[$activeTab] ?? 'Dashboard'),
            'pages'        => $pages,
            'settings'     => $settings,
            '_devSettings' => $settings,
            'activeTab'    => $activeTab,
        ]);
    }

    // ── Toggle main page status ───────────────────────────────────────────────

    public function TogglePage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $id     = (int) $this->request->getPost('id');
        $status = (int) $this->request->getPost('status');
        $page   = $this->mainModel->find($id);

        if ($page && ($page['is_core'] ?? 0)) {
            return $this->jsonError('Core modules cannot be disabled.');
        }

        $this->mainModel->update($id, ['page_status' => $status ? '1' : '0']);
        return $this->response->setJSON(['status' => true, 'message' => 'Page ' . ($status ? 'enabled' : 'disabled') . '.']);
    }

    // ── Toggle sub-page status ────────────────────────────────────────────────

    public function ToggleSubPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');
        $id     = (int) $this->request->getPost('id');
        $status = (int) $this->request->getPost('status');
        $this->subModel->update($id, ['sp_status' => $status ? '1' : '0']);
        return $this->response->setJSON(['status' => true]);
    }

    // ── Toggle inner sub-page status ──────────────────────────────────────────

    public function ToggleInnerPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');
        $id     = (int) $this->request->getPost('id');
        $status = (int) $this->request->getPost('status');
        $this->innerModel->update($id, ['spi_status' => $status ? '1' : '0']);
        return $this->response->setJSON(['status' => true]);
    }

    // ── Save developer settings (key/value) ───────────────────────────────────

    public function SaveSettings()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $post = $this->request->getPost();

        $allowed = [
            'app_name', 'app_version',
            'birthday_notify', 'birthday_notify_days',
            'wa_image_enabled', 'wa_image_header_bg', 'wa_image_footer_bg', 'wa_image_font',
            'navbar_bg', 'footer_bg', 'pagebar_bg', 'sidebar_bg',
            'dev_mode', 'client_name', 'license_key', 'license_expiry',
            'license_warn_days', 'license_block_on_expiry',
        ];

        $data = [];
        if (isset($post['key'], $post['value']) && in_array($post['key'], $allowed, true)) {
            $data[$post['key']] = $post['value'];
        } else {
            foreach ($allowed as $key) {
                if (! isset($post[$key])) continue;
                $data[$key] = $post[$key];
            }
        }

        if (! empty($data)) {
            $this->developerModel->saveSettings($data);
        }

        $this->clearLicenseCache();
        return $this->response->setJSON(['status' => true, 'message' => 'Settings saved successfully.']);
    }

    // ── Get sub-pages for a main page (AJAX) ──────────────────────────────────

    public function GetSubPages()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $pageId = (int) $this->request->getGet('page_id');
        $subs   = $this->developerModel->getSubPagesWithInnerCount($pageId);

        return $this->response->setJSON(['status' => true, 'data' => $subs]);
    }

    // ── Get inner pages for a sub-page (AJAX) ─────────────────────────────────

    public function GetInnerPages()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $subId = (int) $this->request->getGet('sub_id');
        $inner = $this->developerModel->getInnerPages($subId);

        return $this->response->setJSON(['status' => true, 'data' => $inner]);
    }

    // ── Footer settings ───────────────────────────────────────────────────────

    public function GetFooterSettings()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        return $this->response->setJSON(['status' => true, 'data' => $this->footerModel->getFooter()]);
    }

    public function SaveFooterSettings()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $p = $this->request->getPost();
        $this->footerModel->saveFooter([
            'company_name'    => trim($p['company_name']    ?? ''),
            'company_tagline' => trim($p['company_tagline'] ?? ''),
            'contact_email'   => trim($p['contact_email']   ?? ''),
            'contact_phone'   => trim($p['contact_phone']   ?? ''),
            'whatsapp_num'    => trim($p['whatsapp_num']    ?? ''),
            'website_url'     => trim($p['website_url']     ?? ''),
            'footer_text'     => trim($p['footer_text']     ?? ''),
            'school_name'     => trim($p['school_name']     ?? ''),
            'copyright_year'  => trim($p['copyright_year']  ?? date('Y')),
            'copyright_text'  => trim($p['copyright_text']  ?? 'All rights reserved.'),
            'show_powered_by' => (int) ($p['show_powered_by'] ?? 1),
        ]);

        return $this->response->setJSON(['status' => true, 'message' => 'Footer settings saved.']);
    }

    // ── Birthday system ───────────────────────────────────────────────────────

    public function GetBirthdays()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $today    = date('m-d');
        $tomorrow = date('m-d', strtotime('+1 day'));

        $birthdays = $this->developerModel->getBirthdays($today, $tomorrow);

        $result = ['today' => [], 'tomorrow' => []];
        foreach ($birthdays as $b) {
            $result[$b['birth_md'] === $today ? 'today' : 'tomorrow'][] = $b;
        }

        return $this->response->setJSON(['status' => true, 'data' => $result, 'today' => $today]);
    }

    public function GenerateBirthdayCard()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $studentId  = (int) $this->request->getGet('student_id');
        $student    = $this->studentModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        $schoolData = $this->schoolModel->getSchoolRegistrations();
        $settings   = $this->getSettings();

        return $this->response->setJSON([
            'status'  => true,
            'image'   => $this->buildBirthdayCardImage($student, $schoolData, $settings),
            'message' => $this->buildBirthdayMessage($student, $schoolData),
            'phone'   => $this->resolvePhone($student),
        ]);
    }

    public function GenerateMessageImage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid.');

        $studentId = (int) $this->request->getGet('student_id');
        $type      = $this->request->getGet('type')    ?? 'general';
        $message   = trim($this->request->getGet('message') ?? '');
        $student   = $this->studentModel->getStudentData($studentId);
        if (! $student) return $this->jsonError('Student not found.');

        return $this->response->setJSON([
            'status' => true,
            'image'  => $this->buildMessageImage(
                            $message, $student,
                            $this->schoolModel->getSchoolRegistrations(),
                            $this->getSettings(), $type
                        ),
        ]);
    }

    // =========================================================================
    //  PAGE BUILDER — MAIN PAGE CRUD
    // =========================================================================

    /**
     * GET  mws-developer-mode/pages       → all main pages with sub-count (AJAX)
     */
    public function GetPages()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $pages = $this->developerModel->getPagesWithSubCount();
        return $this->response->setJSON(['status' => true, 'data' => $pages]);
    }

    /**
     * GET  mws-developer-mode/get-page?page_id=N  → single page for edit pre-fill
     */
    public function GetPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id   = (int) $this->request->getGet('page_id');
        $page = $this->mainModel->find($id);
        return $page
            ? $this->response->setJSON(['status' => true, 'data' => $page])
            : $this->jsonError('Page not found.');
    }

    /**
     * POST mws-developer-mode/save-page   → insert or update a main page
     */
    public function SaveMainPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id        = (int)  ($this->request->getPost('page_id')       ?? 0);
        $name      = trim($this->request->getPost('page_name')         ?? '');
        $url       = trim($this->request->getPost('page_url')          ?? '');
        $title     = trim($this->request->getPost('page_title')        ?? '');
        $icon      = trim($this->request->getPost('img_path')          ?? '');
        $filterId  = (int)  ($this->request->getPost('page_filterid') ?? 0);
        $devMode   = $this->request->getPost('developer_mode') === '1' ? '1' : '0';
        $status    = $this->request->getPost('page_status')    === '1' ? '1' : '0';
        $price     = max(0, (int) ($this->request->getPost('module_price') ?? 0));
        $moduleKey = trim($this->request->getPost('module_key') ?? '') ?: null;
        $isCore    = (int) ($this->request->getPost('is_core') ?? 0);

        if (empty($name))       return $this->jsonError('Page name is required.');
        if (strlen($name) > 50) return $this->jsonError('Page name must be 50 characters or less.');

        $db = \Config\Database::connect();

        // URL uniqueness check
        if ($url !== '') {
            $qry = $db->table('pages_main')->where('page_url', $url);
            if ($id) $qry->where('page_id !=', $id);
            if ($qry->countAllResults()) return $this->jsonError("URL '{$url}' is already used by another main page.");
        }

        // module_key uniqueness check
        if ($moduleKey) {
            $qry = $db->table('pages_main')->where('module_key', $moduleKey);
            if ($id) $qry->where('page_id !=', $id);
            if ($qry->countAllResults()) return $this->jsonError("Module key '{$moduleKey}' is already in use.");
        }

        // Auto-assign sort order if not provided
        if ($filterId <= 0) {
            $row      = $db->table('pages_main')->selectMax('page_filterid', 'max_id')->get()->getRowArray();
            $filterId = (int) ($row['max_id'] ?? 0) + 1;
        }

        $data = [
            'page_name'      => $name,
            'page_url'       => $url,
            'page_title'     => $title ?: $name,
            'img_path'       => $this->buildIconHtml($icon),
            'page_filterid'  => $filterId,
            'developer_mode' => $devMode,
            'page_status'    => $status,
            'module_price'   => $price,
            'module_key'     => $moduleKey,
            'is_core'        => $isCore,
        ];

        if ($id) {
            $existing = $this->mainModel->find($id);
            if ($existing && $existing['is_core'] && ! $isCore) $data['is_core'] = 1;
            $this->mainModel->update($id, $data);
            $message = 'Main page updated successfully.';
        } else {
            $this->mainModel->insert($data);
            $id      = $this->mainModel->getInsertID();
            $message = 'Main page created successfully.';
        }

        AuditLogger::log('Settings', $id ? 'main_page_updated' : 'main_page_created',
            $id, $name, "Page '{$name}' (ID:{$id}) saved by developer.");

        return $this->response->setJSON(['status' => true, 'message' => $message, 'page_id' => $id]);
    }

    /**
     * POST mws-developer-mode/delete-page → delete a main page (guards core + has sub-pages)
     */
    public function DeleteMainPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id   = (int) $this->request->getPost('page_id');
        $page = $this->mainModel->find($id);

        if (! $page)          return $this->jsonError('Page not found.');
        if ($page['is_core']) return $this->jsonError("'{$page['page_name']}' is a core page and cannot be deleted.");

        $subCount = \Config\Database::connect()
            ->table('pages_subpage')->where('page_id', $id)->countAllResults();

        if ($subCount > 0) {
            return $this->jsonError("Cannot delete — this page has {$subCount} sub-page(s). Remove them first.");
        }

        $this->mainModel->delete($id);

        AuditLogger::log('Settings', 'main_page_deleted', $id,
            $page['page_name'], "Main page '{$page['page_name']}' deleted.");

        return $this->response->setJSON(['status' => true, 'message' => "Page '{$page['page_name']}' deleted."]);
    }

    // =========================================================================
    //  PAGE BUILDER — SUB-PAGE CRUD
    // =========================================================================

    /**
     * GET  mws-developer-mode/get-sub-page?subpage_id=N  → single sub-page for edit
     */
    public function GetSubPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id  = (int) $this->request->getGet('subpage_id');
        $sub = $this->subModel->find($id);
        return $sub
            ? $this->response->setJSON(['status' => true, 'data' => $sub])
            : $this->jsonError('Sub-page not found.');
    }

    /**
     * POST mws-developer-mode/save-sub-page → insert or update a sub-page
     */
    public function SaveSubPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int)  ($this->request->getPost('subpage_id')   ?? 0);
        $pageId   = (int)  ($this->request->getPost('page_id')      ?? 0);
        $name     = trim($this->request->getPost('sp_name')          ?? '');
        $url      = trim($this->request->getPost('sp_url')           ?? '');
        $title    = trim($this->request->getPost('sp_title')         ?? '');
        $icon     = trim($this->request->getPost('sp_imgpath')       ?? '');
        $filterId = (int)  ($this->request->getPost('sp_filterid')  ?? 0);
        $devMode  = $this->request->getPost('sp_developermode') === '1' ? '1' : '0';
        $status   = $this->request->getPost('sp_status')        === '1' ? '1' : '0';
        $price    = max(0, (int) ($this->request->getPost('module_price') ?? 0));
        $isCore   = (int) ($this->request->getPost('is_core') ?? 0);

        if (! $pageId)      return $this->jsonError('Parent page ID is required.');
        if (empty($name))   return $this->jsonError('Sub-page name is required.');
        if (strlen($name) > 50) return $this->jsonError('Sub-page name must be 50 characters or less.');

        $db = \Config\Database::connect();

        if ($url !== '') {
            $qry = $db->table('pages_subpage')->where('sp_url', $url)->where('page_id', $pageId);
            if ($id) $qry->where('subpage_id !=', $id);
            if ($qry->countAllResults()) {
                return $this->jsonError("URL '{$url}' is already used by another sub-page in this section.");
            }
        }

        if ($filterId <= 0) {
            $row      = $db->table('pages_subpage')->where('page_id', $pageId)->selectMax('sp_filterid', 'max_id')->get()->getRowArray();
            $filterId = (int) ($row['max_id'] ?? 0) + 1;
        }

        $data = [
            'page_id'          => $pageId,
            'sp_name'          => $name,
            'sp_url'           => $url,
            'sp_title'         => $title ?: $name,
            'sp_imgpath'       => $icon ?: '<i class="fa-solid fa-angle-right"></i>',
            'sp_filterid'      => $filterId,
            'sp_developermode' => $devMode,
            'sp_status'        => $status,
            'module_price'     => $price,
            'is_core'          => $isCore,
        ];

        if ($id) {
            $existing = $this->subModel->find($id);
            if ($existing && $existing['is_core'] && ! $isCore) $data['is_core'] = 1;
            $this->subModel->update($id, $data);
            $message = 'Sub-page updated successfully.';
        } else {
            $this->subModel->insert($data);
            $id      = $this->subModel->getInsertID();
            $message = 'Sub-page created successfully.';
        }

        AuditLogger::log('Settings', $id ? 'subpage_updated' : 'subpage_created',
            $id, $name, "Sub-page '{$name}' saved under page #{$pageId}.");

        return $this->response->setJSON(['status' => true, 'message' => $message, 'subpage_id' => $id]);
    }

    /**
     * POST mws-developer-mode/delete-sub-page → delete a sub-page
     */
    public function DeleteSubPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id  = (int) $this->request->getPost('subpage_id');
        $sub = $this->subModel->find($id);

        if (! $sub)          return $this->jsonError('Sub-page not found.');
        if ($sub['is_core']) return $this->jsonError("'{$sub['sp_name']}' is a core sub-page and cannot be deleted.");

        $innerCount = \Config\Database::connect()
            ->table('pages_innersubpage')->where('subpage_id', $id)->countAllResults();

        if ($innerCount > 0) {
            return $this->jsonError("Cannot delete — this sub-page has {$innerCount} inner page(s). Remove them first.");
        }

        $this->subModel->delete($id);

        AuditLogger::log('Settings', 'subpage_deleted', $id,
            $sub['sp_name'], "Sub-page '{$sub['sp_name']}' deleted.");

        return $this->response->setJSON(['status' => true, 'message' => "Sub-page '{$sub['sp_name']}' deleted."]);
    }

    // =========================================================================
    //  PAGE BUILDER — INNER PAGE CRUD
    // =========================================================================

    /**
     * GET  mws-developer-mode/get-inner-page?spi_id=N  → single inner page for edit
     */
    public function GetInnerPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');
        $id    = (int) $this->request->getGet('spi_id');
        $inner = $this->innerModel->find($id);
        return $inner
            ? $this->response->setJSON(['status' => true, 'data' => $inner])
            : $this->jsonError('Inner page not found.');
    }

    /**
     * POST mws-developer-mode/save-inner-page → insert or update an inner page
     */
    public function SaveInnerPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id       = (int)  ($this->request->getPost('spi_id')       ?? 0);
        $subId    = (int)  ($this->request->getPost('subpage_id')   ?? 0);
        $name     = trim($this->request->getPost('spi_name')         ?? '');
        $url      = trim($this->request->getPost('spi_url')          ?? '');
        $title    = trim($this->request->getPost('spi_title')        ?? '');
        $icon     = trim($this->request->getPost('spi_image')        ?? '');
        $filterId = (int)  ($this->request->getPost('spi_filterid') ?? 0);
        $devMode  = $this->request->getPost('spi_developermode') === '1' ? '1' : '0';
        $status   = $this->request->getPost('spi_status')       === '1' ? '1' : '0';
        $price    = max(0, (int) ($this->request->getPost('module_price') ?? 0));
        $isCore   = (int) ($this->request->getPost('is_core') ?? 0);

        if (! $subId)       return $this->jsonError('Parent sub-page ID is required.');
        if (empty($name))   return $this->jsonError('Inner page name is required.');
        if (strlen($name) > 50) return $this->jsonError('Inner page name must be 50 characters or less.');

        $db = \Config\Database::connect();

        if ($url !== '') {
            $qry = $db->table('pages_innersubpage')->where('spi_url', $url)->where('subpage_id', $subId);
            if ($id) $qry->where('spi_id !=', $id);
            if ($qry->countAllResults()) {
                return $this->jsonError("URL '{$url}' already exists in this sub-section.");
            }
        }

        if ($filterId <= 0) {
            $row      = $db->table('pages_innersubpage')->where('subpage_id', $subId)->selectMax('spi_filterid', 'max_id')->get()->getRowArray();
            $filterId = (int) ($row['max_id'] ?? 0) + 1;
        }

        $data = [
            'subpage_id'        => $subId,
            'spi_name'          => $name,
            'spi_url'           => $url,
            'spi_title'         => $title ?: $name,
            'spi_image'         => $icon ?: '<i class="fa-solid fa-angles-right"></i>',
            'spi_filterid'      => $filterId,
            'spi_developermode' => $devMode,
            'spi_status'        => $status,
            'module_price'      => $price,
            'is_core'           => $isCore,
        ];

        if ($id) {
            $existing = $this->innerModel->find($id);
            if ($existing && $existing['is_core'] && ! $isCore) $data['is_core'] = 1;
            $this->innerModel->update($id, $data);
            $message = 'Inner page updated successfully.';
        } else {
            $this->innerModel->insert($data);
            $id      = $this->innerModel->getInsertID();
            $message = 'Inner page created successfully.';
        }

        AuditLogger::log('Settings', $id ? 'innerpage_updated' : 'innerpage_created',
            $id, $name, "Inner page '{$name}' saved under sub #{$subId}.");

        return $this->response->setJSON(['status' => true, 'message' => $message, 'spi_id' => $id]);
    }

    /**
     * POST mws-developer-mode/delete-inner-page → delete an inner page
     */
    public function DeleteInnerPage()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $id    = (int) $this->request->getPost('spi_id');
        $inner = $this->innerModel->find($id);

        if (! $inner)          return $this->jsonError('Inner page not found.');
        if ($inner['is_core']) return $this->jsonError("'{$inner['spi_name']}' is a core inner page and cannot be deleted.");

        $this->innerModel->delete($id);

        AuditLogger::log('Settings', 'innerpage_deleted', $id,
            $inner['spi_name'], "Inner page '{$inner['spi_name']}' deleted.");

        return $this->response->setJSON(['status' => true, 'message' => "'{$inner['spi_name']}' deleted."]);
    }

    // =========================================================================
    //  PAGE BUILDER — REORDER (drag-and-drop sort)
    // =========================================================================

    /**
     * POST mws-developer-mode/reorder-pages
     * Body: { type: "main"|"sub"|"inner", items: [{id:N, order:N}, ...] }
     */
    public function ReorderPages()
    {
        if (! $this->request->isAJAX()) return $this->jsonError('Invalid request.');

        $type  = $this->request->getPost('type')  ?? '';
        $items = $this->request->getPost('items') ?? [];

        if (! in_array($type, ['main', 'sub', 'inner'], true)) {
            return $this->jsonError('Invalid reorder type.');
        }
        if (empty($items) || ! is_array($items)) {
            return $this->jsonError('No items provided.');
        }

        $db = \Config\Database::connect();

        switch ($type) {
            case 'main':
                foreach ($items as $item) {
                    $db->table('pages_main')
                        ->where('page_id', (int) $item['id'])
                        ->update(['page_filterid' => (int) $item['order']]);
                }
                break;
            case 'sub':
                foreach ($items as $item) {
                    $db->table('pages_subpage')
                        ->where('subpage_id', (int) $item['id'])
                        ->update(['sp_filterid' => (int) $item['order']]);
                }
                break;
            case 'inner':
                foreach ($items as $item) {
                    $db->table('pages_innersubpage')
                        ->where('spi_id', (int) $item['id'])
                        ->update(['spi_filterid' => (int) $item['order']]);
                }
                break;
        }

        return $this->response->setJSON(['status' => true, 'message' => 'Order saved.']);
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function getSettings(): array
    {
        if ($this->_settings !== null) {
            return $this->_settings;
        }
        $this->_settings = $this->developerModel->getSettings();
        return $this->_settings;
    }

    private function clearLicenseCache(): void
    {
        $this->_settings = null;
        session()->remove(['_license_cache', '_license_cache_time', '_license_status', '_license_data']);
    }

    private function resolvePhone(array $student): string
    {
        return $student['whatsapp_num'] ?? $student['fath_num'] ?? $student['moth_num'] ?? '';
    }

    private function buildBirthdayMessage(array $student, array $schoolData): string
    {
        $name       = $student['student_name'] ?? 'Student';
        $fatherName = $student['father_name']  ?? '';
        $age        = (int) date('Y') - (int) substr($student['date_birth'] ?? '2010-01-01', 0, 4);
        $school     = $schoolData['schl_name'] ?? 'School';

        return "\xF0\x9F\x8E\x82 *Happy {$age}th Birthday, {$name}!*\n\n"
             . "Dear *{$fatherName}*,\n\n"
             . "Wishing your child a wonderful birthday filled with joy and laughter. "
             . "May this new year bring great achievements! \xF0\x9F\x8E\x89\n\n"
             . "_Warm wishes,_\n"
             . "*{$school}*";
    }

    private function buildBirthdayCardImage(array $student, array $schoolData, array $settings): string
    {
        $name   = $student['student_name'] ?? 'Student';
        $age    = (int) date('Y') - (int) substr($student['date_birth'] ?? '2010-01-01', 0, 4);
        $school = $schoolData['schl_name'] ?? 'School';

        $message = "\xF0\x9F\x8E\x82 Happy {$age}th Birthday, {$name}!\n\n"
                 . "Wishing you a wonderful day filled with joy and laughter.\n\n"
                 . "May all your dreams come true!\n\n"
                 . $school;

        return $this->buildMessageImage($message, $student, $schoolData, $settings, 'birthday');
    }

    private function buildMessageImage(
        string $message,
        array  $student,
        array  $schoolData,
        array  $settings,
        string $type = 'general'
    ): string {
        $W = 800;
        $H = 600;
        $img = imagecreatetruecolor($W, $H);

        $palettes = [
            'welcome'     => ['hdr' => [37,  211, 102], 'ftr' => [7,   94,  84]],
            'fee'         => ['hdr' => [79,   70, 229], 'ftr' => [55,  48, 163]],
            'withdrawal'  => ['hdr' => [234,  84,  85], 'ftr' => [180, 50,  50]],
            'readmission' => ['hdr' => [40,  199, 111], 'ftr' => [25, 135,  84]],
            'siblings'    => ['hdr' => [255, 159,  67], 'ftr' => [200, 110,  20]],
            'birthday'    => ['hdr' => [255, 107, 157], 'ftr' => [180,  50, 100]],
            'general'     => ['hdr' => [105, 108, 255], 'ftr' => [75,   70, 200]],
        ];
        $pal = $palettes[$type] ?? $palettes['general'];

        $white = imagecolorallocate($img, 255, 255, 255);
        imagefilledrectangle($img, 0, 0, $W, $H, $white);

        $hdrH = 120;
        $hdrC = imagecolorallocate($img, ...$pal['hdr']);
        imagefilledrectangle($img, 0, 0, $W, $hdrH, $hdrC);

        $lightC  = imagecolorallocatealpha($img, 255, 255, 255, 100);
        imagefilledellipse($img, $W - 40, 20, 160, 160, $lightC);
        $lightC2 = imagecolorallocatealpha($img, 255, 255, 255, 115);
        imagefilledellipse($img, 100, $hdrH + 20, 120, 120, $lightC2);

        $fontPath = FCPATH . 'public/assets/fonts/arial.ttf';
        $useTTF   = file_exists($fontPath);
        $whiteT   = imagecolorallocate($img, 255, 255, 255);
        $boldT    = imagecolorallocate($img, 30,  30,  60);
        $greyT    = imagecolorallocate($img, 100, 100, 120);

        $schoolName = $this->safeUtf8($schoolData['schl_name'] ?? 'School');
        if ($useTTF) {
            imagettftext($img, 20, 0, 30, 55,  $whiteT, $fontPath, $schoolName);
            imagettftext($img, 11, 0, 32, 80,  $whiteT, $fontPath, 'Student Management System');
        } else {
            imagestring($img, 5, 30, 40, $schoolName, $whiteT);
            imagestring($img, 3, 32, 65, 'Student Management System', $whiteT);
        }

        $typeLabels = [
            'welcome'     => 'WELCOME',
            'fee'         => 'FEE DETAILS',
            'withdrawal'  => 'WITHDRAWAL',
            'readmission' => 'RE-ADMISSION',
            'siblings'    => 'FAMILY FEES',
            'general'     => 'MESSAGE',
            'birthday'    => 'BIRTHDAY',
        ];
        $typeLabel = $typeLabels[$type] ?? strtoupper($type);
        $badgeC    = imagecolorallocatealpha($img, 255, 255, 255, 80);
        imagefilledrectangle($img, $W - 160, 20, $W - 20, 55, $badgeC);
        if ($useTTF) {
            imagettftext($img, 10, 0, $W - 155, 43, $whiteT, $fontPath, $typeLabel);
        } else {
            imagestring($img, 3, $W - 155, 30, $typeLabel, $whiteT);
        }

        $divC = imagecolorallocate($img, 230, 230, 240);
        imageline($img, 30, $hdrH + 20, $W - 30, $hdrH + 20, $divC);

        $infoY       = $hdrH + 35;
        $studentName = $this->safeUtf8($student['student_name'] ?? '');
        $fatherName  = $this->safeUtf8($student['father_name']  ?? '');
        $regNum      = $this->safeUtf8($student['reg_num']      ?? '');

        if ($useTTF) {
            imagettftext($img, 13, 0, 30, $infoY,      $boldT, $fontPath, $studentName);
            imagettftext($img, 10, 0, 30, $infoY + 20, $greyT, $fontPath,
                'Reg: ' . $regNum . '  |  Father: ' . $fatherName);
        } else {
            imagestring($img, 4, 30, $infoY - 10, $studentName, $boldT);
            imagestring($img, 3, 30, $infoY + 10, 'Reg: ' . $regNum, $greyT);
        }

        $bodyY   = $infoY + 55;
        $lineH   = 22;
        $lineLen = 85;
        $lines   = [];

        foreach (explode("\n", $message) as $para) {
            $para = preg_replace('/\*([^*]+)\*/', '$1', $para);
            $para = preg_replace('/_([^_]+)_/',   '$1', $para);
            $para = $this->safeUtf8(trim($para));
            if ($para === '') { $lines[] = ''; continue; }
            foreach (explode("\n", wordwrap($para, $lineLen, "\n", true)) as $wl) {
                $lines[] = $wl;
            }
        }

        $maxLines = (int) (($H - $bodyY - 80) / $lineH);
        foreach (array_slice($lines, 0, $maxLines) as $i => $line) {
            $yPos = $bodyY + ($i * $lineH);
            if ($yPos > $H - 90) break;
            if ($useTTF) {
                imagettftext($img, 11, 0, 35, $yPos, $boldT, $fontPath, $line);
            } else {
                imagestring($img, 3, 35, $yPos - 10, $line, $boldT);
            }
        }

        $ftrH   = 55;
        $ftrC   = imagecolorallocate($img, ...$pal['ftr']);
        imagefilledrectangle($img, 0, $H - $ftrH, $W, $H, $ftrC);

        $phone  = $schoolData['schl_cont_primary'] ?? '';
        $ftrTxt = $this->safeUtf8($schoolName . ($phone ? '  |  ' . $phone : ''));
        if ($useTTF) {
            imagettftext($img, 10, 0, 25, $H - $ftrH + 23, $whiteT, $fontPath, $ftrTxt);
        } else {
            imagestring($img, 3, 25, $H - $ftrH + 15, $ftrTxt, $whiteT);
        }

        ob_start();
        imagepng($img);
        $raw = ob_get_clean();
        imagedestroy($img);

        return 'data:image/png;base64,' . base64_encode($raw);
    }

    private function safeUtf8(string $str): string
    {
        $str = mb_convert_encoding($str, 'UTF-8', 'UTF-8');
        $str = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{007E}\x{00A0}-\x{FFFD}]/u', '', $str);
        return $str ?? '';
    }

    /**
     * Accept raw class string "ti tabler-home" or full HTML "<i class="..."></i>"
     * Returns a complete <i> tag for storage in img_path column.
     */
    private function buildIconHtml(string $raw): string
    {
        $raw = trim($raw);
        if (empty($raw))                    return '<i class="ti tabler-apps"></i>';
        if (strpos($raw, '<') !== false)    return $raw;
        return '<i class="' . esc($raw) . '"></i>';
    }

    private function jsonError(string $msg)
    {
        return $this->response->setJSON(['status' => false, 'message' => $msg]);
    }
}