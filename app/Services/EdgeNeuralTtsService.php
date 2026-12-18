<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Microsoft Edge neural TTS (one continuous take — not stitched IVR clips).
 */
class EdgeNeuralTtsService
{
    public const TRUSTED_CLIENT_TOKEN = '6A5AA1D4EAFF4E9FB37E23D68491D6';

    /** Spoken female English voice for the daily sales note. */
    public const VOICE = 'en-US-AvaNeural';

    public const FRIENDLY_VOICE = 'en-US-AvaNeural';

    public function synthesize(string $text, string $voice = self::VOICE): ?string
    {
        $result = $this->synthesizeWithFallback($text, $voice);

        return $result['audio'] ?? null;
    }

    /**
     * @return array{audio: string|null, error: string|null, engine: string|null}
     */
    public function synthesizeWithFallback(string $text, string $voice = self::VOICE): array
    {
        $text = trim($text);
        if ($text === '') {
            return ['audio' => null, 'error' => 'Empty voice script', 'engine' => null];
        }

        $errors = [];

        $http = $this->synthesizeHttp($text);
        if (! empty($http['audio'])) {
            return ['audio' => $http['audio'], 'error' => null, 'engine' => $http['engine']];
        }
        if (! empty($http['error'])) {
            $errors[] = $http['error'];
        }

        if (filter_var(config('whatsapp.tts_try_edge', false), FILTER_VALIDATE_BOOLEAN)) {
            $edge = $this->synthesizeEdge($text, $voice);
            if (! empty($edge)) {
                return ['audio' => $edge, 'error' => null, 'engine' => 'edge'];
            }
            $errors[] = 'Edge TTS failed';
        }

        return [
            'audio' => null,
            'error' => implode('; ', $errors) ?: 'TTS failed',
            'engine' => null,
        ];
    }

    /**
     * Friendly neural take first, then the usual Google fallback.
     *
     * @return array{audio: string|null, error: string|null, engine: string|null}
     */
    public function synthesizeFriendly(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            return ['audio' => null, 'error' => 'Empty voice script', 'engine' => null];
        }

        $edge = $this->synthesizeEdge($text, self::FRIENDLY_VOICE, false);
        if (! empty($edge)) {
            return ['audio' => $edge, 'error' => null, 'engine' => 'edge'];
        }

        $audio = '';
        $engine = null;
        $lastError = 'TTS failed';
        foreach ($this->splitForSpeech($text) as $chunk) {
            $http = $this->synthesizeHttp($chunk, 'en');
            if (empty($http['audio'])) {
                $lastError = $http['error'] ?? $lastError;
                if ($audio === '') {
                    return ['audio' => null, 'error' => $lastError, 'engine' => null];
                }
                break;
            }
            $piece = $audio === '' ? $http['audio'] : $this->mpegAudio($http['audio']);
            $audio .= $piece;
            $engine = $http['engine'];
        }

        if ($audio === '') {
            return ['audio' => null, 'error' => $lastError, 'engine' => null];
        }

        return ['audio' => $audio, 'error' => null, 'engine' => $engine];
    }

    public function synthesizeEdge(string $text, string $voice = self::VOICE, bool $friendly = false): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        $connectionId = str_replace('-', '', $this->uuid());
        $gec = $this->secMsGec();
        $query = http_build_query([
            'TrustedClientToken' => self::TRUSTED_CLIENT_TOKEN,
            'Sec-MS-GEC' => $gec,
            'Sec-MS-GEC-Version' => '1-130.0.2849.68',
            'ConnectionId' => $connectionId,
        ]);

        $path = '/consumer/speech/synthesize/readaloud/edge/v1?' . $query;
        $fp = $this->openSocket();
        if (! $fp) {
            return null;
        }

        try {
            if (! $this->upgrade($fp, $path)) {
                return null;
            }

            $requestId = str_replace('-', '', $this->uuid());
            $timestamp = gmdate('Y-m-d\TH:i:s') . '.000Z';

            $config = '{"context":{"synthesis":{"audio":{"metadataoptions":{"sentenceBoundaryEnabled":false,"wordBoundaryEnabled":false},"outputFormat":"audio-24khz-48kbitrate-mono-mp3"}}}}';
            $configMsg = "X-Timestamp:{$timestamp}\r\nContent-Type:application/json; charset=utf-8\r\nPath:speech.config\r\n\r\n{$config}\r\n";
            $this->writeFrame($fp, $configMsg, 0x1);

            $ssml = $this->ssml($text, $voice, $friendly);
            $ssmlMsg = "X-RequestId:{$requestId}\r\nContent-Type:application/ssml+xml\r\nX-Timestamp:{$timestamp}Z\r\nPath:ssml\r\n\r\n{$ssml}";
            $this->writeFrame($fp, $ssmlMsg, 0x1);

            return $this->readAudio($fp);
        } catch (\Throwable $e) {
            Log::warning('Edge neural TTS failed: ' . $e->getMessage());

            return null;
        } finally {
            fclose($fp);
        }
    }

    protected function ssml(string $text, string $voice, bool $friendly = false): string
    {
        $safe = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $safe = preg_replace('/([.?!])\s+/', '$1<break time="180ms"/> ', $safe);
        $voiceName = htmlspecialchars($voice, ENT_XML1, 'UTF-8');
        $lang = 'en-US';
        if (str_starts_with($voice, 'en-IN')) {
            $lang = 'en-IN';
        } elseif (str_starts_with($voice, 'ur-')) {
            $lang = 'ur-PK';
        } elseif (str_starts_with($voice, 'pa-')) {
            $lang = 'pa-IN';
        }
        $spoken = '<prosody rate="+4%">' . $safe . '</prosody>';
        if ($friendly) {
            $spoken = '<mstts:express-as style="friendly">' . $spoken . '</mstts:express-as>';
        }

        return '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xmlns:mstts="https://www.w3.org/2001/mstts" xml:lang="' . $lang . '">'
            . '<voice name="' . $voiceName . '">'
            . $spoken
            . '</voice></speak>';
    }

    /**
     * @return resource|null
     */
    protected function openSocket()
    {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'SNI_enabled' => true,
                'peer_name' => 'speech.platform.bing.com',
            ],
        ]);

        $fp = @stream_socket_client(
            'ssl://speech.platform.bing.com:443',
            $errno,
            $errstr,
            25,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (! $fp) {
            Log::warning('Edge TTS socket failed', ['errno' => $errno, 'err' => $errstr]);

            return null;
        }

        stream_set_timeout($fp, 45);

        return $fp;
    }

    /**
     * @param resource $fp
     */
    protected function upgrade($fp, string $path): bool
    {
        $key = base64_encode(random_bytes(16));
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36 Edg/130.0.2849.68';
        $req = "GET {$path} HTTP/1.1\r\n"
            . "Host: speech.platform.bing.com\r\n"
            . "Upgrade: websocket\r\n"
            . "Connection: Upgrade\r\n"
            . "Sec-WebSocket-Key: {$key}\r\n"
            . "Sec-WebSocket-Version: 13\r\n"
            . "Origin: chrome-extension://jdiccldimpdaibmpdkjnbmckianbfold\r\n"
            . "User-Agent: {$ua}\r\n\r\n";

        fwrite($fp, $req);

        $headers = '';
        while (! feof($fp)) {
            $line = fgets($fp);
            if ($line === false) {
                break;
            }
            $headers .= $line;
            if ($line === "\r\n") {
                break;
            }
        }

        if (stripos($headers, '101') === false) {
            Log::warning('Edge TTS websocket upgrade failed', ['headers' => substr($headers, 0, 400)]);

            return false;
        }

        return true;
    }

    /**
     * @param resource $fp
     */
    protected function writeFrame($fp, string $payload, int $opcode): void
    {
        $length = strlen($payload);
        $frame = chr(0x80 | $opcode);
        if ($length <= 125) {
            $frame .= chr(0x80 | $length);
        } elseif ($length < 65536) {
            $frame .= chr(0x80 | 126) . pack('n', $length);
        } else {
            $frame .= chr(0x80 | 127) . pack('J', $length);
        }

        $mask = random_bytes(4);
        $masked = '';
        for ($i = 0; $i < $length; $i++) {
            $masked .= $payload[$i] ^ $mask[$i % 4];
        }

        fwrite($fp, $frame . $mask . $masked);
    }

    /**
     * @param resource $fp
     */
    protected function readAudio($fp): ?string
    {
        $audio = '';
        $buffer = '';

        while (! feof($fp)) {
            $chunk = fread($fp, 8192);
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($fp);
                if (! empty($meta['timed_out'])) {
                    break;
                }
                usleep(50000);
                continue;
            }

            $buffer .= $chunk;

            while (true) {
                $decoded = $this->extractFrame($buffer);
                if ($decoded === null) {
                    break;
                }

                [$opcode, $payload] = $decoded;
                if ($opcode === 0x8) {
                    break 2;
                }
                if ($opcode === 0x1) {
                    if (stripos($payload, 'Path:turn.end') !== false || stripos($payload, 'Path: turn.end') !== false) {
                        break 2;
                    }
                    continue;
                }
                if ($opcode === 0x2 && strlen($payload) >= 2) {
                    $headerLength = unpack('n', substr($payload, 0, 2))[1];
                    $audio .= substr($payload, 2 + $headerLength);
                }
            }
        }

        return strlen($audio) > 500 ? $audio : null;
    }

    /**
     * @return array{0:int,1:string}|null
     */
    protected function extractFrame(string &$buffer): ?array
    {
        $len = strlen($buffer);
        if ($len < 2) {
            return null;
        }

        $b0 = ord($buffer[0]);
        $b1 = ord($buffer[1]);
        $opcode = $b0 & 0x0f;
        $masked = ($b1 & 0x80) !== 0;
        $payloadLen = $b1 & 0x7f;
        $offset = 2;

        if ($payloadLen === 126) {
            if ($len < 4) {
                return null;
            }
            $payloadLen = unpack('n', substr($buffer, 2, 2))[1];
            $offset = 4;
        } elseif ($payloadLen === 127) {
            if ($len < 10) {
                return null;
            }
            $payloadLen = unpack('J', substr($buffer, 2, 8))[1];
            $offset = 10;
        }

        if ($masked) {
            if ($len < $offset + 4 + $payloadLen) {
                return null;
            }
            $mask = substr($buffer, $offset, 4);
            $offset += 4;
            $raw = substr($buffer, $offset, $payloadLen);
            $payload = '';
            for ($i = 0; $i < $payloadLen; $i++) {
                $payload .= $raw[$i] ^ $mask[$i % 4];
            }
        } else {
            if ($len < $offset + $payloadLen) {
                return null;
            }
            $payload = substr($buffer, $offset, $payloadLen);
        }

        $buffer = substr($buffer, $offset + $payloadLen);

        return [$opcode, $payload];
    }

    protected function secMsGec(): string
    {
        $ticks = (int) floor((microtime(true) + 11644473600) * 10000000);
        $ticks -= $ticks % 3000000000;
        $hash = hash('sha256', $ticks . self::TRUSTED_CLIENT_TOKEN);

        return strtoupper($hash);
    }

    protected function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * HTTP TTS that works on cPanel (Google). One request = one clip, no stitching.
     *
     * @return array{audio: string|null, error: string|null, engine: string|null}
     */
    protected function synthesizeHttp(string $text, string $lang = 'en'): array
    {
        $text = $this->fitGoogleTts($text);
        $headers = [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'Referer' => 'https://translate.google.com/',
            'Accept' => '*/*',
        ];

        $urls = [
            ['https://translate.googleapis.com/translate_tts', ['ie' => 'UTF-8', 'q' => $text, 'tl' => $lang, 'client' => 'gtx']],
            ['https://translate.google.com/translate_tts', ['ie' => 'UTF-8', 'q' => $text, 'tl' => $lang, 'client' => 'tw-ob']],
        ];

        $lastError = 'Google TTS failed';

        foreach ($urls as $pair) {
            try {
                $response = Http::timeout(30)->withHeaders($headers)->get($pair[0], $pair[1]);
                $body = $response->body();
                $looksMp3 = strlen($body) > 800
                    && (strncmp($body, 'ID3', 3) === 0 || ord($body[0]) === 0xFF);

                if ($response->successful() && $looksMp3) {
                    return ['audio' => $body, 'error' => null, 'engine' => 'google'];
                }

                $lastError = 'Google TTS HTTP ' . $response->status() . ' bytes=' . strlen($body);
            } catch (\Throwable $e) {
                $lastError = 'Google TTS: ' . $e->getMessage();
            }
        }

        $lingva = $this->synthesizeLingva($text);
        if (! empty($lingva['audio'])) {
            return $lingva;
        }
        if (! empty($lingva['error'])) {
            $lastError .= '; ' . $lingva['error'];
        }

        return ['audio' => null, 'error' => $lastError, 'engine' => null];
    }

    /**
     * Google translate_tts drops anything past about 180 characters.
     *
     * @return list<string>
     */
    protected function splitForSpeech(string $text, int $limit = 160): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if ($text === '') {
            return [];
        }
        if (mb_strlen($text) <= $limit) {
            return [$text];
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $text) ?: [$text];
        $chunks = [];
        $current = '';
        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            foreach ($this->splitLongSentence($sentence, $limit) as $part) {
                $candidate = $current === '' ? $part : $current . ' ' . $part;
                if (mb_strlen($candidate) <= $limit) {
                    $current = $candidate;
                    continue;
                }
                if ($current !== '') {
                    $chunks[] = $current;
                }
                $current = $part;
            }
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    protected function splitLongSentence(string $sentence, int $limit): array
    {
        if (mb_strlen($sentence) <= $limit) {
            return [$sentence];
        }

        $pieces = preg_split('/,\s+/u', $sentence) ?: [$sentence];
        $chunks = [];
        $current = '';
        foreach ($pieces as $index => $piece) {
            $piece = trim($piece);
            if ($piece === '') {
                continue;
            }
            if ($index < count($pieces) - 1 && ! str_ends_with($piece, ',')) {
                $piece .= ',';
            }
            $candidate = $current === '' ? $piece : $current . ' ' . $piece;
            if (mb_strlen($candidate) <= $limit) {
                $current = $candidate;
                continue;
            }
            if ($current !== '') {
                $chunks[] = $current;
            }
            $current = mb_strlen($piece) <= $limit ? $piece : rtrim(mb_substr($piece, 0, $limit));
        }
        if ($current !== '') {
            $chunks[] = $current;
        }

        return $chunks;
    }

    protected function mpegAudio(string $audio): string
    {
        if (strncmp($audio, 'ID3', 3) !== 0 || strlen($audio) < 10) {
            return $audio;
        }

        $size = ((ord($audio[6]) & 0x7f) << 21)
            | ((ord($audio[7]) & 0x7f) << 14)
            | ((ord($audio[8]) & 0x7f) << 7)
            | (ord($audio[9]) & 0x7f);

        $offset = 10 + $size;
        if ($offset >= strlen($audio)) {
            return $audio;
        }

        return substr($audio, $offset);
    }

    /**
     * Google translate_tts truncates / rejects long strings.
     */
    protected function fitGoogleTts(string $text): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= 180) {
            return $text;
        }

        $cut = mb_substr($text, 0, 180);
        $period = max(mb_strrpos($cut, '۔ ') ?: 0, mb_strrpos($cut, '. ') ?: 0);
        $comma = max(mb_strrpos($cut, '، ') ?: 0, mb_strrpos($cut, ', ') ?: 0);
        $break = max($period, $comma);
        if ($break > 40) {
            return rtrim(mb_substr($cut, 0, $break + 1));
        }

        return rtrim(mb_substr($text, 0, 177));
    }

    /**
     * @return array{audio: string|null, error: string|null, engine: string|null}
     */
    protected function synthesizeLingva(string $text): array
    {
        $hosts = ['https://lingva.ml', 'https://lingva.garudalinux.org'];

        foreach ($hosts as $host) {
            try {
                $url = rtrim($host, '/') . '/api/v1/audio/en/' . rawurlencode($text);
                $response = Http::timeout(30)
                    ->withHeaders(['Accept' => 'application/json, audio/mpeg, */*'])
                    ->get($url);

                if (! $response->successful()) {
                    continue;
                }

                $json = $response->json();
                if (is_array($json) && ! empty($json['audio']) && is_array($json['audio'])) {
                    $binary = '';
                    foreach ($json['audio'] as $byte) {
                        $binary .= chr((int) $byte);
                    }
                    if (strlen($binary) > 800) {
                        return ['audio' => $binary, 'error' => null, 'engine' => 'lingva'];
                    }
                }

                $body = $response->body();
                if (strlen($body) > 800 && (strncmp($body, 'ID3', 3) === 0 || ord($body[0]) === 0xFF)) {
                    return ['audio' => $body, 'error' => null, 'engine' => 'lingva'];
                }
            } catch (\Throwable $e) {
                Log::warning('Lingva TTS: ' . $e->getMessage());
            }
        }

        return ['audio' => null, 'error' => 'Lingva TTS failed', 'engine' => null];
    }
}
