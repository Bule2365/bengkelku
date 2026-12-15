<?php

declare(strict_types=1);

namespace App\Support;

class ApprovalApplierRegistry
{
    /** @var array<string, callable> */
    protected array $appliers = [];

    public function register(string $requestType, callable $applier): void
    {
        $this->appliers[$requestType] = $applier;
    }

    public function apply(string $requestType, object $request, bool $approved): void
    {
        $applier = $this->appliers[$requestType] ?? null;
        if (! $applier) {
            throw new DomainError(
                'PENERAP_TIDAK_DIDAFTARKAN',
                'Tidak ada penerap terdaftar untuk jenis permintaan persetujuan: '.$requestType,
                400
            );
        }

        $applier($request, $approved);
    }
}
