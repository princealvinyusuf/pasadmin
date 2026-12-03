<?php require_once __DIR__ . '/access_helper.php'; ?>
<?php
    // Determine context and robust app base path from URL-like server vars.
    $rawContextPath = (string)($_SERVER['REQUEST_URI'] ?? ($_SERVER['PHP_SELF'] ?? ($_SERVER['SCRIPT_NAME'] ?? '')));
    $isAsmenContext = strpos($rawContextPath, '/asmen_feature/') !== false;
    $isJejaringContext = strpos($rawContextPath, '/jejaring/') !== false;
    $isBackupContext = strpos($rawContextPath, '/backup/') !== false;
    $isSubdirContext = ($isAsmenContext || $isJejaringContext || $isBackupContext);

    $appBaseUrl = '/pasadmin/';
    $candidateVars = [
        $_SERVER['REQUEST_URI'] ?? '',
        $_SERVER['PHP_SELF'] ?? '',
        $_SERVER['SCRIPT_NAME'] ?? '',
    ];
    foreach ($candidateVars as $candidate) {
        $path = parse_url((string)$candidate, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            continue;
        }
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        foreach ($segments as $segment) {
            if (strcasecmp($segment, 'pasadmin') === 0) {
                $appBaseUrl = '/' . $segment . '/';
                break 2;
            }
        }
    }

    // Absolute prefixes
    $rootUrl = $appBaseUrl; // e.g., /pasadmin/
    $asmenUrl = $appBaseUrl . 'asmen_feature/';
    $jejaringUrl = $appBaseUrl . 'jejaring/';
    // Back-compat variables used below
    $rootPrefix = $rootUrl;
    $asmenPrefix = $asmenUrl;
    $jejaringPrefix = $jejaringUrl;
?>
<?php // Ensure favicon is set on pages that include the navbar ?>
<link rel="icon" href="https://paskerid.kemnaker.go.id/images/services/logo.png" type="image/png">
<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-VVRKTYE9YB"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', 'G-VVRKTYE9YB');
</script>
<!-- Navigation Bar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?php echo isset($rootPrefix) ? $rootPrefix : ''; ?>index.php">
            <img src="https://paskerid.kemnaker.go.id/images/services/logo.png" alt="Logo" style="height:24px; width:auto;" class="me-2">
            Job Admin
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
<?php
    $canDashKebutuhan = current_user_can('view_dashboard_kebutuhan_tk');
    $canDashPersediaan = current_user_can('view_dashboard_persediaan_tk');
    $canDashBlk = current_user_can('view_dashboard_blk');
    $canDashIntegrasiKarirhubMitra = current_user_can('view_dashboard_integrasi_karirhub_mitra');
    $canDashIntegrasiKarirhubPemda = current_user_can('view_dashboard_integrasi_karirhub_pemda');
    $canDashPengembanganEkosistem = current_user_can('karirhub_employer_prototype_dashboard_pengembangan_view');
    $canManageSettings = current_user_can('manage_settings');
    $canChart = current_user_can('settings_chart_manage');
    $canContribution = current_user_can('settings_contribution_manage');
    $canInformation = current_user_can('settings_information_manage');
    $canNews = current_user_can('settings_news_manage');
    $canServices = current_user_can('settings_services_manage');
    $canStatistics = current_user_can('settings_statistics_manage');
    $canTestimonials = current_user_can('settings_testimonials_manage');
    $canTopList = current_user_can('settings_top_list_manage');
    $canTopicData = current_user_can('settings_topic_data_manage');
    $canAgenda = current_user_can('settings_agenda_manage');
    $canJobFair = current_user_can('settings_job_fair_manage');
    $canVirtualKarir = current_user_can('settings_virtual_karir_service_manage');
    $canMitraKerja = current_user_can('settings_mitra_kerja_manage');
    $canIntegrasiKarirhubMitraSettings = current_user_can('settings_integrasi_karirhub_mitra_manage');
    $canIntegrasiKarirhubPemdaSettings = current_user_can('settings_integrasi_karirhub_pemda_manage');
    $canPartnershipType = current_user_can('settings_partnership_type_manage');
    $canMitraSubmission = current_user_can('settings_mitra_submission_manage');
    $canProgramKemitraan = current_user_can('program_kemitraan_manage');
    $canProgramKemitraanCertificate = current_user_can('program_kemitraan_certificate_manage');
    $canKemitraanBooked = current_user_can('settings_kemitraan_booked_manage');
    $canPaskerRoom = current_user_can('settings_pasker_room_manage');
    $canWalkinLocationSettings = current_user_can('settings_walkin_location_manage') || $canPaskerRoom;
    $canPaskerFacilitySettings = current_user_can('settings_pasker_facility_manage') || $canPaskerRoom;
    $canWalkinGallery = current_user_can('walkin_gallery_manage') || current_user_can('manage_settings');
    $canPartnerCompany = current_user_can('partner_company_manage') || current_user_can('manage_settings');
    $canDatabaseContact = current_user_can('settings_database_contact_manage');
    $canIframe = current_user_can('settings_iframe_manage');
    $canRegistrasiKehadiran = current_user_can('registrasi_kehadiran_manage');
    $canSplitScreen = current_user_can('split_screen_access') || $canManageSettings;
    $canOUI = current_user_can('oui_access') || $canManageSettings;
    $canAuditTrails = current_user_can('view_audit_trails');
    $canAccessControl = current_user_can('manage_access_control');
    $canBroadcast = current_user_can('use_broadcast');
    $canEmailNotification = current_user_can('use_email_notification');
    $canExtensions = current_user_can('view_extensions');
    $canUpdatePackage = current_user_can('update_package_view') || $canManageSettings;
    $canApiKeys = current_user_can('manage_api_keys');
    $canPaskerConnectApiManage = current_user_can('pasker_connect_api_manage') || $canManageSettings;
    $canMaintenanceMessage = current_user_can('settings_maintenance_message_manage');
    $canHomePopup = current_user_can('settings_home_popup_manage');
    $canResetDemoAccKarirhub = current_user_can('reset_demo_acc_karirhub_manage');
    $canAsmenDashboard = current_user_can('asmen_view_dashboard');
    $canAsmenAssets = current_user_can('asmen_manage_assets');
    $canAsmenServices = current_user_can('asmen_view_services');
    $canAsmenCalendar = current_user_can('asmen_view_calendar');
    $canAsmenQR = current_user_can('asmen_use_qr') || $canAsmenAssets;
    $canKemitraanMonitoring = current_user_can('kemitraan_monitoring_manage') || $canManageSettings;

    // Show Dashboard if user can view any dashboard or manage settings
    $hasDashboard = ($canDashKebutuhan || $canDashPersediaan || $canDashBlk || $canDashIntegrasiKarirhubMitra || $canDashIntegrasiKarirhubPemda || $canDashPengembanganEkosistem || $canKemitraanMonitoring || current_user_can('manage_settings'));
    $hasBlk = ($canDashBlk || $canManageSettings);
    
    $hasApiKeys = ($canManageSettings || $canApiKeys || $canPaskerConnectApiManage);
    $hasSettings = ($canManageSettings || $canChart || $canContribution || $canInformation || $canNews || $canServices || $canStatistics || $canTestimonials || $canTopList || $canTopicData || $canAgenda || $canJobFair || $canVirtualKarir || $canMitraKerja || $canIntegrasiKarirhubMitraSettings || $canIntegrasiKarirhubPemdaSettings || $canAccessControl || $canBroadcast || $canEmailNotification || $canIframe || $canAuditTrails || $canMaintenanceMessage || $canHomePopup || $canResetDemoAccKarirhub || $canUpdatePackage || $hasApiKeys);
    $canCareerBoostDay = current_user_can('career_boost_day_manage') || $canManageSettings;
    $canCareerBoostDayPic = current_user_can('career_boost_day_pic_manage') || $canManageSettings;
    $canCareerBoostDayBooked = current_user_can('career_boost_day_booked_view') || $canManageSettings;
    $canCareerBoostDayTestimonial = current_user_can('career_boost_day_testimonial_manage') || $canCareerBoostDay || $canManageSettings;
    $canCareerBoostDayAttendance = $canCareerBoostDay;
    $canCareerBoostDayAccess = $canCareerBoostDay;
    $canFormHasilKonseling = current_user_can('form_hasil_konseling_manage') || $canManageSettings;
    $canMiniJobi = current_user_can('settings_minijobi_manage') || $canManageSettings;
    $canCareerBoostDaySlot = $canCareerBoostDay; // same permission
    $canWalkinSurvey = current_user_can('walkin_survey_manage') || $canManageSettings;
    $canCompanyEvaluationSurvey = current_user_can('company_evaluation_survey_manage') || $canManageSettings;
    $canKlinikPemberiKerja = current_user_can('klinik_pemberi_kerja_manage') || $canManageSettings;
    $canLaporLoker = current_user_can('lapor_loker_manage') || $canManageSettings;
    $canGrabEmail = current_user_can('grab_email_manage') || $canManageSettings;
    $canPaskerDrive = current_user_can('pasker_drive_manage') || $canManageSettings;
    $canKhProtoGlobal = current_user_can('karirhub_employer_prototype_view') || $canManageSettings;
    $canKhProtoDashboardWllp = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_dashboard_wllp_view');
    $canKhProtoDashboardWllpAdmin = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_dashboard_wllp_admin_view');
    $canKhProtoJobPosted = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_job_posted_view');
    $canKhProtoBuktiLapor = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_bukti_lapor_view');
    $canKhProtoPelaporan = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_pelaporan_lowongan_view');
    $canKhProtoStatusKeterisian = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_status_keterisian_view');
    $canKhProtoPaskerConnect = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_pasker_connect_view');
    $canKhProtoLaporLoker = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_lapor_loker_view');
    $canKhProtoEmployerDetailLowongan = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_employer_detail_lowongan_view');
    $canKhProtoEmployerProfilPemberiKerja = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_employer_profil_pemberi_kerja_view');
    // Keep access permission intact, but hide this menu entry from navbar.
    $showKhProtoEmployerProfilPemberiKerjaMenu = false;
    $canKhProtoEmployerProfilPemberiKerjaMenu = $canKhProtoEmployerProfilPemberiKerja && $showKhProtoEmployerProfilPemberiKerjaMenu;
    $canKhProtoMonitoringLaporan = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_monitoring_laporan_view');
    $canKhProtoEws = $canKhProtoGlobal || current_user_can('karirhub_employer_prototype_ews_view');
    $canJossV3Prototype = $canKhProtoGlobal || current_user_can('joss_v3_prototype_view');
    $canAdminReviewLaporanPrototype = current_user_can('admin_review_laporan_prototype_view') || $canManageSettings;
    $hasSettings = $hasSettings || $canKhProtoEws;
    $canKarirhubEmployerPrototype = (
        $canKhProtoDashboardWllp
        || $canKhProtoDashboardWllpAdmin
        || $canKhProtoJobPosted
        || $canKhProtoBuktiLapor
        || $canKhProtoPelaporan
        || $canKhProtoStatusKeterisian
        || $canKhProtoPaskerConnect
        || $canKhProtoLaporLoker
        || $canKhProtoEmployerDetailLowongan
        || $canKhProtoEmployerProfilPemberiKerjaMenu
        || $canKhProtoMonitoringLaporan
        || $canJossV3Prototype
        || $canAdminReviewLaporanPrototype
    );

    $hasLayanan = (
        $canManageSettings ||
        $canMitraKerja ||
        $canPartnershipType ||
        $canMitraSubmission ||
        $canProgramKemitraan ||
        $canKemitraanBooked ||
        $canPaskerRoom ||
        $canWalkinLocationSettings ||
        $canPaskerFacilitySettings ||
        $canCareerBoostDay ||
        $canCareerBoostDayPic ||
        $canCareerBoostDayBooked ||
        $canCareerBoostDayAttendance ||
        $canFormHasilKonseling ||
        $canMiniJobi
        || $canLaporLoker
        || $canWalkinSurvey
        || $canCompanyEvaluationSurvey
        || $canKlinikPemberiKerja
        || $canGrabEmail
        || $canPartnerCompany
    );
    $canJejaringTahapan = current_user_can('jejaring_tahapan_manage');
    $hasJejaring = ($canManageSettings || $canDatabaseContact || $canJejaringTahapan || $canProgramKemitraan || $canProgramKemitraanCertificate);
    $hasAsmen = ($canAsmenDashboard || $canAsmenAssets || $canAsmenServices || $canAsmenCalendar || $canAsmenQR);
    $hasExtensionsMenu = ($canExtensions || $canManageSettings || $canRegistrasiKehadiran || $canSplitScreen || $canPaskerDrive || $canOUI);
    // Naker Award flags
    $canNakerAssessment = current_user_can('naker_award_manage_assessment');
    $canNakerStage1 = current_user_can('naker_award_view_stage1') || $canNakerAssessment || $canManageSettings;
    $canNakerSecond = current_user_can('naker_award_manage_second') || $canManageSettings;
    $canNakerStage2 = current_user_can('naker_award_view_stage2') || $canNakerSecond || $canManageSettings;
    $canNakerThird = current_user_can('naker_award_manage_third') || $canManageSettings;
    $canNakerVerify = current_user_can('naker_award_verify') || $canManageSettings;
    $canNakerFinal = current_user_can('naker_award_final_nominees') || $canManageSettings;
    $hasNakerAward = (
        $canNakerAssessment ||
        $canNakerStage1 ||
        $canNakerSecond ||
        $canNakerStage2 ||
        $canNakerThird ||
        $canNakerVerify ||
        $canNakerFinal ||
        $canManageSettings
    );
    // Job Portal Awards flags
    $canJpaDashboard = current_user_can('job_portal_award_view');
    $canJpaConfig = current_user_can('job_portal_award_manage_config');
    $canJpaData = current_user_can('job_portal_award_manage_data');
    $canJpaEligibility = current_user_can('job_portal_award_review_eligibility');
    $canJpaScores = current_user_can('job_portal_award_view_scores') || current_user_can('job_portal_award_recalculate');
    $canJpaCommittee = current_user_can('job_portal_award_committee');
    $canJpaRanking = current_user_can('job_portal_award_approve_winners') || current_user_can('job_portal_award_view_scores');
    $canJpaAuditExport = current_user_can('job_portal_award_view_audit') || current_user_can('job_portal_award_export');
    $hasJobPortalAwards = (
        $canJpaDashboard || $canJpaConfig || $canJpaData || $canJpaEligibility ||
        $canJpaScores || $canJpaCommittee || $canJpaRanking || $canJpaAuditExport
    );
?>
<?php // context already computed above ?>
            <ul class="navbar-nav ms-auto">
                <?php if ($hasDashboard): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="dashboardDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Dashboard
                        </a>
                    <ul class="dropdown-menu" aria-labelledby="dashboardDropdown">
                            
                            
                        <li><hr class="dropdown-divider"></li>
                            <?php if ($canDashKebutuhan || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_kebutuhan_tenaga_kerja">Dashboard Kebutuhan Tenaga Kerja</a></li><?php endif; ?>
                            <?php if ($canDashPersediaan || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_persediaan_tenaga_kerja">Dashboard Persediaan Tenaga Kerja</a></li><?php endif; ?>
                            <?php if ($canDashBlk || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_blk">Dashboard BLK</a></li><?php endif; ?>
                            <?php if ($canDashIntegrasiKarirhubMitra || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_monitoring_integrasi_karirhub_mitra">Dashboard Monitoring Integrasi Karirhub x Mitra</a></li><?php endif; ?>
                            <?php if ($canDashIntegrasiKarirhubPemda || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_monitoring_integrasi_karirhub_pemda">Dashboard Monitoring Integrasi Karirhub x Pemda</a></li><?php endif; ?>
                            <?php if ($canDashIntegrasiKarirhubMitra || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_monitoring_admin_dinas_karirhub">Dashboard Monitoring Admin Dinas Karirhub</a></li><?php endif; ?>
                            <?php if ($canDashPengembanganEkosistem || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>karirhub_employer_prototype_dashboard_pengembangan">Dashboard Pengembangan Ekosistem</a></li><?php endif; ?>
                            <?php if ($canKemitraanMonitoring): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>kemitraan_monitoring_evaluasi">Dashboard Monitoring &amp; Evaluasi Kemitraan Pusat Pasar Kerja</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasBlk): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="blkDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        BLK
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="blkDropdown">
                        <li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_blk">Dashboard Visualisasi BLK</a></li>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasJejaring): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="jejaringDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Jejaring
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="jejaringDropdown">
                        <?php if ($canManageSettings || $canDatabaseContact): ?><li><a class="dropdown-item" href="<?php echo $jejaringUrl; ?>database_contact">Database Contact</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canJejaringTahapan): ?><li><a class="dropdown-item" href="<?php echo $jejaringUrl; ?>tahapan/index">Tahapan Kerjasama</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canProgramKemitraan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>program_kemitraan_submission">Program Kemitraan Submission</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canProgramKemitraan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>program_kemitraan_evaluasi">Program Kemitraan Form Evaluasi</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canProgramKemitraan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>program_kemitraan_dashboard_analisis_hasil">Dashboard Analisis Hasil Kegiatan dan Rencana Tindak lanjut</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canProgramKemitraan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>program_kemitraan_evaluation_activity_settings">Program Kemitraan Master Nama Kegiatan</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canProgramKemitraanCertificate): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>program_kemitraan_certificate_settings">Program Kemitraan Sertifikat Settings</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasSettings): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Settings
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="settingsDropdown">
                        <?php if ($canManageSettings || $canChart): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>chart_settings">Chart Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canContribution): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>contribution_settings">Contribution Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canInformation): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>information_settings">Information Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canNews): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>news_settings">News Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canServices): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>services_settings">Services Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canStatistics): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>statistics_settings">Statistics Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canTestimonials): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>testimonials_settings">Testimonial Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canTopList): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>top_list_settings">Top List Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canTopicData): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>topic_data_settings">Topic Data Settings</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings || $canAgenda): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>agenda_settings">Agenda Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canJobFair): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_fair_settings">Job Fair Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canVirtualKarir): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>virtual_karir_service_settings">Virtual Karir Service Settings</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings || current_user_can('view_db_sessions')): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>active_db_sessions">Active DB Sessions</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings || $canMitraKerja): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>mitra_kerja_settings">Mitra Kerja Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIntegrasiKarirhubMitraSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_monitoring_integrasi_karirhub_mitra_settings">Monitoring Integrasi Karirhub x Mitra Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIntegrasiKarirhubPemdaSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>dashboard_monitoring_integrasi_karirhub_pemda_settings">Monitoring Integrasi Karirhub x Pemda Settings</a></li><?php endif; ?>
                        <?php if ($canKhProtoEws): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>karirhub_employer_prototype_dashboard_ews"><i class="bi bi-shield-exclamation me-1"></i>EWS</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings || $canAccessControl): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>access_control">Access Control</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canAuditTrails): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>audit_trails">Audit Trails</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings || $canBroadcast): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>broadcast">Broadcast</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canEmailNotification): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>email_notification">Email Notification</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>karirhub_ads_settings">KarirHub Ads Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>split_screen_settings">Split Screen Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIframe): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>iframe_settings">iFrame Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIframe): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>iframe/karirhub_iframe1">Karirhub iFrame 1</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIframe): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>iframe/karirhub_iframe2">Karirhub iFrame 2</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canIframe): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>iframe/karirhub_iframe3">Karirhub iFrame 3</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canMaintenanceMessage): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>maintenance_message_settings">Maintenance Message Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canHomePopup): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>home_popup_settings">Home Popup Settings</a></li><?php endif; ?>
                        <?php if ($canResetDemoAccKarirhub): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>reset_demo_acc_karirhub">Reset Demo Acc Karirhub</a></li><?php endif; ?>
                        <?php if ($hasApiKeys): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">API Key</h6></li>
                        <?php if ($canManageSettings || $canApiKeys): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>api_keys">API Key Job Seekers</a></li><?php endif; ?>
                        <?php if ($canPaskerConnectApiManage): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>pasker_connect_api_clients">Pasker Connect API Clients</a></li><?php endif; ?>
                        <?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>cron_settings">Other Settings</a></li><?php endif; ?>
                        <?php if ($canUpdatePackage): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>update_package">Update Package</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if (current_user_is_super_admin()): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>backup/">Backup</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasLayanan): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="layananDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Layanan
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="layananDropdown">
                        <?php if ($canManageSettings || $canPartnershipType): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>partnership_type_settings">Partnership Type Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canMitraSubmission): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>kemitraan_submission">Mitra Kerja Submission</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canKemitraanBooked): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>kemitraan_booked">Kemitraan Booked</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canWalkinLocationSettings): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_location_settings">Walk-in Location Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canPaskerRoom): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>pasker_room_settings">Pasker Room Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canPaskerFacilitySettings): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>pasker_facility_settings">Pasker Facility Settings</a></li><?php endif; ?>
                        <?php if ($canMiniJobi): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>mini_jobi_jobs">miniJobi Jobs</a></li><?php endif; ?>
                        <?php if (($canManageSettings || $canPaskerRoom) && ($canCareerBoostDay || $canCareerBoostDayAccess || $canCareerBoostDayPic || $canCareerBoostDayBooked || $canFormHasilKonseling || $canWalkinGallery)): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                        <?php if ($canCareerBoostDay): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday">Career Boost Day</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDayAccess): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_access_settings">Career Boost Day Access</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDaySlot): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_slot">Career Boost Day Jadwal</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDayPic): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_pic">Career Boost Day PIC</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDayBooked): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_booked">Career Boost Day Booked</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDayAttendance): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_attendance">Career Boost Day Konfirmasi Kehadiran</a></li><?php endif; ?>
                        <?php if ($canCareerBoostDayTestimonial): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>career_boostday_testimonial">Career Boost Day Testimonial</a></li><?php endif; ?>
                        <?php if ($canFormHasilKonseling): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>form_hasil_konseling">Form Hasil Konseling</a></li><?php endif; ?>
                        <?php if ($canFormHasilKonseling && $canWalkinSurvey): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                        <?php if ($canWalkinSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_survey_initiator_settings">Walk-in Survey Initiators</a></li><?php endif; ?>
                        <?php if ($canWalkinSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_survey_company_settings">Walk-in Survey Companies</a></li><?php endif; ?>
                        <?php if ($canWalkinSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_survey_responses">Walk-in Survey Responses</a></li><?php endif; ?>
                        <?php if ($canWalkinSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_survey_statistics">Walk-in Survey Statistik</a></li><?php endif; ?>
                        <?php if ($canWalkinSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_survey_access_settings">Walk-in Survey Access</a></li><?php endif; ?>
                        <?php if ($canCompanyEvaluationSurvey): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>company_evaluation_surveys"><i class="bi bi-building-check me-1"></i>Survei Evaluasi Perusahaan</a></li><?php endif; ?>
                        <?php if ($canKlinikPemberiKerja): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>klinik_pemberi_kerja"><i class="bi bi-buildings me-1"></i>Karirhub HR Clinic</a></li><?php endif; ?>
                        <?php if ($canLaporLoker): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>lapor_loker_reports"><i class="bi bi-flag me-1"></i>Lapor Loker Reports</a></li><?php endif; ?>
                        <?php if ($canGrabEmail): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>grab_email"><i class="bi bi-envelope-paper me-1"></i>Grab Email</a></li><?php endif; ?>
                        <?php if ($canMitraSubmission || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_form_access_settings">Walk-in Form Access</a></li><?php endif; ?>
                        <?php if ($canWalkinGallery || $canPartnerCompany): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                        <?php if ($canWalkinGallery): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>walkin_gallery"><i class="bi bi-images me-1"></i>Walk-in Gallery</a></li><?php endif; ?>
                        <?php if ($canPartnerCompany): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>partner_company_settings"><i class="bi bi-buildings me-1"></i>Perusahaan Mitra</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($canKarirhubEmployerPrototype): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="karirhubEmployerPrototypeDropdown" role="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        Karirhub Prototype
                    </a>
                    <ul class="dropdown-menu kh-proto-navbar-menu" aria-labelledby="karirhubEmployerPrototypeDropdown">
                        <?php if ($canKhProtoDashboardWllp || $canKhProtoDashboardWllpAdmin || $canKhProtoJobPosted || $canKhProtoBuktiLapor || $canKhProtoPelaporan || $canKhProtoStatusKeterisian || $canKhProtoPaskerConnect): ?>
                        <li><h6 class="dropdown-header">WLLP Prototype</h6></li>
                        <?php endif; ?>
                        <?php if ($canKhProtoDashboardWllp): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_dashboard_wllp"><i class="bi bi-speedometer2 me-1"></i>Dashboard WLLP</a></li><?php endif; ?>
                        <?php if ($canKhProtoDashboardWllpAdmin): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_dashboard_wllp_admin"><i class="bi bi-bar-chart-line me-1"></i>Dashboard WLLP Admin</a></li><?php endif; ?>
                        <?php if ($canKhProtoBuktiLapor): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_bukti_lapor"><i class="bi bi-file-earmark-check me-1"></i>Bukti Lapor</a></li><?php endif; ?>
                        <?php if ($canKhProtoJobPosted || $canKhProtoPelaporan): ?>
                        <li class="dropstart">
                            <button class="dropdown-item kh-navbar-submenu-toggle" type="button" aria-expanded="false">
                                <i class="bi bi-journal-plus me-1"></i>Pelaporan Lowongan
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <ul class="dropdown-menu">
                                <?php if ($canKhProtoJobPosted): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_job_posted_karirhub"><i class="bi bi-briefcase me-1"></i>Job Posted Karirhub</a></li><?php endif; ?>
                                <?php if ($canKhProtoPelaporan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_pelaporan_lowongan"><i class="bi bi-list-ul me-1"></i>Sumber Lainnya</a></li><?php endif; ?>
                            </ul>
                        </li>
                        <?php endif; ?>
                        <?php if ($canKhProtoStatusKeterisian): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_status_keterisian"><i class="bi bi-list-check me-1"></i>Status Keterisian</a></li><?php endif; ?>
                        <?php if ($canKhProtoPaskerConnect): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_pasker_connect"><i class="bi bi-plug me-1"></i>Pasker Connect</a></li><?php endif; ?>
                        <?php if (($canAdminReviewLaporanPrototype || $canKhProtoLaporLoker || $canKhProtoEmployerDetailLowongan || $canKhProtoEmployerProfilPemberiKerjaMenu || $canKhProtoMonitoringLaporan) && ($canKhProtoDashboardWllp || $canKhProtoDashboardWllpAdmin || $canKhProtoJobPosted || $canKhProtoBuktiLapor || $canKhProtoPelaporan || $canKhProtoStatusKeterisian || $canKhProtoPaskerConnect)): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                        <?php if ($canAdminReviewLaporanPrototype || $canKhProtoLaporLoker || $canKhProtoEmployerDetailLowongan || $canKhProtoEmployerProfilPemberiKerjaMenu || $canKhProtoMonitoringLaporan): ?>
                        <li><h6 class="dropdown-header">Lapor Loker Prototype</h6></li>
                        <?php endif; ?>
                        <?php if ($canAdminReviewLaporanPrototype): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>admin_review_laporan_prototype"><i class="bi bi-clipboard-data me-1"></i>Laporan Lowongan Kerja</a></li><?php endif; ?>
                        <?php if ($canKhProtoLaporLoker): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_lapor_loker"><i class="bi bi-flag me-1"></i>Lapor Loker Prototype</a></li><?php endif; ?>
                        <?php if ($canKhProtoEmployerDetailLowongan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_employer_detail_lowongan"><i class="bi bi-briefcase-fill me-1"></i>Dashboard Employer - Detail Lowongan</a></li><?php endif; ?>
                        <?php if ($canKhProtoEmployerProfilPemberiKerjaMenu): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_employer_profil_pemberi_kerja"><i class="bi bi-building-check me-1"></i>Dashboard Employer - Profil Pemberi Kerja</a></li><?php endif; ?>
                        <?php if ($canKhProtoMonitoringLaporan): ?><li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>karirhub_employer_prototype_dashboard_monitoring_laporan"><i class="bi bi-graph-up-arrow me-1"></i>Dashboard Monitoring Laporan Lowongan Kerja</a></li><?php endif; ?>
                        <?php if ($canJossV3Prototype): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">JOSS V3.0</h6></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/dashboard"><i class="bi bi-grid-1x2 me-1"></i>Overview</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/clients"><i class="bi bi-shield-lock me-1"></i>Client Permissions</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/fields"><i class="bi bi-ui-checks-grid me-1"></i>DCF &amp; Vacancies</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/verification"><i class="bi bi-patch-check me-1"></i>Verification &amp; Routing</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/application_schema"><i class="bi bi-card-checklist me-1"></i>Application Schema</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/apply"><i class="bi bi-person-check me-1"></i>Apply Simulation</a></li>
                        <li><a class="dropdown-item" href="<?php echo $rootPrefix; ?>joss_v3/delivery"><i class="bi bi-send-check me-1"></i>Delivery Monitor</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasAsmen): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="asmenDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        AsMen
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="asmenDropdown">
                        <?php if ($canAsmenDashboard): ?><li><a class="dropdown-item" href="<?php echo $asmenPrefix; ?>asmen_dashboard">Dashboard</a></li><?php endif; ?>
                        <?php if ($canAsmenAssets): ?><li><a class="dropdown-item" href="<?php echo $asmenPrefix; ?>asmen_assets">Assets</a></li><?php endif; ?>
                        <?php if ($canAsmenServices): ?><li><a class="dropdown-item" href="<?php echo $asmenPrefix; ?>asmen_services">Services</a></li><?php endif; ?>
                        <?php if ($canAsmenCalendar): ?><li><a class="dropdown-item" href="<?php echo $asmenPrefix; ?>asmen_calendar">Calendar</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($canAsmenQR): ?><li><a class="dropdown-item" href="<?php echo $asmenPrefix; ?>asmen_qr_scan">QR Scanner</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasNakerAward): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="nakerAwardDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        WLLP Award
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="nakerAwardDropdown">
                        <?php if ($canNakerAssessment || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_initial_assessment">Initial Assessment</a></li><?php endif; ?>
                        <?php if ($canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_bobot_settings">Bobot Settings</a></li><?php endif; ?>
                        <?php if ($canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_interval_settings">Interval Settings</a></li><?php endif; ?>
                        <?php if ($canNakerStage1 || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_stage1_shortlisted_c">Stage 1 Shortlisted C</a></li><?php endif; ?>
                        <?php if ($canNakerSecond): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_second_assessment">Second Assessment</a></li><?php endif; ?>
                        <?php if ($canNakerStage2): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_stage2_shortlisted_c">Stage 2 Shortlisted C</a></li><?php endif; ?>
                        <?php if ($canNakerThird): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_third_assessment">Third Assessment</a></li><?php endif; ?>
                        <?php if ($canNakerVerify): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_verification">Verification</a></li><?php endif; ?>
                        <?php if ($canNakerFinal): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_final_nominees">Final Nominees</a></li><?php endif; ?>
                        <?php if (current_user_can('naker_award_backup_nominees')): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>naker_award/naker_award_backup_nominees">Backup Data Nominees</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasJobPortalAwards): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="jobPortalAwardsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Job Portal Awards
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="jobPortalAwardsDropdown">
                        <?php if ($canJpaDashboard): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/dashboard">Dashboard</a></li><?php endif; ?>
                        <?php if ($canJpaConfig): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/periods">Periode &amp; Parameter</a></li><?php endif; ?>
                        <?php if ($canJpaData): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/participants">Peserta &amp; Data Import</a></li><?php endif; ?>
                        <?php if ($canJpaEligibility): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/eligibility">Eligibility Review</a></li><?php endif; ?>
                        <?php if ($canJpaScores): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/scoring">Scoring &amp; Detail</a></li><?php endif; ?>
                        <?php if ($canJpaCommittee): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/red_flags">Red Flags &amp; Committee Review</a></li><?php endif; ?>
                        <?php if ($canJpaRanking): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/ranking">Final Ranking &amp; Winners</a></li><?php endif; ?>
                        <?php if ($canJpaAuditExport): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>job_portal_awards/audit">Audit Trail &amp; Exports</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php if ($hasExtensionsMenu): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="extensionsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Extensions
                    </a>
                    <ul class="dropdown-menu" aria-labelledby="extensionsDropdown">
                        <?php if ($canExtensions || $canManageSettings): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>extensions">Extensions</a></li><?php endif; ?>
                        <?php if ($canManageSettings || $canRegistrasiKehadiran): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>registrasi_kehadiran">Registrasi Kehadiran</a></li><?php endif; ?>
                        <?php if ($canSplitScreen): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>split_screen"><i class="bi bi-layout-split me-1"></i>Split Screen</a></li><?php endif; ?>
                        <?php if (($canExtensions || $canManageSettings || $canRegistrasiKehadiran || $canSplitScreen) && ($canPaskerDrive || $canOUI)): ?><li><hr class="dropdown-divider"></li><?php endif; ?>
                        <?php if ($canPaskerDrive): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>pasker_drive"><i class="bi bi-cloud me-1"></i>Pasker Drive</a></li><?php endif; ?>
                        <?php if ($canOUI): ?><li><a class="dropdown-item" href="<?php echo $rootUrl; ?>oui">OUI</a></li><?php endif; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <!-- <li class="nav-item">
                    <a class="nav-link" href="<?php echo $rootUrl; ?>classification_magang">
                        Magang
                    </a>
                </li> -->
                <li class="nav-item">
                    <a class="nav-link" href="<?php echo $rootUrl; ?>logout"><i class="bi bi-box-arrow-right me-1"></i>Logout</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<style>
    .kh-proto-navbar-menu .kh-navbar-submenu-toggle {
        width: 100%;
        display: flex;
        align-items: center;
        border: 0;
        background: transparent;
        text-align: left;
    }
    .kh-proto-navbar-menu .kh-navbar-submenu-toggle .bi-chevron-left {
        margin-left: auto;
        font-size: 11px;
        opacity: 0.65;
    }
    .kh-proto-navbar-menu .dropstart > .dropdown-menu {
        top: 0;
        right: 100%;
        left: auto;
        margin-top: -6px;
        margin-right: 0;
    }
    @media (max-width: 991.98px) {
        .kh-proto-navbar-menu .dropstart > .dropdown-menu {
            position: static;
            right: auto;
            left: auto;
            margin-top: 0;
            margin-right: 0;
            box-shadow: none;
            border: 0;
            padding-left: 1rem;
        }
        .kh-proto-navbar-menu .kh-navbar-submenu-toggle .bi-chevron-left {
            transform: rotate(-90deg);
        }
    }
</style>
<script>
    (function () {
        const menus = document.querySelectorAll('.kh-proto-navbar-menu');
        menus.forEach(function (menu) {
            const submenuParents = menu.querySelectorAll('.dropstart');
            submenuParents.forEach(function (parent) {
                const toggle = parent.querySelector('.kh-navbar-submenu-toggle');
                const submenu = parent.querySelector('.dropdown-menu');
                if (!toggle || !submenu) {
                    return;
                }

                toggle.addEventListener('click', function (event) {
                    event.preventDefault();
                    event.stopPropagation();

                    const isOpen = parent.classList.contains('show');
                    submenuParents.forEach(function (otherParent) {
                        otherParent.classList.remove('show');
                        const otherSubmenu = otherParent.querySelector('.dropdown-menu');
                        const otherToggle = otherParent.querySelector('.kh-navbar-submenu-toggle');
                        if (otherSubmenu) {
                            otherSubmenu.classList.remove('show');
                        }
                        if (otherToggle) {
                            otherToggle.setAttribute('aria-expanded', 'false');
                        }
                    });

                    if (!isOpen) {
                        parent.classList.add('show');
                        submenu.classList.add('show');
                        toggle.setAttribute('aria-expanded', 'true');
                    }
                });
            });

            const rootDropdown = menu.closest('.dropdown');
            if (rootDropdown) {
                rootDropdown.addEventListener('hide.bs.dropdown', function () {
                    submenuParents.forEach(function (parent) {
                        parent.classList.remove('show');
                        const submenu = parent.querySelector('.dropdown-menu');
                        const toggle = parent.querySelector('.kh-navbar-submenu-toggle');
                        if (submenu) {
                            submenu.classList.remove('show');
                        }
                        if (toggle) {
                            toggle.setAttribute('aria-expanded', 'false');
                        }
                    });
                });
            }
        });
    })();
</script>
<!-- End Navigation Bar --> 