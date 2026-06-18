<?php // main page
use App\Models\MainPagesModel;
use App\Services\FeatureFlagService;
use App\Models\DashboardModel;

$this->mainPagesModel = new MainPagesModel();
$pages = $this->mainPagesModel->getPages();

// Deduplicate pages by page_id (primary key)
$seenIds = [];
$pages = array_values(array_filter($pages, function($page) use (&$seenIds) {
    $id = $page['page_id'] ?? null;
    if ($id === null) return true; // Keep pages with no ID
    if (in_array($id, $seenIds, true)) return false;
    $seenIds[] = $id;
    return true;
}));

// FeatureFlagService: silently remove pages whose module is disabled for this tenant
// Developer role bypasses this automatically (always returns true)
$pages = FeatureFlagService::filterPages($pages);

// -- Get school info for sidebar branding --
$dashboardModel = new DashboardModel();
$school = $dashboardModel->getSchoolInfo();
$_schoolName = $school['schl_name'] ?? 'School Management System';
$_schoolLogo = $school['schl_logo'] ?? '';

 // sub page query
use App\Models\SubPagesModel; 
$this->mainSubPagesModel = new SubPagesModel();
 // inner sub page query
use App\Models\InnerSubPagesModel; 
$this->innerPagesModel = new InnerSubPagesModel();
?>
<!-- left side Menu -->
        <aside id="layout-menu" class="layout-menu menu-vertical menu">
          <div class="app-brand demo ">
            <a href="<?=base_url('mws-dashboard');?>" class="app-brand-link">
              <?php if ($_schoolLogo && file_exists(ROOTPATH . 'public/uploads/school/' . $_schoolLogo)): ?>
              <span class="app-brand-logo demo">
                <img src="<?= base_url('public/uploads/school/' . $_schoolLogo) ?>"
                     alt="<?= esc($_schoolName) ?>" class="sidebar-logo-img" />
              </span>
              <?php else: ?>
              <span class="sidebar-logo-fallback">
                <?php
                $_words = array_filter(explode(' ', $_schoolName));
                $_initials = '';
                foreach ($_words as $_w) {
                    $_initials .= mb_strtoupper(mb_substr($_w, 0, 1));
                    if (mb_strlen($_initials) >= 2) break;
                }
                ?>
                <span class="sidebar-logo-text"><?= esc($_initials ?: 'SM') ?></span>
              </span>
              <?php endif ?>
              <span class="app-brand-text demo menu-text fw-bold ms-3 sidebar-brand-name">
                <?= esc(mb_substr($_schoolName, 0, 20)) ?>
              </span>
            </a>

            <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large ms-auto">
              <i class="icon-base ti menu-toggle-icon d-none d-xl-block"></i>
              <i class="icon-base ti tabler-x d-block d-xl-none"></i>
            </a>
          </div>

          <div class="menu-inner-shadow"></div>
			
			<ul class="menu-inner py-1">
<?php if(!empty($pages)): 
				// ── Current page detection ────────────────────────────────────────────
				// end($segments) only returns the LAST segment (e.g. 'shifts' from
				// 'mws-master-data/shifts'), which never matches a stored spi_url like
				// 'mws-master-data/shifts'. We must compare against the full joined path.
				$uri = service('uri');
				$segments = $uri->getSegments();
				// Full path: 'mws-master-data/shifts', 'mws-add-section', etc.
				$currentPage = implode('/', $segments);
				// Also keep the last segment for single-segment URL fallback
				$lastSegment = end($segments) ?: '';
				?>

    <?php foreach($pages as $page):

        // Hide developer_mode pages from non-developers
        if ($page['developer_mode'] === '1' && ! is_developer()) continue;

        // Determine if the link should be active
        // Compare against full path first, then last segment (for simple single-segment pages)
        $isActive = (esc($page['page_url']) === $currentPage || esc($page['page_url']) === $lastSegment) ? "active open" : "";
        // Determine href
        $HrfLink = !empty(esc($page['page_url'])) ? base_url(esc($page['page_url'])) : "javascript:void(0)";

        // Get subpages
        $SubPageQry = $this->mainSubPagesModel->getSubPages(esc($page['page_id']));
        $hasSubPages = !empty($SubPageQry);
		
   // CHECK IF ANY SUBPAGE IS ACTIVE
        if ($hasSubPages) {
            foreach ($SubPageQry as $SubPage) {
                $spUrl = esc($SubPage['sp_url']);
                if ($spUrl === $currentPage || $spUrl === $lastSegment) {
                    $isActive = 'active open'; // FORCE PARENT ACTIVE
                    break;
                }
				// inner page
		$InnerSubPageQry = $this->innerPagesModel->getInnerSubPages(esc($SubPage['subpage_id']));
        $hasInnerSubPages = !empty($InnerSubPageQry);	
		if($hasInnerSubPages){
			foreach($InnerSubPageQry as $inrqr){
				$inrUrl = esc($inrqr['spi_url']);
				if ($inrUrl === $currentPage || $inrUrl === $lastSegment) {
                    $isActive = 'active open'; // FORCE PARENT ACTIVE
                    break;
                }
				
			}
			
		}
					
            }
        }
				
    ?>
        <!-- Main menu item -->
        <li class="menu-item <?= $isActive; ?>">
            <a href="<?= $hasSubPages ? 'javascript:void(0)' : $HrfLink; ?>" 
               class="menu-link <?= $hasSubPages ? 'menu-toggle' : ''; ?>">
               <?= $page['img_path']; ?> 
               <div data-i18n="<?= esc($page['page_name']); ?>"><?= esc($page['page_name']); ?></div>
            </a>

            <?php 
			if($hasSubPages): ?>
                <!-- Submenu -->
                <ul class="menu-sub">
                    <?php foreach($SubPageQry as $SubPage):
                         // Hide developer-only sub-pages from non-developers
                         if ($SubPage['sp_developermode'] === '1' && ! is_developer()) continue;
                        $subActive = (esc($SubPage['sp_url']) === $currentPage || esc($SubPage['sp_url']) === $lastSegment) ? 'active open' : '';
					
			        // Get subpages
        $InnerSubPageQry = $this->innerPagesModel->getInnerSubPages(esc($SubPage['subpage_id']));
        $hasInnerSubPages = !empty($InnerSubPageQry);
		
   // CHECK IF ANY inner SUBPAGE IS ACTIVE
        if ($hasInnerSubPages) {
            foreach ($InnerSubPageQry as $inrSubPage) {
                $inrUrl = esc($inrSubPage['spi_url']);
                if ($inrUrl === $currentPage || $inrUrl === $lastSegment) {
                    $subActive = 'active open'; //  FORCE PARENT ACTIVE
                    break;
                }
            }
        }		
					$InnerToggleCls = ($hasInnerSubPages) ? 'menu-toggle' : '';
                    ?>
                        <li class="menu-item <?=$subActive;?>">
                            <?= anchor(
                                    base_url(esc($SubPage['sp_url'])),
                                    '<div data-i18n="'.esc($SubPage['sp_name']).'">'.esc($SubPage['sp_name']).'</div>',
                                    ['class' => 'menu-link '.$InnerToggleCls]
                                ); ?>
							
							<?php if($hasInnerSubPages):?>
							<ul class="menu-sub">
						<?php 
							// inner sub page
							foreach($InnerSubPageQry as $InnerQry):
			$innerActive = (esc($InnerQry['spi_url']) === $currentPage || esc($InnerQry['spi_url']) === $lastSegment) ? 'active open' : '';
							?>	
						 <li class="menu-item <?=$innerActive;?>">
							 
							 <?= anchor(
                                    base_url(esc($InnerQry['spi_url'])),
                                    '<div data-i18n="'.esc($InnerQry['spi_name']).'">'.esc($InnerQry['spi_name']).'</div>',
                                    ['class' => 'menu-link ']
                                ); ?>
						</li> 
							<?php endforeach;?>	
								
					 </ul>	 
					<?php endif; // inner subpage?>		
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </li>

    <?php endforeach; ?>

<?php else: ?>
    <li class="menu-item text-center text-muted">
        No menu available
    </li>
<?php endif; ?>
</ul>
        </aside>
		<!-- icon for left side hide or show -->
        <div class="menu-mobile-toggler d-xl-none rounded-1">
          <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary p-2 rounded-1">
            <i class="ti tabler-menu icon-base"></i>
            <i class="ti tabler-chevron-right icon-base"></i>
          </a>
        </div>
        <style>
.sidebar-logo-img {
    width: 36px;
    height: 36px;
    object-fit: contain;
    border-radius: 8px;
    border: 2px solid rgba(115,103,240,.15);
    transition: transform .2s ease;
}
.sidebar-logo-img:hover {
    transform: scale(1.05);
}
.sidebar-logo-fallback {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: linear-gradient(135deg, #7367f0, #5b50d6);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 3px 10px rgba(115,103,240,.3);
    transition: transform .2s ease, box-shadow .2s ease;
}
.sidebar-logo-fallback:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 14px rgba(115,103,240,.4);
}
.sidebar-logo-text {
    color: #fff;
    font-size: .78rem;
    font-weight: 800;
    letter-spacing: .5px;
}
.sidebar-brand-name {
    font-size: .88rem;
    letter-spacing: -.2px;
    color: #2e2b4a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 130px;
}
</style>
<!-- / end left side Menu -->