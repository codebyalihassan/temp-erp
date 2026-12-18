<?php

namespace App\Repositories;
class DeviceDetectorRepository
{
    private $userAgent;

    public function __construct($userAgent = null)
    {
        $this->userAgent = $userAgent ?: $_SERVER['HTTP_USER_AGENT'] ?? '';
    }

    /**
     * Get Operating System information
     */
    public function getOS()
    {
        $os = 'Unknown';
        $version = '';
        $ua = $this->userAgent;

        // IMPORTANT: Check mobile OS first before desktop OS

        // iOS versions (check first)
        if (preg_match('/iPhone OS (\d+[._]\d+)/i', $ua, $matches)) {
            $os = 'iOS';
            $version = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/OS (\d+[._]\d+) like Mac OS X/i', $ua, $matches)) {
            $os = 'iOS';
            $version = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) {
            $os = 'iOS';
            $version = 'Unknown Version';
        } // Android versions (check second)
        elseif (preg_match('/Android (\d+\.?\d*)/i', $ua, $matches)) {
            $os = 'Android';
            $version = $matches[1];
        } elseif (preg_match('/Android/i', $ua)) {
            $os = 'Android';
            $version = 'Unknown Version';
        } // Windows Mobile/Phone (check before Windows desktop)
        elseif (preg_match('/Windows Phone|Windows Mobile|WPDesktop/i', $ua)) {
            $os = 'Windows Mobile';
            if (preg_match('/Windows Phone (\d+\.?\d*)/i', $ua, $matches)) {
                $version = $matches[1];
            }
        } // BlackBerry
        elseif (preg_match('/BlackBerry|BB10/i', $ua)) {
            $os = 'BlackBerry';
            if (preg_match('/Version\/(\d+\.?\d*)/i', $ua, $matches)) {
                $version = $matches[1];
            }
        } // Windows versions (desktop - check after mobile)
        elseif (preg_match('/Windows NT 10.0/i', $ua)) {
            $os = 'Windows';
            $version = '10';
        } elseif (preg_match('/Windows NT 6.3/i', $ua)) {
            $os = 'Windows';
            $version = '8.1';
        } elseif (preg_match('/Windows NT 6.2/i', $ua)) {
            $os = 'Windows';
            $version = '8';
        } elseif (preg_match('/Windows NT 6.1/i', $ua)) {
            $os = 'Windows';
            $version = '7';
        } elseif (preg_match('/Windows NT 6.0/i', $ua)) {
            $os = 'Windows';
            $version = 'Vista';
        } elseif (preg_match('/Windows NT 5.1/i', $ua)) {
            $os = 'Windows';
            $version = 'XP';
        } elseif (preg_match('/Windows/i', $ua)) {
            $os = 'Windows';
            $version = 'Unknown Version';
        } // macOS versions (desktop - check after iOS)
        elseif (preg_match('/Mac OS X (\d+[._]\d+)/i', $ua, $matches)) {
            $os = 'macOS';
            $version = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/Macintosh/i', $ua)) {
            $os = 'macOS';
            $version = 'Unknown Version';
        } // Linux distributions (check after mobile OS)
        elseif (preg_match('/Ubuntu/i', $ua)) {
            $os = 'Ubuntu';
        } elseif (preg_match('/Linux/i', $ua)) {
            $os = 'Linux';
        } // Other systems
        elseif (preg_match('/CrOS/i', $ua)) {
            $os = 'Chrome OS';
        } elseif (preg_match('/FreeBSD/i', $ua)) {
            $os = 'FreeBSD';
        } elseif (preg_match('/OpenBSD/i', $ua)) {
            $os = 'OpenBSD';
        } elseif (preg_match('/NetBSD/i', $ua)) {
            $os = 'NetBSD';
        }

        return $os;
        return [
            'name' => $os,
            'version' => $version,
            'full' => $version ? "$os $version" : $os
        ];
    }

    /**
     * Get Device type information - FIXED VERSION
     */
    public function getDevice()
    {
        $ua = $this->userAgent;
        $device = 'Desktop'; // Default
        $brand = 'Unknown';
        $model = 'Unknown';

        // Check for mobile devices FIRST (most important fix)
        if (preg_match('/Mobile|Android|iPhone|iPod|BlackBerry|IEMobile|Opera Mini|Windows Phone/i', $ua)) {
            $device = 'Mobile';

            // iPhone detection
            if (preg_match('/iPhone/i', $ua)) {
                $brand = 'Apple';
                $model = 'iPhone';
                if (preg_match('/iPhone(\d+,\d+)/i', $ua, $matches)) {
                    $model = 'iPhone ' . $matches[1];
                }
            } // Samsung mobile
            elseif (preg_match('/Samsung|SM-|GT-|SCH-|SPH-|SGH-/i', $ua)) {
                $brand = 'Samsung';
                if (preg_match('/(SM-[A-Z0-9]+|GT-[A-Z0-9]+|SCH-[A-Z0-9]+)/i', $ua, $matches)) {
                    $model = $matches[1];
                } else {
                    $model = 'Galaxy';
                }
            } // Huawei mobile
            elseif (preg_match('/Huawei|Honor|HMA-|LYA-|EML-|ANE-|COL-/i', $ua)) {
                $brand = 'Huawei';
                if (preg_match('/(HMA-[A-Z0-9]+|LYA-[A-Z0-9]+|EML-[A-Z0-9]+|ANE-[A-Z0-9]+|COL-[A-Z0-9]+)/i', $ua, $matches)) {
                    $model = $matches[1];
                } elseif (preg_match('/Honor\s?(\d+[A-Z]*)/i', $ua, $matches)) {
                    $model = 'Honor ' . $matches[1];
                } else {
                    $model = 'Huawei Phone';
                }
            } // Xiaomi mobile
            elseif (preg_match('/Xiaomi|Mi\s|Redmi|POCO/i', $ua)) {
                $brand = 'Xiaomi';
                if (preg_match('/(Mi\s[A-Z0-9\s]+|Redmi\s[A-Z0-9\s]+|POCO\s[A-Z0-9\s]+)/i', $ua, $matches)) {
                    $model = trim($matches[1]);
                } else {
                    $model = 'Xiaomi Phone';
                }
            } // OnePlus mobile
            elseif (preg_match('/OnePlus|ONEPLUS/i', $ua)) {
                $brand = 'OnePlus';
                if (preg_match('/OnePlus\s?([A-Z0-9]+)/i', $ua, $matches)) {
                    $model = 'OnePlus ' . $matches[1];
                } else {
                    $model = 'OnePlus';
                }
            } // LG mobile
            elseif (preg_match('/LG-|LG\s/i', $ua)) {
                $brand = 'LG';
                if (preg_match('/LG-([A-Z0-9]+)/i', $ua, $matches)) {
                    $model = 'LG ' . $matches[1];
                } else {
                    $model = 'LG Phone';
                }
            } // Sony mobile
            elseif (preg_match('/Sony|Xperia/i', $ua)) {
                $brand = 'Sony';
                if (preg_match('/Xperia\s?([A-Z0-9\s]+)/i', $ua, $matches)) {
                    $model = 'Xperia ' . trim($matches[1]);
                } else {
                    $model = 'Sony Phone';
                }
            } // Google Pixel
            elseif (preg_match('/Pixel/i', $ua)) {
                $brand = 'Google';
                if (preg_match('/Pixel\s?(\d+[A-Z]*)/i', $ua, $matches)) {
                    $model = 'Pixel ' . $matches[1];
                } else {
                    $model = 'Pixel';
                }
            } // Nokia mobile
            elseif (preg_match('/Nokia/i', $ua)) {
                $brand = 'Nokia';
                if (preg_match('/Nokia\s?(\d+)/i', $ua, $matches)) {
                    $model = 'Nokia ' . $matches[1];
                } else {
                    $model = 'Nokia Phone';
                }
            } // Motorola mobile
            elseif (preg_match('/Motorola|Moto/i', $ua)) {
                $brand = 'Motorola';
                if (preg_match('/Moto\s?([A-Z0-9\s]+)/i', $ua, $matches)) {
                    $model = 'Moto ' . trim($matches[1]);
                } else {
                    $model = 'Motorola Phone';
                }
            } // BlackBerry mobile
            elseif (preg_match('/BlackBerry|BB10/i', $ua)) {
                $brand = 'BlackBerry';
                $model = 'BlackBerry';
            } // Windows Phone
            elseif (preg_match('/Windows Phone/i', $ua)) {
                $brand = 'Microsoft';
                $model = 'Windows Phone';
            } // Generic Android
            elseif (preg_match('/Android/i', $ua)) {
                $brand = 'Android Device';
                $model = 'Android Phone';
            }
        } // Check for tablet devices (after mobile check)
        elseif (preg_match('/Tablet|iPad/i', $ua)) {
            $device = 'Tablet';

            if (preg_match('/iPad/i', $ua)) {
                $brand = 'Apple';
                $model = 'iPad';
                if (preg_match('/iPad(\d+,\d+)/i', $ua, $matches)) {
                    $model = 'iPad ' . $matches[1];
                }
            } elseif (preg_match('/Samsung/i', $ua)) {
                $brand = 'Samsung';
                $model = 'Galaxy Tab';
            } elseif (preg_match('/Android/i', $ua)) {
                $brand = 'Android';
                $model = 'Android Tablet';
            }
        } // Check for Smart TV
        elseif (preg_match('/Smart-TV|SmartTV|TV|BRAVIA/i', $ua)) {
            $device = 'Smart TV';
            if (preg_match('/Samsung/i', $ua)) {
                $brand = 'Samsung';
                $model = 'Smart TV';
            } elseif (preg_match('/LG/i', $ua)) {
                $brand = 'LG';
                $model = 'Smart TV';
            } elseif (preg_match('/Sony|BRAVIA/i', $ua)) {
                $brand = 'Sony';
                $model = 'BRAVIA TV';
            }
        } // Check for Gaming consoles
        elseif (preg_match('/PlayStation|Xbox|Nintendo/i', $ua)) {
            $device = 'Gaming Console';
            if (preg_match('/PlayStation/i', $ua)) {
                $brand = 'Sony';
                $model = 'PlayStation';
            } elseif (preg_match('/Xbox/i', $ua)) {
                $brand = 'Microsoft';
                $model = 'Xbox';
            } elseif (preg_match('/Nintendo/i', $ua)) {
                $brand = 'Nintendo';
                $model = 'Nintendo Console';
            }
        }

        return $device;
        return [
            'type' => $device,
            'brand' => $brand,
            'model' => $model,
            'is_mobile' => $device === 'Mobile',
            'is_tablet' => $device === 'Tablet',
            'is_desktop' => $device === 'Desktop'
        ];
    }

    /**
     * Get Browser information - Enhanced for mobile
     */
    public function getBrowser()
    {
        $browser = 'Unknown';
        $version = '';
        $engine = 'Unknown';
        $ua = $this->userAgent;

        // Mobile browsers first
        if (preg_match('/Mobile.*Safari/i', $ua) && !preg_match('/Chrome|CriOS|FxiOS/i', $ua)) {
            $browser = 'Mobile Safari';
            $engine = 'WebKit';
            if (preg_match('/Version\/(\d+\.?\d*)/i', $ua, $matches)) {
                $version = $matches[1];
            }
        } // Chrome on iOS (CriOS)
        elseif (preg_match('/CriOS\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Chrome Mobile';
            $version = $matches[1];
            $engine = 'WebKit';
        } // Firefox on iOS (FxiOS)
        elseif (preg_match('/FxiOS\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Firefox Mobile';
            $version = $matches[1];
            $engine = 'WebKit';
        } // Chrome Mobile (Android)
        elseif (preg_match('/Chrome\/(\d+\.?\d*)/i', $ua, $matches) && preg_match('/Mobile/i', $ua)) {
            $browser = 'Chrome Mobile';
            $version = $matches[1];
            $engine = 'Blink';
        } // Samsung Internet
        elseif (preg_match('/SamsungBrowser\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Samsung Internet';
            $version = $matches[1];
            $engine = 'Blink';
        } // Android WebView
        elseif (preg_match('/Android.*WebKit/i', $ua) && preg_match('/wv\)/i', $ua)) {
            $browser = 'Android WebView';
            $engine = 'WebKit';
        } // Android Browser (legacy)
        elseif (preg_match('/Android.*WebKit/i', $ua) && !preg_match('/Chrome/i', $ua)) {
            $browser = 'Android Browser';
            $engine = 'WebKit';
        }

        // Desktop browsers
        // Chrome (check before Safari as Chrome contains Safari in UA)
        elseif (preg_match('/Chrome\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Chrome';
            $version = $matches[1];
            $engine = 'Blink';

            // Check for Chrome-based browsers
            if (preg_match('/Edg\/(\d+\.?\d*)/i', $ua, $edgeMatches)) {
                $browser = 'Microsoft Edge';
                $version = $edgeMatches[1];
            } elseif (preg_match('/OPR\/(\d+\.?\d*)/i', $ua, $operaMatches)) {
                $browser = 'Opera';
                $version = $operaMatches[1];
            } elseif (preg_match('/Brave\/(\d+\.?\d*)/i', $ua, $braveMatches)) {
                $browser = 'Brave';
                $version = $braveMatches[1];
            } elseif (preg_match('/Vivaldi\/(\d+\.?\d*)/i', $ua, $vivaldiMatches)) {
                $browser = 'Vivaldi';
                $version = $vivaldiMatches[1];
            }
        } // Firefox
        elseif (preg_match('/Firefox\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Firefox';
            $version = $matches[1];
            $engine = 'Gecko';
        } // Safari (check after Chrome and mobile browsers)
        elseif (preg_match('/Safari\/(\d+\.?\d*)/i', $ua, $matches) && !preg_match('/Chrome/i', $ua)) {
            $browser = 'Safari';
            $engine = 'WebKit';

            // Get Safari version from Version/ string
            if (preg_match('/Version\/(\d+\.?\d*)/i', $ua, $versionMatches)) {
                $version = $versionMatches[1];
            } else {
                $version = $matches[1];
            }
        } // Internet Explorer
        elseif (preg_match('/MSIE (\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Internet Explorer';
            $version = $matches[1];
            $engine = 'Trident';
        } // Internet Explorer 11
        elseif (preg_match('/Trident.*rv:(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Internet Explorer';
            $version = $matches[1];
            $engine = 'Trident';
        } // Legacy Edge
        elseif (preg_match('/Edge\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Microsoft Edge (Legacy)';
            $version = $matches[1];
            $engine = 'EdgeHTML';
        } // Opera (old versions)
        elseif (preg_match('/Opera.*Version\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Opera';
            $version = $matches[1];
            $engine = 'Presto';
        } elseif (preg_match('/Opera\/(\d+\.?\d*)/i', $ua, $matches)) {
            $browser = 'Opera';
            $version = $matches[1];
            $engine = 'Presto';
        }

        return $browser;
        return [
            'name' => $browser,
            'version' => $version,
            'engine' => $engine,
            'full' => $version ? "$browser $version" : $browser
        ];
    }

    /**
     * Get all device information
     */
    public function getDeviceInfo($type = null)
    {
        $result = [
            'OS' => $this->getOS(),
            'Device' => $this->getDevice(),
            'Browser' => $this->getBrowser(),
//            'user_agent' => $this->userAgent,
//            'timestamp' => date('Y-m-d H:i:s')
        ];
        if($type == "json"){
            return $result;
        }else{
            return implode(", ", $result);
        }
        return [
            'OS' => $this->getOS(),
            'Device' => $this->getDevice(),
            'Browser' => $this->getBrowser(),
//            'user_agent' => $this->userAgent,
//            'timestamp' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Debug method to test specific user agents
     */
    public function debugUserAgent($testUA = null)
    {
        $originalUA = $this->userAgent;
        if ($testUA) {
            $this->userAgent = $testUA;
        }

        $result = [
            'user_agent' => $this->userAgent,
            'os' => $this->getOS(),
            'device' => $this->getDevice(),
            'browser' => $this->getBrowser()
        ];

        $this->userAgent = $originalUA; // Restore original
        return $result;
    }
}
