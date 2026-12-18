<?php

namespace App\Services;

use App\Adapters\WhatsAppAdapter;

class WhatsAppService
{
    public function isProviderConfigured(): bool
    {
        return $this->adapter()->isProviderConfigured();
    }

    public function isConfigured(): bool
    {
        return $this->adapter()->isConfigured();
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendTextToGroup(string $message, ?string $groupId = null): array
    {
        return $this->adapter()->sendTextToGroup($message, $groupId, 'WhatsAppService');
    }

    /**
     * @return array{ok: bool, message: string, response?: mixed}
     */
    public function sendFileToGroup(string $filePath, string $caption = '', ?string $groupId = null, ?string $fileName = null): array
    {
        return $this->adapter()->sendFileToGroup($filePath, $caption, $groupId, $fileName, 'WhatsAppService');
    }

    protected function adapter(): WhatsAppAdapter
    {
        return app(WhatsAppAdapter::class);
    }
}
