<?php

declare(strict_types=1);

namespace App\Modules\Customer\DTO;

class CustomerVisibility
{
    public function __construct(
        public string $id,
        public string $name,
        public ?array $vehicles = null,
    ) {}

    public static function fromCustomer(object $customer, bool $includeVehicles = false): self
    {
        $vehicles = null;
        if ($includeVehicles && isset($customer->vehicles)) {
            $vehicles = array_map(fn ($v) => [
                'id' => $v->id,
                'plate_number' => $v->plate_number,
                'brand' => $v->brand,
                'model' => $v->model,
                'vehicle_type' => $v->vehicle_type,
            ], $customer->vehicles);
        }

        return new self(
            id: $customer->id,
            name: $customer->name,
            vehicles: $vehicles,
        );
    }
}
