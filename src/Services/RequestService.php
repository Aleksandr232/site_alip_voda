<?php

declare(strict_types=1);

namespace App\Services;

use App\Config;
use App\Models\ServiceRequest;
use App\Repositories\ClientRepository;
use App\Repositories\RequestRepository;
use InvalidArgumentException;

final class RequestService
{
    private const SERVICE_LABELS = [
        'facade' => 'Мойка фасада',
        'windows' => 'Мойка окон',
        'montage' => 'Монтажные работы',
        'snow' => 'Уборка снега с кровли',
        'complex' => 'Комплекс работ',
        'alpinism' => 'Альпинистские работы',
    ];

    private const STATUSES = ['new', 'in_progress', 'done'];

    public function __construct(
        private readonly ClientRepository $clients = new ClientRepository(),
        private readonly RequestRepository $requests = new RequestRepository(),
        private readonly MailService $mail = new MailService(),
    ) {
    }

    public static function serviceLabel(string $type): string
    {
        return self::SERVICE_LABELS[$type] ?? $type;
    }

    public function create(
        string $name,
        string $phone,
        string $serviceType,
        ?string $message,
        ?string $sourceUrl = null,
        ?string $userAgent = null,
    ): ServiceRequest {
        $name = trim($name);
        $phone = $this->normalizePhone($phone);
        $message = $message !== null ? trim($message) : null;
        $sourceUrl = $this->normalizeSourceUrl($sourceUrl);
        $userAgent = $this->normalizeUserAgent($userAgent);
        $browser = $this->detectBrowser($userAgent);

        if ($name === '' || mb_strlen($name) < 2) {
            throw new InvalidArgumentException('Укажите имя');
        }

        if ($phone === '') {
            throw new InvalidArgumentException('Укажите телефон');
        }

        if (!isset(self::SERVICE_LABELS[$serviceType])) {
            throw new InvalidArgumentException('Выберите тип услуги');
        }

        $client = $this->clients->findByPhone($phone);
        if ($client) {
            if ($client->name !== $name) {
                $this->clients->updateName($client->id, $name);
            }
            $clientId = $client->id;
        } else {
            $clientId = $this->clients->create($name, $phone)->id;
        }

        $request = $this->requests->create(
            $clientId,
            $serviceType,
            $message ?: null,
            $sourceUrl,
            $userAgent,
            $browser,
        );

        try {
            $this->mail->sendNewRequestNotification($request);
        } catch (\Throwable $e) {
            error_log('Mail error: ' . $e->getMessage());
        }

        return $request;
    }

    /** @return ServiceRequest[] */
    public function list(?string $status = null): array
    {
        if ($status !== null && $status !== '' && !in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Некорректный статус');
        }

        return $this->requests->all($status);
    }

    public function updateStatus(int $id, string $status): ServiceRequest
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new InvalidArgumentException('Некорректный статус');
        }

        $request = $this->requests->updateStatus($id, $status);
        if (!$request) {
            throw new InvalidArgumentException('Заявка не найдена');
        }

        return $request;
    }

    public function delete(int $id): void
    {
        $request = $this->requests->findById($id);
        if (!$request) {
            throw new InvalidArgumentException('Заявка не найдена');
        }

        $this->requests->delete($id);
    }

    public function stats(): array
    {
        return [
            'new' => $this->requests->countByStatus('new'),
            'in_progress' => $this->requests->countByStatus('in_progress'),
            'done' => $this->requests->countByStatus('done'),
            'clients' => $this->clients->countAll(),
        ];
    }

    private function normalizeSourceUrl(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return null;
        }

        if (mb_strlen($url) > 500) {
            $url = mb_substr($url, 0, 500);
        }

        $parts = parse_url($url);
        if ($parts === false) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if ($path === '' && str_starts_with($url, '/')) {
            $path = $url;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = strtolower((string) (parse_url((string) Config::get('APP_URL', 'https://skyclin.ru'), PHP_URL_HOST) ?: 'skyclin.ru'));
        $allowed = preg_replace('/^www\./', '', $allowed) ?? $allowed;
        $hostBare = preg_replace('/^www\./', '', $host) ?? $host;

        if ($hostBare !== '' && $hostBare !== $allowed) {
            return null;
        }

        if ($path === '') {
            $path = '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        $query = (string) ($parts['query'] ?? '');
        if ($query !== '') {
            $path .= '?' . $query;
        }

        return $path;
    }

    private function normalizeUserAgent(?string $userAgent): ?string
    {
        $userAgent = trim((string) $userAgent);
        if ($userAgent === '') {
            return null;
        }

        if (mb_strlen($userAgent) > 512) {
            return mb_substr($userAgent, 0, 512);
        }

        return $userAgent;
    }

    private function detectBrowser(?string $userAgent): ?string
    {
        if ($userAgent === null || $userAgent === '') {
            return null;
        }

        $name = 'Другой';
        if (stripos($userAgent, 'YaBrowser') !== false || stripos($userAgent, 'YandexBrowser') !== false) {
            $name = 'Яндекс';
        } elseif (stripos($userAgent, 'Edg/') !== false || stripos($userAgent, 'Edge/') !== false) {
            $name = 'Edge';
        } elseif (stripos($userAgent, 'OPR/') !== false || stripos($userAgent, 'Opera') !== false) {
            $name = 'Opera';
        } elseif (stripos($userAgent, 'SamsungBrowser') !== false) {
            $name = 'Samsung';
        } elseif (stripos($userAgent, 'Firefox/') !== false || stripos($userAgent, 'FxiOS') !== false) {
            $name = 'Firefox';
        } elseif (
            stripos($userAgent, 'Chrome/') !== false
            || stripos($userAgent, 'CriOS') !== false
            || stripos($userAgent, 'Chromium') !== false
        ) {
            $name = 'Chrome';
        } elseif (stripos($userAgent, 'Safari/') !== false) {
            $name = 'Safari';
        } elseif (stripos($userAgent, 'Instagram') !== false) {
            $name = 'Instagram';
        }

        $os = 'ПК';
        if (stripos($userAgent, 'iPhone') !== false) {
            $os = 'iPhone';
        } elseif (stripos($userAgent, 'iPad') !== false) {
            $os = 'iPad';
        } elseif (stripos($userAgent, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($userAgent, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($userAgent, 'Mac OS') !== false || stripos($userAgent, 'Macintosh') !== false) {
            $os = 'Mac';
        } elseif (stripos($userAgent, 'Linux') !== false) {
            $os = 'Linux';
        }

        return $name . ', ' . $os;
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '8') && strlen($digits) === 11) {
            $digits = '7' . substr($digits, 1);
        }

        if (str_starts_with($digits, '7') && strlen($digits) === 11) {
            return '+' . $digits;
        }

        return '+' . $digits;
    }
}
