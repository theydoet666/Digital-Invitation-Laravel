<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Exceptions\PaymentGatewayNotConfiguredException;
use App\Models\PaymentProvider;
use App\Services\PaymentGateway\PaymentGatewayStatusMapper;
use Closure;

class PaymentGatewayManager
{
    /**
     * @var array<string, Closure(PaymentProvider|null, self): PaymentGatewayInterface>
     */
    private array $customCreators = [];

    /**
     * @var array<string, PaymentGatewayInterface>
     */
    private array $drivers = [];

    public function __construct(
        private readonly PaymentGatewayStatusMapper $statusMapper
    ) {}

    public function driver(?string $name = null, ?PaymentProvider $provider = null): PaymentGatewayInterface
    {
        $name = strtolower(trim((string) ($name ?? config('payment.gateway.default', 'null'))));

        if ($name === '') {
            $name = 'null';
        }

        if (! preg_match('/^[a-z0-9_-]+$/', $name)) {
            throw new PaymentGatewayNotConfiguredException('Nama driver payment gateway tidak valid.');
        }

        $cacheKey = $name.':'.($provider?->getKey() ?? 'default');

        if (isset($this->drivers[$cacheKey])) {
            return $this->drivers[$cacheKey];
        }

        if (isset($this->customCreators[$name])) {
            $driver = ($this->customCreators[$name])($provider, $this);
        } else {
            $driver = $this->createConfiguredDriver($name, $provider);
        }

        if (! $driver instanceof PaymentGatewayInterface) {
            throw new PaymentGatewayNotConfiguredException("Driver payment gateway [{$name}] harus mengimplementasikan PaymentGatewayInterface.");
        }

        return $this->drivers[$cacheKey] = $driver;
    }

    /**
     * Ambil driver berdasarkan kode PaymentProvider yang tersimpan di database.
     */
    public function forProvider(PaymentProvider $provider): PaymentGatewayInterface
    {
        return $this->driver($provider->code, $provider);
    }

    /**
     * Daftarkan driver kustom tanpa mengubah manager.
     *
     * @param  Closure(PaymentProvider|null, self): PaymentGatewayInterface  $creator
     */
    public function extend(string $name, Closure $creator): void
    {
        $name = strtolower(trim($name));

        $this->customCreators[$name] = $creator;
        $this->forget($name);
    }

    public function hasDriver(string $name): bool
    {
        $name = strtolower(trim($name));

        if (isset($this->customCreators[$name])) {
            return true;
        }

        $class = config("payment.gateway.drivers.{$name}");

        return is_string($class) && class_exists($class);
    }

    public function forget(string $name): void
    {
        $prefix = strtolower(trim($name)).':';

        foreach (array_keys($this->drivers) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->drivers[$key]);
            }
        }
    }

    public function forgetAll(): void
    {
        $this->drivers = [];
    }

    private function createConfiguredDriver(string $name, ?PaymentProvider $provider): PaymentGatewayInterface
    {
        $class = config("payment.gateway.drivers.{$name}");

        if (! is_string($class) || $class === '' || ! class_exists($class)) {
            throw new PaymentGatewayNotConfiguredException("Payment gateway driver [{$name}] belum dikonfigurasi.");
        }

        // Driver mock/testing tidak boleh dipakai di production.
        if ($name === 'mock' && ! app()->environment('testing')) {
            throw new PaymentGatewayNotConfiguredException('Driver payment gateway mock hanya tersedia pada environment testing.');
        }

        $driver = new $class($provider, $this->statusMapper);

        if (! $driver instanceof PaymentGatewayInterface) {
            throw new PaymentGatewayNotConfiguredException("Driver payment gateway [{$name}] tidak valid.");
        }

        return $driver;
    }
}
