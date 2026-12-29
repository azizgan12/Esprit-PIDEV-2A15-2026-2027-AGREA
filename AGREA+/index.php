<?php

require_once "config/session.php";
require_once "config/captcha.php";
require_once "config/i18n.php";
require_once "models/Paginator.php";

// Reject any POST request that does not carry a valid CSRF token
if ($_SERVER["REQUEST_METHOD"] === "POST" && !csrf_verify()) {
    http_response_code(419);
    echo "Your session expired or the form is invalid. Please go back, refresh the page and try again.";
    exit;
}

ob_start(static function (string $html): string {
    $html = agrea_localize_document($html);

    if (stripos($html, "</body>") !== false && !preg_match('/<footer\b/i', $html)) {
        $locale = agrea_locale();
        $contactLabel = ["en" => "Contact", "fr" => "Contact", "ar" => "للتواصل"][$locale];
        $copyright = [
            "en" => "All rights reserved.",
            "fr" => "Tous droits réservés.",
            "ar" => "جميع الحقوق محفوظة.",
        ][$locale];
        $footer = '<footer class="agrea-site-footer"><div class="agrea-site-footer-inner">'
            . '<span class="agrea-site-footer-brand">AGREA</span>'
            . '<div><span>' . $contactLabel . '</span> '
            . '<a href="mailto:agrea@gmail.com">agrea@gmail.com</a></div>'
            . '<p>© ' . date("Y") . ' AGREA. ' . $copyright . '</p>'
            . '</div></footer>';
        $html = preg_replace('/<\/body\s*>/i', $footer . "\n</body>", $html, 1);
    }

    return $html;
});

$action = $_GET["action"] ?? "";
if ($action === "") {
    $action = isset($_SESSION["user_id"]) ? "home" : "landing";
}

switch ($action) {

    case "setLanguage":
        $locale = $_POST["language"] ?? "";
        if (!is_string($locale) || !in_array($locale, ["en", "fr", "ar"], true)) {
            http_response_code(400);
            echo "Choose a supported language.";
            break;
        }
        $_SESSION["agrea_locale"] = $locale;

        $returnTo = $_POST["return_to"] ?? "index.php?action=home";
        $path = is_string($returnTo) ? parse_url($returnTo, PHP_URL_PATH) : false;
        $scheme = is_string($returnTo) ? parse_url($returnTo, PHP_URL_SCHEME) : false;
        $host = is_string($returnTo) ? parse_url($returnTo, PHP_URL_HOST) : false;
        $localPath = is_string($path) && $path !== ""
            && ($path[0] === "/" || strpos($path, "index.php") === 0);
        if (!$localPath || ($scheme !== null && $scheme !== false)
            || ($host !== null && $host !== false)
            || preg_match('/[\r\n]/', $returnTo) || strpos($returnTo, "//") === 0) {
            $returnTo = "index.php?action=home";
        }
        header("Location: " . $returnTo);
        exit;

    case "register":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->register();
        break;

    case "verifyEmail":
    case "verifyAccount":
    case "resendVerification":
    case "forgotPassword":
    case "resetPassword":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        if ($action === "verifyEmail") $controller->verifyEmail();
        elseif ($action === "resendVerification") $controller->resendVerification();
        elseif ($action === "forgotPassword") $controller->forgotPassword();
        elseif ($action === "resetPassword") $controller->resetPassword();
        else $controller->verifyAccount();
        break;

    case "verifyPhone":
    case "verifyEmailLogin":
    case "verifyAdminLogin":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        if ($action === "verifyPhone") $controller->verifyPhone();
        else $controller->verifyEmailLogin();
        break;

    case "verifyApp":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->verifyApp();
        break;

    case "landing":
        if (isset($_SESSION["user_id"])) {
            header("Location: index.php?action=home");
            exit;
        }
        require __DIR__ . "/views/frontoffice/landing.php";
        break;

    case "login":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->login();
        break;

    case "passkeyLoginOptions":
    case "passkeyLogin":
    case "passkeyRegisterOptions":
    case "passkeyRegister":
    case "passkeyDelete":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        if ($action === "passkeyLoginOptions") $controller->passkeyLoginOptions();
        elseif ($action === "passkeyLogin") $controller->passkeyLogin();
        elseif ($action === "passkeyRegisterOptions") $controller->passkeyRegisterOptions();
        elseif ($action === "passkeyRegister") $controller->passkeyRegister();
        else $controller->passkeyDelete();
        break;

    case "home":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->home();
        break;

    case "profile":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->profile();
        break;

    case "securitySettings":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->securitySettings();
        break;

    case "editProfile":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->editProfile();
        break;

    case "logout":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->logout();
        break;

    case "users":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->users();
        break;

    case "editUser":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->editUser();
        break;

    case "deleteUser":
        require_once "controllers/UserController.php";
        $controller = new UserController();
        $controller->deleteUser();
        break;

    case "farms":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->farms();
        break;

    case "farm":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->farm();
        break;

    case "saveFarm":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->saveFarm();
        break;

    case "deleteFarm":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->deleteFarm();
        break;

    case "saveTree":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->saveTree();
        break;

    case "identifyTree":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->identifyTree();
        break;

    case "deleteTree":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->deleteTree();
        break;

    case "communityVideo":
    case "pinPost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        if ($action === "pinPost") $controller->pinPost(); else $controller->video();
        break;
    case "community":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->community();
        break;

    case "post":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->post();
        break;

    case "votePost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->votePost();
        break;

    case "likeComment":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->likeComment();
        break;

    case "savePost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->savePost();
        break;

    case "awardPost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->awardPost();
        break;

    case "bestAnswer":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->bestAnswer();
        break;

    case "savedPosts":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->savedPosts();
        break;

    case "createPost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->createPost();
        break;

    case "editPost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->editPost();
        break;

    case "deletePost":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->deletePost();
        break;

    case "toggleLike":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->toggleLike();
        break;

    case "addComment":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->addComment();
        break;

    case "editComment":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->editComment();
        break;

    case "deleteComment":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->deleteComment();
        break;

    case "adminCommunity":
        require_once "controllers/CommunityController.php";
        $controller = new CommunityController();
        $controller->adminCommunity();
        break;

    case "plantDoctor":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        $controller->plantDoctor();
        break;

    case "plantLibrary":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        $controller->plantLibrary();
        break;

    case "plantScanPrint":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        $controller->plantScanPrint();
        break;

    case "plantReminderDone":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        $controller->plantReminderDone();
        break;

    case "plantReminderAdd":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        $controller->plantReminderAdd();
        break;

    case "chatbot":
    case "chatbotSend":
    case "chatbotReset":
    case "assistantFeedback":
    case "assistantRename":
    case "assistantPrint":
        require_once "controllers/AssistantController.php";
        $controller = new AssistantController();
        if ($action === "chatbotSend") $controller->chatbotSend();
        elseif ($action === "chatbotReset") $controller->chatbotReset();
        elseif ($action === "assistantFeedback") $controller->assistantFeedback();
        elseif ($action === "assistantRename") $controller->assistantRename();
        elseif ($action === "assistantPrint") $controller->assistantPrint();
        else $controller->chatbot();
        break;

    case "notificationsApi":
    case "notificationsRead":
    case "watchItem":
        require_once "controllers/NotificationController.php";
        $controller = new NotificationController();
        if ($action === "notificationsApi") $controller->notificationsApi();
        elseif ($action === "notificationsRead") $controller->notificationsRead();
        else $controller->watchItem();
        break;

    case "plantScanSave":
    case "plantScan":
    case "plantScanAnalyze":
    case "plantScanDelete":
    case "plantChatSend":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        if ($action === "plantScanSave") $controller->plantScanSave();
        elseif ($action === "plantScanAnalyze") $controller->plantScanAnalyze();
        elseif ($action === "plantScanDelete") $controller->plantScanDelete();
        elseif ($action === "plantChatSend") $controller->plantChatSend();
        else $controller->plantScan();
        break;

    case "plantPaywall":
    case "plantCheckout":
    case "plantPay":
        require_once "controllers/PlantDoctorController.php";
        $controller = new PlantDoctorController();
        if ($action === "plantPaywall") $controller->plantPaywall();
        elseif ($action === "plantCheckout") $controller->plantCheckout();
        else $controller->plantPay();
        break;

    case "equipment":
        require_once "controllers/EquipmentController.php";
        $controller = new EquipmentController();
        $controller->equipment();
        break;

    case "equipmentSave":
    case "equipmentItem":
    case "equipmentDelete":
        require_once "controllers/EquipmentController.php";
        $controller = new EquipmentController();
        if ($action === "equipmentSave") $controller->equipmentSave();
        elseif ($action === "equipmentDelete") $controller->equipmentDelete();
        else $controller->equipmentItem();
        break;

    case "equipmentInbox":
        require_once "controllers/EquipmentController.php";
        $controller = new EquipmentController();
        $controller->equipmentInbox();
        break;

    case "equipmentMessage":
        require_once "controllers/EquipmentController.php";
        $controller = new EquipmentController();
        $controller->equipmentMessage();
        break;

    case "equipmentMessageSend":
        require_once "controllers/EquipmentController.php";
        $controller = new EquipmentController();
        $controller->equipmentMessageSend();
        break;

    case "treeStats":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->treeStats();
        break;

    case "adminUserFarms":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->adminUserFarms();
        break;

    case "adminSaveFarm":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->adminSaveFarm();
        break;

    case "adminDeleteFarm":
        require_once "controllers/FarmController.php";
        $controller = new FarmController();
        $controller->adminDeleteFarm();
        break;

    case "adminFarmTrees":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->adminFarmTrees();
        break;

    case "adminSaveTrees":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->adminSaveTrees();
        break;

    case "adminDeleteTree":
        require_once "controllers/TreeController.php";
        $controller = new TreeController();
        $controller->adminDeleteTree();
        break;

    case "platformSettings":
    case "adminReports":
    case "adminAuditLogs":
    case "adminComplaints":
    case "adminTraining":
    case "complaints":
    case "training":
        require_once "controllers/PlatformController.php";
        $controller = new PlatformController();
        if ($action === "platformSettings") $controller->settings();
        elseif ($action === "adminReports") $controller->reports();
        elseif ($action === "adminAuditLogs") $controller->auditLogs();
        elseif ($action === "adminComplaints") $controller->adminComplaints();
        elseif ($action === "adminTraining") $controller->adminTraining();
        elseif ($action === "complaints") $controller->complaints();
        else $controller->training();
        break;

    case "shop":
    case "productSave":
    case "productDelete":
    case "cart":
    case "cartAdd":
    case "cartUpdate":
    case "checkout":
    case "myOrders":
    case "sellerOrders":
    case "orderInvoice":
    case "orderStatus":
        require_once "controllers/CommerceController.php";
        $controller = new CommerceController();
        if ($action === "shop") $controller->shop();
        elseif ($action === "productSave") $controller->productSave();
        elseif ($action === "productDelete") $controller->productDelete();
        elseif ($action === "cart") $controller->cart();
        elseif ($action === "cartAdd") $controller->cartAdd();
        elseif ($action === "cartUpdate") $controller->cartUpdate();
        elseif ($action === "checkout") $controller->checkout();
        elseif ($action === "myOrders") $controller->myOrders();
        elseif ($action === "sellerOrders") $controller->sellerOrders();
        elseif ($action === "orderInvoice") $controller->orderInvoice();
        else $controller->orderStatus();
        break;

    default:
        http_response_code(404);
        echo "Page not found.";
        break;
}
