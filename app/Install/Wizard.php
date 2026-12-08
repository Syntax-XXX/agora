<?php
/**
 * Moothold Forum — Web Setup Wizard
 *
 * Handles all 7 wizard steps as a single endpoint at /install/.
 * All forms POST to /install/.
 */

namespace Moothold\Install;

class Wizard {

    private string $basePath;
    private string $lockFile;
    private string $tokenFile;
    private string $currentStep;
    private array $data;
    private ?string $error;

    public function __construct(string $basePath) {
        $this->basePath = $basePath;
        $this->lockFile = $basePath . '/storage/installed.lock';
        $this->tokenFile = rtrim($basePath, '/') . '/storage/setup-token.txt';
        $this->currentStep = '';
        $this->data = [];
        $this->error = null;
    }

    // ─── State helpers ────────────────────────────────────────────────

    public function isInstalled(): bool {
        return file_exists($this->lockFile);
    }

    private function step(): string {
        if (!$this->currentStep) {
            $this->currentStep = (string)($_SESSION['wizard_step'] ?? '1');
        }
        return $this->currentStep;
    }

    private function setStep(string $step): void {
        $this->currentStep = $step;
        $_SESSION['wizard_step'] = $step;
    }

    private function setData(string $key, $value): void {
        $this->data[$key] = $value;
        $_SESSION['wizard_data'][$key] = $value;
    }

    private function getData(string $key, $default = '') {
        if (!isset($this->data[$key])) {
            $this->data[$key] = $_SESSION['wizard_data'][$key] ?? $default;
        }
        return $this->data[$key];
    }

    private function isTokenAccepted(): bool {
        return (bool)($_SESSION['wizard_token_accepted'] ?? false);
    }

    private function setTokenAccepted(): void {
        $_SESSION['wizard_token_accepted'] = true;
    }

    private function clearWizardState(): void {
        unset($_SESSION['wizard_step'], $_SESSION['wizard_data'], $_SESSION['wizard_token_accepted']);
    }

    // ─── CSRF ─────────────────────────────────────────────────────────

    private function validateCsrf(): bool {
        $token = $_POST['csrf_token'] ?? '';
        if (!$token) return false;
        $key = 'moothold_csrf_token';
        $expected = $_SESSION[$key] ?? '';
        
        // Debug logging to file
        $debugLog = $this->basePath . '/storage/wizard_debug.log';
        $match = hash_equals($expected, $token);
        file_put_contents($debugLog, date('c') . " validateCsrf: submitted=" . $token . " expected=" . $expected . " match=" . ($match ? 'true' : 'false') . " session_id=" . session_id() . " key_exists=" . (isset($_SESSION[$key]) ? 'yes' : 'no') . " session_keys=" . implode(',', array_keys($_SESSION)) . "\n", FILE_APPEND);
        
        if (!$expected) return false;
        return $match;
    }

    // ─── Token file ───────────────────────────────────────────────────

    private function ensureTokenFile(): void {
        $dir = dirname($this->tokenFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!file_exists($this->tokenFile)) {
            $token = bin2hex(random_bytes(16));
            file_put_contents($this->tokenFile, $token);
        }
    }

    private function getSetupToken(): ?string {
        if (!file_exists($this->tokenFile)) return null;
        return trim(file_get_contents($this->tokenFile));
    }

    // ─── Main handler ─────────────────────────────────────────────────

    public function handle(): ?string {
        // If already installed, return null to trigger 404
        if ($this->isInstalled()) {
            return null;
        }

        // Ensure token file exists on first visit
        $this->ensureTokenFile();

        $step = $this->step();

        // If POST, process form
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->validateCsrf()) {
                http_response_code(419);
                $this->error = 'CSRF token missing or invalid.';
                return $this->render($step);
            }

            // If token not yet accepted, only step 1 (token) POSTs
            if (!$this->isTokenAccepted()) {
                if ($step === '1') {
                    return $this->processStep1();
                }
                // Stranger: token not accepted but trying to submit a later step
                return $this->render($step);
            }

            // Token accepted: process the step
            switch ($step) {
                case '1': return $this->processStep1();
                case '2': return $this->processStep2();
                case '3': return $this->processStep3();
                case '4': return $this->processStep4();
                case '5': return $this->processStep5();
                case '6': return $this->processStep6();
                case '7': return $this->processStep7();
                default: return $this->render('1');
            }
        }

        // GET: render current step
        return $this->render($step);
    }

    // ─── Step 1: Token ────────────────────────────────────────────────

    private function processStep1(): string {
        $inputToken = $_POST['setup_token'] ?? '';
        $storedToken = $this->getSetupToken();

        if (!$storedToken || !hash_equals($storedToken, $inputToken)) {
            $this->error = 'Invalid setup token. Please check storage/setup-token.txt on the server and re-enter it.';
            return $this->render('1');
        }

        $this->setTokenAccepted();
        $this->setStep('2');
        return $this->render('2');
    }

    // ─── Step 2: Environment Check ────────────────────────────────────

    private function processStep2(): string {
        // No form fields to collect, just continue
        $this->setStep('3');
        return $this->render('3');
    }

    // ─── Step 3: Basics ───────────────────────────────────────────────

    private function processStep3(): string {
        $this->setData('site_name', $_POST['site_name'] ?? '');
        $this->setData('base_url', $_POST['base_url'] ?? '');
        $this->setData('language', $_POST['language'] ?? 'en');
        $this->setData('timezone', $_POST['timezone'] ?? 'UTC');
        $this->setData('mail_transport', $_POST['mail_transport'] ?? 'none');
        $this->setStep('4');
        return $this->render('4');
    }

    // ─── Step 4: Administrator ────────────────────────────────────────

    private function processStep4(): string {
        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        // Validation
        $errors = [];
        if (!preg_match('/^[A-Za-z0-9_.\-]{3,}$/', $username)) {
            $errors[] = 'Username must be at least 3 characters and contain only letters, digits, _, ., -.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if (strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters long.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Passwords do not match.';
        }

        if ($errors) {
            $this->error = implode(' ', $errors);
            $this->setData('username', $username);
            $this->setData('email', $email);
            return $this->render('4');
        }

        $this->setData('username', $username);
        $this->setData('email', $email);
        $this->setData('password', $password);
        $this->setStep('5');
        return $this->render('5');
    }

    // ─── Step 5: Flavor ───────────────────────────────────────────────

    private function processStep5(): string {
        $flavor = $_POST['flavor'] ?? 'bare';
        $validFlavors = ['bare', 'community', 'support', 'intranet'];
        if (!in_array($flavor, $validFlavors)) {
            $flavor = 'bare';
        }
        $this->setData('flavor', $flavor);

        // For non-bare, check registry
        if ($flavor !== 'bare') {
            $config = $this->loadConfig();
            $registryUrl = $config['registry_url'] ?? '';
            if (!$registryUrl) {
                $this->error = 'Registry not reachable, choose bare';
                return $this->render('5');
            }
        }

        $this->setStep('6');
        return $this->render('6');
    }

    // ─── Step 6: Summary ──────────────────────────────────────────────

    private function processStep6(): string {
        // "Install" button: perform installation
        $this->performInstall();
        // Advance to step 7 (completion page with link to /admin/setup)
        $this->setStep('7');
        return $this->render('7');
    }

    // ─── Step 7: Complete ─────────────────────────────────────────────

    private function processStep7(): string {
        // Should not be reached via POST (step 6 renders step 7 directly)
        // But if accessed directly, re-run install (idempotent) and show completion
        $this->performInstall();
        return $this->render('7');
    }

    private function performInstall(): void {
        $debugLog = $this->basePath . '/storage/wizard_debug.log';
        file_put_contents($debugLog, date('c') . " performInstall() called\n", FILE_APPEND);
        $dataDir = $this->basePath . '/storage/data';
        $configDir = $this->basePath . '/storage/config';
        $sessionDir = $this->basePath . '/storage/sessions';
        $logDir = $this->basePath . '/storage/logs';
        $extDir = $this->basePath . '/extensions';

        // Create storage directories
        foreach ([$configDir, $dataDir, $sessionDir, $logDir, $extDir] as $dir) {
            @mkdir($dir, 0755, true);
        }

        // Create default admin user
        $adminPasswordHash = password_hash($this->getData('password'), PASSWORD_BCRYPT, ['cost' => 12]);
        $users = [
            [
                'id' => 1,
                'username' => $this->getData('username'),
                'email' => $this->getData('email'),
                'password_hash' => $adminPasswordHash,
                'role' => 'admin',
                'created_at' => date('Y-m-d H:i:s'),
                'is_suspended' => false,
            ]
        ];
        file_put_contents($dataDir . '/users.json', json_encode($users, JSON_PRETTY_PRINT));

        // Create config (same keys bin/moothold saveConfig() writes)
        $config = [
            'forum_name' => $this->getData('site_name'),
            'site_name' => $this->getData('site_name'),
            'base_url' => $this->getData('base_url'),
            'language' => $this->getData('language'),
            'timezone' => $this->getData('timezone'),
            'mail_transport' => $this->getData('mail_transport'),
            'flavor' => $this->getData('flavor'),
        ];
        file_put_contents($configDir . '/forum_config.json', json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
        file_put_contents($this->basePath . '/storage/app.config.json', json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

        require_once __DIR__ . '/Seed.php';
        \Moothold\Install\Seed::defaults($this->basePath);

        // Create installed lock
        file_put_contents($this->lockFile, date('c'));

        // Delete setup token
        @unlink($this->tokenFile);

        // Store install data in setup_wizard session for /admin/setup wizard
        $_SESSION['setup_wizard'] = [
            'step'           => 1,
            'flavor'         => $this->getData('flavor', 'bare'),
            'site_name'      => $this->getData('site_name', ''),
            'base_url'       => $this->getData('base_url', ''),
            'language'       => $this->getData('language', 'en'),
            'timezone'       => $this->getData('timezone', 'UTC'),
            'mail_transport' => $this->getData('mail_transport', 'none'),
            'step_1_done'    => true,
        ];

        // Clear wizard session state (but keep setup_wizard)
        unset($_SESSION['wizard_step'], $_SESSION['wizard_data'], $_SESSION['wizard_token_accepted']);
    }

    // ─── Environment check data ───────────────────────────────────────

    public function getEnvCheck(): array {
        $result = [];

        // PHP version
        $phpOk = version_compare(PHP_VERSION, '8.1.0', '>=');
        $result[] = [
            'label' => 'PHP ' . PHP_VERSION,
            'status' => $phpOk ? 'pass' : 'fail',
            'blocking' => !$phpOk,
        ];

        // Extensions
        $requiredExts = ['curl', 'mbstring', 'openssl', 'sodium', 'json', 'zip', 'fileinfo'];
        foreach ($requiredExts as $ext) {
            $has = extension_loaded($ext);
            $result[] = [
                'label' => $ext . ' extension',
                'status' => $has ? 'pass' : 'fail',
                'blocking' => false,
            ];
        }

        // Writable storage/
        $storagePath = $this->basePath . '/storage';
        $storageOk = is_writable($storagePath) || @mkdir($storagePath, 0755, true);
        $result[] = [
            'label' => 'Writable storage/',
            'status' => $storageOk ? 'pass' : 'fail',
            'blocking' => !$storageOk,
        ];

        // Writable extensions/
        $extPath = $this->basePath . '/extensions';
        $extOk = is_writable($extPath) || @mkdir($extPath, 0755, true);
        $result[] = [
            'label' => 'Writable extensions/',
            'status' => $extOk ? 'pass' : 'fail',
            'blocking' => !$extOk,
        ];

        return $result;
    }

    public function hasBlockingFailures(): bool {
        foreach ($this->getEnvCheck() as $check) {
            if ($check['blocking']) return true;
        }
        return false;
    }

    // ─── Config loader ────────────────────────────────────────────────

    private function loadConfig(): array {
        $configFile = $this->basePath . '/storage/config/forum_config.json';
        if (file_exists($configFile)) {
            return json_decode(file_get_contents($configFile), true) ?: [];
        }
        return [];
    }

    // ─── Rendering ────────────────────────────────────────────────────

    private function render(string $step): string {
        // Determine template path
        $viewPath = __DIR__ . '/../Views/install_wizard.page.php';
        if (!file_exists($viewPath)) {
            return '';
        }

        // Load all wizard data from session
        $this->data = $_SESSION['wizard_data'] ?? [];

        // Pass state to the view
        $_WIZARD = [
            'step' => $step,
            'data' => $this->data,
            'error' => $this->error,
            'envCheck' => $this->getEnvCheck(),
            'hasBlocking' => $this->hasBlockingFailures(),
            'basePath' => $this->basePath,
            'setupTokenFile' => $this->tokenFile,
        ];

        include $viewPath;
        return 'continue';
    }
}
