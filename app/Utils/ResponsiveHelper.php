<?php
/**
 * Responsive Layout Renderer
 * 
 * Generates mobile-optimized HTML with device detection
 * and appropriate viewport handling
 */

declare(strict_types=1);

namespace App\Utils;

class ResponsiveHelper
{
    /**
     * Detect device type from user agent
     * 
     * @return string Device type (mobile, tablet, desktop)
     */
    public function detectDevice(): string
    {
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        // Check for tablets
        if (preg_match('/(tablet|ipad|playbook|silk)|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }
        
        // Check for mobile phones
        if (preg_match('/(iphone|ipod|android|blackberry|opera mini|windows phone|iemobile)/i', $userAgent)) {
            return 'mobile';
        }
        
        return 'desktop';
    }
    
    /**
     * Get appropriate CSS class based on device
     * 
     * @return string CSS modifier class
     */
    public function getDeviceClass(): string
    {
        return 'device-' . $this->detectDevice();
    }
    
    /**
     * Check if current device is touch-enabled
     * 
     * @return bool
     */
    public function isTouchDevice(): bool
    {
        $device = $this->detectDevice();
        return in_array($device, ['mobile', 'tablet']);
    }
}

class LayoutRenderer
{
    private ResponsiveHelper $deviceHelper;
    
    public function __construct()
    {
        $this->deviceHelper = new ResponsiveHelper();
    }
    
    /**
     * Render the complete HTML layout with mobile optimizations
     * 
     * @param string $title Page title
     * @param string $content Page content
     * @param array $scripts Additional JavaScript files
     * @return string Complete HTML output
     */
    public function render(string $title, string $content, array $scripts = []): string
    {
        $deviceClass = $this->deviceHelper->getDeviceClass();
        $isTouch = $this->deviceHelper->isTouchDevice() ? 'touch-device' : '';
        
        $html = '<!DOCTYPE html>
<html lang="en" class="' . htmlspecialchars($deviceClass . ' ' . $isTouch) . '">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#4A90E2">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="format-detection" content="telephone=no">
    <title>' . htmlspecialchars($title) . ' - School Management</title>
    <link rel="stylesheet" href="/assets/css/mobile-first.css">
    <link rel="stylesheet" href="/assets/css/responsive-components.css">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/assets/icons/icon-152x152.png">';
        
        $html .= '</head>
<body class="safe-area-inset">
    <div class="app-container">
        <header class="app-header" role="banner">
            ' . $this->renderMobileHeader() . '
        </header>
        
        <main class="app-main" role="main">
            <div class="content-wrapper">
                ' . $content . '
            </div>
        </main>
        
        <nav class="mobile-nav" role="navigation" aria-label="Main navigation">
            ' . $this->renderBottomNavigation() . '
        </nav>
    </div>
    
    <script src="/assets/js/mobile-gestures.js"></script>';
        
        foreach ($scripts as $script) {
            $html .= '<script src="' . htmlspecialchars($script) . '"></script>';
        }
        
        $html .= '</body></html>';
        
        return $html;
    }
    
    /**
     * Render mobile-optimized header
     * 
     * @return string HTML header
     */
    private function renderMobileHeader(): string
    {
        $userName = $_SESSION['user']['name'] ?? 'Guest';
        
        return '
        <div class="header-content">
            <button class="hamburger-menu" aria-label="Menu" onclick="toggleSidebar()">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <h1 class="app-title">School Manager</h1>
            <div class="user-avatar" onclick="toggleUserMenu()">
                ' . htmlspecialchars(substr($userName, 0, 1)) . '
            </div>
        </div>
        <div class="user-dropdown" id="userMenu" style="display:none;">
            <div class="dropdown-item">' . htmlspecialchars($userName) . '</div>
            <div class="dropdown-item"><a href="/?route=profile">Profile</a></div>
            <div class="dropdown-item"><a href="/?route=logout">Logout</a></div>
        </div>';
    }
    
    /**
     * Render bottom navigation for mobile
     * 
     * @return string Bottom navigation HTML
     */
    private function renderBottomNavigation(): string
    {
        return '
        <div class="nav-items">
            <a href="/?route=dashboard" class="nav-item ' . ($_GET['route'] === 'dashboard' ? 'active' : '') . '">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                </svg>
                <span class="nav-label">Home</span>
            </a>
            <a href="/?route=courses" class="nav-item ' . ($_GET['route'] === 'courses' ? 'active' : '') . '">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5"/>
                </svg>
                <span class="nav-label">Courses</span>
            </a>
            <a href="/?route=students" class="nav-item ' . ($_GET['route'] === 'students' ? 'active' : '') . '">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                </svg>
                <span class="nav-label">Students</span>
            </a>
            <a href="/?route=settings" class="nav-item ' . ($_GET['route'] === 'settings' ? 'active' : '') . '">
                <svg class="nav-icon" viewBox="0 0 24 24">
                    <path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.8,11.69,4.8,12s0.02,0.64,0.07,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/>
                </svg>
                <span class="nav-label">Settings</span>
            </a>
        </div>';
    }
}
