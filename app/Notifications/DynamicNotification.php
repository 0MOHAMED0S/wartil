<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\OneSignal\OneSignalChannel;
use NotificationChannels\OneSignal\OneSignalMessage;

class DynamicNotification extends Notification
{
    use Queueable;

    public const DEFAULT_LOGO_PATH = 'images/mainlogo.png';

    public $title;

    public $body;

    public $type;

    public $extraData;

    /**
     * نستقبل البيانات ديناميكياً لتمريرها في كل مكان
     */
    public function __construct(string $title, string $body, string $type, array $extraData = [])
    {
        $this->title = $title;
        $this->body = $body;
        $this->type = $type;
        $this->extraData = $extraData;
    }

    public static function defaultLogoUrl(): string
    {
        return asset(ltrim(self::DEFAULT_LOGO_PATH, '/'));
    }

    protected function resolveLogoUrl(): string
    {
        if (! empty($this->extraData['logo_url']) && is_string($this->extraData['logo_url'])) {
            return $this->extraData['logo_url'];
        }

        return self::defaultLogoUrl();
    }

    protected function buildPayload(): array
    {
        $logoUrl = $this->resolveLogoUrl();

        return array_merge([
            'logo_url' => $logoUrl,
            'icon' => $logoUrl,
        ], $this->extraData, [
            'title' => $this->title,
            'body' => $this->body,
            'type' => $this->type,
        ]);
    }

    public function via($notifiable)
    {
        return ['database', 'broadcast', OneSignalChannel::class];
    }

    /**
     * 1️⃣ الحفظ في الداتابيز
     */
    public function toDatabase($notifiable)
    {
        return $this->buildPayload();
    }

    /**
     * صيغة المصفوفة الموحدة للإشعار
     */
    public function toArray($notifiable)
    {
        return $this->buildPayload();
    }

    /**
     * 2️⃣ الإرسال الفوري عبر Pusher
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->buildPayload());
    }

    /**
     * 3️⃣ الإرسال للموبايل عبر OneSignal
     */
    public function toOneSignal($notifiable)
    {
        $logoUrl = $this->resolveLogoUrl();
        $largeIcon = ! empty($this->extraData['large_icon']) && is_string($this->extraData['large_icon'])
            ? $this->extraData['large_icon']
            : $logoUrl;
        $chromeWebIcon = ! empty($this->extraData['chrome_web_icon']) && is_string($this->extraData['chrome_web_icon'])
            ? $this->extraData['chrome_web_icon']
            : $logoUrl;

        $message = OneSignalMessage::create()
            ->setSubject($this->title)
            ->setBody($this->body)
            ->setParameter('large_icon', $largeIcon)
            ->setParameter('chrome_web_icon', $chromeWebIcon)
            ->setData('type', $this->type)
            ->setData('logo_url', $logoUrl);

        // حقن كل البيانات الإضافية داخل OneSignal لكي يقرأها الموبايل عند الضغط
        foreach ($this->extraData as $key => $value) {
            $message->setData($key, $value);
        }

        return $message;
    }
}
